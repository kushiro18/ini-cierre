/* =====================================================================
   SISTEMA DE REPORTE DE CIERRES TARDÍOS - APP.JS
   ===================================================================== */

const API = 'api/';

/* ---------------------- Utilidades generales ---------------------- */
function toast(msg, type = 'success') {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.className = 'toast ' + type;
    setTimeout(() => el.classList.add('hidden'), 3500);
}

async function apiGet(endpoint, params = {}) {
    const qs = new URLSearchParams(Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '' && v !== null)));
    const res = await fetch(API + endpoint + (qs.toString() ? '?' + qs.toString() : ''));
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Error de solicitud');
    return data;
}

async function apiPostJSON(endpoint, body) {
    const res = await fetch(API + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
    });
    const data = await res.json();
    if (!res.ok) {
        const err = new Error(data.error || 'Error de solicitud');
        if (data.detalles) err.detalles = data.detalles;
        throw err;
    }
    return data;
}

async function apiPostForm(endpoint, formData) {
    const res = await fetch(API + endpoint, { method: 'POST', body: formData });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Error de solicitud');
    return data;
}

/* ---------------------- Tabs ---------------------- */
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(btn.dataset.tab).classList.add('active');
        if (btn.dataset.tab === 'tab-dashboard') cargarDashboard();
        if (btn.dataset.tab === 'tab-usuarios') cargarUsuarios();
    });
});

document.getElementById('btnLogout').addEventListener('click', async () => {
    await fetch(API + 'logout.php', { method: 'POST' });
    window.location.href = 'login.php';
});

/* =====================================================================
   PESTAÑA 1: REGISTROS
   ===================================================================== */
let paginaActual = 1;

function badgeSustento(estado) {
    return estado === 'SUSTENTADO'
        ? '<span class="badge badge-ok">Sustentado</span>'
        : '<span class="badge badge-no">No sustentado</span>';
}
function badgeAmpliacion(val) {
    return val === 'SI' ? '<span class="badge badge-si">SI</span>' : '<span>NO</span>';
}

async function cargarFiltrosSelects() {
    try {
        const f = await apiGet('filtros.php');
        const fill = (id, values) => {
            const el = document.getElementById(id);
            if (!el) return;
            const current = el.value;
            el.innerHTML = el.querySelector('option').outerHTML;
            values.forEach(v => {
                const opt = document.createElement('option');
                opt.value = v; opt.textContent = v;
                el.appendChild(opt);
            });
            el.value = current;
        };
        ['region', 'oficina', 'supervisor', 'tipo_registro'].forEach(campo => {
            fill('f_' + campo, f[campo]);
            fill('d_' + campo, f[campo]);
        });
    } catch (e) { console.error(e); }
}

function filtrosRegistrosActuales() {
    return {
        fecha_desde: document.getElementById('f_fecha_desde').value,
        fecha_hasta: document.getElementById('f_fecha_hasta').value,
        region: document.getElementById('f_region').value,
        oficina: document.getElementById('f_oficina').value,
        supervisor: document.getElementById('f_supervisor').value,
        tipo_registro: document.getElementById('f_tipo_registro').value,
        estado_sustento: document.getElementById('f_estado_sustento').value,
        q: document.getElementById('f_q').value,
    };
}

async function cargarRegistros(page = 1) {
    paginaActual = page;
    const body = document.getElementById('bodyRegistros');
    body.innerHTML = '<tr><td colspan="11" class="empty-msg">Cargando...</td></tr>';
    try {
        const params = { ...filtrosRegistrosActuales(), page, per_page: 50 };
        const data = await apiGet('registros.php', params);
        if (!data.data.length) {
            body.innerHTML = '<tr><td colspan="11" class="empty-msg">No se encontraron registros con estos filtros.</td></tr>';
        } else {
            body.innerHTML = data.data.map(r => `
                <tr>
                    <td>${r.fecha ?? ''}</td>
                    <td>${r.region ?? ''}</td>
                    <td>${r.oficina ?? ''}</td>
                    <td>${r.usuario_agencia ?? ''}</td>
                    <td>${r.cargo ?? ''}</td>
                    <td>${(r.hora_cierre ?? '').substring(0,8)}</td>
                    <td>${r.tipo_registro ?? ''}</td>
                    <td>${badgeAmpliacion(r.autorizacion_ampliacion)}</td>
                    <td>${r.supervisor ?? ''}</td>
                    <td>${badgeSustento(r.estado_sustento)}</td>
                    <td><button class="link-btn" onclick="abrirModalSustento(${r.id}, '${(r.oficina ?? '').replace(/'/g,"")}', '${(r.usuario_agencia ?? '').replace(/'/g,"")}')">
                        ${r.estado_sustento === 'SUSTENTADO' ? 'Ver / editar' : 'Sustentar'}
                    </button></td>
                </tr>
            `).join('');
        }
        renderPaginacion(data.page, data.total_pages);
    } catch (e) {
        body.innerHTML = `<tr><td colspan="11" class="empty-msg">Error: ${e.message}</td></tr>`;
    }
}

function renderPaginacion(page, totalPages) {
    const cont = document.getElementById('paginacionRegistros');
    if (totalPages <= 1) { cont.innerHTML = ''; return; }
    let html = '';
    const start = Math.max(1, page - 3);
    const end = Math.min(totalPages, page + 3);
    if (page > 1) html += `<button onclick="cargarRegistros(${page - 1})">‹</button>`;
    for (let i = start; i <= end; i++) {
        html += `<button class="${i === page ? 'active' : ''}" onclick="cargarRegistros(${i})">${i}</button>`;
    }
    if (page < totalPages) html += `<button onclick="cargarRegistros(${page + 1})">›</button>`;
    cont.innerHTML = html;
}

document.getElementById('btnBuscarRegistros').addEventListener('click', () => cargarRegistros(1));
document.getElementById('btnLimpiarRegistros').addEventListener('click', () => {
    document.querySelectorAll('#filtrosRegistros input, #filtrosRegistros select').forEach(el => el.value = '');
    cargarRegistros(1);
});

/* ---- Modal de sustento ---- */
let sustentoRegistroId = null;
function abrirModalSustento(id, oficina, usuario) {
    sustentoRegistroId = id;
    document.getElementById('sustentoRegistroInfo').textContent = `Registro #${id} · ${oficina} · ${usuario}`;
    document.getElementById('sustentoTexto').value = '';
    document.getElementById('sustentoArchivo').value = '';
    document.getElementById('sustentoError').textContent = '';
    document.getElementById('modalSustento').classList.remove('hidden');
}
document.getElementById('closeModalSustento').addEventListener('click', () => {
    document.getElementById('modalSustento').classList.add('hidden');
});
document.getElementById('btnGuardarSustento').addEventListener('click', async () => {
    const errorEl = document.getElementById('sustentoError');
    errorEl.textContent = '';
    const fd = new FormData();
    fd.append('registro_id', sustentoRegistroId);
    fd.append('texto', document.getElementById('sustentoTexto').value);
    const archivo = document.getElementById('sustentoArchivo').files[0];
    if (archivo) fd.append('archivo', archivo);
    try {
        await apiPostForm('sustento.php', fd);
        document.getElementById('modalSustento').classList.add('hidden');
        toast('Sustento guardado correctamente');
        cargarRegistros(paginaActual);
    } catch (e) {
        errorEl.textContent = e.message;
    }
});

/* =====================================================================
   PESTAÑA 2: CARGA DE NUEVO REPORTE
   ===================================================================== */

// Mapeo de encabezados del Excel -> claves internas (normalizado sin tildes/mayúsculas)
const HEADER_MAP = {
    'FECHA': 'fecha',
    'REGION': 'region',
    'OFICINA': 'oficina',
    'ESTABLECIMIENTO': 'establecimiento',
    'USUARIO': 'usuario_agencia',
    'TIPO DE RESPONSABLE': 'tipo_responsable',
    'CARGO': 'cargo',
    'HORA DE CIERRE': 'hora_cierre',
    'TIPO DE REGISTRO': 'tipo_registro',
    'RESPONSABLE': 'responsable',
    'RESUMEN MOTIVO': 'resumen_motivo',
    'MOTIVO': 'motivo',
    'AUTORIZACION - AMPLIACION DE HORARIO': 'autorizacion_ampliacion',
    'HORA AMPLIACION': 'hora_ampliacion',
    'PARTICULAR O SABADO': 'particular_sabado',
    'CIERRE TARDIO DIARIO POR AGENCIA': 'cierre_tardio_diario_agencia',
    'AUTORIZACION POR AGENCIA': 'autorizacion_agencia',
    'HORA DE CIERRE - TRAMO': 'hora_cierre_tramo',
    'TIEMPO SUPERADO': 'tiempo_superado',
    'HORA DE CIERRE DEFINIDO': 'hora_cierre_definido',
    'MES': 'mes',
    'ANO': 'anio',
    'AÑO': 'anio',
    'MOTIVOS_SUSTENTOS': 'estado_sustento',
    'TIPO DE AGENCIA': 'tipo_agencia',
    'SUPERVISOR': 'supervisor',
};

const CAMPOS_FECHA = ['fecha'];
const CAMPOS_HORA = ['hora_cierre', 'hora_ampliacion', 'cierre_tardio_diario_agencia', 'autorizacion_agencia', 'tiempo_superado'];

function normalizarHeader(h) {
    return h.toString().trim().toUpperCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, ''); // quita tildes
}

function excelDateAStr(d) {
    // Fecha nativa de Excel (objeto Date por cellDates:true)
    if (d instanceof Date) {
        const y = d.getUTCFullYear(), m = String(d.getUTCMonth() + 1).padStart(2, '0'), day = String(d.getUTCDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }
    if (typeof d === 'number') {
        // Serial de Excel sin convertir (por si acaso)
        const dt = XLSX.SSF.parse_date_code(d);
        if (dt) return `${dt.y}-${String(dt.m).padStart(2,'0')}-${String(dt.d).padStart(2,'0')}`;
    }
    if (typeof d === 'string') {
        const s = d.trim();
        if (!s) return '';
        // YYYY-MM-DD ya normalizado
        let m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
        if (m) return `${m[1]}-${m[2].padStart(2,'0')}-${m[3].padStart(2,'0')}`;
        // DD/MM/YYYY o DD-MM-YYYY (formato usado en el reporte)
        m = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/);
        if (m) return `${m[3]}-${m[2].padStart(2,'0')}-${m[1].padStart(2,'0')}`;
        return s; // se deja tal cual, el backend intentará interpretarlo también
    }
    return d;
}
function excelHoraAStr(d) {
    if (d instanceof Date) {
        const h = String(d.getUTCHours()).padStart(2, '0'), mi = String(d.getUTCMinutes()).padStart(2, '0'), s = String(d.getUTCSeconds()).padStart(2, '0');
        return `${h}:${mi}:${s}`;
    }
    if (typeof d === 'number') {
        // Fracción de día (formato hora serial de Excel)
        const totalSec = Math.round(d * 86400);
        const h = String(Math.floor(totalSec / 3600) % 24).padStart(2, '0');
        const mi = String(Math.floor(totalSec / 60) % 60).padStart(2, '0');
        const s = String(totalSec % 60).padStart(2, '0');
        return `${h}:${mi}:${s}`;
    }
    if (typeof d === 'string') {
        const s = d.trim();
        if (!s || s === '0') return '';
        const m = s.match(/^(\d{1,2}):(\d{2})(:(\d{2}))?/);
        if (m) return `${m[1].padStart(2,'0')}:${m[2]}:${m[4] || '00'}`;
        return s;
    }
    return d;
}

let filasPreview = []; // arreglo de objetos ya mapeados

document.getElementById('fileExcel').addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const info = document.getElementById('uploadInfo');
    info.textContent = `Leyendo archivo: ${file.name}...`;

    const reader = new FileReader();
    reader.onload = (evt) => {
        try {
            const wb = XLSX.read(evt.target.result, { type: 'array', cellDates: true });
            // Busca la hoja "REPORTE" o usa la primera hoja
            const sheetName = wb.SheetNames.includes('REPORTE') ? 'REPORTE' : wb.SheetNames[0];
            const sheet = wb.Sheets[sheetName];
            const raw = XLSX.utils.sheet_to_json(sheet, { defval: '', raw: true });

            if (!raw.length) {
                info.textContent = 'El archivo no contiene filas de datos.';
                return;
            }

            // Construye mapa de encabezados reales -> clave interna
            const primeraFila = raw[0];
            const headerKeys = Object.keys(primeraFila);
            const mapaCols = {};
            headerKeys.forEach(h => {
                const norm = normalizarHeader(h);
                if (HEADER_MAP[norm]) mapaCols[h] = HEADER_MAP[norm];
            });

            filasPreview = raw.map(fila => {
                const obj = {};
                for (const [colOriginal, campo] of Object.entries(mapaCols)) {
                    let val = fila[colOriginal];
                    if (CAMPOS_FECHA.includes(campo)) val = excelDateAStr(val);
                    else if (CAMPOS_HORA.includes(campo)) val = excelHoraAStr(val);
                    obj[campo] = (val === undefined) ? '' : val;
                }
                if (!obj.autorizacion_ampliacion) obj.autorizacion_ampliacion = 'NO';
                if (!obj.estado_sustento) obj.estado_sustento = 'NO SUSTENTADO';
                return obj;
            });

            info.textContent = `Se detectaron ${filasPreview.length} registros en la hoja "${sheetName}". Revisa la previsualización abajo.`;
            renderPreview();
        } catch (err) {
            info.textContent = 'Error al leer el archivo: ' + err.message;
        }
    };
    reader.readAsArrayBuffer(file);
});

function fechaEsValida(v) {
    return typeof v === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(v.trim());
}

function renderPreview() {
    const box = document.getElementById('previewBox');
    const body = document.getElementById('bodyPreview');
    document.getElementById('previewCount').textContent = filasPreview.length;

    body.innerHTML = filasPreview.map((r, idx) => {
        const fechaInvalida = !fechaEsValida(r.fecha);
        const clases = [r.autorizacion_ampliacion === 'SI' ? 'row-ampliada' : '', fechaInvalida ? 'row-error' : ''].filter(Boolean).join(' ');
        return `
        <tr data-idx="${idx}" class="${clases}">
            <td><input type="checkbox" class="row-check"></td>
            <td contenteditable="true" data-campo="fecha" title="${fechaInvalida ? 'Fecha inválida, usa formato AAAA-MM-DD' : ''}">${r.fecha ?? ''}</td>
            <td contenteditable="true" data-campo="region">${r.region ?? ''}</td>
            <td contenteditable="true" data-campo="oficina">${r.oficina ?? ''}</td>
            <td contenteditable="true" data-campo="usuario_agencia">${r.usuario_agencia ?? ''}</td>
            <td contenteditable="true" data-campo="cargo">${r.cargo ?? ''}</td>
            <td contenteditable="true" data-campo="hora_cierre">${r.hora_cierre ?? ''}</td>
            <td contenteditable="true" data-campo="tipo_registro">${r.tipo_registro ?? ''}</td>
            <td>${badgeAmpliacion(r.autorizacion_ampliacion)}</td>
            <td contenteditable="true" data-campo="hora_ampliacion">${r.hora_ampliacion ?? ''}</td>
            <td contenteditable="true" data-campo="supervisor">${r.supervisor ?? ''}</td>
        </tr>`;
    }).join('');

    // Guarda ediciones inline y revalida la fecha al vuelo
    body.querySelectorAll('td[contenteditable="true"]').forEach(td => {
        td.addEventListener('blur', () => {
            const tr = td.closest('tr');
            const idx = parseInt(tr.dataset.idx, 10);
            const campo = td.dataset.campo;
            let valor = td.textContent.trim();
            if (campo === 'fecha') valor = excelDateAStr(valor);
            if (campo === 'hora_cierre' || campo === 'hora_ampliacion') valor = excelHoraAStr(valor);
            filasPreview[idx][campo] = valor;
            if (campo === 'fecha') {
                td.textContent = valor;
                tr.classList.toggle('row-error', !fechaEsValida(valor));
            }
        });
    });

    actualizarAvisoErrores();
    box.classList.remove('hidden');
}

function actualizarAvisoErrores() {
    const invalidas = filasPreview.filter(r => !fechaEsValida(r.fecha)).length;
    const btn = document.getElementById('btnContinuar');
    const aviso = document.getElementById('previewErrorAviso');
    if (invalidas > 0) {
        aviso.textContent = `⚠️ ${invalidas} fila(s) con fecha inválida (resaltadas en rojo). Corrígelas haciendo clic sobre la celda "Fecha" antes de continuar.`;
        aviso.classList.remove('hidden');
        btn.disabled = true;
    } else {
        aviso.textContent = '';
        aviso.classList.add('hidden');
        btn.disabled = false;
    }
}

document.getElementById('checkAllPreview').addEventListener('change', (e) => {
    document.querySelectorAll('.row-check').forEach(chk => chk.checked = e.target.checked);
});

function filasSeleccionadas() {
    const idxs = [];
    document.querySelectorAll('#bodyPreview tr').forEach(tr => {
        const chk = tr.querySelector('.row-check');
        if (chk && chk.checked) idxs.push(parseInt(tr.dataset.idx, 10));
    });
    return idxs;
}

document.getElementById('btnMarcarAmpliacion').addEventListener('click', () => {
    const idxs = filasSeleccionadas();
    if (!idxs.length) {
        toast('Selecciona al menos una fila para agregar ampliación de horario', 'error');
        return;
    }
    document.getElementById('ampliacionCountInfo').textContent = `Se aplicará a ${idxs.length} registro(s) seleccionado(s).`;
    document.getElementById('ampliacionHora').value = '';
    document.getElementById('modalAmpliacion').classList.remove('hidden');
});
document.getElementById('closeModalAmpliacion').addEventListener('click', () => {
    document.getElementById('modalAmpliacion').classList.add('hidden');
});
document.getElementById('btnAplicarAmpliacion').addEventListener('click', () => {
    const hora = document.getElementById('ampliacionHora').value;
    const idxs = filasSeleccionadas();
    idxs.forEach(idx => {
        filasPreview[idx].autorizacion_ampliacion = 'SI';
        filasPreview[idx].hora_ampliacion = hora ? (hora.length === 5 ? hora + ':00' : hora) : filasPreview[idx].hora_ampliacion;
    });
    document.getElementById('modalAmpliacion').classList.add('hidden');
    renderPreview();
    toast('Ampliación de horario aplicada a los registros seleccionados');
});

document.getElementById('btnContinuar').addEventListener('click', async () => {
    if (!filasPreview.length) { toast('No hay registros para guardar', 'error'); return; }
    const btn = document.getElementById('btnContinuar');
    btn.disabled = true;
    btn.textContent = 'Guardando...';
    try {
        const fileInput = document.getElementById('fileExcel');
        const nombreArchivo = fileInput.files[0] ? fileInput.files[0].name : 'reporte.xlsx';
        const resp = await apiPostJSON('carga.php', { registros: filasPreview, archivo_nombre: nombreArchivo });
        toast(`Carga completada: ${resp.insertados} registros procesados`);
        document.getElementById('previewBox').classList.add('hidden');
        document.getElementById('uploadInfo').textContent = '';
        fileInput.value = '';
        filasPreview = [];
        cargarFiltrosSelects();
    } catch (e) {
        let mensaje = 'Error al guardar: ' + e.message;
        if (e.detalles && e.detalles.length) {
            mensaje += '\n\n' + e.detalles.slice(0, 15).join('\n');
            if (e.detalles.length > 15) mensaje += `\n...y ${e.detalles.length - 15} más.`;
        }
        alert(mensaje);
        toast('No se pudo completar la carga, revisa el detalle', 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Continuar y Guardar';
    }
});

/* =====================================================================
   PESTAÑA 3: DASHBOARD
   ===================================================================== */
let charts = {};

function filtrosDashboardActuales() {
    return {
        fecha_desde: document.getElementById('d_fecha_desde').value,
        fecha_hasta: document.getElementById('d_fecha_hasta').value,
        region: document.getElementById('d_region').value,
        oficina: document.getElementById('d_oficina').value,
        supervisor: document.getElementById('d_supervisor').value,
        tipo_registro: document.getElementById('d_tipo_registro').value,
        estado_sustento: document.getElementById('d_estado_sustento').value,
    };
}

function destruirChart(id) {
    if (charts[id]) { charts[id].destroy(); delete charts[id]; }
}

const PALETA = ['#1e5fbf', '#e0a800', '#1f9d55', '#d1433f', '#7c5cff', '#00acc1', '#ff7043', '#8d6e63', '#5c6bc0', '#26a69a'];

async function cargarDashboard() {
    if (typeof Chart === 'undefined') {
        toast('No se pudo cargar la librería de gráficos (Chart.js). Verifica tu conexión a internet y recarga la página.', 'error');
        return;
    }
    try {
        const data = await apiGet('dashboard.php', filtrosDashboardActuales());
        renderKpis(data.kpis);

        destruirChart('tendencia');
        charts.tendencia = new Chart(document.getElementById('chartTendencia'), {
            type: 'line',
            data: {
                labels: data.tendencia.map(r => r.fecha),
                datasets: [{ label: 'Cierres tardíos', data: data.tendencia.map(r => r.total), borderColor: PALETA[0], backgroundColor: PALETA[0] + '33', fill: true, tension: 0.3 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });

        destruirChart('estadoSustento');
        charts.estadoSustento = new Chart(document.getElementById('chartEstadoSustento'), {
            type: 'doughnut',
            data: {
                labels: data.por_estado_sustento.map(r => r.estado_sustento),
                datasets: [{ data: data.por_estado_sustento.map(r => r.total), backgroundColor: [PALETA[2], PALETA[3]] }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        destruirChart('region');
        charts.region = new Chart(document.getElementById('chartRegion'), {
            type: 'bar',
            data: {
                labels: data.por_region.map(r => r.region),
                datasets: [{ label: 'Total', data: data.por_region.map(r => r.total), backgroundColor: PALETA[0] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });

        destruirChart('oficina');
        charts.oficina = new Chart(document.getElementById('chartOficina'), {
            type: 'bar',
            data: {
                labels: data.por_oficina.map(r => r.oficina),
                datasets: [{ label: 'Total', data: data.por_oficina.map(r => r.total), backgroundColor: PALETA[4] }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });

        destruirChart('supervisor');
        charts.supervisor = new Chart(document.getElementById('chartSupervisor'), {
            type: 'bar',
            data: {
                labels: data.por_supervisor.map(r => r.supervisor),
                datasets: [{ label: 'Total', data: data.por_supervisor.map(r => r.total), backgroundColor: PALETA[5] }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });

        destruirChart('tipoRegistro');
        charts.tipoRegistro = new Chart(document.getElementById('chartTipoRegistro'), {
            type: 'pie',
            data: {
                labels: data.por_tipo_registro.map(r => r.tipo_registro),
                datasets: [{ data: data.por_tipo_registro.map(r => r.total), backgroundColor: PALETA }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        destruirChart('ampliacion');
        charts.ampliacion = new Chart(document.getElementById('chartAmpliacion'), {
            type: 'doughnut',
            data: {
                labels: data.por_ampliacion.map(r => r.autorizacion_ampliacion === 'SI' ? 'Con ampliación' : 'Sin ampliación'),
                datasets: [{ data: data.por_ampliacion.map(r => r.total), backgroundColor: [PALETA[1], PALETA[8]] }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    } catch (e) {
        toast('Error cargando el dashboard: ' + e.message, 'error');
    }
}

function renderKpis(k) {
    const items = [
        { label: 'Total cierres tardíos', value: k.total },
        { label: 'Sustentados', value: k.sustentados },
        { label: 'No sustentados', value: k.no_sustentados },
        { label: 'Con ampliación de horario', value: k.con_ampliacion },
        { label: 'Oficinas afectadas', value: k.oficinas_afectadas },
        { label: 'Supervisores involucrados', value: k.supervisores_involucrados },
    ];
    document.getElementById('kpiGrid').innerHTML = items.map(i => `
        <div class="kpi-card"><div class="kpi-value">${i.value ?? 0}</div><div class="kpi-label">${i.label}</div></div>
    `).join('');
}

document.getElementById('btnFiltrarDashboard').addEventListener('click', cargarDashboard);
document.getElementById('btnLimpiarDashboard').addEventListener('click', () => {
    document.querySelectorAll('#filtrosDashboard input, #filtrosDashboard select').forEach(el => el.value = '');
    cargarDashboard();
});

/* =====================================================================
   PESTAÑA 4: USUARIOS (solo ADMIN)
   ===================================================================== */
async function cargarUsuarios() {
    const body = document.getElementById('bodyUsuarios');
    if (!body) return; // esta sección no existe si el usuario no es admin
    body.innerHTML = '<tr><td colspan="6" class="empty-msg">Cargando...</td></tr>';
    try {
        const data = await apiGet('usuarios_listar.php');
        if (!data.data.length) {
            body.innerHTML = '<tr><td colspan="6" class="empty-msg">No hay usuarios registrados.</td></tr>';
            return;
        }
        body.innerHTML = data.data.map(u => `
            <tr>
                <td>${u.nombre}</td>
                <td>${u.usuario}</td>
                <td>
                    <select class="rol-select" data-id="${u.id}">
                        <option value="SUPERVISOR" ${u.rol === 'SUPERVISOR' ? 'selected' : ''}>Supervisor</option>
                        <option value="ADMIN" ${u.rol === 'ADMIN' ? 'selected' : ''}>Administrador</option>
                    </select>
                </td>
                <td>${u.activo == 1 ? '<span class="badge badge-ok">Activo</span>' : '<span class="badge badge-no">Inactivo</span>'}</td>
                <td>${(u.creado_en ?? '').substring(0, 10)}</td>
                <td>
                    <button class="link-btn" onclick="abrirModalResetPassword(${u.id}, '${u.nombre.replace(/'/g, "")}')">Restablecer contraseña</button>
                    &nbsp;·&nbsp;
                    <button class="link-btn" onclick="toggleActivoUsuario(${u.id})">${u.activo == 1 ? 'Desactivar' : 'Activar'}</button>
                </td>
            </tr>
        `).join('');

        body.querySelectorAll('.rol-select').forEach(sel => {
            sel.addEventListener('change', async () => {
                try {
                    await apiPostJSON('usuarios_actualizar.php', { id: parseInt(sel.dataset.id, 10), accion: 'cambiar_rol', rol: sel.value });
                    toast('Rol actualizado');
                } catch (e) {
                    toast(e.message, 'error');
                    cargarUsuarios();
                }
            });
        });
    } catch (e) {
        body.innerHTML = `<tr><td colspan="6" class="empty-msg">Error: ${e.message}</td></tr>`;
    }
}

async function toggleActivoUsuario(id) {
    try {
        await apiPostJSON('usuarios_actualizar.php', { id, accion: 'toggle_activo' });
        toast('Estado del usuario actualizado');
        cargarUsuarios();
    } catch (e) {
        toast(e.message, 'error');
    }
}

/* ---- Modal nuevo usuario ---- */
const btnNuevoUsuario = document.getElementById('btnNuevoUsuario');
if (btnNuevoUsuario) {
    btnNuevoUsuario.addEventListener('click', () => {
        document.getElementById('nu_nombre').value = '';
        document.getElementById('nu_usuario').value = '';
        document.getElementById('nu_password').value = '';
        document.getElementById('nu_rol').value = 'SUPERVISOR';
        document.getElementById('nuError').textContent = '';
        document.getElementById('modalNuevoUsuario').classList.remove('hidden');
    });
    document.getElementById('closeModalNuevoUsuario').addEventListener('click', () => {
        document.getElementById('modalNuevoUsuario').classList.add('hidden');
    });
    document.getElementById('btnCrearUsuario').addEventListener('click', async () => {
        const errorEl = document.getElementById('nuError');
        errorEl.textContent = '';
        const body = {
            nombre: document.getElementById('nu_nombre').value.trim(),
            usuario: document.getElementById('nu_usuario').value.trim(),
            password: document.getElementById('nu_password').value,
            rol: document.getElementById('nu_rol').value,
        };
        try {
            await apiPostJSON('usuarios_crear.php', body);
            document.getElementById('modalNuevoUsuario').classList.add('hidden');
            toast('Usuario creado correctamente');
            cargarUsuarios();
        } catch (e) {
            errorEl.textContent = e.message;
        }
    });

    /* ---- Modal restablecer contraseña ---- */
    document.getElementById('closeModalResetPassword').addEventListener('click', () => {
        document.getElementById('modalResetPassword').classList.add('hidden');
    });
    document.getElementById('btnResetPassword').addEventListener('click', async () => {
        const errorEl = document.getElementById('rpError');
        errorEl.textContent = '';
        const password = document.getElementById('rp_password').value;
        try {
            await apiPostJSON('usuarios_actualizar.php', { id: resetPasswordUserId, accion: 'reset_password', password });
            document.getElementById('modalResetPassword').classList.add('hidden');
            toast('Contraseña actualizada correctamente');
        } catch (e) {
            errorEl.textContent = e.message;
        }
    });
}

let resetPasswordUserId = null;
function abrirModalResetPassword(id, nombre) {
    resetPasswordUserId = id;
    document.getElementById('rpUsuarioInfo').textContent = `Usuario: ${nombre}`;
    document.getElementById('rp_password').value = '';
    document.getElementById('rpError').textContent = '';
    document.getElementById('modalResetPassword').classList.remove('hidden');
}

/* ---------------------- Inicio ---------------------- */
cargarFiltrosSelects();
cargarRegistros(1);
