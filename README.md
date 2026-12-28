# Pulso — Microapp de Control de Ingresos y Egresos (PHP + MySQL)

**Pulso** es una microapp financiera *self-hosted* lista para subir a tu dominio propio (hosting compartido cPanel/Plesk o VPS con Apache/Nginx), desarrollada en **PHP 8.1+ y MySQL / MariaDB** sin dependencias externas obligatorias.

## Características principales

- **Instalador web en 1 paso (`/install.php`)**: verifica PHP y permisos, crea las tablas desde `database/schema.sql`, configura tu cuenta administradora y genera `config/config.php` de forma segura.
- **Ingresos, Egresos y Transferencias internas**: mueve dinero entre cuentas (Banco, Efectivo, Billetera Digital, Tarjeta) sin distorsionar tus estadísticas de ingresos o gastos.
- **Registro rápido (`N`)**: evaluador aritmético integrado en el campo de monto (ej. `45+12.50`) y atajos con tus movimientos más frecuentes.
- **Analítica visual interactiva**: flujo de caja mensual (6 meses) y día a día, desglose por categoría, ritmo de gasto diario (*burn rate*) y proyección de cierre de mes.
- **Presupuestos por categoría**: alertas visuales al superar el 75% y el 100% del límite mensual.
- **Pagos e ingresos recurrentes**: registra suscripciones o ingresos fijos con un clic o de forma automática al vencer.
- **Metas de ahorro**: seguimiento de objetivos con abonos rápidos.
- **Privacidad y accesibilidad**: modo privacidad para difuminar montos en público, tema claro/oscuro, diseño responsive móvil, exportación a **CSV (Excel)**, respaldo **JSON** y reporte imprimible a PDF.
- **Moneda secundaria de referencia**: útil para llevar cuentas en moneda base (ej. USD) con conversión referencial instantánea (ej. VES o EUR).

## Requisitos del servidor

- PHP **8.1 o superior** (`pdo_mysql`, `mbstring`, `json`)
- MySQL **8.0+** o MariaDB **10.4+**
- Apache (con `mod_rewrite` habilitado) o Nginx

## Instalación en dominio propio (cPanel / Hosting compartido)

1. Sube todo el contenido de la carpeta `pulso/` al directorio raíz de tu dominio o subdominio (por ejemplo `public_html/` o `public_html/finanzas/`).
2. Crea una base de datos MySQL y un usuario con todos los privilegios desde tu panel (cPanel / Plesk / DirectAdmin).
3. Asegúrate de que las carpetas `config/` y `storage/` tengan permisos de escritura (`755` o `775`).
4. Abre `https://tudominio.com/` (o `https://tudominio.com/finanzas/`) en tu navegador.
5. Completa el asistente de instalación con tus datos de MySQL y tu usuario administrador. ¡Listo!

## Instalación en VPS con Nginx

Usa el archivo de ejemplo [`nginx.conf.example`](nginx.conf.example) apuntando `root` a la carpeta de Pulso, asegúrate de bloquear `/app`, `/config`, `/database` y `/storage`, y entra por tu navegador para ejecutar el instalador.

## Seguridad incluida

- Consultas preparadas PDO (`EMULATE_PREPARES => false`) contra inyección SQL.
- Tokens CSRF en todos los formularios `POST`.
- Contraseñas cifradas con `password_hash()` y límite de intentos de inicio de sesión por IP.
- Sesiones `HttpOnly` + `SameSite=Lax`.
- Protección por `.htaccess` + guardas `APP_ROOT` en todos los archivos internos.
