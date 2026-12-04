<?php
require_once dirname(__DIR__) . '/session_config.php';
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/auth_functions.php';
require_once dirname(__DIR__) . '/includes/radio_functions.php';

verificarAutenticacion();
verificarAccesoModulo('Radio');

$esAdministrador = esAdministradorModulo($_SESSION['usuario_id'], 'Radio');
$maxMb = (int)radioCfg('RADIO_MAX_ARCHIVO_MB', 30);
$extensiones = radioExtensionesPermitidas();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap align-items-center pt-3 pb-2 mb-3 border-bottom gap-2">
    <h1 class="h2 mb-0"><i class="fas fa-broadcast-tower"></i> Radio</h1>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <span id="estadoConexion" class="badge bg-secondary"><i class="fas fa-spinner fa-spin"></i> Conectando…</span>
        <?php if ($esAdministrador): ?>
        <button class="btn btn-outline-primary btn-sm" id="btnSincronizar"><i class="fas fa-sync"></i> Actualizar desde el servidor</button>
        <button class="btn btn-outline-secondary btn-sm" id="btnIndexar"><i class="fas fa-fingerprint"></i> Indexar catálogo</button>
        <?php endif; ?>
    </div>
</div>

<!-- Espacio en disco -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap mb-1">
            <strong><i class="fas fa-hdd"></i> Espacio en el servidor de radio</strong>
            <span id="espacioTexto" class="text-muted small">Sin medir todavía</span>
        </div>
        <div class="progress" style="height: 22px;">
            <div id="espacioBarra" class="progress-bar" role="progressbar" style="width: 0%">0%</div>
        </div>
        <div id="espacioAviso" class="small mt-1"></div>
        <div id="indexarProgreso" class="small mt-2" style="display:none;"></div>
    </div>
</div>

<div class="nav-tabs-wrapper mb-0">
    <ul class="nav nav-tabs flex-nowrap overflow-auto" role="tablist">
        <li class="nav-item flex-shrink-0"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#panel-bloques" type="button"><i class="fas fa-layer-group"></i> Bloques</button></li>
        <li class="nav-item flex-shrink-0"><button class="nav-link" id="tab-archivos" data-bs-toggle="tab" data-bs-target="#panel-archivos" type="button"><i class="fas fa-music"></i> Archivos</button></li>
        <li class="nav-item flex-shrink-0"><button class="nav-link" id="tab-duplicados" data-bs-toggle="tab" data-bs-target="#panel-duplicados" type="button"><i class="fas fa-clone"></i> Duplicados</button></li>
        <li class="nav-item flex-shrink-0"><button class="nav-link" id="tab-actividad" data-bs-toggle="tab" data-bs-target="#panel-actividad" type="button"><i class="fas fa-history"></i> Actividad</button></li>
    </ul>
</div>

<style>
.nav-tabs-wrapper { border-bottom: 1px solid #dee2e6; }
.nav-tabs-wrapper .nav-tabs { border-bottom: 0; }
.nav-tabs-wrapper .nav-link { white-space: nowrap; }
.radio-nombre { word-break: break-word; }
.tabla-radio td, .tabla-radio th { vertical-align: middle; }
</style>

<div class="tab-content pt-3">
    <!-- Bloques -->
    <div class="tab-pane fade show active" id="panel-bloques">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <div class="small text-muted">Cada carpeta de la raíz FTP es una lista del AutoDJ. Meta por bloque: <span id="metaBloque">60</span> min.</div>
            <?php if ($esAdministrador): ?>
            <button class="btn btn-primary btn-sm" id="btnNuevaCarpeta"><i class="fas fa-folder-plus"></i> Nueva carpeta</button>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover tabla-radio">
                <thead class="table-light">
                    <tr><th>Carpeta</th><th class="text-end">Archivos</th><th class="text-end">Tamaño</th><th class="text-end">Duración</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody id="tablaCarpetas"><tr><td colspan="6" class="text-center text-muted">Cargando…</td></tr></tbody>
            </table>
        </div>
    </div>

    <!-- Archivos -->
    <div class="tab-pane fade" id="panel-archivos">
        <div class="row g-2 align-items-end mb-3">
            <div class="col-md-4">
                <label class="form-label small mb-1">Carpeta</label>
                <select id="selCarpeta" class="form-select form-select-sm"></select>
            </div>
            <div class="col-md-8 small text-muted" id="resumenCarpeta"></div>
        </div>

        <?php if ($esAdministrador): ?>
        <div class="card mb-3">
            <div class="card-body py-2">
                <div class="row g-2 align-items-center">
                    <div class="col-md-8">
                        <input type="file" id="inputArchivos" class="form-control form-control-sm" multiple accept="<?php echo htmlspecialchars('.' . implode(',.', $extensiones)); ?>">
                        <div class="form-text">Máximo <?php echo $maxMb; ?> MB por archivo. Formatos: <?php echo htmlspecialchars(implode(', ', $extensiones)); ?>. Los archivos idénticos a uno ya existente se rechazan.</div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <button class="btn btn-success btn-sm" id="btnSubir"><i class="fas fa-upload"></i> Subir a la carpeta</button>
                    </div>
                </div>
                <div id="colaSubida" class="mt-2"></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-sm table-hover tabla-radio">
                <thead class="table-light">
                    <tr><th>Archivo</th><th class="text-end">Tamaño</th><th class="text-end">Duración</th><th>Fecha</th><th></th></tr>
                </thead>
                <tbody id="tablaArchivos"><tr><td colspan="5" class="text-center text-muted">Elige una carpeta</td></tr></tbody>
            </table>
        </div>
    </div>

    <!-- Duplicados -->
    <div class="tab-pane fade" id="panel-duplicados">
        <div id="duplicadosResumen" class="small mb-2"></div>
        <div id="duplicadosLista"></div>
    </div>

    <!-- Actividad -->
    <div class="tab-pane fade" id="panel-actividad">
        <div class="table-responsive">
            <table class="table table-sm tabla-radio">
                <thead class="table-light"><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th></tr></thead>
                <tbody id="tablaActividad"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
const ES_ADMIN = <?php echo $esAdministrador ? 'true' : 'false'; ?>;
const MAX_BYTES = <?php echo $maxMb * 1048576; ?>;
const API = 'radio_actions.php';
let carpetasCache = [];

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
function fmtDur(seg) {
    if (seg === null || seg === undefined || seg === '') return '—';
    seg = Math.round(parseFloat(seg));
    const h = Math.floor(seg / 3600), m = Math.floor((seg % 3600) / 60), s = seg % 60;
    return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(s).padStart(2, '0');
}
function fmtBytes(b) {
    b = Number(b) || 0;
    if (b >= 1073741824) return (b / 1073741824).toFixed(2).replace('.', ',') + ' GB';
    if (b >= 1048576) return (b / 1048576).toFixed(1).replace('.', ',') + ' MB';
    return Math.round(b / 1024) + ' KB';
}
function api(params, post) {
    if (post) {
        const fd = params instanceof FormData ? params : new FormData();
        if (!(params instanceof FormData)) Object.entries(params).forEach(([k, v]) => fd.append(k, v));
        return fetch(API, { method: 'POST', body: fd }).then(r => r.json());
    }
    return fetch(API + '?' + new URLSearchParams(params)).then(r => r.json());
}
function alerta(icono, titulo, texto) {
    if (typeof Swal !== 'undefined') Swal.fire(titulo, texto, icono); else alert(titulo + '\n' + texto);
}

/* ---------- Conexión y espacio ---------- */
function cargarEstado() {
    const el = document.getElementById('estadoConexion');
    api({ action: 'estado' }).then(d => {
        if (d.success) {
            el.className = 'badge bg-success';
            el.innerHTML = '<i class="fas fa-plug"></i> Conectado (' + d.latencia_ms + ' ms)';
        } else {
            el.className = 'badge bg-danger';
            el.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + esc(d.message);
        }
    }).catch(() => { el.className = 'badge bg-danger'; el.textContent = 'Sin conexión'; });
}

function pintarEspacio(e) {
    const barra = document.getElementById('espacioBarra');
    const aviso = document.getElementById('espacioAviso');
    if (!e) return;
    const pct = Math.min(100, e.porcentaje);
    barra.style.width = pct + '%';
    barra.textContent = e.porcentaje.toString().replace('.', ',') + '%';
    barra.className = 'progress-bar ' + (e.nivel === 'critico' ? 'bg-danger' : e.nivel === 'aviso' ? 'bg-warning text-dark' : 'bg-success');
    document.getElementById('espacioTexto').textContent = e.usado + ' de ' + e.cuota + ' · disponible para subir: ' + e.disponible + (e.fecha ? ' · medido ' + e.fecha : '');
    aviso.className = 'small mt-1 ' + (e.nivel === 'critico' ? 'text-danger fw-bold' : e.nivel === 'aviso' ? 'text-warning' : 'text-muted');
    aviso.textContent = e.nivel === 'critico' ? 'Espacio casi agotado: elimina duplicados o archivos que ya no se usan antes de subir.'
        : e.nivel === 'aviso' ? 'El servidor supera el ' + e.porcentaje.toString().replace('.', ',') + '% de su cuota. Revisa la pestaña Duplicados.' : '';
}
function cargarEspacio() {
    api({ action: 'espacio' }).then(d => {
        if (d.success && d.medido) pintarEspacio(d);
        else document.getElementById('espacioAviso').textContent = ES_ADMIN ? 'Pulsa "Actualizar desde el servidor" para medir el espacio.' : 'Aún no se ha medido el espacio.';
    });
}

/* ---------- Bloques ---------- */
function badgeEstado(c) {
    if (!c.archivos) return '<span class="badge bg-light text-muted border">Vacía</span>';
    if (c.estado === 'sin_datos') return '<span class="badge bg-secondary" title="Faltan ' + c.sin_indexar + ' archivos por indexar">Sin indexar (' + c.sin_indexar + ')</span>';
    if (c.estado === 'ok') return '<span class="badge bg-success">~1 hora</span>';
    if (c.estado === 'corto') return '<span class="badge bg-warning text-dark">Corto</span>';
    return '<span class="badge bg-info text-dark">Largo</span>';
}
function cargarCarpetas() {
    return api({ action: 'carpetas' }).then(d => {
        const tb = document.getElementById('tablaCarpetas');
        if (!d.success) { tb.innerHTML = '<tr><td colspan="6" class="text-danger">' + esc(d.message) + '</td></tr>'; return; }
        document.getElementById('metaBloque').textContent = d.meta_min + ' ± ' + d.tolerancia_min;
        carpetasCache = d.carpetas;
        if (!d.carpetas.length) {
            tb.innerHTML = '<tr><td colspan="6" class="text-center text-muted">' + (d.error_ftp ? esc(d.error_ftp) : 'No hay carpetas. Pulsa "Actualizar desde el servidor".') + '</td></tr>';
        } else {
            tb.innerHTML = d.carpetas.map(c => '<tr>' +
                '<td class="radio-nombre"><i class="fas fa-folder text-warning"></i> ' + esc(c.nombre || '(raíz)') + '</td>' +
                '<td class="text-end">' + c.archivos + '</td>' +
                '<td class="text-end">' + esc(c.tamano) + '</td>' +
                '<td class="text-end">' + (c.duracion_seg !== null ? fmtDur(c.duracion_seg) + (c.duracion_completa ? '' : '*') : '—') + '</td>' +
                '<td>' + badgeEstado(c) + '</td>' +
                '<td class="text-end"><button class="btn btn-outline-primary btn-sm" onclick="abrirCarpeta(' + esc(JSON.stringify(c.nombre)) + ')"><i class="fas fa-folder-open"></i></button></td>' +
            '</tr>').join('');
            if (d.error_ftp) tb.insertAdjacentHTML('afterbegin', '<tr><td colspan="6" class="text-danger small">FTP: ' + esc(d.error_ftp) + '</td></tr>');
        }
        const sel = document.getElementById('selCarpeta');
        const actual = sel.value;
        sel.innerHTML = d.carpetas.map(c => '<option value="' + esc(c.nombre) + '">' + esc(c.nombre || '(raíz)') + '</option>').join('');
        if (actual && d.carpetas.some(c => c.nombre === actual)) sel.value = actual;
    });
}
function abrirCarpeta(nombre) {
    document.getElementById('selCarpeta').value = nombre;
    bootstrap.Tab.getOrCreateInstance(document.getElementById('tab-archivos')).show();
    cargarArchivos();
}

/* ---------- Archivos ---------- */
function cargarArchivos() {
    const carpeta = document.getElementById('selCarpeta').value;
    const tb = document.getElementById('tablaArchivos');
    if (carpeta === undefined) return;
    tb.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Cargando…</td></tr>';
    api({ action: 'archivos', carpeta }).then(d => {
        if (!d.success) { tb.innerHTML = '<tr><td colspan="5" class="text-danger">' + esc(d.message) + '</td></tr>'; return; }
        const total = d.archivos.reduce((s, a) => s + (parseFloat(a.duracion_seg) || 0), 0);
        const bytes = d.archivos.reduce((s, a) => s + Number(a.tamano_bytes), 0);
        const c = carpetasCache.find(x => x.nombre === carpeta);
        document.getElementById('resumenCarpeta').innerHTML = d.archivos.length + ' archivos · ' + fmtBytes(bytes) + ' · duración ' + fmtDur(total) + (c ? ' ' + badgeEstado(c) : '');
        if (!d.archivos.length) { tb.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Carpeta vacía</td></tr>'; return; }
        tb.innerHTML = d.archivos.map(a => '<tr>' +
            '<td class="radio-nombre">' + esc(a.nombre) +
                (a.duplicados ? ' <span class="badge bg-danger" title="Contenido idéntico a otro archivo">Duplicado</span>' : '') +
                (a.sha1 === null ? ' <span class="badge bg-light text-muted border">sin indexar</span>' : '') + '</td>' +
            '<td class="text-end text-nowrap">' + esc(a.tamano) + '</td>' +
            '<td class="text-end">' + fmtDur(a.duracion_seg) + '</td>' +
            '<td class="small text-nowrap">' + esc(a.fecha_remota || '') + '</td>' +
            '<td class="text-end">' + (ES_ADMIN ? '<button class="btn btn-outline-danger btn-sm" onclick="eliminarArchivo(' + a.id + ', ' + esc(JSON.stringify(a.nombre)) + ')"><i class="fas fa-trash"></i></button>' : '') + '</td>' +
        '</tr>').join('');
    });
}
function eliminarArchivo(id, nombre) {
    const hacer = () => api({ action: 'eliminar', id }, true).then(d => {
        if (d.success) { cargarArchivos(); cargarCarpetas(); cargarEspacio(); }
        else alerta('error', 'Error', d.message);
    });
    if (typeof Swal === 'undefined') { if (confirm('¿Eliminar ' + nombre + ' del servidor de radio?')) hacer(); return; }
    Swal.fire({ icon: 'warning', title: '¿Eliminar del servidor?', text: nombre + ' se borrará del AutoDJ. No se puede deshacer.', showCancelButton: true, confirmButtonText: 'Eliminar', confirmButtonColor: '#dc3545', cancelButtonText: 'Cancelar' })
        .then(r => { if (r.isConfirmed) hacer(); });
}

/* ---------- Subida (un archivo por petición, con progreso) ---------- */
function subirUno(file, carpeta, fila) {
    return new Promise(resolve => {
        const barra = fila.querySelector('.progress-bar');
        const estado = fila.querySelector('.estado');
        if (file.size > MAX_BYTES) { estado.innerHTML = '<span class="text-danger">Supera el máximo permitido</span>'; return resolve(false); }
        const fd = new FormData();
        fd.append('action', 'subir');
        fd.append('carpeta', carpeta);
        fd.append('archivo', file);
        const xhr = new XMLHttpRequest();
        xhr.open('POST', API);
        xhr.upload.onprogress = e => {
            if (e.lengthComputable) {
                const p = Math.round(e.loaded * 100 / e.total);
                barra.style.width = p + '%';
                if (p === 100) estado.textContent = 'Enviando al servidor de radio…';
            }
        };
        xhr.onload = () => {
            let d; try { d = JSON.parse(xhr.responseText); } catch (e) { d = { success: false, message: 'Respuesta inválida del servidor' }; }
            if (d.success) {
                barra.classList.add('bg-success');
                estado.innerHTML = '<span class="text-success">Subido (' + fmtDur(d.duracion_seg) + ')</span>';
                if (d.espacio) pintarEspacio(d.espacio);
            } else {
                barra.classList.add(d.duplicado ? 'bg-warning' : 'bg-danger');
                estado.innerHTML = '<span class="' + (d.duplicado ? 'text-warning' : 'text-danger') + '">' + esc(d.message) + '</span>';
            }
            resolve(d.success);
        };
        xhr.onerror = () => { estado.innerHTML = '<span class="text-danger">Error de red</span>'; resolve(false); };
        xhr.send(fd);
    });
}
async function subirArchivos() {
    const input = document.getElementById('inputArchivos');
    const carpeta = document.getElementById('selCarpeta').value;
    if (!input.files.length) return alerta('warning', 'Aviso', 'Selecciona uno o más archivos.');
    const cola = document.getElementById('colaSubida');
    cola.innerHTML = '';
    const archivos = Array.from(input.files);
    const filas = archivos.map(f => {
        const div = document.createElement('div');
        div.className = 'mb-1';
        div.innerHTML = '<div class="d-flex justify-content-between small"><span class="radio-nombre">' + esc(f.name) + ' (' + fmtBytes(f.size) + ')</span><span class="estado text-muted">En cola</span></div>' +
            '<div class="progress" style="height:6px"><div class="progress-bar" style="width:0%"></div></div>';
        cola.appendChild(div);
        return div;
    });
    document.getElementById('btnSubir').disabled = true;
    for (let i = 0; i < archivos.length; i++) {
        filas[i].querySelector('.estado').textContent = 'Subiendo…';
        await subirUno(archivos[i], carpeta, filas[i]);
    }
    document.getElementById('btnSubir').disabled = false;
    input.value = '';
    cargarArchivos(); cargarCarpetas(); cargarEspacio();
}

/* ---------- Duplicados ---------- */
function cargarDuplicados() {
    api({ action: 'duplicados' }).then(d => {
        const res = document.getElementById('duplicadosResumen');
        const lista = document.getElementById('duplicadosLista');
        if (!d.success) { res.innerHTML = '<span class="text-danger">' + esc(d.message) + '</span>'; return; }
        res.innerHTML = d.grupos.length
            ? '<strong>' + d.grupos.length + '</strong> grupos de archivos idénticos. Se pueden liberar <strong>' + esc(d.recuperable) + '</strong> dejando una copia de cada uno.'
            : 'No se encontraron archivos idénticos.';
        if (d.sin_indexar) res.innerHTML += ' <span class="text-warning">Faltan ' + d.sin_indexar + ' archivos por indexar; el resultado puede estar incompleto.</span>';
        lista.innerHTML = d.grupos.map(g => '<div class="card mb-2"><div class="card-header py-1 small">' + esc(g[0].nombre) + ' · ' + esc(g[0].tamano) + ' · ' + fmtDur(g[0].duracion_seg) + ' · ' + g.length + ' copias</div>' +
            '<ul class="list-group list-group-flush">' + g.map(a => '<li class="list-group-item py-1 d-flex justify-content-between align-items-center small">' +
                '<span class="radio-nombre">' + esc(a.ruta) + '</span>' +
                (ES_ADMIN ? '<button class="btn btn-outline-danger btn-sm" onclick="eliminarArchivo(' + a.id + ', ' + esc(JSON.stringify(a.ruta)) + ')"><i class="fas fa-trash"></i></button>' : '') +
            '</li>').join('') + '</ul></div>').join('');
    });
}

/* ---------- Actividad ---------- */
function cargarActividad() {
    api({ action: 'auditoria' }).then(d => {
        const tb = document.getElementById('tablaActividad');
        if (!d.success) { tb.innerHTML = '<tr><td colspan="4" class="text-danger">' + esc(d.message) + '</td></tr>'; return; }
        tb.innerHTML = d.registros.length ? d.registros.map(r => '<tr><td class="small text-nowrap">' + esc(r.fecha) + '</td><td>' + esc(r.usuario) + '</td><td>' + esc(r.accion) + '</td><td class="small radio-nombre">' + esc(r.detalle) + '</td></tr>').join('')
            : '<tr><td colspan="4" class="text-center text-muted">Sin actividad registrada</td></tr>';
    });
}

/* ---------- Acciones de administrador ---------- */
function sincronizar() {
    const btn = document.getElementById('btnSincronizar');
    btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Leyendo el servidor…';
    return api({ action: 'sincronizar' }, true).then(d => {
        btn.disabled = false; btn.innerHTML = '<i class="fas fa-sync"></i> Actualizar desde el servidor';
        if (!d.success) return alerta('error', 'Error', d.message);
        pintarEspacio(d.espacio);
        cargarCarpetas();
        if (typeof showSuccessToast === 'function') showSuccessToast(d.archivos + ' audios · ' + d.nuevos + ' nuevos · ' + d.pendientes + ' por indexar');
        return d;
    });
}
async function indexar() {
    const btn = document.getElementById('btnIndexar');
    const prog = document.getElementById('indexarProgreso');
    btn.disabled = true;
    prog.style.display = '';
    prog.textContent = 'Revisando el servidor…';
    const s = await sincronizar();
    if (!s) { btn.disabled = false; return; }
    const total = s.pendientes;
    let pend = total, errores = 0;
    while (pend > 0) {
        prog.textContent = 'Indexando: ' + (total - pend) + ' de ' + total + ' (se descarga cada archivo para calcular su huella y duración)…';
        const d = await api({ action: 'indexar', lote: 2 }, true).catch(() => ({ success: false, message: 'Error de red' }));
        if (!d.success) { prog.innerHTML = '<span class="text-danger">' + esc(d.message) + '</span>'; break; }
        errores += d.errores.length;
        if (d.pendientes >= pend && d.procesados === 0 && !d.errores.length) break;
        pend = d.pendientes;
    }
    if (pend === 0) prog.innerHTML = '<span class="text-success">Catálogo indexado (' + total + ' archivos' + (errores ? ', ' + errores + ' con error' : '') + ').</span>';
    btn.disabled = false;
    cargarCarpetas(); cargarDuplicados();
}
function nuevaCarpeta() {
    Swal.fire({ title: 'Nueva carpeta', input: 'text', inputLabel: 'Nombre (se verá como lista en SonicPanel)', showCancelButton: true, confirmButtonText: 'Crear', cancelButtonText: 'Cancelar' })
        .then(r => {
            if (!r.isConfirmed || !r.value) return;
            api({ action: 'crear_carpeta', nombre: r.value }, true).then(d => {
                alerta(d.success ? 'success' : 'error', d.success ? 'Listo' : 'Error', d.message);
                if (d.success) cargarCarpetas();
            });
        });
}

document.addEventListener('DOMContentLoaded', function () {
    cargarEstado();
    cargarEspacio();
    cargarCarpetas();
    document.getElementById('selCarpeta').addEventListener('change', cargarArchivos);
    document.getElementById('tab-duplicados').addEventListener('shown.bs.tab', cargarDuplicados);
    document.getElementById('tab-actividad').addEventListener('shown.bs.tab', cargarActividad);
    document.getElementById('tab-archivos').addEventListener('shown.bs.tab', () => { if (document.getElementById('selCarpeta').value !== undefined) cargarArchivos(); });
    if (ES_ADMIN) {
        document.getElementById('btnSincronizar').addEventListener('click', sincronizar);
        document.getElementById('btnIndexar').addEventListener('click', indexar);
        document.getElementById('btnSubir').addEventListener('click', subirArchivos);
        document.getElementById('btnNuevaCarpeta').addEventListener('click', nuevaCarpeta);
    }
});
</script>

<?php include '../includes/footer.php'; ?>
