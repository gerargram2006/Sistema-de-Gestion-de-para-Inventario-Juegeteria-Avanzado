@php
    $rolLabel = \App\Http\Controllers\UsuarioController::ROLES[Auth::user()->rol] ?? 'Usuario';
    $rolColor = match (Auth::user()->rol) {
        'administrador' => 'text-purple-700 bg-purple-50 ring-purple-200',
        'vendedor' => 'text-blue-700 bg-blue-50 ring-blue-200',
        'cajero' => 'text-green-700 bg-green-50 ring-green-200',
        'almacenero' => 'text-amber-700 bg-amber-50 ring-amber-200',
        default => 'text-gray-600 bg-gray-50 ring-gray-200',
    };
@endphp

<div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
    <!-- ================= Barra superior de escritorio ================= -->
    <nav class="hidden border-b border-gray-100 bg-white shadow-sm xl:block">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 justify-between">
                <div class="flex">
                    <!-- Logo -->
                    <div class="flex shrink-0 items-center">
                        <a href="{{ route('dashboard') }}" class="flex items-center space-x-2">
                            <x-application-logo class="h-9 w-9" />
                            <span class="text-xl font-extrabold tracking-tight text-gray-900">Mundo del <span class="text-indigo-600">Juguete</span></span>
                        </a>
                    </div>

                    <!-- Enlaces de navegación -->
                    <div class="ms-6 flex items-center space-x-4 whitespace-nowrap">
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            {{ __('Inicio') }}
                        </x-nav-link>

                        <x-nav-link :href="route('inventario.index')" :active="request()->routeIs('inventario.*', 'control-inventario.*')">
                            {{ __('Inventario') }}
                        </x-nav-link>

                        @if(Auth::user()->tieneRol('vendedor', 'administrador'))
                            <x-nav-link :href="route('ventas.pos')" :active="request()->routeIs('ventas.*')">
                                <span class="inline-flex items-center">
                                    <x-icon name="shopping-cart" class="me-1.5 h-4 w-4" /> {{ __('Ventas (POS)') }}
                                </span>
                            </x-nav-link>
                        @endif

                        @if(Auth::user()->tieneRol('cajero', 'administrador'))
                            <x-nav-link :href="route('caja.index')" :active="request()->routeIs('caja.*')">
                                <span class="inline-flex items-center">
                                    <x-icon name="credit-card" class="me-1.5 h-4 w-4" /> {{ __('Caja') }}
                                </span>
                            </x-nav-link>
                        @endif

                        @if(Auth::user()->tieneRol('almacenero', 'administrador'))
                            <x-nav-link :href="route('abastecimiento.index')" :active="request()->routeIs('abastecimiento.*')">
                                <span class="inline-flex items-center">
                                    <x-icon name="cube" class="me-1.5 h-4 w-4" /> {{ __('Abastecimiento') }}
                                </span>
                            </x-nav-link>
                        @endif

                        @if(Auth::user()->tieneRol('vendedor', 'cajero', 'administrador'))
                            <x-nav-link :href="route('devoluciones.index')" :active="request()->routeIs('devoluciones.*')">
                                <span class="inline-flex items-center">
                                    <x-icon name="arrow-path" class="me-1.5 h-4 w-4" /> {{ __('Devoluciones') }}
                                </span>
                            </x-nav-link>
                        @endif

                        @if(Auth::user()->esAdministrador())
                            <x-nav-link :href="route('usuarios.index')" :active="request()->routeIs('usuarios.*')">
                                <span class="inline-flex items-center">
                                    <x-icon name="users" class="me-1.5 h-4 w-4" /> {{ __('Usuarios') }}
                                </span>
                            </x-nav-link>
                        @endif
                    </div>
                </div>

                <!-- Menú de usuario -->
                <div class="flex items-center whitespace-nowrap">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-600 transition duration-150 ease-in-out hover:text-gray-900 focus:outline-none">
                                <div class="text-end leading-tight">
                                    <div class="max-w-[10rem] truncate" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</div>
                                    <div class="text-xs font-semibold
                                        @if(Auth::user()->rol === 'administrador') text-purple-700
                                        @elseif(Auth::user()->rol === 'vendedor') text-blue-700
                                        @elseif(Auth::user()->rol === 'cajero') text-green-700
                                        @elseif(Auth::user()->rol === 'almacenero') text-amber-700
                                        @else text-gray-500 @endif">
                                        {{ $rolLabel }}
                                    </div>
                                </div>

                                <div class="ms-1">
                                    <svg class="h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Mi Perfil') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Cerrar Sesión') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
        </div>
    </nav>

    <!-- ================= Barra superior móvil / tablet ================= -->
    <header class="sticky top-0 z-40 flex h-16 items-center gap-3 border-b border-gray-200 bg-white/95 px-4 backdrop-blur sm:px-6 xl:hidden">
        <button type="button" @click="sidebarOpen = true"
            class="inline-flex items-center justify-center rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            aria-label="{{ __('Abrir menú') }}">
            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
            <x-application-logo class="h-8 w-8 shrink-0" />
            <span class="truncate text-lg font-extrabold tracking-tight text-gray-900">
                Mundo del <span class="text-indigo-600">Juguete</span>
            </span>
        </a>

        <div class="ms-auto flex shrink-0 items-center gap-2">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">
                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
            </span>
        </div>
    </header>

    <!-- Fondo oscuro al abrir el menú lateral -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-sm xl:hidden"
        aria-hidden="true"></div>

    <!-- Menú lateral deslizante (celulares y tablets) -->
    <aside x-cloak :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-gray-200 bg-white shadow-xl transition-transform duration-300 ease-in-out xl:hidden">

        <!-- Encabezado / Logo -->
        <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-gray-100 px-4">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
                <x-application-logo class="h-9 w-9 shrink-0" />
                <span class="truncate text-lg font-extrabold tracking-tight text-gray-900">
                    Mundo del <span class="text-indigo-600">Juguete</span>
                </span>
            </a>
            <button type="button" @click="sidebarOpen = false"
                class="inline-flex items-center justify-center rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                aria-label="{{ __('Cerrar menú') }}">
                <x-icon name="x-mark" class="h-5 w-5" />
            </button>
        </div>

        <!-- Enlaces de navegación -->
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            <p class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ __('Navegación') }}</p>

            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                <x-icon name="chart-bar" class="h-5 w-5" />
                <span>{{ __('Inicio') }}</span>
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('inventario.index')" :active="request()->routeIs('inventario.*', 'control-inventario.*')">
                <x-icon name="cube" class="h-5 w-5" />
                <span>{{ __('Inventario') }}</span>
            </x-responsive-nav-link>

            @if(Auth::user()->tieneRol('vendedor', 'administrador'))
                <x-responsive-nav-link :href="route('ventas.pos')" :active="request()->routeIs('ventas.*')">
                    <x-icon name="shopping-cart" class="h-5 w-5" />
                    <span>{{ __('Ventas (POS)') }}</span>
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->tieneRol('cajero', 'administrador'))
                <x-responsive-nav-link :href="route('caja.index')" :active="request()->routeIs('caja.*')">
                    <x-icon name="credit-card" class="h-5 w-5" />
                    <span>{{ __('Caja') }}</span>
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->tieneRol('almacenero', 'administrador'))
                <x-responsive-nav-link :href="route('abastecimiento.index')" :active="request()->routeIs('abastecimiento.*')">
                    <x-icon name="truck" class="h-5 w-5" />
                    <span>{{ __('Abastecimiento') }}</span>
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->tieneRol('vendedor', 'cajero', 'administrador'))
                <x-responsive-nav-link :href="route('devoluciones.index')" :active="request()->routeIs('devoluciones.*')">
                    <x-icon name="arrow-path" class="h-5 w-5" />
                    <span>{{ __('Devoluciones') }}</span>
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->esAdministrador())
                <x-responsive-nav-link :href="route('usuarios.index')" :active="request()->routeIs('usuarios.*')">
                    <x-icon name="users" class="h-5 w-5" />
                    <span>{{ __('Usuarios') }}</span>
                </x-responsive-nav-link>
            @endif
        </nav>

        <!-- Pie: usuario, perfil y cierre de sesión -->
        <div class="shrink-0 border-t border-gray-100 p-3">
            <div class="mb-2 flex items-center gap-3 rounded-xl bg-gray-50 px-3 py-2.5">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">
                    {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-gray-900" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</p>
                    <p class="truncate text-xs text-gray-500">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <span class="mb-3 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $rolColor }}">
                {{ $rolLabel }}
            </span>

            <div class="space-y-1">
                <a href="{{ route('profile.edit') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-50 hover:text-gray-900">
                    <x-icon name="user" class="h-5 w-5" />
                    <span>{{ __('Mi Perfil') }}</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                        <x-icon name="arrow-uturn-left" class="h-5 w-5" />
                        <span>{{ __('Cerrar Sesión') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>
