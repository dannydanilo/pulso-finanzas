# Cómo contribuir a Pulso

¡Cualquier persona puede usar, modificar y mejorar **Pulso**!

## Flujo recomendado para proponer cambios

1. Haz clic en **Fork** en la parte superior derecha de este repositorio.
2. Clona tu copia en tu entorno local:
   ```bash
   git clone https://github.com/<tu-usuario>/pulso-finanzas.git
   cd pulso-finanzas
   ```
3. Crea una rama para tu mejora o corrección:
   ```bash
   git checkout -b mejora/mi-cambio
   ```
4. Prueba localmente con PHP 8.1+ y MySQL/MariaDB:
   ```bash
   php -S localhost:8088 index.php
   ```
   Y valida la sintaxis de todos los archivos PHP:
   ```bash
   find . -name "*.php" -print0 | xargs -0 -n1 php -l
   ```
5. Haz `commit` y sube tus cambios a tu fork:
   ```bash
   git push origin mejora/mi-cambio
   ```
6. Abre un **Pull Request** hacia la rama `main` de este repositorio explicando qué modificaste.

## Reportar errores o proponer ideas

- Para reportar un error o sugerir una nueva funcionalidad, abre un **Issue**.
- Para preguntas generales o ideas abiertas, usa la pestaña **Discussions**.
