<aside
    id="admin-sidebar"
    x-ref="sidebar"
    tabindex="-1"
    aria-label="Điều hướng quản trị"
    @click="handleSidebarClick($event)"
    :role="(!isDesktop && sidebarOpen) ? 'dialog' : null"
    :aria-modal="(!isDesktop && sidebarOpen) ? 'true' : null"
    :class="{
        'translate-x-0 visible pointer-events-auto shadow-xl lg:shadow-none': sidebarOpen && !isDesktop,
        '-translate-x-full invisible pointer-events-none': !sidebarOpen && !isDesktop
    }"
    class="fixed inset-y-0 left-0 z-40 flex w-64 max-w-[85vw] flex-col bg-white border-r border-gray-200 transition-[transform,visibility] duration-200 ease-out -translate-x-full invisible pointer-events-none lg:static lg:inset-auto lg:z-auto lg:max-w-none lg:flex-shrink-0 lg:translate-x-0 lg:visible lg:pointer-events-auto lg:transition-none"
>
    <div class="flex items-center justify-between gap-2 p-4 border-b border-gray-200 shrink-0">
        <a href="/" class="inline-flex min-h-11 items-center rounded text-xl font-bold text-gray-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:min-h-0">LOGO</a>
        <button
            type="button"
            x-ref="sidebarClose"
            @click="closeSidebar()"
            aria-label="Đóng menu điều hướng"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:hidden"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
    <nav aria-label="Menu quản trị" class="flex-1 min-h-0 overflow-y-auto p-4 space-y-2" x-data="{
        openProduct: {{ request()->routeIs('admin.nhap-*', 'admin.categories.*') ? 'true' : 'false' }},
        openInventory: {{ request()->routeIs('admin.inventory.*') ? 'true' : 'false' }}
    }">
        <!-- Dashboard -->
        <a href="{{ route('admin.dashboard') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:min-h-0 {{ request()->routeIs('admin.dashboard') ? 'bg-gray-100' : '' }}">
            <svg class="w-5 h-5 mr-3 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            <span>Trang chủ</span>
        </a>

        <!-- Nhập sản phẩm (có sub) -->
        <div>
            <button type="button" @click="openProduct = !openProduct" :aria-expanded="openProduct.toString()" class="flex min-h-11 items-center justify-between w-full px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:min-h-0">
                <div class="flex items-center">
                    <svg class="w-5 h-5 mr-3 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Nhập sản phẩm</span>
                </div>
                <svg class="w-4 h-4 shrink-0 text-gray-400 transition-transform" :class="openProduct ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openProduct" x-cloak class="ml-6 mt-1 space-y-1">
                <a href="{{ route('admin.categories.index') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:block lg:min-h-0 {{ request()->routeIs('admin.categories.*') ? 'bg-gray-100 font-semibold' : '' }}">
                    Danh mục sản phẩm
                </a>
                <a href="{{ route('admin.nhap-quan-ao') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:block lg:min-h-0 {{ request()->routeIs('admin.nhap-quan-ao') ? 'bg-gray-100' : '' }}">
                    Nhập quần áo
                </a>
                <a href="{{ route('admin.nhap-giay') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:block lg:min-h-0 {{ request()->routeIs('admin.nhap-giay') ? 'bg-gray-100' : '' }}">
                    Nhập giày
                </a>
            </div>
        </div>

        <div>
            <button type="button" @click="openInventory = !openInventory" :aria-expanded="openInventory.toString()" class="flex min-h-11 items-center justify-between w-full px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:min-h-0 {{ request()->routeIs('admin.inventory.*') ? 'bg-gray-100' : '' }}">
                <div class="flex items-center">
                    <svg class="w-5 h-5 mr-3 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14l-1 12H6L5 8Zm-1-4h16v4H4V4Zm6 8h4"/>
                    </svg>
                    <span>Xem tồn kho</span>
                </div>
                <svg class="w-4 h-4 shrink-0 text-gray-400 transition-transform" :class="openInventory ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
            <div x-show="openInventory" x-cloak class="ml-6 mt-1 space-y-1">
                <a href="{{ route('admin.inventory.clothes') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:block lg:min-h-0 {{ request()->routeIs('admin.inventory.clothes') ? 'bg-gray-100 font-semibold' : '' }}">
                    Xem quần áo
                </a>
                <a href="{{ route('admin.inventory.shoes') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:block lg:min-h-0 {{ request()->routeIs('admin.inventory.shoes') ? 'bg-gray-100 font-semibold' : '' }}">
                    Xem giày
                </a>
            </div>
        </div>

        <a href="{{ route('admin.orders.index') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:min-h-0 {{ request()->routeIs('admin.orders.*') ? 'bg-gray-100 font-semibold' : '' }}">
            <svg class="w-5 h-5 mr-3 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
            </svg>
            <span>Đơn hàng</span>
        </a>

        <a href="{{ route('admin.revenue.index') }}" class="flex min-h-11 items-center px-4 py-2 rounded-lg hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:min-h-0 {{ request()->routeIs('admin.revenue.*') ? 'bg-gray-100 font-semibold' : '' }}">
            <svg class="w-5 h-5 mr-3 shrink-0 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6m18 6h-4a2 2 0 0 0 0 4h4m-4-2h.01"/>
            </svg>
            <span>Doanh thu</span>
        </a>
    </nav>
</aside>
