<nav x-data="{ open: false, cheatsheetOpen: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="font-bold text-lg text-gray-800">
                        Trading Tool
                    </a>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('trading-journals.index')" :active="request()->routeIs('trading-journals.*')">
                        Trading Journal
                    </x-nav-link>

                    {{-- DROPDOWN Trading Tool --}}
                    <div class="relative px-4 pt-5" x-data="{ tradingtoolOpen: false }" @mouseenter="tradingtoolOpen = true" @mouseleave="tradingtoolOpen = false">

                        <button @click="tradingtoolOpen = !tradingtoolOpen" class="inline-flex px-1 pt-1 items-center text-sm font-medium text-gray-700 hover:text-gray-900 focus:outline-none transition">
                            <span>Trading Tool</span>
                            <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <div x-show="tradingtoolOpen" x-cloak class="absolute left-0 mt-1 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-50" @click.away="cheatsheetOpen = false">
                            <div class="py-1">
                                <x-dropdown-link :href="route('trading-tool.stddev.index')" :active="request()->routeIs('trading-tool.stddev.*')">
                                    Stddev + Stochastic
                                </x-dropdown-link>
                            </div>
                            <div class="py-1">
                                <x-dropdown-link :href="route('trading-tool.algerian.index')" :active="request()->routeIs('trading-tool.algerian.*')">
                                    Algerian
                                </x-dropdown-link>
                            </div>
                            <div class="py-1">
                                <x-dropdown-link :href="route('trading-tool.volatility.index')" :active="request()->routeIs('trading-tool.volatility.*')">
                                    Volatility
                                </x-dropdown-link>
                            </div>
                            <div class="py-1">
                                <x-dropdown-link :href="route('trading-tool.expected-move.index')" :active="request()->routeIs('trading-tool.expected-move.*')">
                                    Expected Move
                                </x-dropdown-link>
                            </div>
                        </div>
                    </div>

                    {{-- DROPDOWN CHEATSHEET --}}
                    <div class="relative px-4 pt-5" x-data="{ cheatsheetOpen: false }" @mouseenter="cheatsheetOpen = true" @mouseleave="cheatsheetOpen = false">

                        <button @click="cheatsheetOpen = !cheatsheetOpen" class="inline-flex px-1 pt-1 items-center text-sm font-medium text-gray-700 hover:text-gray-900 focus:outline-none transition">
                            <span>Cheatsheet</span>
                            <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <div x-show="cheatsheetOpen" x-cloak class="absolute left-0 mt-1 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-50" @click.away="cheatsheetOpen = false">
                            <div class="py-1">
                                <x-dropdown-link :href="route('cheatsheet.rsi.index')" :active="request()->routeIs('cheatsheet.rsi.*')">
                                    RSI + Stochastic Cheatsheet
                                </x-dropdown-link>
                            </div>
                            <div class="py-1">
                                <x-dropdown-link :href="route('cheatsheet.algerian.index')" :active="request()->routeIs('cheatsheet.algerian.*')">
                                    Algerian
                                </x-dropdown-link>
                            </div>
                            <div class="py-1">
                                <x-dropdown-link :href="route('cheatsheet.volatility.index')" :active="request()->routeIs('cheatsheet.volatility.*')">
                                    Volatility
                                </x-dropdown-link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <div class="text-sm text-gray-600 mr-4">
                    {{ Auth::user()->name }}
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-gray-600 hover:text-gray-900">
                        Logout
                    </button>
                </form>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- MOBILE MENU --}}
    <div :class="{ 'block': open, 'hidden': !open }" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('trading-journals.index')" :active="request()->routeIs('trading-journals.*')">
                Trading Journal
            </x-responsive-nav-link>

            <div x-data="{ mobileTradingToolOpen: false }">
                <button @click="mobileTradingToolOpen = !mobileTradingToolOpen" class="flex w-full items-center justify-between px-4 py-2 text-base font-medium text-gray-700 hover:bg-gray-50">
                    <span>Trading Tool</span>
                    <svg :class="{ 'rotate-180': mobileTradingToolOpen }" class="h-4 w-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="mobileTradingToolOpen" x-cloak class="pl-4 space-y-1">
                    <div class="py-1">
                        <x-responsive-nav-link :href="route('trading-tool.stddev.index')" :active="request()->routeIs('trading-tool.stddev.*')">
                            Stddev + Stochastic
                        </x-responsive-nav-link>
                    </div>
                    <div class="py-1">
                        <x-responsive-nav-link :href="route('trading-tool.algerian.index')" :active="request()->routeIs('trading-tool.algerian.*')">
                            Algerian
                        </x-responsive-nav-link>
                    </div>
                    <div class="py-1">
                        <x-responsive-nav-link :href="route('trading-tool.volatility.index')" :active="request()->routeIs('trading-tool.volatility.*')">
                            Volatility
                        </x-responsive-nav-link>
                    </div>
                    <div class="py-1">
                        <x-responsive-nav-link :href="route('trading-tool.expected-move.index')" :active="request()->routeIs('trading-tool.expected-move.*')">
                            Expected Move
                        </x-responsive-nav-link>
                    </div>
                </div>
            </div>

            {{-- Mobile Dropdown Cheatsheet --}}
            <div x-data="{ mobileCheatsheetOpen: false }">
                <button @click="mobileCheatsheetOpen = !mobileCheatsheetOpen" class="flex w-full items-center justify-between px-4 py-2 text-base font-medium text-gray-700 hover:bg-gray-50">
                    <span>Cheatsheet</span>
                    <svg :class="{ 'rotate-180': mobileCheatsheetOpen }" class="h-4 w-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="mobileCheatsheetOpen" x-cloak class="pl-4 space-y-1">
                    <x-responsive-nav-link :href="route('cheatsheet.rsi.index')" :active="request()->routeIs('cheatsheet.rsi.*')">
                        RSI + Stochastic Cheatsheet
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('cheatsheet.algerian.index')" :active="request()->routeIs('cheatsheet.algerian.*')">
                        Algerian
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('cheatsheet.volatility.index')" :active="request()->routeIs('cheatsheet.volatility.*')">
                        Volatility
                    </x-responsive-nav-link>
                </div>
            </div>
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">
                    {{ Auth::user()->name }}
                </div>
                <div class="font-medium text-sm text-gray-500">
                    {{ Auth::user()->email }}
                </div>
            </div>
            <div class="mt-3 px-4 space-y-1">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                        Logout
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
