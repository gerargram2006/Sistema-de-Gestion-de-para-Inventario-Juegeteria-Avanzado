# Documento de Requisitos del Producto (PRD)

## 1. Información del documento

| Campo | Descripción |
|---|---|
| Producto | Sistema de Gestión de Inventario y Punto de Venta «Mundo del Juguete» |
| Versión del producto | 1.0 |
| Estado | Requisitos del alcance implementado y criterios para su validación |
| Fecha | 28 de noviembre de 2026 |
| Plataforma | Aplicación web para uso interno de la juguetería |
| Audiencia | Equipo del proyecto, responsables del negocio, desarrollo y pruebas |

Este documento consolida el propósito, alcance, usuarios, reglas de negocio y
criterios de aceptación del producto. Describe el comportamiento observado y
documentado en el repositorio; no implica que existan integraciones externas
que no estén implementadas.

## 2. Resumen del producto

El sistema centraliza en una aplicación web las operaciones diarias de una
juguetería: consulta y mantenimiento del catálogo, registro de ventas, cobro,
control de existencias, abastecimiento, devoluciones, gestión de proveedores y
administración de usuarios. Su propósito es reducir errores del control manual,
mantener un historial verificable de los movimientos y ofrecer información
operativa para vendedores, cajeros, personal de almacén y administradores.

La aplicación está desarrollada con Laravel y Blade. La interfaz y los mensajes
están en español y la moneda de operación es el sol peruano (S/).

## 3. Problema y oportunidad

El manejo de inventario y ventas mediante registros separados dificulta conocer
las existencias disponibles, detectar productos críticos y reconstruir por qué
cambió el stock. También expone a la tienda a errores al registrar cobros,
recepciones o devoluciones, y hace más lenta la atención y la preparación de
reposiciones.

Una fuente central de información permite coordinar la venta con caja y almacén,
reducir inconsistencias y conservar responsables, referencias y motivos de los
movimientos relevantes.

## 4. Visión y objetivos

### Visión

Proporcionar al personal de «Mundo del Juguete» una herramienta sencilla y
confiable para operar ventas e inventario desde un registro común, con acceso
según responsabilidades y trazabilidad de las operaciones.

### Objetivos del producto

1. Centralizar el catálogo de juguetes, categorías, proveedores y existencias.
2. Separar el registro de una venta de su cobro, asignando cada etapa al rol
   correspondiente.
3. Actualizar existencias al confirmar cobros, recepciones, devoluciones,
   cambios, mermas y ajustes autorizados.
4. Facilitar la detección de stock crítico, órdenes retrasadas y productos sin
   ventas recientes.
5. Restringir operaciones sensibles a personal autenticado y autorizado.
6. Conservar evidencia operativa para investigar diferencias de inventario y
   revisar las actividades.

### Indicadores de éxito

Los siguientes indicadores se deben recoger durante una prueba piloto y
comparar con una línea base manual. Los objetivos porcentuales son propuestas
para acordar con el negocio, no resultados medidos:

| Indicador | Criterio de éxito propuesto |
|---|---|
| Cobros con registro de venta y comprobante asociado | 100 % de cobros completados |
| Operaciones de inventario que requieren trazabilidad | 100 % con movimiento y referencia/responsable cuando corresponda |
| Casos de stock negativo causados por operaciones concurrentes | 0 |
| Órdenes recibidas que actualizan existencias una sola vez | 100 % |
| Usuarios que completan los flujos principales tras capacitación | Al menos 90 % en la evaluación piloto |
| Diferencias entre inventario físico y sistema | Medir en piloto y acordar una meta de reducción con el negocio |

## 5. Usuarios y permisos

El acceso requiere una cuenta creada por un administrador. No hay registro
público. Las rutas y operaciones se autorizan según el rol:

| Usuario | Necesidad principal | Capacidades del producto |
|---|---|---|
| Administrador | Supervisar y configurar la operación | Acceso a los módulos; gestión de usuarios, proveedores y control de inventario |
| Vendedor | Registrar y consultar ventas | Crear ventas y clientes; consultar catálogo; tramitar solicitudes de devolución o cambio |
| Cajero | Cobrar ventas pendientes | Buscar tickets, registrar el medio de pago y consultar comprobantes y resumen de caja |
| Almacenero | Mantener existencias y recibir mercadería | Mantener productos y categorías; crear/recibir/cancelar órdenes de abastecimiento |

El permiso para leer inventario está disponible para usuarios autenticados. Las
acciones de escritura se limitan según el módulo y las reglas de acceso del
sistema.

## 6. Alcance

### Incluido

- Autenticación, perfil, activación y baja lógica de cuentas.
- Gestión de roles y restablecimiento de contraseña mediante código de un solo
  uso generado por el administrador.
- Catálogo de juguetes y categorías, consulta, filtros y estado de stock.
- Registro de clientes desde el flujo de ventas.
- Registro de ventas pendientes y consulta de tickets.
- Cobro en caja mediante efectivo, tarjeta, Yape o Plin; cálculo de vuelto
  para efectivo.
- Emisión de comprobantes imprimibles de boleta o factura con numeración por
  serie.
- Panel operativo con métricas de ventas, stock, ventas pendientes y órdenes
  retrasadas.
- Gestión de proveedores, órdenes de compra, recepción, cancelación y
  constancia.
- Kardex de movimientos de inventario, auditorías, mermas, actualización de
  stock mínimo y exportación CSV.
- Identificación de productos sin ventas cobradas en los últimos seis meses.
- Registro y resolución de devoluciones o cambios, con constancia cuando se
  aprueban.
- Historial operativo y pruebas automatizadas de las reglas críticas.

### Fuera del alcance actual

- Tienda en línea, carrito de compra para clientes o cuentas de cliente.
- Integración con pasarelas de pago: los medios de pago se registran en caja,
  pero el sistema no procesa pagos externos.
- Envío automático de comprobantes a SUNAT ni integración de facturación
  electrónica. El comprobante disponible en la aplicación es imprimible; su
  validez fiscal e integración requieren definición y validación separadas.
- Envío de correos para recuperación de contraseña.
- Aplicación móvil nativa, operación sin conexión o sincronización entre
  sucursales.
- Contabilidad general, conciliación bancaria y cálculo de nómina.
- Reposición automática al proveedor sin revisión y autorización de un usuario.

## 7. Flujos principales y requisitos funcionales

Las prioridades **P0** identifican capacidades esenciales para la operación
descrita. Los criterios deben verificarse en pruebas funcionales con los roles
indicados.

### 7.1 Acceso y administración de usuarios

**PRD-01 — Acceso controlado (P0).** El personal debe iniciar sesión con una
cuenta activa. El sistema debe denegar el acceso a cuentas inactivas y proteger
las operaciones por rol.

- **Aceptación:** una persona no autenticada no accede a módulos internos.
- **Aceptación:** una cuenta inactiva no inicia sesión ni conserva acceso a una
  sesión existente.
- **Aceptación:** una petición directa a una operación no permitida por el rol
  es rechazada en el servidor.
- **Aceptación:** no existe una ruta de registro público.

**PRD-02 — Administración de cuentas (P0).** El administrador crea, edita,
activa o da de baja cuentas y asigna uno de los roles disponibles.

- **Aceptación:** solo el administrador puede gestionar usuarios.
- **Aceptación:** la baja conserva el historial asociado y bloquea el acceso.
- **Aceptación:** el administrador puede generar un código de restablecimiento
  de un solo uso para entregarlo al trabajador.

### 7.2 Catálogo e inventario

**PRD-03 — Consulta del catálogo (P0).** El personal autorizado consulta
productos, categorías, precios, existencias y estado del stock.

- **Aceptación:** la ficha muestra la existencia actual y permite identificar
  stock bajo o agotado según el mínimo configurado.
- **Aceptación:** los filtros disponibles permiten localizar productos y
  categorías sin modificar el inventario.

**PRD-04 — Mantenimiento del catálogo (P0).** Administrador y almacenero crean
y actualizan productos y categorías; los registros históricos se conservan
mediante baja lógica cuando corresponda.

- **Aceptación:** los datos inválidos o duplicados que infrinjan las reglas del
  catálogo no se guardan y se informa el error.
- **Aceptación:** el stock no puede quedar en un valor negativo.
- **Aceptación:** el estado disponible, stock bajo o agotado se actualiza de
  acuerdo con las existencias y el mínimo.

**PRD-05 — Auditoría, mermas y kardex (P0).** El administrador registra
conteos físicos, ajustes, mermas y motivos; puede filtrar movimientos y
exportarlos a CSV.

- **Aceptación:** cada ajuste que modifica existencias registra tipo, cantidad,
  stock anterior y nuevo, fecha, usuario y motivo o referencia cuando aplique.
- **Aceptación:** una merma no puede superar el stock disponible.
- **Aceptación:** una auditoría puede registrar que el conteo coincide, aunque
  no produzca una variación de stock.
- **Aceptación:** el CSV respeta los filtros de producto, tipo y rango de
  fechas seleccionados.

### 7.3 Venta y caja

**PRD-06 — Registro de venta (P0).** El vendedor crea una venta con uno o más
productos, cantidades y datos del cliente cuando correspondan. La venta queda
pendiente de cobro.

- **Aceptación:** se valida que los productos y cantidades sean válidos y que
  haya stock suficiente al registrar la venta.
- **Aceptación:** se genera un código único para consultar el ticket.
- **Aceptación:** registrar la venta no descuenta existencias; el inventario
  físico se actualiza cuando caja confirma el cobro.
- **Aceptación:** si el stock deja de ser suficiente antes del cobro, el
  sistema rechaza el cobro y no deja una venta parcialmente pagada.

**PRD-07 — Cobro y comprobante (P0).** El cajero localiza ventas pendientes,
selecciona el medio de pago y completa el cobro. El administrador también puede
acceder al módulo.

- **Aceptación:** se aceptan efectivo, tarjeta, Yape y Plin.
- **Aceptación:** para efectivo, el monto recibido debe cubrir el total y se
  muestra el vuelto; para los demás medios no se calcula vuelto.
- **Aceptación:** al completar el cobro, la venta pasa a pagada, se registra el
  medio de pago, se descuenta el stock y se registra el movimiento de salida.
- **Aceptación:** dos intentos concurrentes de cobrar el mismo ticket no
  generan dos cobros ni dos descuentos de stock.
- **Aceptación:** se asigna un número de comprobante de la serie
  correspondiente y se puede consultar o imprimir el comprobante.
- **Aceptación:** el resumen de caja del día agrupa cantidades y montos por
  medio de pago.

### 7.4 Abastecimiento y proveedores

**PRD-08 — Proveedores y órdenes (P0).** El administrador mantiene
proveedores. Administrador y almacenero preparan órdenes para productos que
requieren reposición.

- **Aceptación:** se pueden consultar los productos en estado de stock crítico
  y seleccionar un proveedor activo.
- **Aceptación:** una orden contiene al menos un producto, cantidades, costos y
  un total calculado.
- **Aceptación:** si el total supera S/ 2,000, se requiere marcar autorización
  extraordinaria antes de generar la orden.
- **Aceptación:** una orden pendiente puede cancelarse y una orden ya recibida
  no puede recibirse o cancelarse de nuevo.

**PRD-09 — Recepción de mercadería (P0).** El almacenero o administrador
confirma la recepción de una orden, con guía de remisión y observaciones
opcionales.

- **Aceptación:** la recepción actualiza las existencias de cada producto y
  registra movimientos referenciados a la orden.
- **Aceptación:** una recepción concurrente o repetida no duplica el incremento
  de stock.
- **Aceptación:** la orden cambia a recibida solo si la operación se completa.

### 7.5 Devoluciones y cambios

**PRD-10 — Atención de devolución o cambio (P0).** Vendedor, cajero o
administrador busca la venta por código o comprobante y registra la decisión.

- **Aceptación:** solo se atienden operaciones sobre ventas pagadas y productos
  incluidos en esa venta.
- **Aceptación:** una solicitud aprobada respeta el plazo de siete días y las
  cantidades aún disponibles para devolución.
- **Aceptación:** una devolución aprobada registra el reembolso y reingresa las
  unidades al inventario; un cambio descuenta las unidades de reemplazo.
- **Aceptación:** una operación rechazada requiere motivo y no modifica el
  stock.
- **Aceptación:** el ajuste de inventario y el registro de la devolución se
  completan juntos o no se aplica ninguno.
- **Aceptación:** el sistema permite consultar e imprimir una constancia para
  una devolución o cambio aprobado.

### 7.6 Supervisión

**PRD-11 — Panel de operación (P1).** El personal autenticado consulta
indicadores de ventas y existencias, ventas recientes, productos críticos y
órdenes de abastecimiento retrasadas.

- **Aceptación:** las métricas se obtienen de datos persistidos y distinguen
  ventas pendientes de ventas pagadas.
- **Aceptación:** una orden pendiente con más de 72 horas se identifica como
  retrasada.
- **Aceptación:** los indicadores de stock crítico coinciden con la regla de
  stock mínimo definida para el producto.

## 8. Reglas de negocio

1. **Roles:** `administrador`, `vendedor`, `cajero` y `almacenero`; las
   autorizaciones se verifican en el servidor.
2. **Venta y cobro:** una venta se registra pendiente. El cobro es el evento
   que marca la venta como pagada y descuenta existencias.
3. **Stock:** no se permiten existencias negativas. Las operaciones que cambian
   stock deben ser atómicas y protegerse ante concurrencia.
4. **Trazabilidad:** los movimientos relevantes conservan cantidad, stock
   anterior y nuevo, fecha, tipo y referencia; las operaciones manuales
   requieren sustento.
5. **Abastecimiento:** la recepción incrementa stock una sola vez y cierra la
   orden; una orden recibida no se vuelve a recibir.
6. **Devoluciones:** el plazo máximo es de siete días desde la venta. No se
   devuelve más cantidad de la vendida menos las unidades previamente
   devueltas.
7. **Precios e impuestos:** los precios de venta incluyen IGV; los valores
   derivados se calculan sobre el total según las reglas del sistema.
8. **Conservación:** las relaciones históricas usan restricciones para impedir
   borrados que dejen ventas, compras o movimientos sin referencia; se prefiere
   desactivar registros.
9. **Compras extraordinarias:** las órdenes por encima de S/ 2,000 requieren
   autorización extraordinaria.

## 9. Requisitos no funcionales

| ID | Requisito | Criterio de aceptación |
|---|---|---|
| RNF-01 — Rendimiento | Las operaciones deben permitir una atención fluida en el punto de venta. | Medir durante el piloto el tiempo de respuesta de consulta de catálogo, registro y cobro bajo la concurrencia esperada; acordar y documentar el umbral antes de producción. |
| RNF-02 — Disponibilidad | El sistema debe estar disponible durante el horario operativo acordado. | Definir horario de servicio, medición, responsable de soporte y objetivo de disponibilidad previo al despliegue. |
| RNF-03 — Seguridad | Proteger cuentas, credenciales y operaciones por rol. | Contraseñas almacenadas con hash; restablecimiento con código de un solo uso, vencimiento y almacenamiento seguro; limitación de intentos; autorización del lado servidor; mensajes de autenticación que no confirmen si una cuenta existe. |
| RNF-04 — Concurrencia e integridad | Las operaciones concurrentes no deben producir doble cobro, doble recepción ni stock inconsistente. | Pruebas concurrentes demuestran atomicidad y bloqueo de los registros afectados; se respetan restricciones referenciales y de dominio de la base de datos. |
| RNF-05 — Usabilidad | El personal debe completar los flujos principales con capacitación breve. | Una prueba piloto observa tareas de venta, cobro, recepción y devolución; errores y dificultades se registran y priorizan antes de liberar. |
| RNF-06 — Respaldo y recuperación | La información operativa debe poder recuperarse ante fallos. | Antes de producción se acuerdan frecuencia, retención, ubicación segura, responsables, procedimiento de restauración y objetivos de recuperación; se ejecuta y documenta una restauración de prueba. |
| RNF-07 — Compatibilidad | La aplicación debe funcionar en el entorno de despliegue y en navegadores de escritorio vigentes usados por la tienda. | Ejecutar pruebas de humo en los equipos y navegadores seleccionados antes del pase a producción. |
| RNF-08 — Idioma y formato | La operación se presenta en español y utiliza moneda S/. | Etiquetas, validaciones y mensajes están en español; importes y fechas se muestran con formatos comprensibles para el personal. |

Los umbrales de rendimiento, disponibilidad y recuperación no están fijados en
el alcance funcional actual. Deben acordarse con el negocio y verificarse en el
entorno de despliegue, en lugar de asumirse como garantías.

## 10. Datos y trazabilidad

El dominio principal comprende usuarios, clientes, categorías, productos,
proveedores, ventas y sus detalles, compras y sus detalles, devoluciones,
tokens de restablecimiento, movimientos de inventario y contadores de
comprobantes. Las relaciones históricas deben conservar integridad referencial.

Las operaciones que cambian existencias deben identificar el origen del cambio
(venta, compra, devolución, cambio, merma o ajuste) y permitir consultar la
secuencia de stock anterior y nuevo. El acceso a datos personales y operativos
se limita a los roles que los necesitan.

## 11. Dependencias, supuestos y riesgos

### Dependencias

- Servidor de aplicación PHP/Laravel y base de datos MySQL/MariaDB configurados
  para el despliegue.
- Estaciones de trabajo y conexión de red disponibles para el personal.
- Catálogo inicial, niveles mínimos, proveedores, cuentas y políticas de
  devolución proporcionados y validados por el negocio.
- Capacitación de cada rol y responsable para altas, bajas y restablecimientos.

### Supuestos

- El sistema se usa internamente en una sola operación comercial; no se
  especifica gestión de múltiples locales.
- La confirmación del medio de pago es responsabilidad del cajero; el sistema
  registra la selección, pero no verifica la transacción con un proveedor.
- Las órdenes se autorizan y coordinan con proveedores fuera del sistema.
- El comprobante generado sirve para consulta e impresión; la emisión
  electrónica fiscal integrada no forma parte del alcance actual.

### Riesgos

- La falta de un procedimiento de respaldo probado puede ocasionar pérdida de
  datos ante fallos del servidor.
- Dos ventas pendientes pueden competir por las mismas existencias, ya que el
  stock no se reserva al registrar la venta; la disponibilidad se vuelve a
  validar al cobrar.
- Los datos iniciales incorrectos (stock, mínimos, precios o clientes)
  reducen la utilidad de alertas y reportes.
- Las políticas de devolución, comprobantes y pagos deben confirmarse con el
  negocio y, cuando corresponda, con asesoría contable o normativa.

## 12. Decisiones pendientes

Antes de una expansión o despliegue productivo, el responsable del producto debe
resolver y registrar:

1. Objetivos concretos de disponibilidad, rendimiento y recuperación de datos.
2. Política de respaldo, retención, almacenamiento y pruebas de restauración.
3. Si las ventas pendientes deben reservar stock y durante cuánto tiempo.
4. Requisitos regulatorios y necesidad de integrar emisión electrónica con
   SUNAT o un proveedor autorizado.
5. Si se requiere operar con más de una tienda, almacén o caja simultáneamente.
6. Políticas de devolución y cambio para productos dañados, empaques abiertos
   y productos de reemplazo distintos.
7. Quién puede autorizar compras extraordinarias y cómo se evidencia esa
   autorización.

## 13. Criterios de liberación

La versión puede considerarse lista para una prueba piloto cuando:

- Los flujos P0 se han verificado con sus roles autorizados y no autorizados.
- Las pruebas cubren cobro, concurrencia de cobros, recepción única,
  devoluciones, mermas y consistencia del stock.
- No existen defectos críticos abiertos que permitan acceso indebido,
  corrupción de existencias o pérdida de historial.
- Se han cargado y validado productos, categorías, mínimos, proveedores y
  usuarios del piloto.
- El personal recibe capacitación y cuenta con procedimientos de soporte,
  respaldo y recuperación acordados.
- Los límites del producto, en particular facturación electrónica y pagos
  externos, se comunican a los usuarios.

## 14. Referencias internas

- [README.md](./README.md): descripción del sistema, módulos, instalación y
  contexto del proyecto.
- [routes/web.php](./routes/web.php): rutas y permisos por módulo.
- [docs/Proyecto.tex](./docs/Proyecto.tex): especificación académica, casos de
  uso y trazabilidad de requerimientos.
