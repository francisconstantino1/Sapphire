<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PR Recommendations — Store Room</title>
    <link rel="icon" type="image/png" href="{{ asset('images/franklin-baker-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.7/css/dataTables.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="inv-shell">
        @include('partials.sidebar')
        <div class="inv-shell-main">
            <div class="dash-container">
                <main class="dash-content-area">
            <header class="dash-top-bar">
                <img src="{{ asset('images/franklin-baker-logo.png') }}" alt="Franklin Baker" class="dash-top-bar-logo">
                <div class="dash-top-bar-title">
                    <h1 class="dash-top-bar-heading">PR Recommendations</h1>
                    <p class="dash-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
                </div>
                @include('partials.topbar-profile')
            </header>

            <div class="dash-grid">
                <div class="dash-card dash-card-full">
                    <div class="inv-filters" data-table-id="pr-recommendations-table">
                        <label class="inv-filter-label">Stock:</label>
                        <select class="inv-filter-select" id="filter-stock-pr-recommendations-table" aria-label="Filter by stock">
                            <option value="all">All</option>
                            <option value="need_pr">Need PR</option>
                            <option value="normal">Normal</option>
                            <option value="above_max">Above max</option>
                        </select>

                        <label class="inv-filter-label">Category:</label>
                        <select class="inv-filter-select" id="filter-category-pr-recommendations-table" aria-label="Filter by category">
                            <option value="">All categories</option>
                            @php
                                $categoryOptions = collect($rows ?? [])->pluck('category_label', 'category_type')->unique();
                            @endphp
                            @foreach($categoryOptions as $slug => $label)
                                <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="table-responsive" @if(empty($rows)) style="display:none;" @endif>
                        <table class="inv-table" id="pr-recommendations-table">
                            <thead>
                                <tr>
                                    <th>Item Code</th>
                                    <th>Description</th>
                                    <th>Category</th>
                                    <th>Quantity</th>
                                    <th>Avg Daily Usage</th>
                                    <th>Reorder Point</th>
                                    <th>Lead Time</th>
                                    <th>Min Stock</th>
                                    <th>Max Stock</th>
                                    <th>Remarks</th>
                                    <th>Suggested Qty to PR</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rows as $row)
                                    @php
                                        $qty = (int) ($row['quantity'] ?? 0);
                                        $minStock = $row['min_stock'] ?? null;
                                        $maxStock = $row['max_stock'] ?? null;
                                        $isLowStock = $minStock !== null && $qty <= (int) $minStock;
                                        $isOutOfStock = $qty <= 0;
                                        $isAboveMax = $maxStock !== null && $qty > (int) $maxStock;
                                    @endphp
                                    <tr
                                        data-low-stock="{{ $isLowStock ? '1' : '0' }}"
                                        data-out-of-stock="{{ $isOutOfStock ? '1' : '0' }}"
                                        data-above-max="{{ $isAboveMax ? '1' : '0' }}"
                                        data-category="{{ $row['category_type'] }}"
                                    >
                                        <td>{{ $row['item_code'] }}</td>
                                        <td>{{ $row['description'] }}</td>
                                        <td>{{ $row['category_label'] }}</td>
                                        <td>{{ $qty }}</td>
                                        <td>{{ isset($row['avg_daily_usage']) ? number_format((float) $row['avg_daily_usage'], 2) : '0.00' }}</td>
                                        <td>{{ isset($row['reorder_point']) ? number_format((float) $row['reorder_point'], 2) : '0.00' }}</td>
                                        <td>{{ $row['lead_time_days'] ?? '—' }}</td>
                                        <td>{{ $minStock ?? '—' }}</td>
                                        <td>{{ $maxStock ?? '—' }}</td>
                                        <td>
                                            @php
                                                $remark = $row['remarks'] ?? null;
                                                $remarkStyle = '';
                                                if ($remark === 'NEED PR') {
                                                    $remarkStyle = 'background:#dc2626;color:#fff;';
                                                } elseif ($remark === 'ABOVE MAX') {
                                                    $remarkStyle = 'background:var(--inv-primary);color:#fff;';
                                                } elseif ($remark === 'NORMAL') {
                                                    $remarkStyle = 'background:#16a34a;color:#fff;';
                                                }
                                            @endphp
                                            @if($remark)
                                                <span class="inv-badge" style="{{ $remarkStyle }}">{{ $remark }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $row['qty_to_pr'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" style="text-align:center;">No Purchase Request recommendations at the moment. Once items fall at or below their reorder point, they will appear here.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
                </main>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.7/js/dataTables.min.js"></script>
    <script>
        (function () {

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeInvUserDropdown();
                }
            });

            // DataTable + filters (mirrors inventory behavior, simplified)
            $(function () {
                var $table = $('#pr-recommendations-table');
                if ($table.length && $table.find('tbody tr').length) {
                    var dtOptions = {
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                        order: [],
                        language: {
                            search: 'Search:',
                            lengthMenu: 'Show _MENU_ entries',
                            info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                            infoEmpty: 'Showing 0 to 0 of 0 entries',
                            infoFiltered: '(filtered from _MAX_ total)',
                            emptyTable: 'No records found.',
                            zeroRecords: 'No matching records found',
                            paginate: { first: 'First', last: 'Last', next: 'Next', previous: 'Previous' }
                        }
                    };

                    var dt = $table.DataTable(dtOptions);

                    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                        if (settings.nTable !== $table[0]) {
                            return true;
                        }

                        var row = $(dt.row(dataIndex).node());
                        var stockFilter = $('#filter-stock-pr-recommendations-table').val() || 'all';
                        var categoryFilter = $('#filter-category-pr-recommendations-table').val() || '';

                        var lowStock = row.attr('data-low-stock');
                        var outOfStock = row.attr('data-out-of-stock');
                        var aboveMax = row.attr('data-above-max');
                        var category = row.attr('data-category') || '';

                        var needsPr = outOfStock === '1' || lowStock === '1';

                        if (stockFilter === 'need_pr' && !needsPr) return false;
                        if (stockFilter === 'normal' && (needsPr || aboveMax === '1')) return false;
                        if (stockFilter === 'above_max' && aboveMax !== '1') return false;
                        if (categoryFilter && category !== categoryFilter) return false;

                        return true;
                    });

                    function applyFilters() {
                        dt.draw();
                    }

                    $('#filter-stock-pr-recommendations-table').on('change', applyFilters);
                    $('#filter-category-pr-recommendations-table').on('change', applyFilters);

                    $('.table-responsive').css('display', 'block');
                }

                
            });
        })();
    </script>
</body>
</html>

