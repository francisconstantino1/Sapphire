<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Adjustment History — Store Room</title>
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
                        <h1 class="dash-top-bar-heading">Adjustment History</h1>
                        <p class="dash-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
                    </div>
                    @include('partials.topbar-profile')
                </header>

                <div class="dash-grid">
                    <div class="dash-card dash-card-full">
                        <p style="margin-bottom: 16px; color: #6b7280;">Records of quantity increases and decreases from Add stock / Withdraw stock.</p>

                        <div class="table-responsive" style="display:block;">
                            <table class="inv-table" id="adjustment-history-table">
                                <thead>
                                    <tr>
                                        <th>Date &amp; Time</th>
                                        <th>Type</th>
                                        <th>Item Code</th>
                                        <th>Description</th>
                                        <th>Qty Change</th>
                                        <th>Action</th>
                                        <th>Before</th>
                                        <th>After</th>
                                        <th>Department Requested</th>
                                        <th>Check by</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($adjustmentRecords as $adj)
                                        @php
                                            $ch = (int) $adj->change_amount;
                                            $isAdd = $ch > 0;
                                            $label = $isAdd ? 'Add to Stock' : 'Withdraw';
                                            $styleClass = $isAdd ? 'in-stock' : 'out';
                                        @endphp
                                        <tr>
                                            <td>{{ $adj->adjusted_at?->format('M d, Y H:i') ?? 'N/A' }}</td>
                                            <td>{{ $adj->type_label ?? ucfirst(str_replace('_', ' ', $adj->inventory_type ?? '')) }}</td>
                                            <td>{{ $adj->item_id }}</td>
                                            <td>{{ $adj->item_name ?? '' }}</td>
                                            <td>{{ abs($ch) }}</td>
                                            <td><span class="inv-badge {{ $styleClass }}">{{ $label }}</span></td>
                                            <td>{{ $adj->quantity_before }}</td>
                                            <td>{{ $adj->quantity_after }}</td>
                                            <td>{{ $adj->department_requested ?? '—' }}</td>
                                            <td>{{ $adj->adjusted_by ?? 'N/A' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="10" style="text-align: center; padding: 24px;">No adjustment records yet.</td></tr>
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
        $(function () {
            var $t = $('#adjustment-history-table');
            if (
                !$t.length ||
                !$t.find('tbody tr').length ||
                $t.find('tbody tr td[colspan]').length
            ) {
                return;
            }

            $t.DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                order: [[0, 'desc']],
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
        });
    })();
</script>
</body>
</html>

