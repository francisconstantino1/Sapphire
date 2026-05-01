@php
    $role = auth()->user()->role ?? '';
    $isStoreRoom = in_array($role, ['Store Room Supervisor', 'Store Room Assistant'], true);
    $isDepartmentSupervisor = in_array($role, ['Engineering Supervisor', 'Production Supervisor', 'HR Supervisor', 'Finance Supervisor', 'Taxation Supervisor'], true);

    $isInventoryOpen = request()->routeIs('inventory.*');
    $isImportsOpen = request()->routeIs('inventory_balance.*') || request()->routeIs('daily_usage.*');
    $isRecommendationsOpen = request()->routeIs('pr.recommendations') || request()->routeIs('inventory_movement.*');
    $isRequestsOpen = request()->routeIs('requests.*');
    $isAdminOpen = request()->routeIs('settings.index') || request()->routeIs('settings.users.*') || request()->routeIs('login-logs.*');

    $inventoryActive = $isInventoryOpen;
    $importsActive = $isImportsOpen;
    $recommendationsActive = $isRecommendationsOpen;
    $requestsActive = $isRequestsOpen;
    $adminActive = $isAdminOpen;
@endphp

<button type="button" class="inv-sidebar-toggle" id="inv-sidebar-toggle" aria-controls="inv-sidebar" aria-expanded="false">
    <i class="fas fa-bars" aria-hidden="true"></i>
    <span>Menu</span>
    @if($isStoreRoom)
        <span class="inv-menu-toggle-badge" id="inv-sidebar-pending-badge-toggle" aria-label="Pending requests count" style="display:none;">0</span>
    @else
        <span class="inv-menu-toggle-badge" id="inv-sidebar-decision-badge-toggle" aria-label="Request updates count" style="display:none;">0</span>
    @endif
</button>
<div class="inv-sidebar-overlay" id="inv-sidebar-overlay" aria-hidden="true"></div>

<aside class="inv-sidebar" id="inv-sidebar" aria-label="Sidebar navigation">
    <div>
        <div class="inv-sidebar-header">
            <img
                src="{{ asset('images/franklin-baker-logo.png') }}"
                alt="Franklin Baker"
                class="inv-sidebar-logo"
            >
        </div>

        <ul class="inv-sidebar-menu">
            <li>
                <a href="{{ route('dashboard') }}" class="inv-sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span><i class="fas fa-home"></i> Dashboard</span>
                </a>
            </li>

            <li>
                <button
                    type="button"
                    class="inv-dropdown-btn {{ $inventoryActive ? 'active open' : '' }}"
                    aria-expanded="{{ $inventoryActive ? 'true' : 'false' }}"
                    aria-controls="inv-sidebar-inventory"
                    data-collapse-toggle="inv-sidebar-inventory"
                >
                    <span><i class="fas fa-boxes"></i> Inventory</span>
                    <i class="fas fa-chevron-down inv-arrow" aria-hidden="true"></i>
                </button>
                <div id="inv-sidebar-inventory" class="inv-dropdown-menu {{ $inventoryActive ? 'show' : '' }} {{ $inventoryActive ? '' : 'hidden' }}">
                    <a href="{{ route('inventory.index') }}" class="{{ request()->routeIs('inventory.index') ? 'active' : '' }}">All Items</a>
                    @if($isStoreRoom)
                        <a href="{{ route('inventory.adjustment-history') }}" class="{{ request()->routeIs('inventory.adjustment-history') ? 'active' : '' }}">Adjustment History</a>
                    @endif
                </div>
            </li>

            @if($isStoreRoom)
                <li>
                    <button
                        type="button"
                        class="inv-dropdown-btn {{ $importsActive ? 'active open' : '' }}"
                        aria-expanded="{{ $importsActive ? 'true' : 'false' }}"
                        aria-controls="inv-sidebar-imports"
                        data-collapse-toggle="inv-sidebar-imports"
                    >
                        <span><i class="fas fa-file-import"></i> Imports</span>
                        <i class="fas fa-chevron-down inv-arrow" aria-hidden="true"></i>
                    </button>
                    <div id="inv-sidebar-imports" class="inv-dropdown-menu {{ $importsActive ? 'show' : '' }} {{ $importsActive ? '' : 'hidden' }}">
                        <a href="{{ route('inventory_balance.index') }}" class="{{ request()->routeIs('inventory_balance.*') ? 'active' : '' }}">Inventory Balance</a>
                        <a href="{{ route('daily_usage.index') }}" class="{{ request()->routeIs('daily_usage.*') ? 'active' : '' }}">Daily Usage Import</a>
                    </div>
                </li>

                <li>
                    <button
                        type="button"
                        class="inv-dropdown-btn {{ $recommendationsActive ? 'active open' : '' }}"
                        aria-expanded="{{ $recommendationsActive ? 'true' : 'false' }}"
                        aria-controls="inv-sidebar-recommendations"
                        data-collapse-toggle="inv-sidebar-recommendations"
                    >
                        <span><i class="fas fa-chart-line"></i> Recommendations</span>
                        <i class="fas fa-chevron-down inv-arrow" aria-hidden="true"></i>
                    </button>
                    <div id="inv-sidebar-recommendations" class="inv-dropdown-menu {{ $recommendationsActive ? 'show' : '' }} {{ $recommendationsActive ? '' : 'hidden' }}">
                        <a href="{{ route('pr.recommendations') }}" class="{{ request()->routeIs('pr.recommendations') ? 'active' : '' }}">PR Recommendations</a>
                        <a href="{{ route('inventory_movement.index') }}" class="{{ request()->routeIs('inventory_movement.*') ? 'active' : '' }}">Movement Monitor</a>
                    </div>
                </li>
            @endif

            <li>
                <button
                    type="button"
                    class="inv-dropdown-btn {{ $requestsActive ? 'active open' : '' }}"
                    aria-expanded="{{ $requestsActive ? 'true' : 'false' }}"
                    aria-controls="inv-sidebar-requests"
                    data-collapse-toggle="inv-sidebar-requests"
                >
                    <span>
                        <i class="fas fa-clipboard-list"></i> Requests
                    </span>
                    <span class="inv-sidebar-right">
                        @if($isStoreRoom)
                            <span class="inv-sidebar-count-badge inv-sidebar-count-badge--tight" id="inv-sidebar-pending-badge-arrow" aria-label="Pending requests count" style="display:none;">0</span>
                        @else
                            <span class="inv-sidebar-count-badge inv-sidebar-count-badge--tight" id="inv-sidebar-decision-badge-arrow" aria-label="Request updates count" style="display:none;">0</span>
                        @endif
                        <i class="fas fa-chevron-down inv-arrow" aria-hidden="true"></i>
                    </span>
                </button>
                <div id="inv-sidebar-requests" class="inv-dropdown-menu {{ $requestsActive ? 'show' : '' }} {{ $requestsActive ? '' : 'hidden' }}">
                    <a href="{{ route('requests.index') }}" class="{{ request()->routeIs('requests.index') ? 'active' : '' }}">
                        {{ $isStoreRoom ? 'Pending Requests' : 'Pending Items' }}
                        @if($isStoreRoom)
                            <span class="inv-sidebar-count-badge inv-sidebar-count-badge--submenu" id="inv-sidebar-pending-badge-submenu" aria-label="Pending requests count" style="display:none;">0</span>
                        @else
                            <span class="inv-sidebar-count-badge inv-sidebar-count-badge--submenu" id="inv-sidebar-decision-badge-submenu" aria-label="Request updates count" style="display:none;">0</span>
                        @endif
                    </a>
                    @if($isStoreRoom)
                        <a href="{{ route('requests.recent') }}" class="{{ request()->routeIs('requests.recent') ? 'active' : '' }}">Recent Requests</a>
                    @endif
                </div>
            </li>

            <li>
                <button
                    type="button"
                    class="inv-dropdown-btn {{ $adminActive ? 'active open' : '' }}"
                    aria-expanded="{{ $adminActive ? 'true' : 'false' }}"
                    aria-controls="inv-sidebar-admin"
                    data-collapse-toggle="inv-sidebar-admin"
                >
                    <span><i class="fas fa-cog"></i> Administration</span>
                    <i class="fas fa-chevron-down inv-arrow" aria-hidden="true"></i>
                </button>
                <div id="inv-sidebar-admin" class="inv-dropdown-menu {{ $adminActive ? 'show' : '' }} {{ $adminActive ? '' : 'hidden' }}">
                    @if($role === 'Store Room Supervisor')
                        <a href="{{ route('settings.users.index') }}" class="{{ request()->routeIs('settings.users.*') ? 'active' : '' }}">User Management</a>
                    @endif
                    <a href="{{ route('settings.index') }}" class="{{ request()->routeIs('settings.index') ? 'active' : '' }}">Settings</a>
                    @if($role === 'Store Room Supervisor')
                        <a href="{{ route('login-logs.index') }}" class="{{ request()->routeIs('login-logs.*') ? 'active' : '' }}">Login Logs</a>
                    @endif
                </div>
            </li>
        </ul>
    </div>

    <div class="inv-sidebar-footer">
        <div class="inv-sidebar-profile">
            <div class="inv-sidebar-profile-avatar">
                @if(auth()->user()->profile_picture)
                    <img src="{{ asset('storage/' . auth()->user()->profile_picture) }}" alt="{{ auth()->user()->name }}">
                @else
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                @endif
            </div>
            <div class="inv-sidebar-profile-info">
                <div class="inv-sidebar-profile-name">{{ auth()->user()->name }}</div>
                <div class="inv-sidebar-profile-role">{{ auth()->user()->role ?? 'User' }}</div>
            </div>
        </div>

        <form action="{{ route('logout') }}" method="post" style="margin:4px 0 0;">
            @csrf
            <button type="submit" class="inv-sidebar-logout-btn">
                <span><i class="fas fa-right-from-bracket"></i> Sign out</span>
            </button>
        </form>
    </div>
</aside>

<script>
    (function () {
        if (window.__invPendingRequestNotifierInstalled) {
            return;
        }
        window.__invPendingRequestNotifierInstalled = true;

        function closeSidebar() {
            document.body.classList.remove('inv-sidebar-open');
            var toggle = document.getElementById('inv-sidebar-toggle');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        }

        function openSidebar() {
            document.body.classList.add('inv-sidebar-open');
            var toggle = document.getElementById('inv-sidebar-toggle');
            if (toggle) toggle.setAttribute('aria-expanded', 'true');
        }

        function initInvSidebarDropdowns() {
            function syncInitialState() {
                document.querySelectorAll('[data-collapse-toggle]').forEach(function (btn) {
                    var targetId = btn.getAttribute('data-collapse-toggle');
                    if (!targetId) {
                        return;
                    }
                    var menu = document.getElementById(targetId);
                    if (!menu) {
                        return;
                    }

                    var shouldBeOpen = btn.classList.contains('open') || menu.classList.contains('show');
                    btn.classList.toggle('open', shouldBeOpen);
                    btn.setAttribute('aria-expanded', shouldBeOpen ? 'true' : 'false');
                    menu.classList.toggle('show', shouldBeOpen);
                    menu.classList.toggle('hidden', !shouldBeOpen);
                });
            }

            function onDocumentClick(e) {
                var btn = e.target.closest('[data-collapse-toggle]');
                if (!btn) {
                    return;
                }

                e.preventDefault();

                var targetId = btn.getAttribute('data-collapse-toggle');
                if (!targetId) {
                    return;
                }
                var menu = document.getElementById(targetId);
                if (!menu) {
                    return;
                }

                var open = !btn.classList.contains('open');
                btn.classList.toggle('open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                menu.classList.toggle('show', open);
                menu.classList.toggle('hidden', !open);
            }

            syncInitialState();
            document.removeEventListener('click', onDocumentClick);
            document.addEventListener('click', onDocumentClick);
        }

        function initInvSidebarDrawer() {
            var toggle = document.getElementById('inv-sidebar-toggle');
            var overlay = document.getElementById('inv-sidebar-overlay');
            if (toggle) {
                toggle.addEventListener('click', function () {
                    var isOpen = document.body.classList.contains('inv-sidebar-open');
                    if (isOpen) {
                        closeSidebar();
                    } else {
                        openSidebar();
                    }
                });
            }
            if (overlay) {
                overlay.addEventListener('click', closeSidebar);
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeSidebar();
                }
            });

            function onResize() {
                var isDesktop = window.innerWidth > 1024;
                if (isDesktop) {
                    closeSidebar();
                }
            }
            window.addEventListener('resize', onResize);
        }

        function initPendingRequestNotifier() {
            if (!@json($isStoreRoom)) {
                return;
            }

            var pollUrl = @json(route('requests.pending-data'));
            var storageKey = 'inv_pending_requests_count';
            var lastPendingCount = parseInt(localStorage.getItem(storageKey) || '0', 10) || 0;
            var badgeToggle = document.getElementById('inv-sidebar-pending-badge-toggle');
            var badgeArrow = document.getElementById('inv-sidebar-pending-badge-arrow');
            var badgeSubmenu = document.getElementById('inv-sidebar-pending-badge-submenu');

            function showNewRequestToast() {
                var toast = document.getElementById('inv-new-request-toast');
                if (!toast) {
                    toast = document.createElement('div');
                    toast.id = 'inv-new-request-toast';
                    toast.className = 'inv-alert success';
                    toast.style.cssText = 'position:fixed;top:90px;left:50%;transform:translateX(-50%);z-index:1100;min-width:280px;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
                    toast.innerHTML = '<i class="fas fa-info-circle"></i> New item request received!';
                    document.body.appendChild(toast);
                }

                toast.style.display = 'block';
                toast.style.opacity = '1';
                clearTimeout(window._invToastTimeout);
                window._invToastTimeout = setTimeout(function () {
                    toast.style.transition = 'opacity 0.3s';
                    toast.style.opacity = '0';
                    setTimeout(function () {
                        toast.style.display = 'none';
                    }, 300);
                }, 4000);
            }

            function setBadgeCount(count) {
                if (!count || count <= 0) {
                    [badgeToggle, badgeArrow, badgeSubmenu].forEach(function (el) {
                        if (!el) {
                            return;
                        }
                        el.style.display = 'none';
                        el.textContent = '0';
                    });
                    return;
                }
                [badgeToggle, badgeArrow, badgeSubmenu].forEach(function (el) {
                    if (!el) {
                        return;
                    }
                    el.style.display = 'inline-flex';
                    el.textContent = String(count);
                });
            }

            function poll() {
                fetch(pollUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        var count = parseInt((data && data.count) || 0, 10) || 0;
                        if (count > lastPendingCount) {
                            showNewRequestToast();
                        }
                        lastPendingCount = count;
                        localStorage.setItem(storageKey, String(count));
                        setBadgeCount(count);
                    })
                    .catch(function () {});
            }

            setBadgeCount(lastPendingCount);
            poll();
            setInterval(poll, 8000);
        }

        function initDecisionUpdateNotifier() {
            if (@json($isStoreRoom)) {
                return;
            }

            var pollUrl = @json(route('requests.decision-data'));
            var storageKey = 'inv_request_decision_updates_count';
            var lastCount = parseInt(localStorage.getItem(storageKey) || '0', 10) || 0;
            var badgeToggle = document.getElementById('inv-sidebar-decision-badge-toggle');
            var badgeArrow = document.getElementById('inv-sidebar-decision-badge-arrow');
            var badgeSubmenu = document.getElementById('inv-sidebar-decision-badge-submenu');

            function setBadgeCount(count) {
                if (!count || count <= 0) {
                    [badgeToggle, badgeArrow, badgeSubmenu].forEach(function (el) {
                        if (!el) {
                            return;
                        }
                        el.style.display = 'none';
                        el.textContent = '0';
                    });
                    return;
                }

                [badgeToggle, badgeArrow, badgeSubmenu].forEach(function (el) {
                    if (!el) {
                        return;
                    }
                    el.style.display = 'inline-flex';
                    el.textContent = String(count);
                });
            }

            function poll() {
                fetch(pollUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        var count = parseInt((data && data.count) || 0, 10) || 0;
                        lastCount = count;
                        localStorage.setItem(storageKey, String(count));
                        setBadgeCount(count);
                    })
                    .catch(function () {});
            }

            setBadgeCount(lastCount);
            poll();
            setInterval(poll, 8000);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initInvSidebarDropdowns);
            document.addEventListener('DOMContentLoaded', initInvSidebarDrawer);
            document.addEventListener('DOMContentLoaded', initPendingRequestNotifier);
            document.addEventListener('DOMContentLoaded', initDecisionUpdateNotifier);
        } else {
            initInvSidebarDropdowns();
            initInvSidebarDrawer();
            initPendingRequestNotifier();
            initDecisionUpdateNotifier();
        }
    })();
</script>

