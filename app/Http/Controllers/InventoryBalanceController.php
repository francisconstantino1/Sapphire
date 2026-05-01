<?php

namespace App\Http\Controllers;

use App\Models\ChemicalInventory;
use App\Models\CleaningInventory;
use App\Models\ElectricalInventory;
use App\Models\IndustrialSuppliesInventory;
use App\Models\InventoryImportLog;
use App\Models\MechanicalInventory;
use App\Models\OfficeSuppliesInventory;
use App\Models\PowerPlantInventory;
use App\Models\ProductionSuppliesInventory;
use App\Models\SafetyInventory;
use App\Models\SanitationInventory;
use App\Models\ToolsInventory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class InventoryBalanceController extends Controller
{
    public function index(Request $request): View
    {
        $this->assertStoreRoomRole();

        return view('inventory_balance.index');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $this->assertStoreRoomRole();

        // Large workbooks can take time to parse
        @set_time_limit(300);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,xlsm', 'max:20480'],
        ]);

        $uploadedFile = $validated['file'];
        $storedPath = $uploadedFile->store('inventory_balance_uploads');

        if (! $storedPath) {
            return redirect()
                ->route('inventory_balance.index')
                ->with('message', 'Failed to store uploaded file.')
                ->with('messageType', 'danger');
        }

        $absolutePath = Storage::path($storedPath);

        try {
            $rows = $this->readExcelFile($absolutePath);
        } catch (\Throwable $e) {
            $message = 'Failed to read Excel file. Please ensure it is a valid .xlsx or .xls file exported from your main system.';
            if (config('app.debug')) {
                $message .= ' Error: '.$e->getMessage();
            }

            return redirect()
                ->route('inventory_balance.index')
                ->with('message', $message)
                ->with('messageType', 'danger');
        }

        $totalRows = count($rows);

        return view('inventory_balance.preview', [
            'filePath' => $storedPath,
            'rows' => $rows,
            'totalRows' => $totalRows,
        ]);
    }

    public function process(Request $request): RedirectResponse
    {
        $this->assertStoreRoomRole();

        // Import may take time depending on file size
        @set_time_limit(300);

        $data = $request->validate([
            'file_path' => ['required', 'string'],
        ]);

        $storedPath = $data['file_path'];

        if (! Storage::exists($storedPath)) {
            return redirect()
                ->route('inventory_balance.index')
                ->with('message', 'Uploaded file no longer exists. Please upload again.')
                ->with('messageType', 'danger');
        }

        $absolutePath = Storage::path($storedPath);

        try {
            $rows = $this->readExcelFile($absolutePath);
        } catch (\Throwable $e) {
            $message = 'Failed to re-read Excel file. Please upload the file again and make sure it opens correctly in Excel.';
            if (config('app.debug')) {
                $message .= ' Error: '.$e->getMessage();
            }

            return redirect()
                ->route('inventory_balance.index')
                ->with('message', $message)
                ->with('messageType', 'danger');
        }

        $totalRows = count($rows);
        $updatedRows = 0;
        $skipped = [];

        foreach ($rows as $row) {
            $inventoryId = trim((string) ($row['inventory_id'] ?? ''));

            if ($inventoryId === '') {
                continue;
            }

            $item = $this->findInventoryItemById($inventoryId);

            if (! $item) {
                $skipped[] = [
                    'inventory_id' => $inventoryId,
                    'description' => $row['description'] ?? null,
                    'reason' => 'Not found in any inventory table',
                ];

                continue;
            }

            $oldStockOnHand = $item->stock_on_hand ?? null;
            $oldAvailableStock = $item->available_stock ?? null;
            $oldExpiredQty = $item->expired_qty ?? null;

            $warehouse = $row['warehouse'] ?? null;
            $location = $row['location'] ?? null;
            $description = $row['description'] ?? null;
            $unitCost = $row['unit_cost'] ?? null;
            $onHand = $row['on_hand'] ?? null;
            $expired = $row['expired'] ?? null;
            $available = $row['available'] ?? null;

            if ($warehouse !== null && $warehouse !== '') {
                $item->warehouse = $warehouse;
            }

            if ($location !== null && $location !== '') {
                $item->location = $location;
            }

            if ($description !== null && $description !== '') {
                $item->item_name = $description;
                $item->description = $description;
            }

            if ($unitCost !== null && $unitCost !== '') {
                $item->unit_cost = is_numeric($unitCost) ? (float) $unitCost : null;
            }

            if ($onHand !== null && $onHand !== '') {
                $item->stock_on_hand = (int) $onHand;
            }

            if ($expired !== null && $expired !== '') {
                $item->expired_qty = (int) $expired;
            }

            if ($available !== null && $available !== '') {
                $item->available_stock = (int) $available;
            }

            if ($available !== null && $available !== '') {
                $item->quantity = (int) $available;
            } elseif ($onHand !== null && $onHand !== '') {
                $item->quantity = (int) $onHand;
            }

            $item->last_imported_at = now();

            $item->save();

            InventoryImportLog::query()->create([
                'inventory_id' => $inventoryId,
                'inventory_table' => $item->getTable(),
                'old_stock_on_hand' => $oldStockOnHand,
                'new_stock_on_hand' => $item->stock_on_hand ?? null,
                'old_available_stock' => $oldAvailableStock,
                'new_available_stock' => $item->available_stock ?? null,
                'old_expired_qty' => $oldExpiredQty,
                'new_expired_qty' => $item->expired_qty ?? null,
                'remarks' => 'Imported from Excel file: '.$storedPath,
                'performed_by' => Auth::user()?->name ?? Auth::user()?->email ?? 'Unknown',
            ]);

            $updatedRows++;
        }

        Storage::delete($storedPath);

        $skippedCount = count($skipped);

        return redirect()
            ->route('inventory_balance.index')
            ->with('message', "Inventory balance import completed. Total rows: {$totalRows}, Updated: {$updatedRows}, Skipped: {$skippedCount}.")
            ->with('messageType', 'success')
            ->with('inventoryBalanceSummary', [
                'total_rows' => $totalRows,
                'updated_rows' => $updatedRows,
                'skipped_rows' => $skippedCount,
                'skipped_details' => $skipped,
            ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readExcelFile(string $filePath): array
    {
        @set_time_limit(300);

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        if (method_exists($reader, 'setPreCalculateFormulas')) {
            $reader->setPreCalculateFormulas(false);
        }

        // Load only the first sheet name without loading all cell data
        $sheetNames = $reader->listWorksheetNames($filePath);
        $firstSheet = $sheetNames[0] ?? null;
        if ($firstSheet) {
            $reader->setLoadSheetsOnly([$firstSheet]);
        }

        // Pass 1: read only first 50 rows and first 60 columns to find header/column mapping.
        $headerFilter = new class implements IReadFilter
        {
            public function readCell(string $columnAddress, int $row, ?string $worksheetName = null): bool
            {
                if ($row > 50) {
                    return false;
                }

                $colIndex = Coordinate::columnIndexFromString($columnAddress);

                return $colIndex <= 60;
            }
        };

        $reader->setReadFilter($headerFilter);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $headerRowIndex = null;
        /** @var array<string, int|null> $columnMap */
        $columnMap = [
            'inventory_id' => null,
            'warehouse' => null,
            'location' => null,
            'description' => null,
            'unit_cost' => null,
            'on_hand' => null,
            'expired' => null,
            'available' => null,
        ];

        for ($rowIndex = 1; $rowIndex <= 50; $rowIndex++) {
            $hasAnyValue = false;
            $inventoryIdCol = null;

            for ($col = 1; $col <= 60; $col++) {
                $value = $this->getCellByIndex($sheet, $col, $rowIndex);
                if ($value !== null && $value !== '') {
                    $hasAnyValue = true;
                }

                if (! is_string($value)) {
                    continue;
                }

                $v = mb_strtolower(trim($value));
                if ($v === '') {
                    continue;
                }

                if (str_contains($v, 'inventory') && str_contains($v, 'id')) {
                    $inventoryIdCol = $col;
                }

                if (str_contains($v, 'warehouse')) {
                    $columnMap['warehouse'] = $col;
                }

                if (str_contains($v, 'location')) {
                    $columnMap['location'] = $col;
                }

                if (str_contains($v, 'description')) {
                    $columnMap['description'] = $col;
                }

                if (str_contains($v, 'unit') && str_contains($v, 'cost')) {
                    $columnMap['unit_cost'] = $col;
                }

                if (str_contains($v, 'on hand') || str_contains($v, 'on-hand') || str_contains($v, 'on_hand')) {
                    $columnMap['on_hand'] = $col;
                }

                if (str_contains($v, 'expired')) {
                    $columnMap['expired'] = $col;
                }

                if (str_contains($v, 'available')) {
                    $columnMap['available'] = $col;
                }
            }

            if (! $hasAnyValue) {
                continue;
            }

            if ($inventoryIdCol !== null) {
                $columnMap['inventory_id'] = $inventoryIdCol;
                $headerRowIndex = $rowIndex;
                break;
            }
        }

        // Free memory from pass 1 workbook
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet);

        $inventoryIdCol = $columnMap['inventory_id'];
        if ($headerRowIndex === null || $inventoryIdCol === null) {
            throw new \RuntimeException('Header row not found. Expected a column containing "Inventory" and "ID".');
        }

        // Determine which columns we actually need to load
        $neededCols = array_values(array_filter($columnMap, static fn ($v) => is_int($v)));
        $neededCols = array_values(array_unique($neededCols));

        // Pass 2: read only needed columns for all rows after header.
        $dataFilter = new class($headerRowIndex, $neededCols) implements IReadFilter
        {
            /**
             * @param  list<int>  $neededCols
             */
            public function __construct(private int $headerRowIndex, private array $neededCols) {}

            public function readCell(string $columnAddress, int $row, ?string $worksheetName = null): bool
            {
                if ($row <= $this->headerRowIndex) {
                    return false;
                }

                $colIndex = Coordinate::columnIndexFromString($columnAddress);

                return in_array($colIndex, $this->neededCols, true);
            }
        };

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        if (method_exists($reader, 'setPreCalculateFormulas')) {
            $reader->setPreCalculateFormulas(false);
        }
        if ($firstSheet) {
            $reader->setLoadSheetsOnly([$firstSheet]);
        }
        $reader->setReadFilter($dataFilter);

        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = (int) $sheet->getHighestDataRow();
        $mapped = [];

        for ($rowIndex = $headerRowIndex + 1; $rowIndex <= $highestRow; $rowIndex++) {
            $inventoryId = trim((string) $this->getCellByIndex($sheet, $inventoryIdCol, $rowIndex));
            if ($inventoryId === '') {
                continue;
            }

            $mapped[] = [
                'inventory_id' => $inventoryId,
                'warehouse' => $this->getCellByIndex($sheet, $columnMap['warehouse'], $rowIndex),
                'location' => $this->getCellByIndex($sheet, $columnMap['location'], $rowIndex),
                'description' => $this->getCellByIndex($sheet, $columnMap['description'], $rowIndex),
                'unit_cost' => $this->getCellByIndex($sheet, $columnMap['unit_cost'], $rowIndex),
                'on_hand' => $this->getCellByIndex($sheet, $columnMap['on_hand'], $rowIndex),
                'expired' => $this->getCellByIndex($sheet, $columnMap['expired'], $rowIndex),
                'available' => $this->getCellByIndex($sheet, $columnMap['available'], $rowIndex),
            ];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet);

        return $mapped;
    }

    private function getCellValue(array $row, ?string $column): mixed
    {
        if ($column === null) {
            return null;
        }

        return $row[$column] ?? null;
    }

    private function getCellByIndex($sheet, ?int $columnIndex, int $rowIndex): mixed
    {
        if ($columnIndex === null) {
            return null;
        }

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
