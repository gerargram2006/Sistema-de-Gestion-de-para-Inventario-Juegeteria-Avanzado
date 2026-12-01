@php
    $bloqueoSegundos = max(0, (int) session('bloqueo_segundos', 0));
    $intentosRestantes = session('intentos_restantes');
@endphp

@if ($bloqueoSegundos > 0)
    <div x-show="bloqueado" x-cloak
        class="mb-4 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-900 shadow-sm space-y-2">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-2">
                <x-icon name="lock-closed" class="w-5 h-5 text-rose-600 shrink-0" />
                <div>
                    <p class="text-xs font-bold text-rose-900">Demasiados intentos fallidos</p>
                    <p class="text-[11px] text-rose-700">Por seguridad, espera a que termine el contador para volver a intentar.</p>
                </div>
            </div>
            <span class="font-mono text-sm font-black px-2.5 py-1 rounded-lg bg-rose-100 text-rose-800 shrink-0"
                x-text="formatoTiempo(segundosRestantes)"></span>
        </div>

        <div class="w-full h-1.5 bg-rose-200/80 rounded-full overflow-hidden">
            <div class="h-full bg-rose-600 rounded-full transition-all duration-1000 ease-linear"
                :style="`width: ${totalSegundos > 0 ? Math.max(0, (segundosRestantes / totalSegundos) * 100) : 0}%`"></div>
        </div>
    </div>
@elseif ($intentosRestantes !== null)
    @php
        $restantes = max(0, min(5, (int) $intentosRestantes));
        $usados = 5 - $restantes;
    @endphp
    <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <x-icon name="exclamation-triangle" class="w-4 h-4 text-amber-600 shrink-0" />
            <span>
                Te quedan <strong class="font-bold">{{ $restantes }}</strong> de 5 intentos antes del bloqueo temporal.
            </span>
        </div>
        <div class="flex items-center gap-1 shrink-0" title="{{ $usados }} de 5 intentos usados">
            @for ($i = 1; $i <= 5; $i++)
                <span class="w-2 h-2 rounded-full {{ $i <= $usados ? 'bg-amber-500' : 'bg-amber-200' }}"></span>
            @endfor
        </div>
    </div>
@endif
