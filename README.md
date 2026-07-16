# Sistema de Reporte de Cierres Tardíos

Sistema web (PHP + MySQL + JavaScript) para el registro, sustento y análisis de cierres tardíos de agencias.

## 📁 Estructura

```
cierres_tardios/
├── config/db.php          # Configuración de conexión MySQL
├── database/schema.sql     # Script de creación de la base de datos
├── includes/auth.php       # Helper de sesión/autenticación
├── api/                    # Endpoints backend (JSON)
│   ├── login.php / logout.php / session.php
│   ├── registros.php       # Listado + filtros (Pestaña 1)
│   ├── filtros.php         # Valores para los combos de filtro
│   ├── sustento.php        # Guardar sustento de un registro (Pestaña 1)
│   ├── carga.php           # Confirmar carga masiva (Pestaña 2 - botón Continuar)
│   └── dashboard.php       # Agregaciones para gráficos (Pestaña 3)
├── assets/css/style.css
├── assets/js/app.js         # Toda la lógica de las 3 pestañas
├── uploads/sustentos/       # Archivos adjuntos de sustento
├── login.php
└── index.php                 # Vista principal (3 pestañas)
```

## ⚙️ Instalación

1. **Base de datos**: importa `database/schema.sql` en tu MySQL/MariaDB:
   ```bash
   mysql -u root -p < database/schema.sql
   ```
2. **Configuración**: edita `config/db.php` con tus credenciales (host, usuario, contraseña).
3. **Servidor**: copia la carpeta `cierres_tardios/` a tu servidor PHP (Apache/Nginx con PHP 7.4+) o pruébala local:
   ```bash
   php -S localhost:8000
   ```
4. **Permisos**: asegúrate que `uploads/sustentos/` tenga permisos de escritura (`chmod 775`).
5. Ingresa a `http://localhost:8000/login.php`
   - Usuario: `admin` / Contraseña: `admin123`
   - (usuario supervisor de ejemplo: `supervisor` / `admin123`)
   - ⚠️ Cambia estas contraseñas en producción (genera un nuevo hash con `password_hash()`).

## 🧭 Las 3 pestañas

### 1. Registros
Tabla con todos los cierres tardíos cargados (equivalente a la hoja "REPORTE" de tu Excel), con filtros por fecha, región, oficina, supervisor, tipo de registro y estado de sustento, más buscador libre. Cada fila tiene un botón **Sustentar** donde el supervisor escribe la justificación y/o adjunta un archivo de respaldo; el registro pasa automáticamente a estado "SUSTENTADO".

### 2. Cargar Nuevo Reporte
- Se sube el Excel (.xlsx) del día con los nuevos tardíos.
- El sistema lo lee **en el navegador** (no se envía nada al servidor todavía) y muestra una **previsualización editable** de todas las filas.
- Puedes seleccionar filas con los checkboxes y usar el botón **"Agregar ampliación de horario a seleccionados"** para marcar autorización de ampliación y su hora (aplica edición masiva); también puedes editar cualquier celda haciendo clic sobre ella.
- Al presionar **"Continuar y Guardar"**, recién ahí se envían los datos al backend (`api/carga.php`), que los inserta en la base de datos y crea un registro del lote en la tabla `cargas`.
- Los registros duplicados (misma fecha + oficina + usuario + hora de cierre) se actualizan en vez de duplicarse.

### 3. Dashboard
KPIs generales (total, sustentados, no sustentados, con ampliación, oficinas y supervisores involucrados) y gráficos (Chart.js) que se recalculan según los filtros aplicados:
- Tendencia diaria de cierres tardíos
- Sustentado vs No sustentado
- Cierres por región
- Top 10 oficinas
- Cierres por supervisor
- Distribución por tipo de registro
- Ampliación de horario autorizada

## 🔄 Cargar tu Excel actual (`ReporteCierres.xlsx`) como data inicial

No necesitas un script aparte: simplemente entra a la pestaña **"2. Cargar Nuevo Reporte"**, sube tu archivo `ReporteCierres.xlsx` (usa la hoja `REPORTE`), revisa la previsualización y presiona **Continuar**. Así tu histórico completo queda cargado en la base de datos y disponible en las pestañas 1 y 3.

## 🗂️ Mapeo de columnas del Excel

El sistema reconoce automáticamente estas columnas de la hoja `REPORTE` (sin importar tildes/mayúsculas):

`FECHA, REGIÓN, OFICINA, ESTABLECIMIENTO, USUARIO, TIPO DE RESPONSABLE, CARGO, HORA DE CIERRE, TIPO DE REGISTRO, RESPONSABLE, RESUMEN MOTIVO, MOTIVO, AUTORIZACIÓN - AMPLIACIÓN DE HORARIO, HORA AMPLIACIÓN, Particular o Sabado, Cierre tardío diario por agencia, Autorización por agencia, HORA DE CIERRE - TRAMO, TIEMPO SUPERADO, HORA DE CIERRE DEFINIDO, Mes, AÑO, MOTIVOS_SUSTENTOS, TIPO DE AGENCIA, SUPERVISOR`

Si cambias los encabezados de tu Excel, actualiza el objeto `HEADER_MAP` en `assets/js/app.js`.

## 🔐 Notas de seguridad

- Cambia las contraseñas por defecto y el `password_hash` en `database/schema.sql`.
- Considera forzar HTTPS y una política de expiración de sesión según tus políticas internas.
- Los archivos de sustento se validan por extensión (pdf, imágenes, doc/xls, msg/eml); ajusta la lista en `api/sustento.php` si lo necesitas.

## 🚀 Próximas mejoras sugeridas
- Roles más granulares (ej. supervisor solo ve/gestiona sus propias oficinas).
- Notificaciones automáticas a supervisores cuando se detecta un cierre tardío sin sustento tras X horas.
- Exportar el dashboard o la tabla filtrada a Excel/PDF.
