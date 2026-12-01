

import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Bloquea el ingreso de signos negativos, notación científica y decimales
 * indebidos en todos los campos <input type="number"> con min >= 0 del sistema
 * (precios, costos unitarios, cantidades, stock y montos recibidos).
 */
const esInputNoNegativo = (el) => {
    if (!(el instanceof HTMLInputElement) || el.type !== 'number') {
        return false;
    }
    const minAttr = el.getAttribute('min');
    return minAttr !== null && minAttr !== '' && Number(minAttr) >= 0;
};

const esInputEntero = (el) => {
    const step = el.getAttribute('step');
    return !step || (step !== 'any' && !step.includes('.'));
};

document.addEventListener('keydown', (event) => {
    const el = event.target;
    if (!esInputNoNegativo(el)) {
        return;
    }

    if (['-', '+', 'e', 'E'].includes(event.key)) {
        event.preventDefault();
        return;
    }

    if (esInputEntero(el) && ['.', ','].includes(event.key)) {
        event.preventDefault();
    }
});

document.addEventListener('paste', (event) => {
    const el = event.target;
    if (!esInputNoNegativo(el)) {
        return;
    }

    const texto = (event.clipboardData?.getData('text') ?? '').trim();
    const invalidoBase = /[-+eE]/.test(texto) || Number.isNaN(Number(texto)) || Number(texto) < 0;
    const invalidoEntero = esInputEntero(el) && /[.,]/.test(texto);

    if (invalidoBase || invalidoEntero) {
        event.preventDefault();
    }
});

document.addEventListener('input', (event) => {
    const el = event.target;
    if (!esInputNoNegativo(el) || el.value === '') {
        return;
    }

    const limpio = el.value.replace(/[-+eE]/g, '');
    if (limpio !== el.value || Number(el.value) < 0) {
        el.value = Number(limpio) < 0 ? '' : limpio;
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }
});

window.controlBloqueo = (segundosIniciales = 0) => ({
    totalSegundos: Math.max(0, Number(segundosIniciales) || 0),
    segundosRestantes: Math.max(0, Number(segundosIniciales) || 0),
    timer: null,
    get bloqueado() {
        return this.segundosRestantes > 0;
    },
    init() {
        if (this.segundosRestantes > 0) {
            this.timer = setInterval(() => {
                if (this.segundosRestantes > 1) {
                    this.segundosRestantes--;
                } else {
                    this.segundosRestantes = 0;
                    clearInterval(this.timer);
                }
            }, 1000);
        }
    },
    formatoTiempo(seg) {
        const min = Math.floor(seg / 60);
        const s = seg % 60;
        return min > 0
            ? `${String(min).padStart(2, '0')}:${String(s).padStart(2, '0')}`
            : `${s}s`;
    },
});

Alpine.start();
