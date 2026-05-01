<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recent Requests — Store Room</title>
    <link rel="icon" type="image/png" href="{{ asset('images/franklin-baker-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.7/css/dataTables.dataTables.min.css">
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
                        <h1 class="dash-top-bar-heading">Recent Requests</h1>
                        <p class="dash-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
                    </div>
                    @include('partials.topbar-profile')
                </header>

                <div class="dash-grid">
                    <div class="dash-card dash-card-full">
                        <div class="logs-table-wrap">
                            <table class="inv-table" id="recent-requests-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Date</th>
                                        <th>Department</th>
                                        <th>Requested By</th>
                                        <th>Type</th>
                                        <th>Item Code</th>
                                        <th>Item Name</th>
                                        <th>Qty</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentRequests as $req)
                                        @php
                                            $recentStatus = $req->status ?? 'Pending';
                                            $recentStatusLower = strtolower($recentStatus);
                                            $recentStatusClass = $recentStatusLower === 'approved'
                                                ? 'approved'
                                                : ($recentStatusLower === 'rejected' ? 'rejected' : 'pending');
                                        @endphp
                                        <tr>
                                            <td>{{ $req->id }}</td>
                                            <td>{{ $req->created_at?->format('M j, Y H:i') ?? '' }}</td>
                                            <td>{{ $req->requested_department ?? '—' }}</td>
                                            <td>{{ $req->requestedBy->name ?? '—' }}</td>
                                            <td>{{ $req->inventory_type }}</td>
                                            <td>{{ $req->item_id }}</td>
                                            <td>{{ $req->item_name }}</td>
                                            <td>{{ $req->requested_quantity }}</td>
                                            <td><span class="inv-status-badge {{ $recentStatusClass }}">{{ $recentStatus }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="9" style="text-align:center;padding:16px;">No recent requests.</td></tr>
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
            var $t = $('#recent-requests-table');
            if ($t.length && $t.find('tbody tr').length) {
                $t.DataTable({
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                    layout: {
                        topStart: 'pageLength',
                        topEnd: 'search',
                        bottomStart: 'info',
                        bottomEnd: 'paging'
                    },
                    order: [[1, 'desc']],
                    language: {
                        search: 'Search:',
                        lengthMenu: 'Show _MENU_ entries',
                        info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                        infoEmpty: 'Showing 0 to 0 of 0 entries',
                        infoFiltered: '(filtered from _MAX_ total)',
                        emptyTable: 'No data',
                        zeroRecords: 'No matching records found',
                        paginate: { first: 'First', last: 'Last', next: 'Next', previous: 'Previous' }
                    }
                });
            }
        });

        // Navbar dropdown removed.

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeInvUserDropdown();
            }
        });
    })();
</script>
</body>
</html>

