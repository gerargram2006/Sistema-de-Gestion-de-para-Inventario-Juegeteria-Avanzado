<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-5 text-center">
        <h2 class="text-2xl font-extrabold text-gray-900">Bienvenido</h2>
        <p class="text-xs text-gray-500 mt-1">Inicia sesión para acceder al sistema de inventario y ventas</p>
    </div>

    <form method="POST" action="{{ route('login') }}" autocomplete="off"
        x-data="controlBloqueo({{ (int) session('bloqueo_segundos', 0) }})">
        @csrf

        <x-bloqueo-intentos />

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Correo Electrónico')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="off" placeholder="usuario@mundojuguete.pe" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Contraseña')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" placeholder="••••••••" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Recordar sesión') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-between mt-4 gap-2">
            <div class="flex flex-col gap-1">
                @if (Route::has('password.restablecer.create'))
                    <a class="underline text-xs text-indigo-600 hover:text-indigo-800 font-medium rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.restablecer.create') }}">
                        {{ __('Restablecer con código') }}
                    </a>
                @endif
                @if (Route::has('password.request'))
                    <a class="underline text-xs text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                        {{ __('¿Olvidaste tu contraseña? (Solo Admin)') }}
                    </a>
                @endif
            </div>

            <x-primary-button class="ms-3" x-bind:disabled="bloqueado" x-bind:class="bloqueado ? 'opacity-50 cursor-not-allowed' : ''">
                <span x-show="! bloqueado">{{ __('Ingresar') }}</span>
                <span x-show="bloqueado" x-cloak x-text="'Espera ' + formatoTiempo(segundosRestantes)"></span>
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
