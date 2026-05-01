<?php

namespace App\Http\Controllers;

use App\Models\ChemicalInventory;
use App\Models\CleaningInventory;
use App\Models\DailyUsage;
use App\Models\DailyUsageImport;
use App\Models\ElectricalInventory;
use App\Models\IndustrialSuppliesInventory;
use App\Models\MechanicalInventory;
use App\Models\OfficeSuppliesInventory;
use App\Models\PowerPlantInventory;
use App\Models\ProductionSuppliesInventory;
use App\Models\SafetyInventory;
use App\Models\SanitationInventory;
use App\Models\ToolsInventory;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DailyUsageImportController extends Controller
{
    public function index(): View
    {
        $this->assertStoreRoomRole();

        return view('daily_usage.index');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $this->assertStoreRoomRole();

        @set_time_limit(300);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,xlsm', 'max:30720'], // 30MB
        ]);

        $uploadedFile = $validated['file'];
        $originalName = $uploadedFile->getClientOriginalName();
        $storedPath = $uploadedFile->store('daily_usage_uploads');

        if (! $storedPath) {
            return redirect()
                ->route('daily_usage.index')
                ->with('message', 'Failed to store uploaded file.')
                ->with('messageType', 'danger');
        }

        $absolutePath = Storage::path($storedPath);

        try {
            [$rows, $counts] = $this->readExcelFile($absolutePath, previewOnly: true);
        } catch (\Throwable $e) {
            $message = 'Failed to read Daily Usage Excel file. Please check the format and ensure there is a sheet named "Data".';
            if (config('app.debug')) {
                $message .= ' Error: '.$e->getMessage();
            }

            return redirect()
                ->route('daily_usage.index')
                ->with('message', $message)
                ->with('messageType', 'danger');
        }

        return view('daily_usage.preview', [
            'filePath' => $storedPath,
            'originalFilename' => $originalName,
            'rows' => $rows,
            'counts' => $counts,
        ]);
    }

    public function process(Request $request): RedirectResponse
    {
        $this->assertStoreRoomRole();

        @set_time_limit(300);

        $data = $request->validate([
            'file_path' => ['required', 'string'],
        ]);

        $storedPath = $data['file_path'];
        if (! Storage::exists($storedPath)) {
            return redirect()
                ->route('daily_usage.index')
                ->with('message', 'Uploaded file no longer exists. Please upload again.')
                ->with('messageType', 'danger');
        }

        $absolutePath = Storage::path($storedPath);

        $fileHash = hash_file('sha256', $absolutePath);

        if (DailyUsageImport::query()->where('file_hash', $fileHash)->exists()) {
            Storage::delete($storedPath);

            return redirect()
                ->route('daily_usage.index')
                ->with('message', 'This Daily Usage file was already imported. Import was skipped to prevent double deduction.')
                ->with('messageType', 'danger');
        }

        $inserted = 0;
        $unmatched = 0;
        $deductTotals = [];

        $counts = [
            'total_rows' => 0,
            'parsed_rows' => 0,
            'skipped_rows' => 0,
        ];

        DB::transaction(function () use (
            $absolutePath,
            $storedPath,
            $fileHash,
            &$inserted,
            &$unmatched,
            &$deductTotals,
            &$counts
        ): void {
            $import = DailyUsageImport::query()->create([
                'file_hash' => $fileHash,
                'stored_path' => $storedPath,
                'imported_by' => Auth::user()?->name ?? Auth::user()?->email ?? 'Unknown',
            ]);

            $batch = [];
            $batchSize = 500;

            $this->streamExcelFile($absolutePath, function (array $row) use (&$batch, $batchSize, &$inserted, &$unmatched, &$deductTotals, $storedPath, $fileHash, $import): void {
                $inventoryId = trim((string) ($row['inventory_id'] ?? ''));
                if ($inventoryId === '') {
                    return;
                }

                $qty = (float) ($row['quantity'] ?? 0);
                if ($qty <= 0) {
                    return;
                }

                $item = $this->findInventoryItemById($inventoryId);
                $isMatched = (bool) $item;
                $itemId = $isMatched ? $inventoryId : null;

                if (! $isMatched) {
                    $unmatched++;
                } else {
                    $deductTotals[$inventoryId] = ($deductTotals[$inventoryId] ?? 0) + $qty;
                }

                $batch[] = [
                    'daily_usage_import_id' => $import->id,
                    'source_row' => $row['_source_row'] ?? null,
                    'inventory_id' => $inventoryId,
                    'item_id' => $itemId,
                    'description' => $row['description'] ?? null,
                    'warehouse' => $row['warehouse'] ?? null,
                    'location' => $row['location'] ?? null,
                    'uom' => $row['uom'] ?? null,
                    'quantity' => $qty,
                    'used_at' => $row['created_on'] ?? null,
                    'usage_date' => $row['usage_date'] ?? null,
                    'source_file' => $storedPath,
                    'source_file_hash' => $fileHash,
                    'is_matched' => $isMatched,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($batch) >= $batchSize) {
                    DailyUsage::query()->insert($batch);
                    $inserted += count($batch);
                    $batch = [];
                }
            }, $counts);

            if (count($batch) > 0) {
                DailyUsage::query()->insert($batch);
                $inserted += count($batch);
            }

            $deductedItems = 0;
            $deductedTotalQty = 0.0;

            foreach ($deductTotals as $inventoryId => $qty) {
                $item = $this->findInventoryItemById($inventoryId);
                if (! $item) {
                    continue;
                }

                $didDeduct = $this->deductFromInventory($item, (float) $qty);
                if ($didDeduct) {
                    $deductedItems++;
                    $deductedTotalQty += (float) $qty;
                }
            }

            $import->update([
                'total_rows' => (int) ($counts['total_rows'] ?? 0),
                'parsed_rows' => (int) ($counts['parsed_rows'] ?? 0),
                'skipped_rows' => (int) ($counts['skipped_rows'] ?? 0),
                'inserted_rows' => $inserted,
                'unmatched_rows' => $unmatched,
                'deducted_items' => $deductedItems,
                'deducted_total_qty' => $deductedTotalQty,
            ]);
        });

        Storage::delete($storedPath);

        return redirect()
            ->route('daily_usage.index')
            ->with('message', "Daily usage import completed. Imported rows: {$inserted}. Unmatched rows: {$unmatched}. Inventory deducted for matched items.")
            ->with('messageType', 'success');
    }

    /**
     * Stream rows from Excel (memory-friendly) and invoke $onRow for each mapped row.
     *
     * @param  callable(array<string, mixed>): void  $onRow
     * @param  array<string, int>  $counts
     */
    private function streamExcelFile(string $filePath, callable $onRow, array &$counts): void
    {
        @set_time_limit(300);

        $neededCols = [8, 9, 10, 11, 12, 16, 21];

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        if (method_exists($reader, 'setPreCalculateFormulas')) {
            $reader->setPreCalculateFormulas(false);
        }

        $sheetNames = $reader->listWorksheetNames($filePath);
        $dataSheetName = null;
        foreach ($sheetNames as $name) {
            if (mb_strtolower(trim($name)) === 'data') {
                $dataSheetName = $name;
                break;
            }
        }
        if (! $dataSheetName) {
            throw new \RuntimeException('Sheet "Data" not found.');
        }

        $reader->setLoadSheetsOnly([$dataSheetName]);

        $filter = new class($neededCols) implements IReadFilter
        {
            public function __construct(private array $neededCols) {}

            public function readCell(string $columnAddress, int $row, ?string $worksheetName = null): bool
            {
                $colIndex = Coordinate::columnIndexFromString($columnAddress);

                return in_array($colIndex, $this->neededCols, true);
            }
        };

        $reader->setReadFilter($filter);

        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = (int) $sheet->getHighestDataRow();

        // start from row 2; row 1 header
        for ($rowIndex = 2; $rowIndex <= $highestRow; $rowIndex++) {
            $counts['total_rows']++;

            $inventoryId = trim((string) $this->getCellByIndex($sheet, 9, $rowIndex));
            $qty = $this->getCellByIndex($sheet, 11, $rowIndex);
            $createdOnRaw = $this->getCellByIndex($sheet, 16, $rowIndex);

            if ($inventoryId === '' || $qty === null || $qty === '') {
                $counts['skipped_rows']++;

                continue;
            }

            $usedAt = $this->parseExcelDateTime($createdOnRaw);
            $usageDate = $usedAt ? $usedAt->toDateString() : null;

            $row = [
                '_source_row' => $rowIndex,
                'inventory_id' => $inventoryId,
                'description' => $this->getCellByIndex($sheet, 10, $rowIndex),
                'quantity' => is_numeric($qty) ? (float) $qty : (float) preg_replace('/[^0-9\.\-]/', '', (string) $qty),
                'warehouse' => $this->getCellByIndex($sheet, 8, $rowIndex),
                'location' => $this->getCellByIndex($sheet, 21, $rowIndex),
                'uom' => $this->getCellByIndex($sheet, 12, $rowIndex),
                'created_on' => $usedAt?->toDateTimeString(),
                'usage_date' => $usageDate,
            ];

            $counts['parsed_rows']++;
            $onRow($row);
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet);
    }

    private function deductFromInventory(\Illuminate\Database\Eloquent\Model $item, float $qty): bool
    {
        $qty = max(0.0, $qty);
        if ($qty <= 0) {
            return false;
        }

        $attrs = $item->getAttributes();

        // Prefer available_stock if present, otherwise quantity
        if (array_key_exists('available_stock', $attrs)) {
            $current = (int) ($item->available_stock ?? 0);
            $item->available_stock = max(0, $current - (int) ceil($qty));
        }

        if (array_key_exists('quantity', $attrs)) {
            $current = (int) ($item->quantity ?? 0);
            $item->quantity = max(0, $current - (int) ceil($qty));
        }

        if (array_key_exists('stock_on_hand', $attrs)) {
            $current = (int) ($item->stock_on_hand ?? 0);
            $item->stock_on_hand = max(0, $current - (int) ceil($qty));
        }

        $item->save();

        return true;
    }

    /**
     * Read the "Data" sheet and map only needed columns.
     *
     * Columns mapping (1-indexed):
     * H=8 Warehouse, I=9 Inventory ID, J=10 Description, K=11 Quantity, L=12 UOM, P=16 Created On, U=21 Location
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, int>}
     */
    private function readExcelFile(string $filePath, bool $previewOnly = true): array
    {
        @set_time_limit(300);

        $neededCols = [8, 9, 10, 11, 12, 16, 21];
        $maxPreviewRows = 200;

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        if (method_exists($reader, 'setPreCalculateFormulas')) {
            $reader->setPreCalculateFormulas(false);
        }

        $sheetNames = $reader->listWorksheetNames($filePath);
        $dataSheetName = null;
        foreach ($sheetNames as $name) {
            if (mb_strtolower(trim($name)) === 'data') {
                $dataSheetName = $name;
                break;
            }
        }

        if (! $dataSheetName) {
            throw new \RuntimeException('Sheet "Data" not found.');
        }

        $reader->setLoadSheetsOnly([$dataSheetName]);

        $filter = new class($neededCols) implements IReadFilter
        {
            /**
             * @param  list<int>  $neededCols
             */
            public function __construct(private array $neededCols) {}

            public function readCell(string $columnAddress, int $row, ?string $worksheetName = null): bool
            {
                $colIndex = Coordinate::columnIndexFromString($columnAddress);

                return in_array($colIndex, $this->neededCols, true);
            }
        };

        $reader->setReadFilter($filter);

        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = (int) $sheet->getHighestDataRow();

        $rows = [];
        $counts = [
            'total_rows' => 0,
            'parsed_rows' => 0,
            'skipped_rows' => 0,
        ];

        // Row 1 is header by requirement; start from row 2
        for ($rowIndex = 2; $rowIndex <= $highestRow; $rowIndex++) {
            $counts['total_rows']++;

            $inventoryId = trim((string) $this->getCellByIndex($sheet, 9, $rowIndex));
            $qty = $this->getCellByIndex($sheet, 11, $rowIndex);
            $createdOnRaw = $this->getCellByIndex($sheet, 16, $rowIndex);

            if ($inventoryId === '' || $qty === null || $qty === '') {
                $counts['skipped_rows']++;

                continue;
            }

            $usedAt = $this->parseExcelDateTime($createdOnRaw);
            $usageDate = $usedAt ? $usedAt->toDateString() : null;

            $row = [
                'inventory_id' => $inventoryId,
                'description' => $this->getCellByIndex($sheet, 10, $rowIndex),
                'quantity' => is_numeric($qty) ? (float) $qty : (float) preg_replace('/[^0-9\.\-]/', '', (string) $qty),
                'warehouse' => $this->getCellByIndex($sheet, 8, $rowIndex),
                'location' => $this->getCellByIndex($sheet, 21, $rowIndex),
                'uom' => $this->getCellByIndex($sheet, 12, $rowIndex),
                'created_on' => $usedAt?->toDateTimeString(),
                'usage_date' => $usageDate,
            ];

            $counts['parsed_rows']++;

            if ($previewOnly) {
                if (count($rows) < $maxPreviewRows) {
                    $rows[] = $row;
                }
            } else {
                $rows[] = $row;
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet);

        return [$rows, $counts];
    }

    private function parseExcelDateTime(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                $dt = ExcelDate::excelToDateTimeObject((float) $value);

                return Carbon::instance($dt);
            }

            return Carbon::parse((string) $value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function getCellByIndex($sheet, int $columnIndex, int $rowIndex): mixed
    {
        $cellAddress = Coordinate::stringFromColumnIndex($columnIndex).$rowIndex;

        return $sheet->getCell($cellAddress)->getValue();
    }

    private function findInventoryItemById(string $inventoryId): ?\Illuminate\Database\Eloquent\Model
    {
        $models = [
            MechanicalInventory::class,
            OfficeSuppliesInventory::class,
            ElectricalInventory::class,
            ChemicalInventory::class,
            SafetyInventory::class,
            CleaningInventory::class,
            PowerPlantInventory::class,
            IndustrialSuppliesInventory::class,
            ProductionSuppliesInventory::class,
            SanitationInventory::class,
            ToolsInventory::class,
        ];

        foreach ($models as $modelClass) {
            $item = $modelClass::query()->find($inventoryId);

            if ($item) {
                return $item;
            }
        }

        return null;
    }

    private function assertStoreRoomRole(): void
    {
        $role = Auth::user()?->role ?? '';

        if (! in_array($role, ['Store Room Supervisor', 'Store Room Assistant'], true)) {
            abort(403);
        }
    }
}
