<?php
require_once __DIR__ . '/config/db.php';
requireSession();
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Sistema de Reporte de Cierres Tardíos</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
</head>
<body>
<header class="topbar">
    <div class="brand">📊 Reporte de Cierres Tardíos</div>
    <div class="user-box">
        <span><?= htmlspecialchars($user['nombre']) ?> · <?= htmlspecialchars($user['rol']) ?></span>
        <button id="btnLogout" class="btn-ghost">Salir</button>
    </div>
</header>

<nav class="tabs">
    <button class="tab-btn active" data-tab="tab-registros">1. Registros</button>
    <button class="tab-btn" data-tab="tab-carga">2. Cargar Nuevo Reporte</button>
    <button class="tab-btn" data-tab="tab-dashboard">3. Dashboard</button>
    <?php if ($user['rol'] === 'ADMIN'): ?>
    <button class="tab-btn" data-tab="tab-usuarios">4. Usuarios</button>
    <?php endif; ?>
</nav>

<main>
    <!-- ============ TAB 1: REGISTROS ============ -->
    <section id="tab-registros" class="tab-content active">
        <div class="filters-bar" id="filtrosRegistros">
            <input type="date" id="f_fecha_desde" title="Fecha desde">
            <input type="date" id="f_fecha_hasta" title="Fecha hasta">
            <select id="f_region"><option value="">Región (todas)</option></select>
            <select id="f_oficina"><option value="">Oficina (todas)</option></select>
            <select id="f_supervisor"><option value="">Supervisor (todos)</option></select>
            <select id="f_tipo_registro"><option value="">Tipo registro (todos)</option></select>
            <select id="f_estado_sustento">
                <option value="">Sustento (todos)</option>
                <option value="SUSTENTADO">Sustentado</option>
                <option value="NO SUSTENTADO">No sustentado</option>
            </select>
            <input type="text" id="f_q" placeholder="Buscar usuario, oficina, motivo...">
            <button id="btnBuscarRegistros" class="btn-primary">Filtrar</button>
            <button id="btnLimpiarRegistros" class="btn-ghost">Limpiar</button>
        </div>

        <div class="table-wrapper">
            <table id="tablaRegistros">
                <thead>
                    <tr>
                        <th>Fecha</th><th>Región</th><th>Oficina</th><th>Usuario</th>
                        <th>Cargo</th><th>Hora Cierre</th><th>Tipo Registro</th>
                        <th>Ampliación</th><th>Supervisor</th><th>Sustento</th><th>Acción</th>
                    </tr>
                </thead>
                <tbody id="bodyRegistros">
                    <tr><td colspan="11" class="empty-msg">Cargando registros...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="paginacionRegistros"></div>
    </section>

    <!-- ============ TAB 2: CARGA ============ -->
    <section id="tab-carga" class="tab-content">
        <div class="upload-box">
            <h2>Subir nuevo reporte de cierres tardíos</h2>
            <p>Selecciona el archivo Excel (.xlsx) con los nuevos registros tardíos del día. Se mostrará una previsualización antes de guardar en la base de datos.</p>
            <input type="file" id="fileExcel" accept=".xlsx,.xls">
            <div id="uploadInfo" class="muted"></div>
        </div>

        <div id="previewBox" class="hidden">
            <div class="preview-toolbar">
                <h3>Previsualización (<span id="previewCount">0</span> registros)</h3>
                <div>
                    <button id="btnMarcarAmpliacion" class="btn-secondary">➕ Agregar ampliación de horario a seleccionados</button>
                    <button id="btnContinuar" class="btn-primary">Continuar y Guardar</button>
                </div>
            </div>
            <p class="hint">Marca las filas con el checkbox y usa el botón para asignar ampliación de horario u otros ajustes antes de confirmar la carga. También puedes editar celdas haciendo clic sobre ellas.</p>
            <p class="error-banner hidden" id="previewErrorAviso"></p>
            <div class="table-wrapper">
                <table id="tablaPreview">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="checkAllPreview"></th>
                            <th>Fecha</th><th>Región</th><th>Oficina</th><th>Usuario</th>
                            <th>Cargo</th><th>Hora Cierre</th><th>Tipo Registro</th>
                            <th>Ampliación</th><th>Hora Ampliación</th><th>Supervisor</th>
                        </tr>
                    </thead>
                    <tbody id="bodyPreview"></tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ============ TAB 3: DASHBOARD ============ -->
    <section id="tab-dashboard" class="tab-content">
        <div class="filters-bar" id="filtrosDashboard">
            <input type="date" id="d_fecha_desde" title="Fecha desde">
            <input type="date" id="d_fecha_hasta" title="Fecha hasta">
            <select id="d_region"><option value="">Región (todas)</option></select>
            <select id="d_oficina"><option value="">Oficina (todas)</option></select>
            <select id="d_supervisor"><option value="">Supervisor (todos)</option></select>
            <select id="d_tipo_registro"><option value="">Tipo registro (todos)</option></select>
            <select id="d_estado_sustento">
                <option value="">Sustento (todos)</option>
                <option value="SUSTENTADO">Sustentado</option>
                <option value="NO SUSTENTADO">No sustentado</option>
            </select>
            <button id="btnFiltrarDashboard" class="btn-primary">Aplicar filtros</button>
            <button id="btnLimpiarDashboard" class="btn-ghost">Limpiar</button>
        </div>

        <div class="kpi-grid" id="kpiGrid"></div>

        <div class="charts-grid">
            <div class="chart-card"><h3>Tendencia diaria de cierres tardíos</h3><canvas id="chartTendencia"></canvas></div>
            <div class="chart-card"><h3>Sustentado vs No sustentado</h3><canvas id="chartEstadoSustento"></canvas></div>
            <div class="chart-card"><h3>Cierres tardíos por región</h3><canvas id="chartRegion"></canvas></div>
            <div class="chart-card"><h3>Top 10 oficinas con más tardíos</h3><canvas id="chartOficina"></canvas></div>
            <div class="chart-card"><h3>Cierres tardíos por supervisor</h3><canvas id="chartSupervisor"></canvas></div>
            <div class="chart-card"><h3>Distribución por tipo de registro</h3><canvas id="chartTipoRegistro"></canvas></div>
            <div class="chart-card"><h3>Ampliación de horario autorizada</h3><canvas id="chartAmpliacion"></canvas></div>
        </div>
    </section>

    <?php if ($user['rol'] === 'ADMIN'): ?>
    <!-- ============ TAB 4: USUARIOS (solo ADMIN) ============ -->
    <section id="tab-usuarios" class="tab-content">
        <div class="upload-box" style="text-align:left; padding:18px;">
            <p class="muted" style="margin:0;">
                Por seguridad, las contraseñas se guardan cifradas y no pueden mostrarse en texto plano.
                Desde aquí puedes crear usuarios, cambiarles el rol, restablecer su contraseña o desactivarlos.
            </p>
        </div>

        <div class="preview-toolbar">
            <h3>Usuarios del sistema</h3>
            <button id="btnNuevoUsuario" class="btn-primary">➕ Nuevo usuario</button>
        </div>

        <div class="table-wrapper">
            <table id="tablaUsuarios">
                <thead>
                    <tr>
                        <th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Creado</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="bodyUsuarios">
                    <tr><td colspan="6" class="empty-msg">Cargando usuarios...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>
</main>

<!-- Modal de sustento -->
<div id="modalSustento" class="modal hidden">
    <div class="modal-content">
        <button class="modal-close" id="closeModalSustento">&times;</button>
        <h3>Registrar sustento</h3>
        <p id="sustentoRegistroInfo" class="muted"></p>
        <textarea id="sustentoTexto" rows="4" placeholder="Describe el sustento / justificación del cierre tardío..."></textarea>
        <label class="file-label">Archivo de respaldo (opcional)</label>
        <input type="file" id="sustentoArchivo">
        <button id="btnGuardarSustento" class="btn-primary">Guardar sustento</button>
        <p class="error-msg" id="sustentoError"></p>
    </div>
</div>

<!-- Modal de ampliación (carga masiva) -->
<div id="modalAmpliacion" class="modal hidden">
    <div class="modal-content">
        <button class="modal-close" id="closeModalAmpliacion">&times;</button>
        <h3>Agregar ampliación de horario</h3>
        <p class="muted" id="ampliacionCountInfo"></p>
        <label>Hora de ampliación</label>
        <input type="time" id="ampliacionHora" step="1">
        <button id="btnAplicarAmpliacion" class="btn-primary">Aplicar a seleccionados</button>
    </div>
</div>

<?php if ($user['rol'] === 'ADMIN'): ?>
<!-- Modal nuevo usuario -->
<div id="modalNuevoUsuario" class="modal hidden">
    <div class="modal-content">
        <button class="modal-close" id="closeModalNuevoUsuario">&times;</button>
        <h3>Nuevo usuario</h3>
        <label>Nombre completo</label>
        <input type="text" id="nu_nombre" placeholder="Ej: Juan Pérez López">
        <label>Usuario (para iniciar sesión)</label>
        <input type="text" id="nu_usuario" placeholder="Ej: jperez">
        <label>Contraseña</label>
        <input type="password" id="nu_password" placeholder="Mínimo 6 caracteres">
        <label>Rol</label>
        <select id="nu_rol">
            <option value="SUPERVISOR">Supervisor</option>
            <option value="ADMIN">Administrador</option>
        </select>
        <button id="btnCrearUsuario" class="btn-primary">Crear usuario</button>
        <p class="error-msg" id="nuError"></p>
    </div>
</div>

<!-- Modal restablecer contraseña -->
<div id="modalResetPassword" class="modal hidden">
    <div class="modal-content">
        <button class="modal-close" id="closeModalResetPassword">&times;</button>
        <h3>Restablecer contraseña</h3>
        <p class="muted" id="rpUsuarioInfo"></p>
        <label>Nueva contraseña</label>
        <input type="password" id="rp_password" placeholder="Mínimo 6 caracteres">
        <button id="btnResetPassword" class="btn-primary">Guardar nueva contraseña</button>
        <p class="error-msg" id="rpError"></p>
    </div>
</div>
<?php endif; ?>

<div id="toast" class="toast hidden"></div>

<script src="assets/js/app.js"></script>
</body>
</html>
