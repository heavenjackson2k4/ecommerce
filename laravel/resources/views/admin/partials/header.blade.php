<header class="bg-white border-b border-gray-200 px-4 py-2.5 sm:px-6 sm:py-4 flex justify-between items-center gap-2 sm:gap-4 shrink-0">
    <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
        <button
            type="button"
            x-ref="sidebarTrigger"
            @click="toggleSidebar($el)"
            aria-label="Mở menu điều hướng"
            aria-controls="admin-sidebar"
            :aria-expanded="(!isDesktop && sidebarOpen).toString()"
            class="inline-flex h-11 w-11 -ml-1.5 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 lg:hidden"
        >
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
        <h1 class="min-w-0 truncate text-base font-semibold text-gray-800 sm:text-xl">@yield('page-title', 'Dashboard')</h1>
    </div>
    <div class="flex shrink-0 flex-col items-end gap-0.5 sm:flex-row sm:items-center sm:gap-4">
        <span class="max-w-[7.5rem] truncate text-xs leading-4 text-gray-600 sm:max-w-[14rem] lg:max-w-xs sm:text-sm sm:leading-5" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</span>
        <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
            @csrf
            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg px-2 text-xs font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-800 whitespace-nowrap focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 sm:min-h-0 sm:px-0 sm:text-sm sm:font-normal sm:hover:bg-transparent">Đăng xuất</button>
        </form>
    </div>
</header>