<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventory Movement — Store Room</title>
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
                <h1 class="dash-top-bar-heading">Inventory Movement</h1>
                <p class="dash-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
            </div>
            @include('partials.topbar-profile')
        </header>

        <div class="dash-grid">
            <div class="dash-card dash-card-full">
                <div class="inv-filters" data-table-id="item-movement-table">
                    <label class="inv-filter-label">Movement:</label>
                    <select class="inv-filter-select" id="filter-movement-type" aria-label="Filter by movement">
                        <option value="all">All</option>
                        <option value="fast_moving">Fast Moving</option>
                        <option value="normal_moving">Normal Moving</option>
                        <option value="slow_moving">Slow Moving</option>
                        <option value="non_moving">Non-Moving</option>
                    </select>

                    <label class="inv-filter-label" style="margin-left: 12px;">Sort by daily usage:</label>
                    <select class="inv-filter-select" id="sort-movement-usage" aria-label="Sort by daily usage">
                        <option value="desc" selected>Highest first</option>
                        <option value="asc">Lowest first</option>
                    </select>
                </div>

                <div class="table-responsive" style="display: {{ empty($movementRows) ? 'none' : 'block' }};">
                    <table class="inv-table" id="item-movement-table">
                        <thead>
                            <tr>
                                <th>Item Code</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Total Issued</th>
                                <th>Daily Usage</th>
                                <th>Movement</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movementRows as $row)
                                @php
                                    $movementBadgeStyle = $row['movement_badge_style'] ?? '';
                                    $movementLabel = $row['movement_label'] ?? '';
                                @endphp
                                <tr data-movement-type="{{ $row['movement_type'] ?? 'non_moving' }}">
                                    <td>{{ $row['item_code'] }}</td>
                                    <td>{{ $row['description'] }}</td>
                                    <td>{{ $row['category_label'] }}</td>
                                    <td>{{ (int) ($row['quantity'] ?? 0) }}</td>
                                    <td>{{ number_format((float) ($row['total_issued'] ?? 0), 2, '.', '') }}</td>
                                    <td data-order="{{ (float) ($row['avg_daily_usage'] ?? 0) }}">
                                        {{ number_format((float) ($row['avg_daily_usage'] ?? 0), 2) }}
                                    </td>
                                    <td>
                                        @if($movementLabel)
                                            <span class="inv-badge" style="{{ $movementBadgeStyle }}">{{ $movementLabel }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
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
        // Navbar dropdown removed.

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeInvUserDropdown();
            }
        });

        $(function () {
            var $table = $('#item-movement-table');
            if (!$table.length || !$table.find('tbody tr').length) {
                return;
            }

            var movementDir = ($('#sort-movement-usage').val() || 'desc') === 'asc' ? 'asc' : 'desc';

            var dt = $table.DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                order: [[5, movementDir]],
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
            });

            $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                if (settings.nTable !== $table[0]) {
                    return true;
                }

                var row = $(dt.row(dataIndex).node());
                var movementFilter = $('#filter-movement-type').val() || 'all';
                var movementType = row.attr('data-movement-type') || '';

                if (movementFilter === 'all') return true;
                return movementType === movementFilter;
            });

            function applyFilters() {
                dt.draw();
            }

            $('#filter-movement-type').on('change', applyFilters);

            $('#sort-movement-usage').on('change', function () {
                movementDir = ($(this).val() || 'desc') === 'asc' ? 'asc' : 'desc';
                dt.order([[5, movementDir]]).draw();
            });
        });
    })();
</script>
</body>
</html>

