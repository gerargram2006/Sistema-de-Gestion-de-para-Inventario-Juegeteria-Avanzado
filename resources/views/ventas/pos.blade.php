<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
                    <x-icon name="shopping-cart" class="w-7 h-7 text-indigo-600" /> {{ __('Punto de Venta (POS) - Mundo del Juguete') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">CUS-01: Generación de ticket y atención inmediata al cliente.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ventas.clientes') }}" class="inline-flex items-center px-3.5 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold rounded-lg shadow-sm transition">
                    <x-icon name="users" class="w-4 h-4 inline-block align-[-2px] me-1" />Clientes
                </a>
                <a href="{{ route('ventas.index') }}" class="inline-flex items-center px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                    <x-icon name="clipboard-document-list" class="w-4 h-4 inline-block align-[-2px] me-1" />Historial de Tickets
                </a>
                <button type="button" x-data @click="$dispatch('open-modal', 'modal-nuevo-cliente')"
                    class="inline-flex items-center px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    <x-icon name="plus" class="w-4 h-4 inline-block align-[-2px] me-1" />Nuevo Cliente
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-6" x-data="posApp()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Mensajes Flash -->
            @if (session('success'))
                <div class="mb-5 p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-lg shadow-sm">
                    <p class="text-sm text-emerald-800 font-medium">{{ session('success') }}</p>
                </div>
            @endif

            <div x-show="clienteSuccess" x-cloak class="mb-5 p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-lg shadow-sm">
                <p class="text-sm text-emerald-800 font-medium" x-text="clienteSuccess"></p>
            </div>

            @if ($errors->any())
                <div class="mb-5 p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg shadow-sm">
                    <p class="text-sm text-red-800 font-semibold mb-1">Error al procesar el ticket:</p>
                    <ul class="list-disc list-inside text-xs text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Layout Principal POS: 2 Columnas -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Columna Izquierda: Catálogo y Búsqueda de Juguetes (7 cols) -->
                <div class="lg:col-span-7 space-y-4">
                    <!-- Barra de Búsqueda Rápida y Categorías -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                        <div class="relative mb-3">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <x-icon name="magnifying-glass" class="w-4 h-4" />
                            </span>
                            <input type="text" x-model="search" placeholder="Buscar juguete por nombre o código SKU..."
                                class="w-full pl-9 pr-4 py-2.5 text-sm border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" />
                        </div>

                        <!-- Filtro de Categoría Rápido -->
                        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
                            <button type="button" @click="selectedCategory = ''"
                                :class="selectedCategory === '' ? 'bg-indigo-600 text-white font-semibold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                class="px-3 py-1.5 rounded-full transition whitespace-nowrap">
                                Todos
                            </button>
                            <template x-for="cat in categories" :key="cat">
                                <button type="button" @click="selectedCategory = cat"
                                    :class="selectedCategory === cat ? 'bg-indigo-600 text-white font-semibold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3 py-1.5 rounded-full transition whitespace-nowrap"
                                    x-text="cat">
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Cuadrícula de Productos -->
                    <div class="grid grid-cols-2 gap-3 sm:gap-4 max-h-[640px] overflow-y-auto pr-1">
                        <template x-for="prod in filteredProducts" :key="prod.id_producto">
                            <div class="bg-white rounded-xl border border-gray-200 p-3 sm:p-4 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                                <div>
                                    <!-- Foto del juguete (public/images/productos/{SKU}.jpg) -->
                                    <div class="h-24 sm:h-32 mb-3 rounded-lg overflow-hidden bg-white border border-gray-100 p-2 flex items-center justify-center">
                                        <template x-if="prod.imagen_url">
                                            <img :src="prod.imagen_url" :alt="prod.nombre" loading="lazy" class="w-full h-full object-contain">
                                        </template>
                                        <template x-if="!prod.imagen_url">
                                            <div class="w-full h-full flex flex-col items-center justify-center gap-1 text-gray-400 border border-dashed border-gray-300 rounded-lg">
                                                <x-icon name="photo" class="w-8 h-8" />
                                                <span class="text-[11px] font-medium">Sin foto</span>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                                        <span class="text-[10px] font-mono px-2 py-0.5 bg-gray-100 text-gray-600 rounded font-bold" x-text="prod.sku"></span>
                                        <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold"
                                            :class="prod.stock_actual <= prod.stock_minimo ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
                                            x-text="'Stock: ' + prod.stock_actual">
                                        </span>
                                    </div>
                                    <h4 class="font-bold text-gray-900 text-sm leading-snug" x-text="prod.nombre"></h4>
                                    <p class="text-xs text-gray-500 mt-0.5" x-text="prod.categoria ? prod.categoria.nombre : 'General'"></p>
                                </div>

                                <div class="mt-3 pt-3 border-t border-gray-100 flex flex-col gap-2 sm:mt-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="text-sm sm:text-base font-extrabold text-indigo-600">
                                        S/ <span x-text="parseFloat(prod.precio).toFixed(2)"></span>
                                    </div>
                                    <button type="button" @click="addToCart(prod)"
                                        :disabled="prod.stock_actual <= 0"
                                        class="inline-flex w-full items-center justify-center px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-semibold rounded-lg shadow-sm transition sm:w-auto">
                                        + Agregar
                                    </button>
                                </div>
                            </div>
                        </template>

                        <div x-show="filteredProducts.length === 0" class="col-span-2 py-12 text-center text-gray-500 bg-white rounded-xl border border-gray-100">
                            <div class="flex justify-center mb-2"><x-icon name="cube" class="w-10 h-10 text-gray-300" /></div>
                            <p class="font-semibold text-gray-700">No se encontraron juguetes coincidentes</p>
                            <p class="text-xs text-gray-400 mt-1">Verifica el nombre o categoría seleccionada.</p>
                        </div>
                    </div>
                </div>

                <!-- Columna Derecha: Detalle de Venta y Carrito (5 cols) -->
                <div class="lg:col-span-5">
                    <form method="POST" action="{{ route('ventas.store') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                        @csrf

                        <!-- Cabecera del Ticket -->
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="font-bold text-gray-900 text-base">Ticket de Venta</h3>
                                <p class="text-xs text-gray-500">Vendedor: {{ Auth::user()->name }}</p>
                            </div>
                            <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                Estado: Pendiente
                            </span>
                        </div>

                        <!-- Buscador de Cliente por DNI/RUC o nombre -->
                        <div>
                            <label for="clientSearch" class="block text-xs font-semibold text-gray-700 uppercase mb-1">Cliente (DNI / RUC)</label>
                            <div class="relative" @click.outside="clientDropdown = false">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                    <x-icon name="magnifying-glass" class="w-4 h-4" />
                                </span>
                                <input type="text" id="clientSearch" x-model="clientSearch"
                                    @focus="clientDropdown = true" @input="clientDropdown = true" @keydown.escape="clientDropdown = false"
                                    @keydown.enter.prevent="filteredClients.length && selectClient(filteredClients[0])"
                                    autocomplete="off" placeholder="Buscar por DNI, RUC o nombre..."
                                    class="w-full pl-9 pr-4 py-2 text-sm border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" />
                                <input type="hidden" name="id_cliente" :value="selectedClient" required>

                                <div x-show="clientDropdown" x-cloak
                                    class="absolute z-30 mt-1 w-full max-h-56 overflow-y-auto bg-white border border-gray-200 rounded-lg shadow-lg">
                                    <template x-for="cli in filteredClients" :key="cli.id_cliente">
                                        <button type="button" @click="selectClient(cli)"
                                            class="w-full text-left px-3 py-2 hover:bg-indigo-50 transition border-b border-gray-100 last:border-0">
                                            <span class="block text-sm font-semibold text-gray-800 truncate" x-text="cli.nombre"></span>
                                            <span class="block text-[11px] font-mono text-gray-500" x-text="'DNI/RUC: ' + cli.dni"></span>
                                        </button>
                                    </template>
                                    <div x-show="filteredClients.length === 0" class="px-3 py-3 text-xs text-gray-500 text-center">
                                        No se encontraron clientes con ese DNI, RUC o nombre.
                                    </div>
                                </div>
                            </div>

                            <div x-show="selectedClientData" class="mt-2 flex items-center justify-between gap-2 rounded-lg border border-indigo-100 bg-indigo-50/60 px-3 py-2">
                                <div class="min-w-0">
                                    <span class="block text-sm font-semibold text-gray-900 truncate" x-text="selectedClientData?.nombre"></span>
                                    <span class="block text-[11px] font-mono text-gray-500" x-text="'DNI/RUC: ' + (selectedClientData?.dni ?? '')"></span>
                                </div>
                                <button type="button" @click="clientSearch = ''; clientDropdown = true" class="text-[11px] font-semibold text-indigo-700 hover:underline shrink-0">
                                    Cambiar
                                </button>
                            </div>
                        </div>

                        <!-- Tipo de Comprobante -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Tipo de Comprobante</label>
                            <div class="grid grid-cols-3 gap-2">
                                <label class="flex items-center justify-center p-2 text-xs font-semibold rounded-lg border cursor-pointer transition text-center"
                                    :class="tipoComprobante === 'ticket' ? 'bg-indigo-50 border-indigo-600 text-indigo-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50'">
                                    <input type="radio" name="tipo_comprobante" value="ticket" x-model="tipoComprobante" class="sr-only" />
                                    Ticket
                                </label>
                                <label class="flex items-center justify-center p-2 text-xs font-semibold rounded-lg border cursor-pointer transition text-center"
                                    :class="tipoComprobante === 'boleta' ? 'bg-indigo-50 border-indigo-600 text-indigo-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50'">
                                    <input type="radio" name="tipo_comprobante" value="boleta" x-model="tipoComprobante" class="sr-only" />
                                    Boleta
                                </label>
                                <label class="flex items-center justify-center p-2 text-xs font-semibold rounded-lg border cursor-pointer transition text-center"
                                    :class="tipoComprobante === 'factura' ? 'bg-indigo-50 border-indigo-600 text-indigo-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50'">
                                    <input type="radio" name="tipo_comprobante" value="factura" x-model="tipoComprobante" class="sr-only" />
                                    Factura
                                </label>
                            </div>
                        </div>

                        <!-- Lista de Artículos en el Carrito -->
                        <div class="pt-2">
                            <div class="flex items-center justify-between text-xs font-semibold text-gray-500 uppercase mb-2">
                                <span>Artículos (<span x-text="cart.length"></span>)</span>
                                <button type="button" @click="clearCart()" x-show="cart.length > 0" class="text-rose-600 hover:underline">
                                    Vaciar
                                </button>
                            </div>

                            <div class="space-y-2 max-h-[280px] overflow-y-auto pr-1">
                                <template x-for="(item, index) in cart" :key="item.id_producto">
                                    <div class="p-2.5 rounded-lg border border-gray-200 bg-gray-50/60 flex items-center justify-between gap-3 text-sm">
                                        <!-- Inputs ocultos para enviar al backend -->
                                        <input type="hidden" :name="'items[' + index + '][id_producto]'" :value="item.id_producto">
                                        <input type="hidden" :name="'items[' + index + '][cantidad]'" :value="item.cantidad">

                                        <div class="flex-1 min-w-0">
                                            <div class="font-semibold text-gray-900 truncate text-xs" x-text="item.nombre"></div>
                                            <div class="text-[11px] text-gray-500">
                                                S/ <span x-text="parseFloat(item.precio).toFixed(2)"></span> c/u
                                            </div>
                                        </div>

                                        <!-- Controles de Cantidad -->
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" @click="decreaseQty(item)" class="w-6 h-6 rounded bg-white border border-gray-300 hover:bg-gray-100 flex items-center justify-center text-xs font-bold text-gray-700">
                                                -
                                            </button>
                                            <span class="w-7 text-center font-bold text-xs" x-text="item.cantidad"></span>
                                            <button type="button" @click="increaseQty(item)" :disabled="item.cantidad >= item.stock_actual" class="w-6 h-6 rounded bg-white border border-gray-300 hover:bg-gray-100 disabled:opacity-40 flex items-center justify-center text-xs font-bold text-gray-700">
                                                +
                                            </button>
                                        </div>

                                        <!-- Subtotal Línea -->
                                        <div class="w-16 text-right font-bold text-xs text-gray-900">
                                            S/ <span x-text="(item.cantidad * item.precio).toFixed(2)"></span>
                                        </div>

                                        <!-- Eliminar -->
                                        <button type="button" @click="removeFromCart(item)" class="text-gray-400 hover:text-rose-600 transition">
                                            <x-icon name="x-mark" class="w-4 h-4" />
                                        </button>
                                    </div>
                                </template>

                                <div x-show="cart.length === 0" class="py-8 text-center text-gray-400 text-xs border border-dashed border-gray-200 rounded-lg">
                                    El carrito está vacío.<br>Agrega juguetes desde el catálogo izquierdo.
                                </div>
                            </div>
                        </div>

                        <!-- Resumen Financiero -->
                        <div class="pt-3 border-t border-gray-200 space-y-1.5 text-xs">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal (Base Imponible):</span>
                                <span class="font-semibold">S/ <span x-text="subtotal.toFixed(2)"></span></span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>I.G.V. (18%):</span>
                                <span class="font-semibold">S/ <span x-text="igv.toFixed(2)"></span></span>
                            </div>
                            <div class="flex justify-between text-base font-extrabold text-gray-900 pt-2 border-t border-gray-200">
                                <span>Total a Pagar:</span>
                                <span class="text-indigo-600">S/ <span x-text="total.toFixed(2)"></span></span>
                            </div>
                        </div>

                        <!-- Botón de Envío -->
                        <div class="pt-2">
                            <button type="submit" :disabled="cart.length === 0"
                                class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-sm rounded-xl shadow-md transition flex items-center justify-center gap-2">
                                <x-icon name="receipt-percent" class="w-5 h-5 text-white" /> Generar Ticket de Venta
                            </button>
                            <p class="text-[11px] text-gray-400 text-center mt-2">
                                El ticket se enviará a Caja para su cobro y emisión oficial.
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Modal Registro Rápido de Nuevo Cliente (dentro de posApp para preservar el carrito) -->
        <x-modal name="modal-nuevo-cliente" :show="false" focusable>
            <form method="POST" action="{{ route('ventas.cliente.store') }}" @submit.prevent="guardarClienteRapido()" class="p-6">
                @csrf
                <h3 class="text-lg font-bold text-gray-900 mb-2">
                    Registrar Nuevo Cliente
                </h3>
                <p class="text-xs text-gray-500 mb-4">Ingresa los datos para registrar al cliente y seleccionarlo sin perder los productos del carrito.</p>

                <div x-show="clienteError" x-cloak class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700" x-text="clienteError"></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
                    <div>
                        <x-input-label for="cli_dni" :value="__('DNI (8 dígitos) o RUC (11 dígitos)')" />
                        <x-text-input id="cli_dni" name="dni" x-model="nuevoCliente.dni" type="text" maxlength="11" inputmode="numeric" placeholder="Ej: 71234567 o 20123456789" class="mt-1 block w-full font-mono text-sm" required />
                    </div>

                    <div>
                        <x-input-label for="cli_telefono" :value="__('Teléfono / Celular')" />
                        <x-text-input id="cli_telefono" name="telefono" x-model="nuevoCliente.telefono" type="text" maxlength="15" placeholder="Ej: 987654321" class="mt-1 block w-full text-sm" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="cli_nombre" :value="__('Nombres y Apellidos / Razón Social')" />
                        <x-text-input id="cli_nombre" name="nombre" x-model="nuevoCliente.nombre" type="text" maxlength="100" placeholder="Ej: Carlos Mendoza Ríos" class="mt-1 block w-full text-sm" required />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="cli_email" :value="__('Correo Electrónico (Opcional)')" />
                        <x-text-input id="cli_email" name="email" x-model="nuevoCliente.email" type="email" maxlength="100" placeholder="ejemplo@correo.com" class="mt-1 block w-full text-sm" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        Cancelar
                    </x-secondary-button>
                    <x-primary-button x-bind:disabled="guardandoCliente">
                        <span x-show="!guardandoCliente">Guardar Cliente</span>
                        <span x-show="guardandoCliente" x-cloak>Guardando...</span>
                    </x-primary-button>
                </div>
            </form>
        </x-modal>
    </div>

    <!-- Script de Alpine.js para la interactividad del POS -->
    <script>
        function posApp() {
            const rawProducts = @json($productos);
            const rawClients = @json($clientes->map(fn ($c) => ['id_cliente' => $c->id_cliente, 'dni' => $c->dni, 'nombre' => $c->nombres])->values());
            const categoriesList = [...new Set(rawProducts.map(p => p.categoria ? p.categoria.nombre : 'General'))];

            return {
                products: rawProducts,
                clients: rawClients,
                categories: categoriesList,
                search: '',
                selectedCategory: '',
                selectedClient: String(@js(session('nuevo_cliente_id', $clientes->first()?->id_cliente ?? ''))),
                clientSearch: '',
                clientDropdown: false,
                tipoComprobante: 'boleta',
                cart: [],
                nuevoCliente: { dni: '', nombre: '', telefono: '', email: '' },
                guardandoCliente: false,
                clienteError: '',
                clienteSuccess: '',

                async guardarClienteRapido() {
                    this.guardandoCliente = true;
                    this.clienteError = '';

                    try {
                        const res = await fetch('{{ route('ventas.cliente.store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                            body: JSON.stringify(this.nuevoCliente),
                        });

                        const data = await res.json();

                        if (!res.ok) {
                            const primerError = data.errors ? Object.values(data.errors).flat()[0] : null;
                            this.clienteError = primerError || data.message || 'No se pudo registrar el cliente.';
                            return;
                        }

                        this.clients.push(data.cliente);
                        this.clients.sort((a, b) => a.nombre.localeCompare(b.nombre));
                        this.selectedClient = String(data.cliente.id_cliente);
                        this.clientSearch = '';
                        this.clientDropdown = false;
                        this.nuevoCliente = { dni: '', nombre: '', telefono: '', email: '' };
                        this.clienteSuccess = data.message || 'Cliente registrado y seleccionado.';
                        this.$dispatch('close-modal', 'modal-nuevo-cliente');
                    } catch (e) {
                        this.clienteError = 'Error de conexión al registrar el cliente. Intente nuevamente.';
                    } finally {
                        this.guardandoCliente = false;
                    }
                },

                get filteredClients() {
                    const query = this.clientSearch.trim().toLowerCase();
                    const coincidencias = query === ''
                        ? this.clients
                        : this.clients.filter(cli =>
                            String(cli.dni).includes(query) ||
                            (cli.nombre || '').toLowerCase().includes(query)
                        );

                    return coincidencias.slice(0, 40);
                },

                get selectedClientData() {
                    return this.clients.find(cli => String(cli.id_cliente) === String(this.selectedClient)) || null;
                },

                selectClient(cliente) {
                    this.selectedClient = String(cliente.id_cliente);
                    this.clientSearch = '';
                    this.clientDropdown = false;
                },

                get filteredProducts() {
                    return this.products.filter(p => {
                        const matchesSearch = !this.search ||
                            p.nombre.toLowerCase().includes(this.search.toLowerCase()) ||
                            p.sku.toLowerCase().includes(this.search.toLowerCase());
                        const categoryName = p.categoria ? p.categoria.nombre : 'General';
                        const matchesCategory = !this.selectedCategory || categoryName === this.selectedCategory;
                        return matchesSearch && matchesCategory;
                    });
                },

                addToCart(product) {
                    const existing = this.cart.find(i => i.id_producto === product.id_producto);
                    if (existing) {
                        if (existing.cantidad < product.stock_actual) {
                            existing.cantidad++;
                        } else {
                            alert('No hay más stock disponible para este juguete.');
                        }
                    } else {
                        this.cart.push({
                            id_producto: product.id_producto,
                            sku: product.sku,
                            nombre: product.nombre,
                            precio: parseFloat(product.precio),
                            stock_actual: product.stock_actual,
                            cantidad: 1
                        });
                    }
                },

                increaseQty(item) {
                    if (item.cantidad < item.stock_actual) {
                        item.cantidad++;
                    }
                },

                decreaseQty(item) {
                    if (item.cantidad > 1) {
                        item.cantidad--;
                    } else {
                        this.removeFromCart(item);
                    }
                },

                removeFromCart(item) {
                    this.cart = this.cart.filter(i => i.id_producto !== item.id_producto);
                },

                clearCart() {
                    this.cart = [];
                },

                get total() {
                    return this.cart.reduce((sum, item) => sum + (item.cantidad * item.precio), 0);
                },

                get subtotal() {
                    return this.total / 1.18;
                },

                get igv() {
                    return this.total - this.subtotal;
                }
            };
        }
    </script>
</x-app-layout>
