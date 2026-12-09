{{--
    En-tête de toutes les pages connectées. La barre complète ne s'affiche que s'il y a la place :
    à partir de 1280 px pour les administrateurs (quatre rubriques), de 640 px pour les autres.
    En dessous, un bouton « menu » ouvre la navigation en liste. Le menu se referme avec Échap.
--}}
@php
    $isAdmin = Auth::user()->can('access-admin');
    // Classes écrites en entier pour que Tailwind les détecte à la compilation.
    $desktopOnly = $isAdmin ? 'hidden xl:flex' : 'hidden sm:flex';
    $mobileOnly = $isAdmin ? 'xl:hidden' : 'sm:hidden';
@endphp
<nav x-data="{ open: false }" x-on:keydown.escape.window="open = false" class="bg-white border-b border-gray-100 print:hidden">
    {{-- Menu de navigation principal --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between gap-4 h-16">
            <div class="flex min-w-0">
                {{-- Logo --}}
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <x-application-logo class="block h-12 w-12" />
                        <span @class(['max-w-56 text-sm font-semibold leading-tight text-gray-800', 'hidden sm:block' => ! $isAdmin, 'hidden md:block xl:hidden' => $isAdmin])>{{ __(config('app.name')) }}</span>
                    </a>
                </div>

                {{-- Liens de navigation --}}
                {{--
                    Liens principaux. Pour les administrateurs, les rubriques sont regroupées en deux menus
                    déroulants (« Statistiques » et « Administration ») afin que la barre reste lisible.
                --}}
                @can('access-admin')
                    @php
                        $unread = Auth::user()->unreadNotifications()->count();
                        $pendingUsers = \App\Models\User::query()->whereNull('approved_at')->where('is_admin', false)->count();
                    @endphp
                @endcan
                <div class="{{ $desktopOnly }} -my-px ms-6 gap-5 2xl:ms-8 2xl:gap-7">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'spreadsheets.*')">
                        <x-nav-icon name="home" class="h-5 w-5 me-1.5" />
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    @can('access-admin')
                        <x-nav-link :href="route('admin.submissions.index')" :active="request()->routeIs('admin.submissions.*')">
                            <x-nav-icon name="submissions" class="h-5 w-5 me-1.5" />
                            {{ __('Submissions') }}
                            @if ($unread)
                                <span class="ms-2 inline-flex min-w-5 justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white"
                                      title="{{ __('New submissions: :count', ['count' => $unread]) }}">{{ $unread }}</span>
                            @endif
                        </x-nav-link>

                        <x-nav-dropdown :label="__('Statistics')" icon="statistics" :active="request()->routeIs('admin.reports*', 'admin.settings.*')">
                            <x-nav-dropdown-item :href="route('admin.reports')" icon="statistics" :active="request()->routeIs('admin.reports*')"
                                                 :title="__('Statistics')" :description="__('Breakdown of the reports and of their proposed outcome, exportable to PDF.')" />
                            <x-nav-dropdown-item :href="route('admin.settings.edit')" icon="settings" :active="request()->routeIs('admin.settings.*')"
                                                 :title="__('Settings')" :description="__('Colours, heading, content and charts of the PDF export.')" />
                        </x-nav-dropdown>

                        <x-nav-dropdown :label="__('Administration')" icon="admin" :badge="$pendingUsers" :active="request()->routeIs('admin.dashboard', 'admin.users.*', 'admin.monitoring*')">
                            <x-nav-dropdown-item :href="route('admin.dashboard')" icon="admin" :active="request()->routeIs('admin.dashboard')"
                                                 :title="__('Overview')" :description="__('Overview of the spreadsheets submitted by each chamber and regional court.')" />
                            <x-nav-dropdown-item :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')" :badge="$pendingUsers"
                                                 :title="__('Users')" :description="__('Accounts, their chamber or regional court, and administrator rights.')" />
                            <x-nav-dropdown-item :href="route('admin.monitoring')" icon="monitoring" :active="request()->routeIs('admin.monitoring*')"
                                                 :title="__('Monitoring')" :description="__('Activity, performance, errors, security and health of the server.')" />
                        </x-nav-dropdown>
                    @endcan
                </div>
            </div>

            {{-- Menu du compte (profil, déconnexion) --}}
            <div class="{{ $desktopOnly }} shrink-0 items-center gap-3">
                <x-language-switcher />

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div class="max-w-40 truncate">{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        {{-- Déconnexion --}}
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            {{-- Bouton du menu mobile --}}
            <div class="-me-2 flex items-center {{ $mobileOnly }}">
                <button @click="open = ! open" x-bind:aria-expanded="open" aria-label="{{ __('Menu') }}" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Menu de navigation sur mobile --}}
    <div :class="{'block': open, 'hidden': ! open}" class="hidden {{ $mobileOnly }} max-h-[calc(100vh-4rem)] overflow-y-auto border-t border-gray-100">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'spreadsheets.*')">
                <span class="inline-flex items-center gap-2"><x-nav-icon name="home" />{{ __('Dashboard') }}</span>
            </x-responsive-nav-link>
            @can('access-admin')
                {{-- Sur mobile, mêmes rubriques que sur grand écran, rangées sous les mêmes intitulés de groupe. --}}
                <x-responsive-nav-link :href="route('admin.submissions.index')" :active="request()->routeIs('admin.submissions.*')">
                    <span class="inline-flex items-center gap-2"><x-nav-icon name="submissions" />{{ __('Submissions') }} @if ($unread) ({{ $unread }}) @endif</span>
                </x-responsive-nav-link>
                <p class="px-4 pt-3 text-xs font-semibold uppercase tracking-wide text-gray-400">{{ __('Statistics') }}</p>
                <x-responsive-nav-link :href="route('admin.reports')" :active="request()->routeIs('admin.reports*')">
                    <span class="inline-flex items-center gap-2"><x-nav-icon name="statistics" />{{ __('Statistics') }}</span>
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.settings.edit')" :active="request()->routeIs('admin.settings.*')">
                    <span class="inline-flex items-center gap-2"><x-nav-icon name="settings" />{{ __('Settings') }}</span>
                </x-responsive-nav-link>
                <p class="px-4 pt-3 text-xs font-semibold uppercase tracking-wide text-gray-400">{{ __('Administration') }}</p>
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                    <span class="inline-flex items-center gap-2"><x-nav-icon name="admin" />{{ __('Overview') }}</span>
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                    <span class="inline-flex items-center gap-2"><x-nav-icon name="users" />{{ __('Users') }} @if ($pendingUsers) ({{ $pendingUsers }}) @endif</span>
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.monitoring')" :active="request()->routeIs('admin.monitoring*')">
                    <span class="inline-flex items-center gap-2"><x-nav-icon name="monitoring" />{{ __('Monitoring') }}</span>
                </x-responsive-nav-link>
            @endcan
            <x-language-switcher class="px-4 pt-2" />
        </div>

        {{-- Options du compte sur mobile --}}
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                {{-- Déconnexion --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
