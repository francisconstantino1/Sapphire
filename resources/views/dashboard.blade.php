<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — Store Room</title>
    <link rel="icon" type="image/png" href="{{ asset('images/franklin-baker-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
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
                    <h1 class="dash-top-bar-heading">Store Room Department</h1>
                    <p class="dash-top-bar-welcome">Welcome, {{ auth()->user()->name }}</p>
                </div>
                @include('partials.topbar-profile')
            </header>

            @php
                $role = auth()->user()->role ?? '';
                $isStoreRoom = in_array($role, ['Store Room Supervisor', 'Store Room Assistant'], true);
            @endphp

            <div class="dash-grid">
                @if($isStoreRoom && count($lowStockByCategory) > 0)
                <div class="dash-card dash-card-full dash-restock-card">
                    <div class="dash-restock-header">
                        <div class="dash-restock-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div>
                            <h3 class="dash-restock-title">Items needing restock</h3>
                            <p class="dash-restock-sub">Categories with stock at or below minimum. Restock soon to avoid running out.</p>
                        </div>
                    </div>
                    <div class="dash-restock-list">
                        @foreach($lowStockByCategory as $group)
                            <div class="dash-restock-item">
                                <div class="dash-restock-item-main">
                                    <span class="dash-restock-category">{{ $group['label'] }}</span>
                                    <span class="dash-restock-count">{{ $group['count'] }} {{ $group['count'] === 1 ? 'item' : 'items' }} low</span>
                                    <a href="{{ route('inventory.index') }}#{{ $group['fragment'] }}" class="dash-restock-link">View in Inventory <i class="fas fa-arrow-right"></i></a>
                                </div>
                                <ul class="dash-restock-item-names dash-item-list">
                                    @foreach($group['items'] as $item)
                                        <li class="dash-item-row">
                                            <span class="dash-item-name">{{ $item['name'] }}</span>
                                            <span class="dash-item-stock-meta">
                                                <span class="dash-item-stock-left">
                                                    <span class="dash-item-meta-label">Stock left</span>
                                                    <span class="dash-item-meta-value dash-stock-current">{{ $item['quantity'] }}</span>
                                                </span>
                                                <span class="dash-item-min-stock">
                                                    <span class="dash-item-meta-label">Min stock</span>
                                                    <span class="dash-item-meta-value">{{ $item['min_stock'] ?? '—' }}</span>
                                                </span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif($isStoreRoom)
                <div class="dash-card dash-card-full dash-restock-card dash-restock-ok">
                    <div class="dash-restock-header">
                        <div class="dash-restock-icon dash-restock-ok-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <h3 class="dash-restock-title">Stock levels OK</h3>
                            <p class="dash-restock-sub">No categories are currently below minimum stock. Check inventory to adjust min levels or add items.</p>
                        </div>
                    </div>
                    <a href="{{ route('inventory.index') }}" class="dash-card-link" style="margin-top: 12px; display: inline-flex;">
                        <i class="fas fa-boxes"></i> Open Inventory
                    </a>
                </div>
            @endif

            @if(!$isStoreRoom)
                @if(isset($pendingRequests) && $pendingRequests->count() > 0)
                <div class="dash-card dash-card-full dash-restock-card">
                    <div class="dash-restock-header">
                        <div class="dash-restock-icon dash-restock-warning-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div>
                            <h3 class="dash-restock-title">Your pending item requests</h3>
                            <p class="dash-restock-sub">These requests are waiting for Store Room approval.</p>
                        </div>
                    </div>
                    <div class="dash-restock-list">
                        <ul class="dash-restock-item-names">
                            @foreach($pendingRequests as $req)
                                <li>
                                    <strong>{{ $req->item_name }}</strong>
                                    ({{ $req->item_id }}) —
                                    {{ $req->requested_quantity }} pcs,
                                    requested on {{ $req->created_at?->format('M d, Y H:i') ?? 'N/A' }}
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('requests.index') }}" class="dash-card-link" style="margin-top: 12px; display: inline-flex;">
                            <i class="fas fa-eye"></i> Pending Items
                        </a>
                    </div>
                </div>
                @else
                <div class="dash-card dash-card-full dash-restock-card dash-restock-ok">
                    <div class="dash-restock-header">
                        <div class="dash-restock-icon dash-restock-ok-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <h3 class="dash-restock-title">No pending item requests</h3>
                            <p class="dash-restock-sub">You do not have any pending requests. Go to Pending Items to see your history or create a new request from Inventory.</p>
                        </div>
                    </div>
                    <a href="{{ route('requests.index') }}" class="dash-card-link" style="margin-top: 12px; display: inline-flex;">
                        <i class="fas fa-clipboard-list"></i> Pending Items
                    </a>
                </div>
                @endif
            @endif

            @if($isStoreRoom && isset($expiringSoonByCategory) && count($expiringSoonByCategory) > 0)
                <div class="dash-card dash-card-full dash-restock-card dash-expiry-card">
                    <div class="dash-restock-header">
                        <div class="dash-restock-icon dash-restock-warning-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h3 class="dash-restock-title">Items nearing expiration</h3>
                            <p class="dash-restock-sub">Items whose expiration date is within the next 30 days. Use or replace these soon.</p>
                        </div>
                    </div>
                    <div class="dash-restock-list">
                        @foreach($expiringSoonByCategory as $group)
                            <div class="dash-restock-item">
                                <div class="dash-restock-item-main">
                                    <span class="dash-restock-category">{{ $group['label'] }}</span>
                                    <span class="dash-restock-count">{{ $group['count'] }} {{ $group['count'] === 1 ? 'item' : 'items' }} expiring soon</span>
                                    <a href="{{ route('inventory.index') }}#{{ $group['fragment'] }}" class="dash-restock-link">View in Inventory <i class="fas fa-arrow-right"></i></a>
                                </div>
                                <ul class="dash-restock-item-names dash-item-list dash-expiry-list">
                                    @foreach($group['items'] as $item)
                                        <li class="dash-item-row dash-expiry-row">
                                            <span class="dash-item-name">{{ $item['name'] }} <span class="dash-item-id">({{ $item['id'] }})</span></span>
                                            <span class="dash-item-expiry">
                                                <span class="dash-item-meta-label">Expires</span>
                                                <span class="dash-item-meta-value">{{ $item['expiration_date'] }}</span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif($isStoreRoom)
                <div class="dash-card dash-card-full dash-restock-card dash-restock-ok dash-expiry-ok">
                    <div class="dash-restock-header">
                        <div class="dash-restock-icon dash-restock-ok-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <h3 class="dash-restock-title">No items nearing expiration</h3>
                            <p class="dash-restock-sub">There are currently no items expiring within the next 30 days.</p>
                        </div>
                    </div>
                    <a href="{{ route('inventory.index') }}" class="dash-card-link" style="margin-top: 12px; display: inline-flex;">
                        <i class="fas fa-calendar-alt"></i> Review expiration dates
                    </a>
                </div>
            @endif
            </div>
                </main>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-dismiss-target]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetSelector = this.getAttribute('data-dismiss-target');
                    var el = targetSelector ? document.querySelector(targetSelector) : null;
                    if (el) el.style.display = 'none';
                });
            });

            // Store Room: update pending request badge without refresh
            if (@json($isStoreRoom ?? false)) {
                if (window.__invPendingRequestNotifierInstalled) {
                    return;
                }

                var pollUrl = '{{ route('requests.pending-data') }}';
                var requestsUrl = '{{ route('requests.index') }}';
                var lastPendingCount = 0;

                function showNewRequestToast() {
                    var toast = document.getElementById('dash-new-request-toast');
                    if (!toast) {
                        toast = document.createElement('div');
                        toast.id = 'dash-new-request-toast';
                        toast.className = 'inv-alert success';
                        toast.style.cssText = 'position:fixed;top:90px;left:50%;transform:translateX(-50%);z-index:1100;min-width:280px;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
                        toast.innerHTML = '<i class="fas fa-info-circle"></i> New item request received!';
                        document.body.appendChild(toast);
                    }
                    toast.style.display = 'block';
                    toast.style.opacity = '1';
                    clearTimeout(window._dashToastTimeout);
                    window._dashToastTimeout = setTimeout(function() {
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
        });
    </script>
</body>
</html>
