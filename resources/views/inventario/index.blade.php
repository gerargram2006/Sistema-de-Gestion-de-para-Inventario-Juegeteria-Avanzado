<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
                    <x-icon name="cube" class="w-7 h-7 text-indigo-600" /> {{ __('Catálogo e Inventario de Juguetes') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">Control de existencias, precios, categorías y alertas de stock en tiempo real.</p>
            </div>
            @if(Auth::user()->tieneRol('administrador', 'almacenero'))
                <div class="flex flex-wrap items-center gap-2">
                    @if(Auth::user()->esAdministrador())
                        <a href="{{ route('control-inventario.index') }}"
                            class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition shadow-sm">
                            <x-icon name="clipboard-document-list" class="w-4 h-4 mr-1.5 text-indigo-600" />
                            Control / Kardex
                        </a>
                    @endif
                    <button type="button" x-data @click="$dispatch('open-modal', 'modal-categorias')"
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition shadow-sm">
                        <x-icon name="squares-2x2" class="w-4 h-4 mr-1.5 text-indigo-600" />
                        Categorías
                    </button>
                    <button type="button" x-data @click="$dispatch('open-modal', 'modal-crear-producto')"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Nuevo Juguete
                    </button>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Mensajes Flash de Éxito o Error -->
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-lg shadow-sm">
                    <div class="flex items-center">
                        <x-icon name="check" class="w-5 h-5 text-emerald-500 me-2" />
                        <p class="text-sm text-emerald-800 font-medium">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg shadow-sm">
                    <p class="text-sm text-red-800 font-semibold mb-1">Por favor corrige los siguientes errores:</p>
                    <ul class="list-disc list-inside text-xs text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Barra de Filtros y Búsqueda -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <form method="GET" action="{{ route('inventario.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                    <!-- Búsqueda por texto / SKU -->
                    <div class="sm:col-span-5">
                        <label for="buscar" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Buscar por Nombre o SKU</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <x-icon name="magnifying-glass" class="w-4 h-4" />
                            </span>
                            <input type="text" id="buscar" name="buscar" value="{{ request('buscar') }}"
                                placeholder="Ej: LEGO, Hot Wheels, JUG-..."
                                class="w-full pl-9 pr-4 py-2 text-sm border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" />
                        </div>
                    </div>

                    <!-- Filtro por Categoría -->
                    <div class="sm:col-span-3">
                        <label for="categoria" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Categoría</label>
                        <select id="categoria" name="categoria" class="w-full py-2 text-sm border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                            <option value="">Todas las categorías</option>
                            @foreach ($categorias as $cat)
                                <option value="{{ $cat->id_categoria }}" {{ request('categoria') == $cat->id_categoria ? 'selected' : '' }}>
                                    {{ $cat->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filtro Stock Crítico -->
                    <div class="sm:col-span-2">
                        <label for="filtro_stock" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Estado de Stock</label>
                        <select id="filtro_stock" name="filtro_stock" class="w-full py-2 text-sm border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                            <option value="">Todos</option>
                            <option value="critico" {{ request('filtro_stock') == 'critico' ? 'selected' : '' }}>Stock Crítico</option>
                        </select>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="sm:col-span-2 flex gap-2">
                        <button type="submit" class="w-full py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                            Filtrar
                        </button>
                        @if(request()->hasAny(['buscar', 'categoria', 'filtro_stock']))
                            <a href="{{ route('inventario.index') }}" class="py-2 px-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition" title="Limpiar filtros">
                                <x-icon name="x-mark" class="w-4 h-4" />
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabla de Productos -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/75 border-b border-gray-200 text-xs uppercase font-semibold text-gray-500 tracking-wider">
                                <th class="py-3.5 px-4">SKU</th>
                                <th class="py-3.5 px-4">Nombre del Juguete</th>
                                <th class="py-3.5 px-4">Categoría</th>
                                <th class="py-3.5 px-4 text-right">Precio Unitario</th>
                                <th class="py-3.5 px-4 text-center">Stock Actual</th>
                                <th class="py-3.5 px-4 text-center">Stock Mínimo</th>
                                <th class="py-3.5 px-4 text-center">Estado</th>
                                @if(Auth::user()->tieneRol('administrador', 'almacenero'))
                                    <th class="py-3.5 px-4 text-center">Acciones</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-sm">
                            @forelse ($productos as $producto)
                                <tr class="hover:bg-gray-50/60 transition {{ $producto->estaInactivo() ? 'bg-gray-50 text-gray-400' : ($producto->tieneStockCritico() ? 'bg-amber-50/40' : '') }}">
                                    <td class="py-3.5 px-4 font-mono text-xs font-bold text-gray-700 whitespace-nowrap">
                                        {{ $producto->sku }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <x-producto-imagen :producto="$producto" texto="" class="w-11 h-11 shrink-0" />
                                            <div class="font-semibold {{ $producto->estaInactivo() ? '' : 'text-gray-900' }}">{{ $producto->nombre }}</div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-gray-600">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">
                                            {{ $producto->categoria->nombre ?? 'Sin categoría' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-bold text-gray-900">
                                        S/ {{ number_format($producto->precio, 2) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                                            @if($producto->stock_actual == 0) bg-rose-100 text-rose-800
                                            @elseif($producto->tieneStockCritico()) bg-amber-100 text-amber-800
                                            @else bg-emerald-100 text-emerald-800 @endif">
                                            {{ $producto->stock_actual }} un.
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center text-xs text-gray-500">
                                        {{ $producto->stock_minimo }} un.
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if ($producto->estaInactivo())
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-200 text-gray-600" title="Dado de baja del catálogo">
                                                Inactivo
                                            </span>
                                        @elseif ($producto->stock_actual == 0)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                Agotado
                                            </span>
                                        @elseif ($producto->tieneStockCritico())
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">
                                                Stock Bajo
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                Disponible
                                            </span>
                                        @endif
                                    </td>
                                    @if(Auth::user()->tieneRol('administrador', 'almacenero'))
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            <button type="button" x-data
                                                @click="$dispatch('open-modal', 'modal-editar-{{ $producto->id_producto }}')"
                                                class="text-indigo-600 hover:text-indigo-900 font-medium text-xs bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-md transition">
                                                Editar
                                            </button>

                                            <form method="POST" action="{{ route('inventario.estado', $producto) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                @if ($producto->estaInactivo())
                                                    <button type="submit" class="ml-1 text-emerald-700 hover:text-emerald-900 font-medium text-xs bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-md transition">
                                                        Reactivar
                                                    </button>
                                                @else
                                                    <button type="submit" class="ml-1 text-rose-600 hover:text-rose-900 font-medium text-xs bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-md transition">
                                                        Dar de baja
                                                    </button>
                                                @endif
                                            </form>

                                            <!-- Modal Editar Producto -->
                                            <x-modal name="modal-editar-{{ $producto->id_producto }}" :show="false" focusable>
                                                <form method="POST" action="{{ route('inventario.update', $producto->id_producto) }}" enctype="multipart/form-data" class="p-6"
                                                    x-data="{ previewUrl: @js($producto->rutaImagen() ? asset($producto->rutaImagen()) : null) }">
                                                    @csrf
                                                    @method('PUT')
                                                    <h3 class="text-lg font-bold text-gray-900 mb-1">
                                                        Editar Juguete: {{ $producto->nombre }}
                                                    </h3>
                                                    <p class="text-xs text-gray-500 mb-4 font-mono">SKU: {{ $producto->sku }}</p>

                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
                                                        <div class="sm:col-span-2">
                                                            <x-input-label for="edit_nombre_{{ $producto->id_producto }}" :value="__('Nombre del Juguete')" />
                                                            <x-text-input id="edit_nombre_{{ $producto->id_producto }}" name="nombre" type="text" class="mt-1 block w-full" value="{{ $producto->nombre }}" required />
                                                        </div>

                                                        <div>
                                                            <x-input-label for="edit_categoria_{{ $producto->id_producto }}" :value="__('Categoría')" />
                                                            <select id="edit_categoria_{{ $producto->id_producto }}" name="id_categoria" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                                                                @foreach ($categorias as $cat)
                                                                    <option value="{{ $cat->id_categoria }}" {{ $producto->id_categoria == $cat->id_categoria ? 'selected' : '' }}>
                                                                        {{ $cat->nombre }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>

                                                        <div>
                                                            <x-input-label for="edit_precio_{{ $producto->id_producto }}" :value="__('Precio (S/.)')" />
                                                            <x-text-input id="edit_precio_{{ $producto->id_producto }}" name="precio" type="number" step="0.01" min="0.10" class="mt-1 block w-full" value="{{ $producto->precio }}" required />
                                                        </div>

                                                        <div>
                                                            <x-input-label for="edit_stock_{{ $producto->id_producto }}" :value="__('Stock Actual')" />
                                                            <x-text-input id="edit_stock_{{ $producto->id_producto }}" name="stock_actual" type="number" min="0" class="mt-1 block w-full" value="{{ $producto->stock_actual }}" required />
                                                        </div>

                                                        <div>
                                                            <x-input-label for="edit_minimo_{{ $producto->id_producto }}" :value="__('Stock Mínimo (Alerta)')" />
                                                            <x-text-input id="edit_minimo_{{ $producto->id_producto }}" name="stock_minimo" type="number" min="1" class="mt-1 block w-full" value="{{ $producto->stock_minimo }}" required />
                                                        </div>

                                                        <div class="sm:col-span-2">
                                                            <x-input-label for="edit_imagen_{{ $producto->id_producto }}" :value="__('Imagen del Juguete (Opcional)')" />
                                                            <div class="mt-1.5 flex items-center gap-4 p-3 rounded-xl border border-dashed border-gray-300 bg-gray-50/70">
                                                                <div class="w-16 h-16 rounded-lg bg-white border border-gray-200 flex items-center justify-center overflow-hidden shrink-0">
                                                                    <template x-if="previewUrl">
                                                                        <img :src="previewUrl" alt="Vista previa" class="w-full h-full object-contain p-1">
                                                                    </template>
                                                                    <template x-if="!previewUrl">
                                                                        <x-icon name="photo" class="w-7 h-7 text-gray-300" />
                                                                    </template>
                                                                </div>
                                                                <div class="flex-1 min-w-0">
                                                                    <input id="edit_imagen_{{ $producto->id_producto }}" name="imagen" type="file"
                                                                        accept="image/jpeg,image/png,image/webp"
                                                                        @change="const file = $event.target.files[0]; previewUrl = file ? URL.createObjectURL(file) : previewUrl;"
                                                                        class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer" />
                                                                    <p class="text-[11px] text-gray-500 mt-1">Formatos: JPG, PNG o WEBP (máx. 2 MB). Deja vacío para conservar la actual.</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="mt-6 flex justify-end gap-3">
                                                        <x-secondary-button x-on:click="$dispatch('close')">
                                                            Cancelar
                                                        </x-secondary-button>
                                                        <x-primary-button>
                                                            Guardar Cambios
                                                        </x-primary-button>
                                                    </div>
                                                </form>
                                            </x-modal>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ Auth::user()->tieneRol('administrador', 'almacenero') ? 8 : 7 }}" class="py-12 text-center text-gray-500">
                                        <div class="flex justify-center mb-2"><x-icon name="magnifying-glass" class="w-10 h-10 text-gray-300" /></div>
                                        <div class="font-semibold text-gray-700">No se encontraron productos</div>
                                        <div class="text-xs text-gray-400 mt-1">Prueba cambiando los criterios del filtro de búsqueda.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div class="p-4 border-t border-gray-100">
                    {{ $productos->links() }}
                </div>
            </div>
        </div>
    </div>

    @if(Auth::user()->tieneRol('administrador', 'almacenero'))
        <!-- Modal Nuevo Producto -->
        <x-modal name="modal-crear-producto" :show="$errors->hasAny(['sku', 'id_categoria', 'nombre', 'precio', 'stock_actual', 'stock_minimo', 'imagen']) && old('_origen') === 'crear_producto'" focusable>
            <form method="POST" action="{{ route('inventario.store') }}" enctype="multipart/form-data" class="p-6" x-data="{ previewUrl: null }">
                @csrf
                <input type="hidden" name="_origen" value="crear_producto">
                <h3 class="text-lg font-bold text-gray-900 mb-2">
                    Registrar Nuevo Juguete en el Inventario
                </h3>
                <p class="text-xs text-gray-500 mb-5">Ingresa los datos del producto para asignarlo al catálogo de Mundo del Juguete.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
                    <div>
                        <x-input-label for="new_sku" :value="__('Código SKU (Único)')" />
                        <x-text-input id="new_sku" name="sku" type="text" placeholder="Ej: JUG-NEW-01" :value="old('_origen') === 'crear_producto' ? old('sku') : ''" class="mt-1 block w-full font-mono text-sm uppercase" required />
                    </div>

                    <div>
                        <x-input-label for="new_categoria" :value="__('Categoría')" />
                        <select id="new_categoria" name="id_categoria" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                            <option value="">Seleccione una categoría</option>
                            @foreach ($categorias as $cat)
                                <option value="{{ $cat->id_categoria }}" @selected(old('_origen') === 'crear_producto' && old('id_categoria') == $cat->id_categoria)>{{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="new_nombre" :value="__('Nombre del Juguete')" />
                        <x-text-input id="new_nombre" name="nombre" type="text" placeholder="Ej: Pista de Autos Eléctrica Turbo" :value="old('_origen') === 'crear_producto' ? old('nombre') : ''" class="mt-1 block w-full" required />
                    </div>

                    <div>
                        <x-input-label for="new_precio" :value="__('Precio de Venta (S/.)')" />
                        <x-text-input id="new_precio" name="precio" type="number" step="0.01" min="0.10" placeholder="0.00" :value="old('_origen') === 'crear_producto' ? old('precio') : ''" class="mt-1 block w-full" required />
                    </div>

                    <div>
                        <x-input-label for="new_stock" :value="__('Stock Inicial')" />
                        <x-text-input id="new_stock" name="stock_actual" type="number" min="0" placeholder="10" :value="old('_origen') === 'crear_producto' ? old('stock_actual') : ''" class="mt-1 block w-full" required />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="new_minimo" :value="__('Stock Mínimo (Umbral para Alerta Crítica)')" />
                        <x-text-input id="new_minimo" name="stock_minimo" type="number" min="1" :value="old('_origen') === 'crear_producto' ? old('stock_minimo', 5) : 5" class="mt-1 block w-full" required />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="new_imagen" :value="__('Imagen del Juguete (Opcional)')" />
                        <div class="mt-1.5 flex items-center gap-4 p-3 rounded-xl border border-dashed border-gray-300 bg-gray-50/70">
                            <div class="w-16 h-16 rounded-lg bg-white border border-gray-200 flex items-center justify-center overflow-hidden shrink-0">
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Vista previa" class="w-full h-full object-contain p-1">
                                </template>
                                <template x-if="!previewUrl">
                                    <x-icon name="photo" class="w-7 h-7 text-gray-300" />
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <input id="new_imagen" name="imagen" type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="const file = $event.target.files[0]; previewUrl = file ? URL.createObjectURL(file) : null;"
                                    class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer" />
                                <p class="text-[11px] text-gray-500 mt-1">Formatos permitidos: JPG, PNG o WEBP (máx. 2 MB).</p>
                                <x-input-error :messages="$errors->get('imagen')" class="mt-1" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">
                        Cancelar
                    </x-secondary-button>
                    <x-primary-button>
                        Registrar Juguete
                    </x-primary-button>
                </div>
            </form>
        </x-modal>

        <!-- Modal Gestión de Categorías (RF-02) -->
        <x-modal name="modal-categorias" :show="$errors->hasAny(['nombre_categoria', 'descripcion_categoria'])" focusable>
            <div class="p-6 space-y-5 text-left">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Gestión de Categorías</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Registra nuevas categorías o activa/desactiva las existentes sin perder el historial de juguetes.</p>
                </div>

                <form method="POST" action="{{ route('inventario.categorias.store') }}" class="bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="nombre_categoria" :value="__('Nombre de la Categoría')" />
                            <x-text-input id="nombre_categoria" name="nombre_categoria" type="text" maxlength="50"
                                placeholder="Ej: Educativos y STEM" :value="old('nombre_categoria')" class="mt-1 block w-full text-sm" required />
                        </div>
                        <div>
                            <x-input-label for="descripcion_categoria" :value="__('Descripción (Opcional)')" />
                            <x-text-input id="descripcion_categoria" name="descripcion_categoria" type="text" maxlength="255"
                                placeholder="Breve descripción" :value="old('descripcion_categoria')" class="mt-1 block w-full text-sm" />
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <x-primary-button>Agregar Categoría</x-primary-button>
                    </div>
                </form>

                <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-xl divide-y divide-gray-100">
                    @foreach ($todasCategorias as $cat)
                        <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                            <div>
                                <span class="font-semibold {{ $cat->estado === 'activo' ? 'text-gray-900' : 'text-gray-400 line-through' }}">{{ $cat->nombre }}</span>
                                <span class="ml-2 text-xs text-gray-400">({{ $cat->productos_count }} juguetes)</span>
                                @if ($cat->descripcion)
                                    <p class="text-xs text-gray-500">{{ $cat->descripcion }}</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('inventario.categorias.estado', $cat) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs font-semibold px-2.5 py-1 rounded-md transition {{ $cat->estado === 'activo' ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                    {{ $cat->estado === 'activo' ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end">
                    <x-secondary-button x-on:click="$dispatch('close')">Cerrar</x-secondary-button>
                </div>
            </div>
        </x-modal>
    @endif
</x-app-layout>
