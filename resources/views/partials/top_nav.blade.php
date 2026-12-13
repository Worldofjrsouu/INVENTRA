<div class="inv-sidebar-backdrop" id="invSidebarBackdrop" onclick="closeInvSidebar()"></div>

<aside class="app-sidebar {{ auth()->check() && auth()->user()->role !== 'admin' ? 'staff-sidebar' : '' }}" id="invAppSidebar">
    <div class="app-brand">
        <a href="{{ auth()->check() && auth()->user()->role === 'procurement' ? route('procurement.dashboard') : (auth()->check() && auth()->user()->role === 'staff' ? route('staff.dashboard') : route('dashboard')) }}" style="text-decoration:none; display:inline-flex; align-items:center;">
            <x-inventra-logo size="sm" :showTagline="true" />
        </a>
        <button type="button" class="inv-sidebar-close-btn" onclick="closeInvSidebar()" aria-label="Close navigation">
            <i data-lucide="x" style="width: 16px; height: 16px;"></i>
        </button>
    </div>

    <div class="inv-sidebar-scroll">
        @if(auth()->check() && auth()->user()->role === 'admin')
            <div class="app-nav-label">Admin Menu</div>
            <nav class="app-nav" aria-label="Admin Navigation">
                <a href="{{ route('dashboard') }}" class="app-nav-link {{ request()->routeIs('dashboard') || request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" class="app-nav-icon"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('products.index') }}" class="app-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                    <i data-lucide="package" class="app-nav-icon"></i>
                    <span>Products</span>
                </a>
                <a href="{{ route('categories.index') }}" class="app-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <i data-lucide="tags" class="app-nav-icon"></i>
                    <span>Categories</span>
                </a>
                <a href="{{ route('suppliers.index') }}" class="app-nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                    <i data-lucide="truck" class="app-nav-icon"></i>
                    <span>Suppliers</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="app-nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                    <i data-lucide="boxes" class="app-nav-icon"></i>
                    <span>Inventory</span>
                </a>
                <a href="{{ route('admin.deliveries.index') }}" class="app-nav-link {{ request()->routeIs('admin.deliveries.*') ? 'active' : '' }}">
                    <i data-lucide="package-check" class="app-nav-icon"></i>
                    <span>Deliveries</span>
                </a>
                <a href="{{ route('admin.replenishment-requests.index') }}" class="app-nav-link {{ request()->routeIs('admin.replenishment-requests.*') ? 'active' : '' }}">
                    <i data-lucide="clipboard-check" class="app-nav-icon"></i>
                    <span>Replenishment</span>
                </a>
                <a href="{{ route('reports.index') }}" class="app-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i data-lucide="bar-chart-3" class="app-nav-icon"></i>
                    <span>Reports</span>
                </a>
                <a href="{{ route('admin.staff.index') }}" class="app-nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                    <i data-lucide="users" class="app-nav-icon"></i>
                    <span>User Accounts</span>
                </a>
                <a href="{{ route('settings.index') }}" class="app-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i data-lucide="settings" class="app-nav-icon"></i>
                    <span>Settings</span>
                </a>
            </nav>
        @elseif(auth()->check() && auth()->user()->role === 'procurement')
            <div class="app-nav-label">Procurement Menu</div>
            <nav class="app-nav" aria-label="Procurement Navigation">
                <a href="{{ route('procurement.dashboard') }}" class="app-nav-link {{ request()->routeIs('procurement.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" class="app-nav-icon"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('procurement.products.index') }}" class="app-nav-link {{ request()->routeIs('procurement.products.*') ? 'active' : '' }}">
                    <i data-lucide="package" class="app-nav-icon"></i>
                    <span>Products</span>
                </a>
                <a href="{{ route('procurement.suppliers.index') }}" class="app-nav-link {{ request()->routeIs('procurement.suppliers.*') ? 'active' : '' }}">
                    <i data-lucide="truck" class="app-nav-icon"></i>
                    <span>Suppliers</span>
                </a>
                <a href="{{ route('procurement.replenishment-requests.index') }}" class="app-nav-link {{ request()->routeIs('procurement.replenishment-requests.*') ? 'active' : '' }}">
                    <i data-lucide="clipboard-check" class="app-nav-icon"></i>
                    <span>Replenishment Requests</span>
                </a>
                <a href="{{ route('procurement.deliveries.index') }}" class="app-nav-link {{ request()->routeIs('procurement.deliveries.*') ? 'active' : '' }}">
                    <i data-lucide="package-check" class="app-nav-icon"></i>
                    <span>Deliveries</span>
                </a>
                <a href="{{ route('procurement.reports.index') }}" class="app-nav-link {{ request()->routeIs('procurement.reports.*') ? 'active' : '' }}">
                    <i data-lucide="bar-chart-3" class="app-nav-icon"></i>
                    <span>Reports</span>
                </a>
                <a href="{{ route('procurement.account.index') }}" class="app-nav-link {{ request()->routeIs('procurement.account.*') || request()->routeIs('procurement.settings.*') ? 'active' : '' }}">
                    <i data-lucide="settings" class="app-nav-icon"></i>
                    <span>Settings</span>
                </a>
            </nav>
        @else
            <div class="app-nav-label">Staff Workspace</div>
            <nav class="app-nav" aria-label="Staff Navigation">
                <a href="{{ route('staff.dashboard') }}" class="app-nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" class="app-nav-icon"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('staff.products.index') }}" class="app-nav-link {{ request()->routeIs('staff.products.*') ? 'active' : '' }}">
                    <i data-lucide="package" class="app-nav-icon"></i>
                    <span>Products</span>
                </a>
                <a href="{{ route('staff.inventory.index') }}" class="app-nav-link {{ request()->routeIs('staff.inventory.*') ? 'active' : '' }}">
                    <i data-lucide="boxes" class="app-nav-icon"></i>
                    <span>Inventory</span>
                </a>
                <a href="{{ route('staff.deliveries.index') }}" class="app-nav-link {{ request()->routeIs('staff.deliveries.*') ? 'active' : '' }}">
                    <i data-lucide="package-check" class="app-nav-icon"></i>
                    <span>Deliveries</span>
                </a>
                <a href="{{ route('staff.replenishment-requests.index') }}" class="app-nav-link {{ request()->routeIs('staff.replenishment-requests.*') ? 'active' : '' }}">
                    <i data-lucide="clipboard-list" class="app-nav-icon"></i>
                    <span>Replenishment</span>
                </a>
                <a href="{{ route('staff.suppliers.index') }}" class="app-nav-link {{ request()->routeIs('staff.suppliers.*') ? 'active' : '' }}">
                    <i data-lucide="truck" class="app-nav-icon"></i>
                    <span>Suppliers</span>
                </a>
                <a href="{{ route('staff.settings.index') }}" class="app-nav-link {{ request()->routeIs('staff.settings.*') || request()->routeIs('staff.account.*') ? 'active' : '' }}">
                    <i data-lucide="settings" class="app-nav-icon"></i>
                    <span>Settings</span>
                </a>
            </nav>
        @endif
    </div>

    @if(auth()->check())
        <div class="inv-sidebar-bottom">
            <form action="{{ route('logout') }}" method="POST" style="margin: 0; width: 100%;">
                @csrf
                <button type="submit" class="inv-sidebar-logout-btn">
                    <i data-lucide="log-out" style="width: 17px; height: 17px;"></i>
                    <span>Sign out</span>
                </button>
            </form>
        </div>
    @endif
</aside>

<div class="inv-topnav-utility-wrap">
    <header class="app-topbar">
        <div class="inv-topbar-left">
            <button type="button" class="inv-mobile-menu-btn" onclick="openInvSidebar()" aria-label="Open navigation">
                <i data-lucide="menu" style="width: 17px; height: 17px;"></i>
                <span class="inv-mobile-menu-label">Menu</span>
            </button>
            <span class="app-topbar-title">
                @if(auth()->check() && auth()->user()->role === 'admin')
                    Administrator Workspace
                @elseif(auth()->check() && auth()->user()->role === 'procurement')
                    Procurement Officer Workspace
                @else
                    Inventory Staff Workspace
                @endif
            </span>
        </div>

        <div class="app-user-info">
            <div class="notification-wrapper" style="position: relative;">
                <button type="button" class="notification-bell-btn" onclick="toggleNotificationDropdown()" id="notifBellBtn" title="View Notifications">
                    <i data-lucide="bell" style="width: 16px; height: 16px;"></i>
                    @if(isset($globalAlerts) && $globalAlerts['total'] > 0)
                        <span class="notification-counter-badge">{{ $globalAlerts['total'] }}</span>
                    @endif
                </button>

                <div class="notification-dropdown-menu" id="notifDropdownMenu">
                    <div class="notif-dropdown-header">
                        <div>
                            <h4 style="margin: 0; font-size: 13px; font-weight: 600; color: var(--inv-text);">Inventory Notifications</h4>
                            <span style="font-size: 11.5px; color: var(--inv-text-muted);">{{ isset($globalAlerts) ? $globalAlerts['total'] : 0 }} Active Alerts</span>
                        </div>
                        @if(auth()->check() && auth()->user()->role === 'admin')
                            <a href="{{ route('inventory.index') }}" style="font-size: 12px; color: #2563eb; font-weight: 600; text-decoration: none;">View All</a>
                        @elseif(auth()->check() && auth()->user()->role === 'procurement')
                            <a href="{{ route('procurement.reports.index') }}" style="font-size: 12px; color: #2563eb; font-weight: 600; text-decoration: none;">View All</a>
                        @else
                            <a href="{{ route('staff.inventory.index') }}" style="font-size: 12px; color: #2563eb; font-weight: 600; text-decoration: none;">View All</a>
                        @endif
                    </div>

                    <div class="notif-dropdown-body">
                        @if(isset($globalAlerts) && count($globalAlerts['items']) > 0)
                            @foreach($globalAlerts['items'] as $item)
                                <a href="{{ $item['link'] }}" class="notif-dropdown-item {{ $item['level'] }}">
                                    <div class="notif-item-icon">
                                        @if($item['level'] === 'danger')
                                            <i data-lucide="alert-circle" style="width: 16px; height: 16px;"></i>
                                        @else
                                            <i data-lucide="alert-triangle" style="width: 16px; height: 16px;"></i>
                                        @endif
                                    </div>
                                    <div style="flex: 1;">
                                        <div class="notif-item-title">{{ $item['title'] }}</div>
                                        <div class="notif-item-text">{{ $item['text'] }}</div>
                                    </div>
                                </a>
                            @endforeach
                        @else
                            <div style="padding: 20px 14px; text-align: center; color: var(--inv-text-muted); font-size: 13px;">
                                <i data-lucide="check-circle" style="width: 24px; height: 24px; color: #16a34a; margin: 0 auto 6px; display: block;"></i>
                                All supplements are at optimal stock levels.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <button type="button" class="theme-toggle-btn" onclick="toggleAppTheme()" id="topbarThemeBtn" title="Switch between White and Dark Mode">
                <i data-lucide="moon" id="topbarThemeIcon" style="width: 15px; height: 15px;"></i>
                <span id="topbarThemeText">Dark Mode</span>
            </button>

            @if(auth()->check())
                @php
                    $invUser = auth()->user();
                    $nameParts = preg_split('/\s+/', trim($invUser->name)) ?: [];
                    $invInitials = count($nameParts) >= 2
                        ? strtoupper(substr($nameParts[0], 0, 1) . substr(end($nameParts), 0, 1))
                        : strtoupper(substr($invUser->name, 0, 2));
                    $invAccountRoute = $invUser->role === 'procurement'
                        ? route('procurement.account.index')
                        : ($invUser->role === 'staff' ? route('staff.settings.index') : route('settings.index'));
                @endphp
                <div class="inv-profile-wrapper" id="invProfileWrapper">
                    <button
                        type="button"
                        class="inv-profile-trigger"
                        id="invProfileTrigger"
                        onclick="toggleProfileDropdown()"
                        aria-haspopup="true"
                        aria-expanded="false"
                        title="Open account menu"
                    >
                        <span class="inv-profile-avatar-sm">{{ $invInitials }}</span>
                        <span class="inv-profile-trigger-name">{{ $invUser->name }}</span>
                        <i data-lucide="chevron-down" class="inv-profile-chevron" style="width: 15px; height: 15px;"></i>
                    </button>

                    <div class="inv-profile-dropdown" id="invProfileDropdownMenu" role="menu">
                        <div class="inv-profile-card-head">
                            <div class="inv-profile-avatar-lg">{{ $invInitials }}</div>
                            <div class="inv-profile-meta">
                                <div class="inv-profile-fullname">{{ $invUser->name }}</div>
                                <div class="inv-profile-email" id="invProfileEmail" data-u="{{ base64_encode($invUser->email) }}"></div>
                                <span class="inv-profile-role-pill">{{ $invUser->roleLabel() }}</span>
                            </div>
                        </div>

                        <div class="inv-profile-menu-list">
                            <a href="{{ $invAccountRoute }}" class="inv-profile-menu-item" role="menuitem">
                                <i data-lucide="settings" style="width: 17px; height: 17px;"></i>
                                <span>Account &amp; settings</span>
                            </a>

                            <button type="button" class="inv-profile-menu-item" onclick="toggleAppTheme()" role="menuitem">
                                <i data-lucide="moon" id="profileThemeIcon" style="width: 17px; height: 17px;"></i>
                                <span id="profileThemeText">Switch to Dark Mode</span>
                            </button>

                            <div class="inv-profile-divider"></div>

                            <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                                @csrf
                                <button type="submit" class="inv-profile-menu-item is-danger" role="menuitem">
                                    <i data-lucide="log-out" style="width: 17px; height: 17px;"></i>
                                    <span>Sign out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </header>
</div>

<script>
    (function () {
        window.openInvSidebar = function () {
            var sidebar = document.getElementById('invAppSidebar');
            var backdrop = document.getElementById('invSidebarBackdrop');
            if (sidebar) sidebar.classList.add('is-open');
            if (backdrop) backdrop.classList.add('is-open');
        };

        window.closeInvSidebar = function () {
            var sidebar = document.getElementById('invAppSidebar');
            var backdrop = document.getElementById('invSidebarBackdrop');
            if (sidebar) sidebar.classList.remove('is-open');
            if (backdrop) backdrop.classList.remove('is-open');
        };

        window.toggleProfileDropdown = function () {
            var menu = document.getElementById('invProfileDropdownMenu');
            var trigger = document.getElementById('invProfileTrigger');
            var notifMenu = document.getElementById('notifDropdownMenu');
            if (notifMenu) notifMenu.classList.remove('show');
            if (!menu) return;
            var isOpen = menu.classList.toggle('show');
            if (trigger) {
                trigger.classList.toggle('is-open', isOpen);
                trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
        };

        if (typeof window.toggleNotificationDropdown !== 'function') {
            window.toggleNotificationDropdown = function () {
                var menu = document.getElementById('notifDropdownMenu');
                var profileMenu = document.getElementById('invProfileDropdownMenu');
                var profileTrigger = document.getElementById('invProfileTrigger');
                if (profileMenu) profileMenu.classList.remove('show');
                if (profileTrigger) {
                    profileTrigger.classList.remove('is-open');
                    profileTrigger.setAttribute('aria-expanded', 'false');
                }
                if (menu) {
                    menu.classList.toggle('show');
                }
            };
        }

        function syncTopNavThemeButton() {
            var isDark = document.documentElement.classList.contains('dark')
                || document.documentElement.getAttribute('data-theme') === 'dark'
                || (document.body && document.body.classList.contains('dark-mode'));
            var textEl = document.getElementById('topbarThemeText');
            var iconEl = document.getElementById('topbarThemeIcon');
            var profText = document.getElementById('profileThemeText');
            var profIcon = document.getElementById('profileThemeIcon');
            if (textEl) {
                textEl.textContent = isDark ? 'White Mode' : 'Dark Mode';
            }
            if (iconEl) {
                iconEl.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
            }
            if (profText) {
                profText.textContent = isDark ? 'Switch to White Mode' : 'Switch to Dark Mode';
            }
            if (profIcon) {
                profIcon.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
            }
            if (window.lucide) {
                window.lucide.createIcons();
            }
        }

        document.addEventListener('click', function (e) {
            var wrapper = document.querySelector('.notification-wrapper');
            var menu = document.getElementById('notifDropdownMenu');
            if (menu && wrapper && !wrapper.contains(e.target)) {
                menu.classList.remove('show');
            }

            var profileWrap = document.getElementById('invProfileWrapper');
            var profileMenu = document.getElementById('invProfileDropdownMenu');
            var profileTrigger = document.getElementById('invProfileTrigger');
            if (profileMenu && profileWrap && !profileWrap.contains(e.target)) {
                profileMenu.classList.remove('show');
                if (profileTrigger) {
                    profileTrigger.classList.remove('is-open');
                    profileTrigger.setAttribute('aria-expanded', 'false');
                }
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                var profileMenu = document.getElementById('invProfileDropdownMenu');
                var profileTrigger = document.getElementById('invProfileTrigger');
                var notifMenu = document.getElementById('notifDropdownMenu');
                if (profileMenu) profileMenu.classList.remove('show');
                if (notifMenu) notifMenu.classList.remove('show');
                if (profileTrigger) {
                    profileTrigger.classList.remove('is-open');
                    profileTrigger.setAttribute('aria-expanded', 'false');
                }
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            var emailEl = document.getElementById('invProfileEmail');
            if (emailEl && emailEl.dataset.u) {
                try { emailEl.textContent = atob(emailEl.dataset.u); } catch (e) {}
            }
            syncTopNavThemeButton();
            if (typeof MutationObserver !== 'undefined') {
                var observer = new MutationObserver(syncTopNavThemeButton);
                observer.observe(document.documentElement, {
                    attributes: true,
                    attributeFilter: ['class', 'data-theme']
                });
            }
        });
    })();
</script>
