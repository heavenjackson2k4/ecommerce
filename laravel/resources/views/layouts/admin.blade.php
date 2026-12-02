<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans antialiased">
    <div
        x-data="adminShell()"
        @keydown.window="handleKeydown($event)"
        class="relative flex h-screen supports-[height:100dvh]:h-dvh w-full min-w-0 overflow-hidden"
    >
        <!-- Mobile Sidebar Backdrop -->
        <div
            x-cloak
            x-show="sidebarOpen && !isDesktop"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeSidebar()"
            aria-hidden="true"
            class="fixed inset-0 z-30 bg-black/40 lg:hidden"
        ></div>

        <!-- Sidebar -->
        @include('admin.partials.sidebar')

        <!-- Main Content -->
        <div x-ref="mainShell" class="flex-1 flex flex-col min-w-0 min-h-0 overflow-hidden">
            <!-- Header -->
            @include('admin.partials.header')

            <!-- Page Content -->
            <main class="flex-1 min-h-0 min-w-0 overflow-y-auto bg-gray-50 p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        window.adminShell = window.adminShell || function adminShell() {
            return {
                sidebarOpen: false,
                isDesktop: true,
                lastTrigger: null,
                _initialized: false,
                _mediaQuery: null,
                _onMediaChange: null,

                init() {
                    if (this._initialized) {
                        return;
                    }
                    this._initialized = true;

                    this._mediaQuery = window.matchMedia('(min-width: 1024px)');
                    this.isDesktop = this._mediaQuery.matches;
                    this.sidebarOpen = false;

                    this._onMediaChange = (event) => {
                        const nextDesktop = event.matches;
                        if (nextDesktop === this.isDesktop) {
                            return;
                        }
                        this.isDesktop = nextDesktop;
                        this.sidebarOpen = false;
                        this.syncAccessibility();

                        if (!this.isDesktop && this.$refs.sidebar && this.$refs.sidebar.contains(document.activeElement)) {
                            document.activeElement.blur();
                        }
                    };

                    if (typeof this._mediaQuery.addEventListener === 'function') {
                        this._mediaQuery.addEventListener('change', this._onMediaChange);
                    } else if (typeof this._mediaQuery.addListener === 'function') {
                        this._mediaQuery.addListener(this._onMediaChange);
                    }

                    this.syncAccessibility();
                },

                destroy() {
                    if (this._mediaQuery && this._onMediaChange) {
                        if (typeof this._mediaQuery.removeEventListener === 'function') {
                            this._mediaQuery.removeEventListener('change', this._onMediaChange);
                        } else if (typeof this._mediaQuery.removeListener === 'function') {
                            this._mediaQuery.removeListener(this._onMediaChange);
                        }
                    }
                    this._initialized = false;
                },

                syncAccessibility() {
                    const sidebar = this.$refs.sidebar;
                    const mainShell = this.$refs.mainShell;

                    if (sidebar) {
                        const hideSidebar = !this.isDesktop && !this.sidebarOpen;
                        sidebar.inert = hideSidebar;
                    }

                    if (mainShell) {
                        const hideMain = !this.isDesktop && this.sidebarOpen;
                        mainShell.inert = hideMain;
                    }
                },

                openSidebar(triggerEl) {
                    if (this.isDesktop) {
                        return;
                    }
                    this.lastTrigger = triggerEl || this.$refs.sidebarTrigger || document.activeElement;
                    this.sidebarOpen = true;
                    this.syncAccessibility();

                    this.$nextTick(() => {
                        const closeButton = this.$refs.sidebarClose;
                        if (closeButton && this.isFocusableVisible(closeButton)) {
                            closeButton.focus();
                            return;
                        }
                        const focusables = this.getSidebarFocusables();
                        if (focusables.length > 0) {
                            focusables[0].focus();
                        } else if (this.$refs.sidebar) {
                            this.$refs.sidebar.focus();
                        }
                    });
                },

                closeSidebar(restoreFocus = true) {
                    if (!this.sidebarOpen) {
                        this.syncAccessibility();
                        return;
                    }
                    this.sidebarOpen = false;
                    this.syncAccessibility();

                    if (restoreFocus && !this.isDesktop) {
                        this.$nextTick(() => {
                            const target = (this.lastTrigger && document.contains(this.lastTrigger))
                                ? this.lastTrigger
                                : this.$refs.sidebarTrigger;
                            if (target && typeof target.focus === 'function') {
                                target.focus();
                            }
                        });
                    }
                },

                toggleSidebar(triggerEl) {
                    if (this.sidebarOpen) {
                        this.closeSidebar(true);
                    } else {
                        this.openSidebar(triggerEl);
                    }
                },

                handleSidebarClick(event) {
                    if (!this.isDesktop && this.sidebarOpen && event.target.closest('a[href]')) {
                        this.closeSidebar(false);
                    }
                },

                isFocusableVisible(element) {
                    if (!element || element.hasAttribute('disabled')) {
                        return false;
                    }
                    const style = window.getComputedStyle(element);
                    if (style.display === 'none' || style.visibility === 'hidden') {
                        return false;
                    }
                    return element.getClientRects().length > 0;
                },

                getSidebarFocusables() {
                    const sidebar = this.$refs.sidebar;
                    if (!sidebar) {
                        return [];
                    }
                    const selector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
                    return Array.from(sidebar.querySelectorAll(selector)).filter((el) => this.isFocusableVisible(el));
                },

                handleKeydown(event) {
                    if (this.isDesktop || !this.sidebarOpen) {
                        return;
                    }

                    if (event.key === 'Escape') {
                        event.preventDefault();
                        this.closeSidebar(true);
                        return;
                    }

                    if (event.key === 'Tab') {
                        const focusables = this.getSidebarFocusables();
                        if (focusables.length === 0) {
                            event.preventDefault();
                            if (this.$refs.sidebar) {
                                this.$refs.sidebar.focus();
                            }
                            return;
                        }

                        const first = focusables[0];
                        const last = focusables[focusables.length - 1];
                        const active = document.activeElement;

                        if (event.shiftKey) {
                            if (active === first || !this.$refs.sidebar.contains(active)) {
                                event.preventDefault();
                                last.focus();
                            }
                        } else if (active === last || !this.$refs.sidebar.contains(active)) {
                            event.preventDefault();
                            first.focus();
                        }
                    }
                }
            };
        };
    </script>

    @stack('scripts')
</body>
</html>