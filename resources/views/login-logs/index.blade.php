<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Logs — Store Room</title>
    <link rel="icon" type="image/png" href="{{ asset('images/franklin-baker-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login-logs.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.0/css/dataTables.dataTables.min.css">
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
                    <h1 class="dash-top-bar-heading">Login Logs</h1>
                    <p class="dash-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
                </div>
                @include('partials.topbar-profile')
            </header>

            <div class="logs-table-wrap">
                <table class="logs-table" id="login-logs-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Login Time</th>
                            <th>Logout Time</th>
                            <th>Status</th>
                            <th>Failure Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>{{ $log->id }}</td>
                                <td>{{ $log->username }}</td>
                                <td class="logs-table-datetime" data-order="{{ $log->created_at?->timestamp ?? '' }}">{{ $log->created_at?->format('M j, Y g:i A') ?? '—' }}</td>
                                <td class="logs-table-datetime" data-order="{{ $log->logout_time?->timestamp ?? '' }}">{{ $log->logout_time?->format('M j, Y g:i A') ?? '—' }}</td>
                                <td>
                                    <span class="status-badge {{ strtolower($log->status) }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td>{{ $log->failure_reason ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 24px;">No login logs yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
                </main>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Navbar dropdown removed.

            // Store Room: update pending request badge without refresh
            if (@json($isStoreRoom ?? false)) {
            if (window.__invPendingRequestNotifierInstalled) {
                return;
            }

                var pollUrl = '{{ route('requests.pending-data') }}';
                var requestsUrl = '{{ route('requests.index') }}';
                var lastPendingCount = 0;

                function showNewRequestToast() {
                    var toast = document.getElementById('logs-new-request-toast');
                    if (!toast) {
                        toast = document.createElement('div');
                        toast.id = 'logs-new-request-toast';
                        toast.className = 'inv-alert success';
                        toast.style.cssText = 'position:fixed;top:90px;left:50%;transform:translateX(-50%);z-index:1100;min-width:280px;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
                        toast.innerHTML = '<i class="fas fa-info-circle"></i> New item request received!';
                        document.body.appendChild(toast);
                    }
                    toast.style.display = 'block';
                    toast.style.opacity = '1';
                    clearTimeout(window._logsToastTimeout);
                    window._logsToastTimeout = setTimeout(function() {
                        toast.style.transition = 'opacity 0.3s';
                        toast.style.opacity = '0';
                        setTimeout(function() { toast.style.display = 'none'; }, 300);
                    }, 4000);
                }

                function ensureTriggerBadgesWrap() {
                    return null;
                }

                function setPendingBadgeCount(count) {
                    return;
                }

                function poll() {
                    fetch(pollUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function (res) { return res.json(); })
                        .then(function (data) { 
                            var count = parseInt(data.count || 0, 10) || 0;
                            if (count > lastPendingCount) {
                                showNewRequestToast();
                            }
                            lastPendingCount = count;
                        })
                        .catch(function () {});
                }

                poll();
                setInterval(poll, 8000);
            }

            var table = document.getElementById('login-logs-table');
            if (table && typeof $ !== 'undefined' && $.fn.DataTable && !table.querySelector('tbody tr td[colspan]')) {
                $('#login-logs-table').DataTable({ order: [[2, 'desc']], pageLength: 25 });
            }
        });
    </script>
</body>
</html>
