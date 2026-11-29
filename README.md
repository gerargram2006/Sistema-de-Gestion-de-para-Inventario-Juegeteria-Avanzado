# Sistema de Gestión de Inventario y Punto de Venta — Mundo del Juguete

[![Pruebas Automatizadas](https://github.com/gerargram2006/Sistema-de-Gestion-de-para-Inventario-Juegeteria-Avanzado/actions/workflows/tests.yml/badge.svg)](https://github.com/gerargram2006/Sistema-de-Gestion-de-para-Inventario-Juegeteria-Avanzado/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?style=flat&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-8.0%2B-4479A1?style=flat&logo=mysql&logoColor=white)

Aplicación web modular para la gestión integral de inventario, punto de venta (POS), cobros con emisión de comprobantes, abastecimiento a proveedores, devoluciones con control de mermas y auditoría Kardex de la juguetería minorista **"Mundo del Juguete"**.

El repositorio consolida en un solo entorno el software productivo desarrollado en **Laravel 13**, su batería de pruebas automatizadas, el Documento de Requisitos del Producto (`PRD.md`) y el informe académico en **LaTeX (APA 7.ª edición)** (`docs/Proyecto.tex`), desarrollado como proyecto integrador de tres cursos en TECSUP:

| Curso | Contribución al Proyecto |
|-------|--------------------------|
| **Ingeniería de Requerimientos y Diseño de Software** | Levantamiento de procesos (CUN-01 a CUN-06), requerimientos (31 RF, 6 RNF), casos de uso del sistema (CUS-01 a CUS-06), diagramas UML/TikZ, plan de despliegue y evidencias de pruebas (`docs/Proyecto.tex` y `PRD.md`). |
| **Base de Datos Avanzado** | Esquema relacional normalizado en 3FN (13 tablas de negocio, 25 migraciones), integridad referencial con `ON DELETE RESTRICT`, restricciones `CHECK`, índices compuestos y concurrencia ACID con `SELECT ... FOR UPDATE`. |
| **Desarrollo de Aplicaciones en Internet** | Aplicación web MVC en Laravel 13 con Blade, Tailwind CSS y Alpine.js, autenticación con control de acceso por roles (RBAC), optimización de rendimiento y CI con PHPUnit 12. |

---

## Tabla de Contenidos

1. [Contexto y Solución](#contexto-y-solución)
2. [Arquitectura y Stack Tecnológico](#arquitectura-y-stack-tecnológico)
3. [Cobertura Funcional y Trazabilidad (CUS)](#cobertura-funcional-y-trazabilidad-cus)
4. [Reglas de Negocio Implementadas](#reglas-de-negocio-implementadas)
5. [Modelo de Datos y Concurrencia](#modelo-de-datos-y-concurrencia)
6. [Seguridad y Control de Acceso (RNF-03)](#seguridad-y-control-de-acceso-rnf-03)
7. [Estructura del Repositorio](#estructura-del-repositorio)
8. [Instalación y Puesta en Marcha](#instalación-y-puesta-en-marcha)
9. [Pruebas Automatizadas y Calidad](#pruebas-automatizadas-y-calidad)
10. [Documentación Académica (LaTeX)](#documentación-académica-latex)
11. [Flujo de Trabajo y Control de Versiones](#flujo-de-trabajo-y-control-de-versiones)
12. [Equipo, Institución y Referencias](#equipo-institución-y-referencias)

---

## Contexto y Solución

La operación tradicional basada en registros en papel u hojas de cálculo desconectadas genera tres problemas críticos en una juguetería minorista:

- **Falta de sincronización de existencias:** las ventas no actualizan el almacén en tiempo real, provocando quiebres imprevistos o sobreventa.
- **Ausencia de trazabilidad:** no existe un registro auditable de por qué varía el stock (ventas, compras, devoluciones, cambios, mermas o ajustes físicos).
- **Gestión fragmentada de compras y caja:** demora en detectar productos en stock crítico, emisión manual de comprobantes y dificultad para conciliar el cierre diario por medio de pago.

**Solución:** una plataforma web centralizada bajo el patrón **Modelo-Vista-Controlador (MVC)** que separa las responsabilidades operativas en cuatro roles (`Administrador`, `Vendedor`, `Cajero` y `Encargado de almacén`), sincroniza el inventario de forma transaccional y deja trazabilidad completa en el Kardex.

---

## Arquitectura y Stack Tecnológico

| Capa | Tecnología / Implementación |
|------|-----------------------------|
| Lenguaje de servidor | PHP 8.4+ (con OPcache CLI habilitado en `php artisan serve` mediante `App\Console\Commands\ServeCommand`) |
| Framework web | Laravel 13 (MVC) + Laravel Breeze |
| Persistencia | Eloquent ORM (13 modelos) + MySQL 8.0 / MariaDB (motor InnoDB) |
| Interfaz de usuario | Blade, Tailwind CSS 3 y Alpine.js (compilados con Vite) |
| Seguridad | Bcrypt, middleware `role:`, cabeceras HTTP de seguridad y rate limiting |
| Pruebas e integración continua | PHPUnit 12 (26 archivos de prueba) + GitHub Actions (SQLite y MySQL 8.0) |
| Documentación | LaTeX (`pdflatex`, TikZ, formato APA 7.ª edición) y Markdown (`PRD.md`) |
| Despliegue objetivo | Windows 11 Pro + Apache 2.4 + MySQL 8.0 |

---

## Cobertura Funcional y Trazabilidad (CUS)

Todos los Casos de Uso del Sistema (CUS-01 a CUS-06) especificados en el informe académico se encuentran implementados y operativos en la aplicación web:

| Caso de Uso / Módulo | Ruta | Roles Autorizados | Funcionalidades Clave |
|----------------------|------|-------------------|-----------------------|
| **Panel Principal** | `/dashboard` | Todos los roles autenticados | KPIs en tiempo real (catálogo activo, stock físico, alertas críticas, ventas pendientes), últimas transacciones y alerta automática de órdenes retrasadas (>72 h, RN-01). |
| **Catálogo e Inventario** | `/inventario` | Lectura: todos. Escritura: Administrador, Almacenero | Alta y edición de juguetes con imagen por SKU, filtros por nombre/SKU/categoría/stock crítico, baja y reactivación lógica (`inactivo`), y gestión de categorías (RF-02). |
| **CUS-01: Punto de Venta y Clientes** | `/ventas/pos`, `/ventas`, `/ventas/clientes` | Vendedor, Administrador | Validación de stock en tiempo real, carrito reactivo con cálculo de base imponible e IGV (18 %), alta rápida de clientes vía JSON sin perder el carrito, generación y anulación de tickets `TK-AAAAMMDD-NNNNNN`, e historial de compras por cliente (RF-27). |
| **CUS-02: Caja y Cobros** | `/caja` | Cajero, Administrador | Bandeja de tickets pendientes con búsqueda directa, cobro en efectivo/tarjeta/Yape/Plin, persistencia de monto recibido y vuelto, descuento transaccional de stock, emisión de boleta (`B001`) o factura (`F001`) con correlativo independiente por serie y resumen de cierre diario por método de pago (RF-23). |
| **CUS-03 y CUS-04: Abastecimiento y Almacén** | `/abastecimiento`, `/proveedores` | Almacenero, Administrador (Padrón de proveedores: solo Administrador) | Alertas de stock crítico con precarga sugerida, órdenes de compra `OC-AAAAMMDD-NNNNNN` con autorización extraordinaria (>S/ 2,000), recepción física con guía de remisión (RF-30) y observaciones de daños/faltantes, constancia imprimible de ingreso (RF-25), cancelación de órdenes pendientes y padrón de proveedores autorizados. |
| **CUS-05: Control de Inventario y Kardex** | `/control-inventario` | Administrador (RF-12) | Kardex integral de movimientos filtrado por producto, tipo y fechas; registro de auditorías físicas y recalibración de stock mínimo (RF-13, RF-15); registro de mermas y roturas (RF-14); exportación CSV compatible con Excel e impresión (RF-16); y detección de productos de baja rotación sin ventas en 6 meses (RN-04). |
| **CUS-06: Devoluciones y Cambios** | `/devoluciones` | Vendedor, Cajero, Administrador | Búsqueda por ticket o comprobante, control automático de plazo de 7 días (RF-19), registro obligatorio de motivo y condición del juguete (`bueno` reingresa al stock; `danado` se asienta automáticamente como merma en Kardex), cambios por reemplazo, rechazos documentados y nota de crédito / constancia imprimible (RF-21). |
| **Administración de Usuarios y Recuperación** | `/usuarios`, `/restablecer`, `/forgot-password` | Administrador (`/usuarios`); Público (recuperación) | Gestión de cuentas y roles sin registro público, baja/reactivación preservando historial y restablecimiento mediante código presencial de un solo uso o token de recuperación local. |

---

## Reglas de Negocio Implementadas

- **RN-01 (Retraso de abastecimiento > 72 h):** Las órdenes de compra pendientes que superan las 72 horas desde su emisión se marcan automáticamente como retrasadas en Abastecimiento y generan un aviso en el Panel Principal.
- **RN-02 (Operación de venta autorizada):** Toda venta requiere sesión activa con rol habilitado y disponibilidad de existencias superior a cero; el POS valida stock y deja el ticket en `pendiente`, mientras que el descuento físico ocurre únicamente al confirmar el cobro en Caja.
- **RN-03 (Numeración fiscal independiente):** Cada comprobante emitido recibe una serie y correlativo único e independiente (`B001-NNNNNN` para boletas/tickets y `F001-NNNNNN` para facturas) gestionado mediante la tabla `comprobante_contadores` con bloqueo de fila.
- **RN-04 (Baja rotación a 6 meses):** El módulo de Control de Inventario identifica automáticamente los juguetes activos con stock físico que no registran ventas cobradas en los últimos 6 meses para acciones de liquidación o promoción.
- **RN-05 (Cálculo de totales e IGV):** Los precios del catálogo incluyen IGV (18 %); el sistema calcula subtotales por línea y desglosa automáticamente base imponible (`total / 1.18`) e IGV en tickets y comprobantes.

---

## Modelo de Datos y Concurrencia

El esquema relacional consta de **25 migraciones** y **13 tablas de negocio** sobre MySQL 8.0 / MariaDB (InnoDB):

- **Tablas maestras y seguridad:** `users`, `clientes`, `categorias`, `productos`, `proveedores`, `tokens_restablecimiento`.
- **Tablas transaccionales y trazabilidad:** `ventas`, `detalle_ventas`, `comprobante_contadores`, `compras`, `detalle_compras`, `devoluciones`, `movimientos_inventario`.
- **Integridad referencial:** Llaves foráneas con `ON DELETE RESTRICT` para impedir la eliminación de registros con historial; las bajas se ejecutan lógicamente mediante estado `inactivo`.
- **Restricciones `CHECK` en motor:** Garantizan precios mayores que cero, existencias y totales no negativos, cantidades positivas y condición válida (`bueno` / `danado`) en devoluciones.
- **Bloqueo pesimista ACID:** Cobros, recepciones de órdenes, devoluciones, cambios, auditorías y mermas se ejecutan en transacciones `DB::transaction` con `lockForUpdate()`, evitando doble cobro, doble recepción y sobreventa concurrente.

---

## Seguridad y Control de Acceso (RNF-03)

- **Sin registro público:** Las cuentas de trabajadores son creadas exclusivamente por el Administrador. Las cuentas inactivas pierden el acceso de inmediato.
- **Política de contraseñas:** Mínimo 8 caracteres combinando mayúsculas, minúsculas y números, almacenadas con *hash* `bcrypt`.
- **Recuperación segura:** Generación de códigos de un solo uso (`ABCD-EFGH-JKMN`) almacenados únicamente como *hash*, con vigencia de 30 minutos y cierre automático de sesiones activas al aplicarse; además del flujo estándar por token en `storage/logs/laravel.log` para entorno local.
- **Protección de endpoints:** Límite de 5 intentos por minuto en autenticación y restablecimiento, mensajes genéricos que no revelan existencia de cuentas, protección CSRF y consultas parametrizadas vía Eloquent ORM.
- **Cabeceras HTTP defensivas:** `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` y `Cache-Control: no-store` en vistas autenticadas.

---

## Estructura del Repositorio

```text
├── app/
│   ├── Console/Commands/  Comando ServeCommand (OPcache CLI automático)
│   ├── Http/
│   │   ├── Controllers/   11 controladores de dominio + autenticación Breeze
│   │   ├── Middleware/    CheckRole (RBAC) y cabeceras de seguridad
│   │   └── Requests/      Validación formal de formularios
│   └── Models/            13 modelos Eloquent con reglas de dominio
├── database/
│   ├── factories/         Fábricas para pruebas automatizadas
│   ├── migrations/        25 migraciones incrementales (esquema, índices y CHECK)
│   └── seeders/           Carga inicial de roles, catálogo y proveedores
├── docs/
│   ├── diagramas/         23+ fuentes TikZ modulares (secuencia BCE, estados, ER, Gantt)
│   ├── media/             Diagramas UML, prototipos UI/UX y evidencias de pruebas
│   ├── tablas/            Tablas modulares (RF/RNF, CUN, CUS, matrices y diccionario)
│   └── Proyecto.tex       Informe académico completo en LaTeX (APA 7.ª edición)
├── public/                Assets compilados (Vite) e imágenes de catálogo
├── resources/             Vistas Blade, Tailwind CSS y Alpine.js
├── routes/                Rutas web (`web.php`) y autenticación (`auth.php`)
├── tests/                 26 archivos de pruebas unitarias y funcionales (PHPUnit 12)
├── AGENTS.md              Guía operativa y convenciones del repositorio
└── PRD.md                 Documento de Requisitos del Producto
```

---

## Instalación y Puesta en Marcha

### Requisitos Previos

- **PHP 8.4** o superior (con extensiones `pdo_mysql`, `mbstring`, `bcmath` y `openssl`).
- **Composer 2.x**.
- **Node.js 20+** y **npm**.
- **MySQL 8.0** o **MariaDB 10.2+**.

### Configuración Local

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/gerargram2006/Sistema-de-Gestion-de-para-Inventario-Juegeteria-Avanzado.git
   cd Sistema-de-Gestion-de-para-Inventario-Juegeteria-Avanzado
   ```

2. **Instalar dependencias y compilar los assets:**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Configurar variables de entorno y clave de aplicación:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Crear la base de datos en MySQL / MariaDB** y configurar `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env`:
   ```sql
   CREATE DATABASE bd_mundojuguete CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Ejecutar migraciones y datos iniciales:**
   ```bash
   php artisan migrate --seed
   ```

6. **Iniciar el servidor de desarrollo:**
   ```bash
   php artisan serve
   ```
   La aplicación quedará disponible en `http://127.0.0.1:8000`.

### Cuentas Iniciales y Control de Acceso

Por buenas prácticas de seguridad, este documento no publica credenciales de acceso. Al ejecutar `php artisan migrate --seed` en un entorno local de desarrollo, `database/seeders/UserSeeder.php` inicializa una cuenta por cada uno de los cuatro roles operativos (`Administrador`, `Vendedor`, `Cajero` y `Encargado de almacén`).

> No existe registro público: todas las cuentas nuevas se administran desde el módulo **Usuarios**. Antes de un despliegue en pruebas o producción, ajuste o rote las credenciales iniciales desde el panel de administración.

---

## Pruebas Automatizadas y Calidad

La suite de pruebas automatizadas cubre autenticación, control de roles, integridad de base de datos, flujos transaccionales de ventas/caja/abastecimiento/devoluciones, control de inventario (Kardex, mermas y auditorías) y cabeceras de seguridad:

```bash
composer test
```

Por defecto, PHPUnit ejecuta la suite sobre SQLite en memoria. Para validar también las restricciones `CHECK` y el comportamiento nativo en MySQL:

```bash
DB_CONNECTION=mysql DB_DATABASE=bd_mundojuguete_test php artisan test
```

El flujo de Integración Continua en `.github/workflows/tests.yml` ejecuta ambas variantes automáticamente en cada *push* a `main` y en cada *pull request*.

---

## Documentación Académica (LaTeX)

El informe técnico-académico ubicado en `docs/Proyecto.tex` sigue el formato **APA 7.ª edición** (A4, márgenes de 2.5 cm, fuente sans-serif 12 pt, doble espacio) y está estructurado en **7 capítulos**:

1. **Capítulo 1:** Justificación del proyecto, planteamiento del problema, objetivo general y objetivos específicos (OE1–OE4).
2. **Capítulo 2:** Marco teórico-tecnológico y metodología de desarrollo en Cascada (*Waterfall*).
3. **Capítulo 3:** Desarrollo integral de la solución por entregables (Semanas 5, 7, 9, 10, 13 y 15): modelo de negocio (CUN-01 a CUN-06), 31 RF y 6 RNF con matrices de trazabilidad, prototipos UI/UX, CUS-01 a CUS-06, diagramas de secuencia BCE, estados, componentes, paquetes en 3 capas, despliegue en producción, modelo relacional con diccionario de datos, cronogramas Gantt, plan de despliegue y matriz de pruebas (16 casos de prueba `CP-001` a `CP-016`, registro de defectos `D-001` a `D-008` y pruebas de seguridad `S-01` a `S-04`).
4. **Capítulo 4:** Conclusiones alineadas con los objetivos específicos.
5. **Capítulo 5:** Recomendaciones técnicas y de gestión.
6. **Capítulo 6:** Referencias bibliográficas en formato APA 7.
7. **Capítulo 7:** Anexos (repositorio GitHub, estrategia de versionamiento y arquitectura del proyecto Laravel).

### Compilación local del documento LaTeX

Desde el directorio `docs/`, ejecute `pdflatex` dos veces (para actualizar índices y referencias cruzadas) hacia un directorio temporal ignorado por Git:

```bash
cd docs
pdflatex -interaction=nonstopmode -halt-on-error -output-directory=scratch/build Proyecto.tex
pdflatex -interaction=nonstopmode -halt-on-error -output-directory=scratch/build Proyecto.tex
```

---

## Flujo de Trabajo y Control de Versiones

- El proyecto supera los **195 commits** en `main` bajo la convención **Conventional Commits** en español (`feat`, `fix`, `perf`, `docs`, `test`, `refactor`, `ci`), manteniendo commits atómicos por cambio funcional.
- Los artefactos generados (`public/build`, `docs/*.pdf`, archivos auxiliares de LaTeX y `vendor/`) se excluyen mediante `.gitignore`.
- Las convenciones técnicas y reglas de colaboración del equipo se centralizan en `AGENTS.md`.

> **Nota para colaboradores:** Ejecute `git pull` antes de iniciar cambios y verifique `composer test` antes de abrir un *pull request* hacia `main`.

---

## Equipo, Institución y Referencias

### Equipo de Desarrollo

- Gerar Rodrigo Camma Baldeon
- Hugo Ernesto Florez Merma
- Barry Valdivia Lovon
- Samuel A. Llallacachi Salhua
- Simon Rodriguez Anculle

**Institución:** Instituto Tecnológico Superior TECSUP · Arequipa, Perú — 2026 (Ciclo III)  
**Docente:** Ing. Claudio Olanda Saavedra  
**Repositorio:** <https://github.com/gerargram2006/Sistema-de-Gestion-de-para-Inventario-Juegeteria-Avanzado>

### Referencias Principales

- Laravel. (2026). *Laravel 13.x documentation*. <https://laravel.com/docs/13.x>
- Oracle Corporation. (2026). *MySQL 8.0 reference manual*. <https://dev.mysql.com/doc/refman/8.0/en/>
- Pressman, R. S., y Maxim, B. R. (2021). *Ingeniería del software: Un enfoque práctico* (9.ª ed.). McGraw-Hill Education.
- Wiegers, K., y Beatty, J. (2013). *Software requirements* (3.ª ed.). Microsoft Press.
