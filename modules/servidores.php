<?php 
require_once dirname(__DIR__) . '/session_config.php';
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/auth_functions.php';

verificarAutenticacion();
verificarAccesoModulo('Servidores');

$esAdministrador = esAdministradorModulo($_SESSION['usuario_id'], 'Servidores');

$successMessage = '';
$errorMessage = '';
if (isset($_SESSION['success'])) {
    $successMessage = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $errorMessage = $_SESSION['error'];
    unset($_SESSION['error']);
}

include '../includes/header.php'; 
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Administración de Servidores</h1>
    <?php if ($esAdministrador): ?>
    <div>
        <button class="btn btn-primary" id="btnNuevoServidor" style="display:none;"><i class="fas fa-plus"></i> Alta de Servidor</button>
        <button class="btn btn-primary" id="btnNuevoTurno" style="display:none;"><i class="fas fa-plus"></i> Nuevo Turno</button>
    </div>
    <?php endif; ?>
</div>

<!-- Pestañas (scroll horizontal en móvil) -->
<div class="nav-tabs-wrapper mb-0">
    <ul class="nav nav-tabs flex-nowrap overflow-auto" id="servidoresTabs" role="tablist" style="-webkit-overflow-scrolling: touch;">
        <li class="nav-item flex-shrink-0" role="presentation">
            <button class="nav-link active" id="tab-servidores" data-bs-toggle="tab" data-bs-target="#panel-servidores" type="button" role="tab"><i class="fas fa-user-friends"></i> Servidores</button>
        </li>
        <li class="nav-item flex-shrink-0" role="presentation">
            <button class="nav-link" id="tab-turnos" data-bs-toggle="tab" data-bs-target="#panel-turnos" type="button" role="tab"><i class="fas fa-calendar-alt"></i> Turnos</button>
        </li>
        <li class="nav-item flex-shrink-0" role="presentation">
            <button class="nav-link" id="tab-asistencias" data-bs-toggle="tab" data-bs-target="#panel-asistencias" type="button" role="tab"><i class="fas fa-clipboard-check"></i> Asistencias</button>
        </li>
    </ul>
</div>

<style>
.nav-tabs-wrapper { border-bottom: 1px solid #dee2e6; }
.nav-tabs-wrapper .nav-tabs { border-bottom: 0; }
.nav-tabs-wrapper .nav-link { white-space: nowrap; }
@media (max-width: 768px) {
    .nav-tabs-wrapper .nav-tabs { padding-bottom: 2px; }
}
.sort-buttons-servidores { display: flex; flex-wrap: wrap; gap: 0; margin-bottom: 1rem; }
.sort-buttons-servidores .btn-group { border: 1px solid #0d6efd; border-radius: 0.375rem; overflow: hidden; }
.sort-buttons-servidores .btn-sort-col { border-radius: 0; border-right: 1px solid #0d6efd; background: #e7f1ff; color: #0d6efd; font-size: 0.9rem; }
.sort-buttons-servidores .btn-sort-col:last-child { border-right: none; }
.sort-buttons-servidores .btn-sort-col:hover { background: #cfe2ff; color: #0a58ca; }
.sort-buttons-servidores .btn-sort-col.active { background: #0d6efd; color: #fff; }
.sort-buttons-servidores .btn-sort-col .sort-arrows { margin-left: 6px; opacity: 0.8; }
.sort-buttons-servidores .btn-sort-col.active .sort-arrows { opacity: 1; }

/* Barra de búsqueda unificada (icono + input + botón limpiar) */
.search-bar-unified { display: flex; align-items: stretch; max-width: 400px; height: 38px; background: #fff; border: 1px solid #86b7fe; border-radius: 0.375rem; overflow: hidden; }
.search-bar-unified:focus-within { border-color: #86b7fe; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15); }
.search-bar-unified .search-bar-icon { display: flex; align-items: center; justify-content: center; padding: 0 12px; background: #f8f9fa; border-right: 1px solid #dee2e6; color: #212529; }
.search-bar-unified .search-bar-icon i { font-size: 0.95rem; }
.search-bar-unified input { flex: 1; border: none; padding: 0.375rem 0.75rem; font-size: 0.9rem; }
.search-bar-unified input:focus { outline: none; box-shadow: none; }
.search-bar-unified .search-bar-clear { display: flex; align-items: center; justify-content: center; padding: 0 10px; background: #fff; border: none; border-left: 1px solid #dc3545; color: #dc3545; cursor: pointer; transition: background .15s, color .15s; }
.search-bar-unified .search-bar-clear:hover { background: #fff5f5; color: #b02a37; }
.search-bar-unified .search-bar-clear:not(.visible) { display: none; }
</style>
<div class="tab-content border border-top-0 p-3 bg-white" id="servidoresTabsContent">
    <!-- Pestaña Servidores -->
    <div class="tab-pane fade show active" id="panel-servidores" role="tabpanel">
        <div class="card shadow mb-4">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="busquedaServidores" class="form-label">Buscar</label>
                        <div class="search-bar-unified" id="wrapBusquedaServidores">
                            <span class="search-bar-icon"><i class="fas fa-search"></i></span>
                            <input type="text" id="busquedaServidores" placeholder="Buscar servidores..." oninput="aplicarFiltroServidores(); toggleClearServidores();">
                            <button type="button" class="search-bar-clear" id="clearBusquedaServidores" title="Limpiar" onclick="limpiarBusquedaServidores()" aria-label="Limpiar búsqueda"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>
                <div class="sort-buttons-servidores">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sort-col" id="btnSortNombres" data-campo="nombres" onclick="ordenarServidoresPor('nombres')">
                            Nombre <span class="sort-arrows"><i class="fas fa-sort"></i></span>
                        </button>
                        <button type="button" class="btn btn-sort-col" id="btnSortApellidos" data-campo="apellidos" onclick="ordenarServidoresPor('apellidos')">
                            Apellidos <span class="sort-arrows"><i class="fas fa-sort"></i></span>
                        </button>
                        <button type="button" class="btn btn-sort-col" id="btnSortFecha" data-campo="fecha" onclick="ordenarServidoresPor('fecha')">
                            Fecha incorporación <span class="sort-arrows"><i class="fas fa-sort"></i></span>
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered" id="tablaServidores">
                        <thead class="table-dark">
                            <tr>
                                <th>ID Persona</th>
                                <th>Nombre</th>
                                <th>Apellidos</th>
                                <th>Fecha incorporación</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyServidores"></tbody>
                    </table>
                </div>
                <nav><ul class="pagination justify-content-center mb-0" id="paginacionServidores"></ul></nav>
            </div>
        </div>
    </div>

    <!-- Pestaña Turnos -->
    <div class="tab-pane fade" id="panel-turnos" role="tabpanel">
        <div class="card shadow mb-4">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="busquedaTurnos" class="form-label">Buscar</label>
                        <div class="search-bar-unified" id="wrapBusquedaTurnos">
                            <span class="search-bar-icon"><i class="fas fa-search"></i></span>
                            <input type="text" id="busquedaTurnos" placeholder="Buscar turnos..." oninput="aplicarFiltroTurnos(); toggleClearTurnos();">
                            <button type="button" class="search-bar-clear" id="clearBusquedaTurnos" title="Limpiar" onclick="limpiarBusquedaTurnos()" aria-label="Limpiar búsqueda"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered" id="tablaTurnos">
                        <thead class="table-dark">
                            <tr>
                                <th>ID Turno</th>
                                <th>Tipo turno</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyTurnos"></tbody>
                    </table>
                </div>
                <nav><ul class="pagination justify-content-center mb-0" id="paginacionTurnos"></ul></nav>
            </div>
        </div>
    </div>

    <!-- Pestaña Asistencias Servidores -->
    <div class="tab-pane fade" id="panel-asistencias" role="tabpanel">
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> Los cambios se registran en <strong>Asistencias de servidores</strong> y, si existe un culto con la misma fecha y tipo, también en <strong>Asistencias de cultos</strong>.
        </div>
        <!-- Filtros (similar a Gestión de Asistencias) -->
        <div class="card shadow mb-4">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                        <label for="filtroAsistFechaDesde" class="form-label">Fecha Desde</label>
                        <input type="date" class="form-control" id="filtroAsistFechaDesde" onchange="aplicarFiltrosAsistencia()">
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                        <label for="filtroAsistFechaHasta" class="form-label">Fecha Hasta</label>
                        <input type="date" class="form-control" id="filtroAsistFechaHasta" onchange="aplicarFiltrosAsistencia()">
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                        <label for="filtroAsistTipoTurno" class="form-label">Tipo de turno</label>
                        <select class="form-select" id="filtroAsistTipoTurno" onchange="aplicarFiltrosAsistencia()">
                            <option value="">Todos los tipos</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                        <label class="form-label d-block">&nbsp;</label>
                        <button class="btn btn-outline-danger w-100" type="button" onclick="limpiarFiltrosAsistencia()" title="Limpiar filtros">
                            <i class="fas fa-times"></i> Limpiar
                        </button>
                    </div>
                </div>
                <div id="estadoFiltrosAsistencia" class="alert alert-info d-none" role="alert">
                    <i class="fas fa-filter"></i> <span id="textoFiltrosAsistencia"></span>
                </div>
            </div>
        </div>
        <!-- Listado de turnos para asistencia -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Listado de turnos para asistencia</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="tablaTurnosAsistencia">
                        <thead>
                            <tr class="table-dark">
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th>Asistentes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyTurnosAsistencia"></tbody>
                    </table>
                </div>
                <nav aria-label="Paginación turnos"><ul class="pagination justify-content-center mb-0" id="paginacionTurnosAsistencia"></ul></nav>
            </div>
        </div>
        <!-- Panel para marcar asistencia del turno seleccionado -->
        <div class="card shadow mb-4" id="cardTomarAsistenciaServidores">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Marcar asistencias de servidores</h6>
                <span class="text-muted small" id="tituloTurnoSeleccionado"></span>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <label for="selectTurnoAsistencia" class="form-label">Turno</label>
                    <select class="form-select" id="selectTurnoAsistencia">
                        <option value="">Seleccionar turno...</option>
                    </select>
                </div>
                <div id="contenedorListaServidoresAsistencia" class="d-none">
                    <div class="mb-2">
                        <input type="text" class="form-control form-control-sm" id="busquedaAsistenciaServidores" placeholder="Buscar servidor..." style="max-width: 300px;">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-dark">
                                <tr>
                                    <th class="text-center" style="width: 60px;">✓</th>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Apellidos</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyServidoresAsistencia"></tbody>
                        </table>
                    </div>
                </div>
                <div id="sinTurnoAsistencia" class="text-muted py-3">Seleccione un turno de la lista superior o en el desplegable para marcar asistencias.</div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ver / Alta Servidor -->
<div class="modal fade" id="modalServidor" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalServidorTitle">Servidor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalServidorBody"></div>
        </div>
    </div>
</div>

<!-- Modal Alta Servidor (formulario) -->
<div class="modal fade" id="modalAltaServidor" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Alta de Servidor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAltaServidor">
                <div class="modal-body">
                    <input type="hidden" name="action" value="alta_servidor">
                    <input type="hidden" name="id_persona" id="altaIdPersona" value="">
                    <div class="mb-3">
                        <label for="buscarPersona" class="form-label">Buscar persona *</label>
                        <input type="text" class="form-control" id="buscarPersona" placeholder="Escriba nombre, apellidos o ID para buscar..." autocomplete="off">
                        <small class="text-muted">Solo aparecen personas que no son servidores activos.</small>
                        <div id="resultadosBusquedaPersona" class="list-group mt-2 border rounded" style="max-height: 220px; overflow-y: auto; display: none;"></div>
                        <div id="personaSeleccionadaAlta" class="mt-2 text-success fw-bold" style="display: none;"></div>
                    </div>
                    <div class="mb-3">
                        <label for="altaFechaIncorporacion" class="form-label">Fecha de incorporación *</label>
                        <input type="date" class="form-control" name="fecha_incorporacion" id="altaFechaIncorporacion" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitAltaServidor" disabled>Dar de alta</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Turno (crear/ver/actualizar) -->
<div class="modal fade" id="modalTurno" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTurnoTitle">Turno</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTurno">
                <div class="modal-body">
                    <input type="hidden" name="action" id="turnoAction" value="crear_turno">
                    <input type="hidden" name="id" id="turnoId" value="">
                    <div class="mb-3">
                        <label for="turnoTipo" class="form-label">Tipo de turno *</label>
                        <select class="form-select" name="tipo_turno" id="turnoTipo" required>
                            <option value="">Seleccionar...</option>
                            <option value="Estudio Bíblico">Estudio Bíblico</option>
                            <option value="Oración">Oración</option>
                            <option value="Central">Central</option>
                            <option value="Acción de Gracias">Acción de Gracias</option>
                            <option value="Hageo">Hageo</option>
                            <option value="Aseo">Aseo</option>
                            <option value="Operativo Evangelista">Operativo Evangelista</option>
                            <option value="Otro">Otro</option>
                        </select>
                        <small class="text-muted">Para Estudio Bíblico, Oración, Central, Acción de Gracias, Hageo u Otro debe existir primero un culto con la misma fecha y tipo. Aseo y Operativo Evangelista se pueden crear de forma independiente.</small>
                    </div>
                    <div class="mb-3">
                        <label for="turnoFecha" class="form-label">Fecha *</label>
                        <input type="date" class="form-control" name="fecha_turno" id="turnoFecha" required>
                    </div>
                    <div class="mb-3">
                        <label for="turnoObservaciones" class="form-label">Observaciones</label>
                        <textarea class="form-control" name="observaciones" id="turnoObservaciones" rows="2"></textarea>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label">Servidores asignados</label>
                        <div class="row g-2 mb-2">
                            <div class="col-md-5">
                                <select class="form-select form-select-sm" id="turnoServidorSelect">
                                    <option value="">Seleccionar servidor...</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" id="turnoRolSelect">
                                    <option value="">Rol...</option>
                                    <option value="Pasillo">Pasillo</option>
                                    <option value="Puerta">Puerta</option>
                                    <option value="Altar">Altar</option>
                                    <option value="Negocio">Negocio</option>
                                    <option value="Aseo">Aseo</option>
                                    <option value="Evangelismo">Evangelismo</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btnAgregarServidorTurno"><i class="fas fa-plus"></i> Agregar</button>
                            </div>
                        </div>
                        <ul class="list-group list-group-flush" id="listaAsignadosTurno" style="max-height: 180px; overflow-y: auto;"></ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardarTurno">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ver Turno (solo lectura) -->
<div class="modal fade" id="modalVerTurno" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalle del turno</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalVerTurnoBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="btnEditarTurnoDesdeVer">Actualizar</button>
            </div>
        </div>
    </div>
</div>

<script>
const esAdministrador = <?php echo $esAdministrador ? 'true' : 'false'; ?>;
const ELEM_POR_PAGINA = 10;
let datosServidores = [], datosTurnos = [], datosAsistencias = [];
let paginaServidores = 1, paginaTurnos = 1;
let filtroServidores = '', filtroTurnos = '';
let sortCampoServidores = 'apellidos', sortDirServidores = 'asc';

document.addEventListener('DOMContentLoaded', function() {
    actualizarIconosSortServidores();
});

function mostrarBtnAccion() {
    const tabActivo = document.querySelector('#servidoresTabs .nav-link.active');
    const btnServidor = document.getElementById('btnNuevoServidor');
    const btnTurno = document.getElementById('btnNuevoTurno');
    if (!btnServidor || !btnTurno) return;
    if (tabActivo && tabActivo.id === 'tab-servidores') {
        btnServidor.style.display = esAdministrador ? 'inline-block' : 'none';
        btnTurno.style.display = 'none';
    } else if (tabActivo && tabActivo.id === 'tab-turnos') {
        btnServidor.style.display = 'none';
        btnTurno.style.display = esAdministrador ? 'inline-block' : 'none';
    } else {
        btnServidor.style.display = 'none';
        btnTurno.style.display = 'none';
    }
}

document.querySelectorAll('#servidoresTabs button[data-bs-toggle="tab"]').forEach(function(btn) {
    btn.addEventListener('shown.bs.tab', function() {
        mostrarBtnAccion();
        if (this.id === 'tab-servidores') cargarServidores();
        if (this.id === 'tab-turnos') cargarTurnos();
        if (this.id === 'tab-asistencias') {
            inicializarFechasFiltroAsistencia();
            cargarTurnosParaAsistenciaListado();
            cargarTurnosParaAsistencia();
        }
    });
});

document.getElementById('btnNuevoServidor').addEventListener('click', function() {
    document.getElementById('buscarPersona').value = '';
    document.getElementById('altaIdPersona').value = '';
    document.getElementById('personaSeleccionadaAlta').style.display = 'none';
    document.getElementById('personaSeleccionadaAlta').textContent = '';
    document.getElementById('resultadosBusquedaPersona').style.display = 'none';
    document.getElementById('resultadosBusquedaPersona').innerHTML = '';
    document.getElementById('btnSubmitAltaServidor').disabled = true;
    document.getElementById('altaFechaIncorporacion').value = new Date().toISOString().slice(0,10);
    new bootstrap.Modal(document.getElementById('modalAltaServidor')).show();
    document.getElementById('buscarPersona').focus();
});

const ROLES_TURNO = ['Pasillo', 'Puerta', 'Altar', 'Negocio', 'Aseo', 'Evangelismo', 'Otro'];
let asignacionesTurno = [];
let servidoresActivosTurno = [];

document.getElementById('btnNuevoTurno').addEventListener('click', function() {
    document.getElementById('formTurno').reset();
    document.getElementById('turnoAction').value = 'crear_turno';
    document.getElementById('turnoId').value = '';
    document.getElementById('modalTurnoTitle').textContent = 'Nuevo Turno';
    document.getElementById('turnoFecha').value = new Date().toISOString().slice(0,10);
    asignacionesTurno = [];
    renderListaAsignadosTurno();
    cargarServidoresActivosParaTurno();
    new bootstrap.Modal(document.getElementById('modalTurno')).show();
});

function cargarServidoresActivosParaTurno() {
    fetch('servidores_actions.php?action=servidores_activos')
        .then(r => r.json())
        .then(data => {
            servidoresActivosTurno = data.success ? (data.servidores || []) : [];
            const sel = document.getElementById('turnoServidorSelect');
            const yaAsignados = asignacionesTurno.map(function(a) { return a.id_persona; });
            sel.innerHTML = '<option value="">Seleccionar servidor...</option>';
            servidoresActivosTurno.forEach(function(s) {
                if (yaAsignados.indexOf(s.ID_PERSONA) !== -1) return;
                const opt = document.createElement('option');
                opt.value = s.ID_PERSONA;
                opt.textContent = (s.NOMBRES || '') + ' ' + (s.APELLIDO_PATERNO || '') + ' ' + (s.APELLIDO_MATERNO || '');
                sel.appendChild(opt);
            });
        })
        .catch(function() {});
}

function renderListaAsignadosTurno() {
    const ul = document.getElementById('listaAsignadosTurno');
    ul.innerHTML = '';
    asignacionesTurno.forEach(function(a, idx) {
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center py-2';
        li.innerHTML = '<span>' + (a.nombre || '') + ' — <strong>' + (a.rol || '') + '</strong></span>' +
            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="quitarAsignadoTurno(' + idx + ')" title="Quitar"><i class="fas fa-times"></i></button>';
        ul.appendChild(li);
    });
}

function quitarAsignadoTurno(idx) {
    asignacionesTurno.splice(idx, 1);
    renderListaAsignadosTurno();
    cargarServidoresActivosParaTurno();
}

document.getElementById('btnAgregarServidorTurno').addEventListener('click', function() {
    const selServ = document.getElementById('turnoServidorSelect');
    const selRol = document.getElementById('turnoRolSelect');
    const idPersona = parseInt(selServ.value, 10);
    const rol = (selRol.value || '').trim();
    if (!idPersona || !rol) return;
    const nombre = selServ.options[selServ.selectedIndex].text;
    const existente = asignacionesTurno.findIndex(function(a) { return a.id_persona === idPersona; });
    if (existente !== -1) asignacionesTurno[existente] = { id_persona: idPersona, nombre: nombre, rol: rol };
    else asignacionesTurno.push({ id_persona: idPersona, nombre: nombre, rol: rol });
    renderListaAsignadosTurno();
    cargarServidoresActivosParaTurno();
    selServ.value = '';
    selRol.value = '';
});

let timeoutBusquedaPersona = null;
document.getElementById('buscarPersona').addEventListener('input', function() {
    const q = this.value.trim();
    document.getElementById('altaIdPersona').value = '';
    document.getElementById('personaSeleccionadaAlta').style.display = 'none';
    document.getElementById('btnSubmitAltaServidor').disabled = true;
    clearTimeout(timeoutBusquedaPersona);
    if (q.length < 2) {
        document.getElementById('resultadosBusquedaPersona').style.display = 'none';
        document.getElementById('resultadosBusquedaPersona').innerHTML = '';
        return;
    }
    timeoutBusquedaPersona = setTimeout(function() {
        fetch('servidores_actions.php?action=buscar_personas&q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                const div = document.getElementById('resultadosBusquedaPersona');
                div.innerHTML = '';
                if (!data.success || !data.personas || data.personas.length === 0) {
                    div.innerHTML = '<div class="list-group-item text-muted">No se encontraron personas</div>';
                    div.style.display = 'block';
                    return;
                }
                data.personas.forEach(p => {
                    const nombreCompleto = (p.NOMBRES || '') + ' ' + (p.APELLIDO_PATERNO || '') + ' ' + (p.APELLIDO_MATERNO || '');
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action text-start';
                    item.textContent = 'ID ' + p.ID + ' — ' + nombreCompleto.trim();
                    item.dataset.id = p.ID;
                    item.dataset.nombre = nombreCompleto.trim();
                    item.addEventListener('click', function() {
                        document.getElementById('altaIdPersona').value = this.dataset.id;
                        document.getElementById('buscarPersona').value = '';
                        document.getElementById('personaSeleccionadaAlta').textContent = '✓ ' + this.dataset.nombre;
                        document.getElementById('personaSeleccionadaAlta').style.display = 'block';
                        document.getElementById('resultadosBusquedaPersona').style.display = 'none';
                        document.getElementById('resultadosBusquedaPersona').innerHTML = '';
                        document.getElementById('btnSubmitAltaServidor').disabled = false;
                    });
                    div.appendChild(item);
                });
                div.style.display = 'block';
            })
            .catch(() => {
                document.getElementById('resultadosBusquedaPersona').innerHTML = '<div class="list-group-item text-danger">Error al buscar</div>';
                document.getElementById('resultadosBusquedaPersona').style.display = 'block';
            });
    }, 300);
});
document.getElementById('modalAltaServidor').addEventListener('hidden.bs.modal', function() {
    document.getElementById('buscarPersona').value = '';
    document.getElementById('altaIdPersona').value = '';
    document.getElementById('resultadosBusquedaPersona').innerHTML = '';
});

function cargarServidores() {
    const tbody = document.getElementById('tbodyServidores');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center"><span class="spinner-border spinner-border-sm"></span> Cargando...</td></tr>';
    fetch('servidores_actions.php?action=listar_servidores')
        .then(r => r.json())
        .then(data => {
            datosServidores = data.success ? (data.servidores || []) : [];
            paginaServidores = 1;
            aplicarFiltroServidores();
        })
        .catch(() => {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error al cargar</td></tr>';
        });
}

function getListaServidoresFiltrada() {
    const busqueda = (document.getElementById('busquedaServidores') && document.getElementById('busquedaServidores').value || '').toLowerCase().trim();
    if (!busqueda) return datosServidores.slice();
    return datosServidores.filter(s => {
        const nombre = ((s.NOMBRES || '') + ' ' + (s.APELLIDO_PATERNO || '') + ' ' + (s.APELLIDO_MATERNO || '')).toLowerCase();
        const id = String(s.ID_PERSONA || '');
        return nombre.indexOf(busqueda) !== -1 || id.indexOf(busqueda) !== -1;
    });
}

function ordenarListaServidores(lista) {
    const dir = sortDirServidores === 'asc' ? 1 : -1;
    const cmp = (a, b) => {
        let vA, vB;
        if (sortCampoServidores === 'nombres') {
            vA = (a.NOMBRES || '').toLowerCase();
            vB = (b.NOMBRES || '').toLowerCase();
            if (vA !== vB) return (vA < vB ? -1 : 1) * dir;
            vA = (a.APELLIDO_PATERNO || '') + (a.APELLIDO_MATERNO || '');
            vB = (b.APELLIDO_PATERNO || '') + (b.APELLIDO_MATERNO || '');
        } else if (sortCampoServidores === 'apellidos') {
            vA = (a.APELLIDO_PATERNO || '') + ' ' + (a.APELLIDO_MATERNO || '') + ' ' + (a.NOMBRES || '');
            vB = (b.APELLIDO_PATERNO || '') + ' ' + (b.APELLIDO_MATERNO || '') + ' ' + (b.NOMBRES || '');
            vA = vA.toLowerCase(); vB = vB.toLowerCase();
        } else {
            vA = a.FECHA_INCORPORACION || '';
            vB = b.FECHA_INCORPORACION || '';
        }
        if (sortCampoServidores === 'fecha') {
            if (!vA && !vB) return 0;
            if (!vA) return dir;
            if (!vB) return -dir;
            return (vA < vB ? -1 : vA > vB ? 1 : 0) * dir;
        }
        return (vA < vB ? -1 : vA > vB ? 1 : 0) * dir;
    };
    return lista.slice().sort(cmp);
}

function aplicarFiltroServidores() {
    const busqueda = (document.getElementById('busquedaServidores').value || '').toLowerCase().trim();
    filtroServidores = busqueda;
    const filtrados = getListaServidoresFiltrada();
    const ordenados = ordenarListaServidores(filtrados);
    renderTablaServidores(ordenados);
    actualizarIconosSortServidores();
}

function toggleClearServidores() {
    const input = document.getElementById('busquedaServidores');
    const btn = document.getElementById('clearBusquedaServidores');
    if (btn) btn.classList.toggle('visible', (input && input.value.trim()) !== '');
}

function limpiarBusquedaServidores() {
    const input = document.getElementById('busquedaServidores');
    if (input) { input.value = ''; input.focus(); }
    toggleClearServidores();
    aplicarFiltroServidores();
}

function toggleClearTurnos() {
    const input = document.getElementById('busquedaTurnos');
    const btn = document.getElementById('clearBusquedaTurnos');
    if (btn) btn.classList.toggle('visible', (input && input.value.trim()) !== '');
}

function limpiarBusquedaTurnos() {
    const input = document.getElementById('busquedaTurnos');
    if (input) { input.value = ''; input.focus(); }
    toggleClearTurnos();
    aplicarFiltroTurnos();
}

function actualizarIconosSortServidores() {
    ['nombres', 'apellidos', 'fecha'].forEach(campo => {
        const btn = document.getElementById('btnSort' + (campo === 'nombres' ? 'Nombres' : campo === 'apellidos' ? 'Apellidos' : 'Fecha'));
        if (!btn) return;
        const span = btn.querySelector('.sort-arrows');
        const activo = sortCampoServidores === campo;
        btn.classList.toggle('active', activo);
        if (span) {
            span.innerHTML = activo
                ? (sortDirServidores === 'asc' ? '<i class="fas fa-sort-up"></i>' : '<i class="fas fa-sort-down"></i>')
                : '<i class="fas fa-sort"></i>';
        }
    });
}

function ordenarServidoresPor(campo) {
    if (sortCampoServidores === campo) sortDirServidores = sortDirServidores === 'asc' ? 'desc' : 'asc';
    else { sortCampoServidores = campo; sortDirServidores = 'asc'; }
    aplicarFiltroServidores();
}

function renderTablaServidores(lista) {
    const tbody = document.getElementById('tbodyServidores');
    const totalPag = Math.ceil(lista.length / ELEM_POR_PAGINA);
    const inicio = (paginaServidores - 1) * ELEM_POR_PAGINA;
    const pag = lista.slice(inicio, inicio + ELEM_POR_PAGINA);
    tbody.innerHTML = '';
    if (pag.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay registros</td></tr>';
        document.getElementById('paginacionServidores').innerHTML = '';
        return;
    }
    pag.forEach(s => {
        const tr = document.createElement('tr');
        const apellidos = [s.APELLIDO_PATERNO, s.APELLIDO_MATERNO].filter(Boolean).join(' ');
        const estado = s.ESTADO == 1 ? 'Activo' : 'Baja';
        const fechaInc = s.FECHA_INCORPORACION ? new Date(s.FECHA_INCORPORACION + 'T00:00:00').toLocaleDateString('es-CL') : '-';
        const btnBaja = (s.ESTADO == 1 && esAdministrador) ? '<button class="btn btn-sm btn-warning me-1" onclick="darBajaServidor(' + s.ID + ')" title="Dar de baja"><i class="fas fa-user-minus"></i></button>' : '';
        const btnAltaNueva = (s.ESTADO != 1 && esAdministrador) ? '<button class="btn btn-sm btn-success me-1" onclick="darAltaNuevaServidor(' + s.ID + ')" title="Dar de alta nuevamente"><i class="fas fa-user-plus"></i> Dar de alta</button>' : '';
        const btnBorrar = esAdministrador ? '<button class="btn btn-sm btn-danger" onclick="borrarServidor(' + s.ID + ')" title="Borrar"><i class="fas fa-trash"></i></button>' : '';
        tr.innerHTML = '<td>' + (s.ID_PERSONA || '') + '</td><td>' + (s.NOMBRES || '') + '</td><td>' + apellidos + '</td><td>' + fechaInc + '</td><td>' + estado + '</td><td>' +
            '<button class="btn btn-sm btn-info me-1" onclick="verServidor(' + s.ID + ')" title="Ver"><i class="fas fa-eye"></i></button>' + btnBaja + btnAltaNueva + btnBorrar + '</td>';
        tbody.appendChild(tr);
    });
    let pagHtml = '';
    if (paginaServidores > 1) pagHtml += '<li class="page-item"><a class="page-link" href="#" onclick="irPaginaServidores(' + (paginaServidores - 1) + '); return false;">Anterior</a></li>';
    for (let i = 1; i <= totalPag; i++) {
        if (i === 1 || i === totalPag || (i >= paginaServidores - 2 && i <= paginaServidores + 2))
            pagHtml += '<li class="page-item' + (i === paginaServidores ? ' active' : '') + '"><a class="page-link" href="#" onclick="irPaginaServidores(' + i + '); return false;">' + i + '</a></li>';
    }
    if (paginaServidores < totalPag) pagHtml += '<li class="page-item"><a class="page-link" href="#" onclick="irPaginaServidores(' + (paginaServidores + 1) + '); return false;">Siguiente</a></li>';
    document.getElementById('paginacionServidores').innerHTML = pagHtml;
}

function irPaginaServidores(p) {
    const lista = ordenarListaServidores(getListaServidoresFiltrada());
    const totalPag = Math.ceil(lista.length / ELEM_POR_PAGINA);
    if (p < 1 || p > totalPag) return;
    paginaServidores = p;
    aplicarFiltroServidores();
}

function verServidor(id) {
    fetch('servidores_actions.php?action=ver_servidor&id=' + id)
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById('modalServidorBody');
            const title = document.getElementById('modalServidorTitle');
            if (!data.success) { body.innerHTML = '<p class="text-danger">' + (data.message || 'Error') + '</p>'; return; }
            const s = data.servidor;
            const apellidos = [s.APELLIDO_PATERNO, s.APELLIDO_MATERNO].filter(Boolean).join(' ');
            title.textContent = 'Servidor: ' + (s.NOMBRES || '') + ' ' + apellidos;
            body.innerHTML = '<p><strong>ID Persona:</strong> ' + (s.ID_PERSONA || '') + '</p>' +
                '<p><strong>Nombre:</strong> ' + (s.NOMBRES || '') + '</p>' +
                '<p><strong>Apellidos:</strong> ' + apellidos + '</p>' +
                '<p><strong>Fecha incorporación:</strong> ' + (s.FECHA_INCORPORACION ? new Date(s.FECHA_INCORPORACION + 'T00:00:00').toLocaleDateString('es-CL') : '-') + '</p>' +
                '<p><strong>Fecha baja:</strong> ' + (s.FECHA_BAJA ? new Date(s.FECHA_BAJA + 'T00:00:00').toLocaleDateString('es-CL') : '-') + '</p>' +
                '<p><strong>Estado:</strong> ' + (s.ESTADO == 1 ? 'Activo' : 'Baja') + '</p>';
            new bootstrap.Modal(document.getElementById('modalServidor')).show();
        });
}

function darBajaServidor(id) {
    if (typeof Swal === 'undefined') { if (confirm('¿Dar de baja a este servidor?')) enviarBaja(id); return; }
    Swal.fire({ icon: 'warning', title: '¿Dar de baja?', text: 'Se registrará la fecha de baja.', showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'Cancelar' })
        .then(r => { if (r.isConfirmed) enviarBaja(id); });
}

function enviarBaja(id) {
    const form = document.createElement('form');
    form.method = 'POST'; form.action = 'servidores_actions.php';
    const a = document.createElement('input'); a.name = 'action'; a.value = 'baja_servidor'; form.appendChild(a);
    const b = document.createElement('input'); b.name = 'id'; b.value = id; form.appendChild(b);
    document.body.appendChild(form); form.submit();
}

function borrarServidor(id) {
    if (typeof Swal === 'undefined') {
        if (confirm('¿Eliminar este servidor? Se quitará el registro y sus asignaciones a turnos y asistencias de servidores. Esta acción no se puede deshacer.')) enviarBorrarServidor(id);
        return;
    }
    Swal.fire({
        icon: 'warning',
        title: '¿Borrar servidor?',
        text: 'Se eliminará el registro y sus asignaciones a turnos y asistencias. Esta acción no se puede deshacer.',
        showCancelButton: true,
        confirmButtonText: 'Sí, borrar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545'
    }).then(function(r) { if (r.isConfirmed) enviarBorrarServidor(id); });
}

function enviarBorrarServidor(id) {
    const form = document.createElement('form');
    form.method = 'POST'; form.action = 'servidores_actions.php';
    const a = document.createElement('input'); a.name = 'action'; a.value = 'borrar_servidor'; form.appendChild(a);
    const b = document.createElement('input'); b.name = 'id'; b.value = id; form.appendChild(b);
    document.body.appendChild(form); form.submit();
}

document.getElementById('formAltaServidor').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!document.getElementById('altaIdPersona').value) {
        if (typeof Swal !== 'undefined') Swal.fire('Aviso', 'Debe buscar y seleccionar una persona.', 'warning');
        else alert('Debe buscar y seleccionar una persona.');
        return;
    }
    const fd = new FormData(this);
    fetch('servidores_actions.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('modalAltaServidor')).hide();
                cargarServidores();
                if (typeof Swal !== 'undefined') Swal.fire('Éxito', data.message || 'Servidor dado de alta.', 'success');
                else alert(data.message || 'Servidor dado de alta.');
            } else {
                if (typeof Swal !== 'undefined') Swal.fire('Error', data.message || 'Error', 'error');
                else alert(data.message || 'Error');
            }
        })
        .catch(() => { if (typeof Swal !== 'undefined') Swal.fire('Error', 'Error de conexión', 'error'); else alert('Error de conexión'); });
});

function darAltaNuevaServidor(id) {
    if (typeof Swal === 'undefined') { if (confirm('¿Dar de alta nuevamente a este servidor?')) enviarAltaNueva(id); return; }
    Swal.fire({ icon: 'question', title: '¿Dar de alta nuevamente?', text: 'El servidor volverá a estado activo.', showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'Cancelar' })
        .then(r => { if (r.isConfirmed) enviarAltaNueva(id); });
}
function enviarAltaNueva(id) {
    const form = document.createElement('form');
    form.method = 'POST'; form.action = 'servidores_actions.php';
    const a = document.createElement('input'); a.name = 'action'; a.value = 'alta_nueva_servidor'; form.appendChild(a);
    const b = document.createElement('input'); b.name = 'id'; b.value = id; form.appendChild(b);
    document.body.appendChild(form); form.submit();
}

// Turnos
function cargarTurnos() {
    const tbody = document.getElementById('tbodyTurnos');
    tbody.innerHTML = '<tr><td colspan="4" class="text-center"><span class="spinner-border spinner-border-sm"></span> Cargando...</td></tr>';
    fetch('servidores_actions.php?action=listar_turnos')
        .then(r => r.json())
        .then(data => {
            datosTurnos = data.success ? (data.turnos || []) : [];
            paginaTurnos = 1;
            aplicarFiltroTurnos();
        })
        .catch(() => { tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error al cargar</td></tr>'; });
}

function aplicarFiltroTurnos() {
    const busqueda = (document.getElementById('busquedaTurnos').value || '').toLowerCase().trim();
    filtroTurnos = busqueda;
    const filtrados = !busqueda ? datosTurnos : datosTurnos.filter(t => {
        const tipo = (t.TIPO_TURNO || '').toLowerCase();
        const fecha = (t.FECHA_TURNO || '').toLowerCase();
        return tipo.indexOf(busqueda) !== -1 || fecha.indexOf(busqueda) !== -1;
    });
    renderTablaTurnos(filtrados);
}

function renderTablaTurnos(lista) {
    const tbody = document.getElementById('tbodyTurnos');
    const totalPag = Math.ceil(lista.length / ELEM_POR_PAGINA);
    const inicio = (paginaTurnos - 1) * ELEM_POR_PAGINA;
    const pag = lista.slice(inicio, inicio + ELEM_POR_PAGINA);
    tbody.innerHTML = '';
    if (pag.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center">No hay turnos</td></tr>';
        document.getElementById('paginacionTurnos').innerHTML = '';
        return;
    }
    pag.forEach(t => {
        const tr = document.createElement('tr');
        const fecha = t.FECHA_TURNO ? new Date(t.FECHA_TURNO + 'T00:00:00').toLocaleDateString('es-CL') : '-';
        tr.innerHTML = '<td>' + (t.ID || '') + '</td><td>' + (t.TIPO_TURNO || '') + '</td><td>' + fecha + '</td><td>' +
            '<button class="btn btn-sm btn-info me-1" onclick="verTurno(' + t.ID + ')" title="Ver"><i class="fas fa-eye"></i></button>' +
            (esAdministrador ? '<button class="btn btn-sm btn-primary" onclick="editarTurno(' + t.ID + ')" title="Actualizar"><i class="fas fa-edit"></i></button>' : '') + '</td>';
        tbody.appendChild(tr);
    });
    let pagHtml = '';
    if (paginaTurnos > 1) pagHtml += '<li class="page-item"><a class="page-link" href="#" onclick="irPaginaTurnos(' + (paginaTurnos - 1) + '); return false;">Anterior</a></li>';
    for (let i = 1; i <= totalPag; i++) {
        if (i === 1 || i === totalPag || (i >= paginaTurnos - 2 && i <= paginaTurnos + 2))
            pagHtml += '<li class="page-item' + (i === paginaTurnos ? ' active' : '') + '"><a class="page-link" href="#" onclick="irPaginaTurnos(' + i + '); return false;">' + i + '</a></li>';
    }
    if (paginaTurnos < totalPag) pagHtml += '<li class="page-item"><a class="page-link" href="#" onclick="irPaginaTurnos(' + (paginaTurnos + 1) + '); return false;">Siguiente</a></li>';
    document.getElementById('paginacionTurnos').innerHTML = pagHtml;
}

function irPaginaTurnos(p) {
    const lista = !filtroTurnos ? datosTurnos : datosTurnos.filter(t => (t.TIPO_TURNO || '').toLowerCase().indexOf(filtroTurnos) !== -1 || (t.FECHA_TURNO || '').toLowerCase().indexOf(filtroTurnos) !== -1);
    const totalPag = Math.ceil(lista.length / ELEM_POR_PAGINA);
    if (p < 1 || p > totalPag) return;
    paginaTurnos = p;
    aplicarFiltroTurnos();
}

function verTurno(id) {
    fetch('servidores_actions.php?action=ver_turno&id=' + id)
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById('modalVerTurnoBody');
            if (!data.success) { body.innerHTML = '<p class="text-danger">' + (data.message || 'Error') + '</p>'; return; }
            const t = data.turno;
            let html = '<p><strong>ID:</strong> ' + (t.ID || '') + '</p><p><strong>Tipo:</strong> ' + (t.TIPO_TURNO || '') + '</p><p><strong>Fecha:</strong> ' + (t.FECHA_TURNO ? new Date(t.FECHA_TURNO + 'T00:00:00').toLocaleDateString('es-CL') : '-') + '</p><p><strong>Observaciones:</strong> ' + (t.OBSERVACIONES || '-') + '</p>';
            if (t.asignados && t.asignados.length > 0) {
                html += '<p class="mb-1"><strong>Servidores asignados:</strong></p><ul class="list-group list-group-flush small">';
                t.asignados.forEach(function(a) {
                    const nombre = (a.NOMBRES || '') + ' ' + (a.APELLIDO_PATERNO || '') + ' ' + (a.APELLIDO_MATERNO || '');
                    html += '<li class="list-group-item py-1">' + nombre.trim() + ' — ' + (a.ROL || '') + '</li>';
                });
                html += '</ul>';
            }
            body.innerHTML = html;
            document.getElementById('btnEditarTurnoDesdeVer').onclick = function() { bootstrap.Modal.getInstance(document.getElementById('modalVerTurno')).hide(); editarTurno(id); };
            new bootstrap.Modal(document.getElementById('modalVerTurno')).show();
        });
}

function editarTurno(id) {
    fetch('servidores_actions.php?action=ver_turno&id=' + id)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const t = data.turno;
            document.getElementById('turnoAction').value = 'actualizar_turno';
            document.getElementById('turnoId').value = t.ID;
            document.getElementById('turnoTipo').value = t.TIPO_TURNO || '';
            document.getElementById('turnoFecha').value = t.FECHA_TURNO || '';
            document.getElementById('turnoObservaciones').value = t.OBSERVACIONES || '';
            document.getElementById('modalTurnoTitle').textContent = 'Actualizar turno';
            asignacionesTurno = (t.asignados || []).map(function(a) {
                const nombre = (a.NOMBRES || '') + ' ' + (a.APELLIDO_PATERNO || '') + ' ' + (a.APELLIDO_MATERNO || '');
                return { id_persona: parseInt(a.ID_PERSONA, 10), nombre: nombre.trim(), rol: a.ROL || '' };
            });
            renderListaAsignadosTurno();
            cargarServidoresActivosParaTurno();
            new bootstrap.Modal(document.getElementById('modalTurno')).show();
        });
}

document.getElementById('formTurno').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    asignacionesTurno.forEach(function(a) {
        fd.append('asignaciones_id_persona[]', a.id_persona);
        fd.append('asignaciones_rol[]', a.rol);
    });
    fetch('servidores_actions.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('modalTurno')).hide();
                cargarTurnos();
                if (typeof Swal !== 'undefined') Swal.fire('Éxito', data.message || 'Guardado.', 'success');
                else alert(data.message || 'Guardado.');
            } else {
                if (typeof Swal !== 'undefined') Swal.fire('Error', data.message || 'Error', 'error');
                else alert(data.message || 'Error');
            }
        })
        .catch(() => {});
});

let datosServidoresAsistenciaTurno = [];
let idTurnoAsistenciaActual = 0;
let datosTurnosAsistencia = [];
let tiposTurnoAsistencia = [];
let paginaTurnosAsistencia = 1;
const ELEM_POR_PAGINA_ASIST = 10;

function inicializarFechasFiltroAsistencia() {
    const hoy = new Date();
    const haceUnMes = new Date();
    haceUnMes.setMonth(haceUnMes.getMonth() - 1);
    const desde = document.getElementById('filtroAsistFechaDesde');
    const hasta = document.getElementById('filtroAsistFechaHasta');
    if (desde && !desde.value) desde.value = haceUnMes.toISOString().slice(0, 10);
    if (hasta && !hasta.value) hasta.value = hoy.toISOString().slice(0, 10);
}

function cargarTurnosParaAsistenciaListado() {
    const desde = document.getElementById('filtroAsistFechaDesde');
    const hasta = document.getElementById('filtroAsistFechaHasta');
    const tipo = document.getElementById('filtroAsistTipoTurno');
    let fDesde = (desde && desde.value) ? desde.value.trim() : '';
    let fHasta = (hasta && hasta.value) ? hasta.value.trim() : '';
    if (!fDesde) {
        const d = new Date(); d.setMonth(d.getMonth() - 1);
        fDesde = d.toISOString().slice(0, 10);
        if (desde) desde.value = fDesde;
    }
    if (!fHasta) {
        fHasta = new Date().toISOString().slice(0, 10);
        if (hasta) hasta.value = fHasta;
    }
    const tbody = document.getElementById('tbodyTurnosAsistencia');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center"><span class="spinner-border spinner-border-sm"></span> Cargando...</td></tr>';
    let url = 'servidores_actions.php?action=listar_turnos_para_asistencia&filtro_fecha_desde=' + encodeURIComponent(fDesde) + '&filtro_fecha_hasta=' + encodeURIComponent(fHasta);
    if (tipo && tipo.value) url += '&filtro_tipo=' + encodeURIComponent(tipo.value);
    fetch(url)
        .then(r => r.json())
        .then(data => {
            datosTurnosAsistencia = data.success ? (data.turnos || []) : [];
            tiposTurnoAsistencia = data.success ? (data.tipos || []) : [];
            paginaTurnosAsistencia = 1;
            llenarSelectTiposTurnoAsistencia();
            renderTurnosAsistencia();
            actualizarEstadoFiltrosAsistencia();
        })
        .catch(function() {
            if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error al cargar</td></tr>';
        });
}

function llenarSelectTiposTurnoAsistencia() {
    const select = document.getElementById('filtroAsistTipoTurno');
    if (!select) return;
    const val = select.value;
    select.innerHTML = '<option value="">Todos los tipos</option>';
    tiposTurnoAsistencia.forEach(function(t) {
        const opt = document.createElement('option');
        opt.value = t;
        opt.textContent = t;
        if (t === val) opt.selected = true;
        select.appendChild(opt);
    });
}

function renderTurnosAsistencia() {
    const tbody = document.getElementById('tbodyTurnosAsistencia');
    if (!tbody) return;
    tbody.innerHTML = '';
    const total = datosTurnosAsistencia.length;
    const inicio = (paginaTurnosAsistencia - 1) * ELEM_POR_PAGINA_ASIST;
    const pag = datosTurnosAsistencia.slice(inicio, inicio + ELEM_POR_PAGINA_ASIST);
    if (pag.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay turnos registrados</td></tr>';
        document.getElementById('paginacionTurnosAsistencia').innerHTML = '';
        return;
    }
    pag.forEach(function(t) {
        const tr = document.createElement('tr');
        const fechaStr = t.FECHA_TURNO ? new Date(t.FECHA_TURNO + 'T00:00:00').toLocaleDateString('es-CL') : '-';
        const horaStr = t.FECHA_CREACION ? new Date(t.FECHA_CREACION).toLocaleTimeString('es-CL', { hour: '2-digit', minute: '2-digit' }) : '-';
        const desc = (t.OBSERVACIONES || '-').substring(0, 50);
        const asistentes = t.asistentes != null ? t.asistentes : 0;
        tr.innerHTML = '<td>' + fechaStr + '</td><td>' + horaStr + '</td><td>' + (t.TIPO_TURNO || '') + '</td><td>' + desc + '</td><td>' + asistentes + '</td>' +
            '<td><button type="button" class="btn btn-sm btn-success" onclick="tomarAsistenciaTurno(' + t.ID + ', \'' + (t.TIPO_TURNO || '') + '\', \'' + (t.FECHA_TURNO || '') + '\')"><i class="fas fa-clipboard-check"></i> Tomar asist.</button></td>';
        tbody.appendChild(tr);
    });
    const totalPag = Math.ceil(total / ELEM_POR_PAGINA_ASIST);
    let pagHtml = '';
    if (paginaTurnosAsistencia > 1) pagHtml += '<li class="page-item"><a class="page-link" href="#" onclick="irPaginaTurnosAsistencia(' + (paginaTurnosAsistencia - 1) + '); return false;">Anterior</a></li>';
    for (let i = 1; i <= totalPag; i++) {
        if (i === 1 || i === totalPag || (i >= paginaTurnosAsistencia - 2 && i <= paginaTurnosAsistencia + 2))
            pagHtml += '<li class="page-item' + (i === paginaTurnosAsistencia ? ' active' : '') + '"><a class="page-link" href="#" onclick="irPaginaTurnosAsistencia(' + i + '); return false;">' + i + '</a></li>';
    }
    if (paginaTurnosAsistencia < totalPag) pagHtml += '<li class="page-item"><a class="page-link" href="#" onclick="irPaginaTurnosAsistencia(' + (paginaTurnosAsistencia + 1) + '); return false;">Siguiente</a></li>';
    document.getElementById('paginacionTurnosAsistencia').innerHTML = pagHtml;
}

function irPaginaTurnosAsistencia(p) {
    const totalPag = Math.ceil(datosTurnosAsistencia.length / ELEM_POR_PAGINA_ASIST);
    if (p < 1 || p > totalPag) return;
    paginaTurnosAsistencia = p;
    renderTurnosAsistencia();
}

function tomarAsistenciaTurno(idTurno, tipoTurno, fechaTurno) {
    document.getElementById('selectTurnoAsistencia').value = idTurno;
    document.getElementById('tituloTurnoSeleccionado').textContent = (tipoTurno || '') + ' — ' + (fechaTurno ? new Date(fechaTurno + 'T00:00:00').toLocaleDateString('es-CL') : '');
    document.getElementById('selectTurnoAsistencia').dispatchEvent(new Event('change'));
    document.getElementById('cardTomarAsistenciaServidores').scrollIntoView({ behavior: 'smooth' });
}

function aplicarFiltrosAsistencia() {
    paginaTurnosAsistencia = 1;
    cargarTurnosParaAsistenciaListado();
}

function limpiarFiltrosAsistencia() {
    const hoy = new Date();
    const haceUnMes = new Date();
    haceUnMes.setMonth(haceUnMes.getMonth() - 1);
    document.getElementById('filtroAsistFechaDesde').value = haceUnMes.toISOString().slice(0, 10);
    document.getElementById('filtroAsistFechaHasta').value = hoy.toISOString().slice(0, 10);
    document.getElementById('filtroAsistTipoTurno').value = '';
    aplicarFiltrosAsistencia();
}

function actualizarEstadoFiltrosAsistencia() {
    const desde = document.getElementById('filtroAsistFechaDesde');
    const hasta = document.getElementById('filtroAsistFechaHasta');
    const tipo = document.getElementById('filtroAsistTipoTurno');
    const estado = document.getElementById('estadoFiltrosAsistencia');
    const texto = document.getElementById('textoFiltrosAsistencia');
    if (!estado || !texto) return;
    const partes = [];
    if (desde && desde.value) partes.push('Desde: ' + desde.value);
    if (hasta && hasta.value) partes.push('Hasta: ' + hasta.value);
    if (tipo && tipo.value) partes.push('Tipo: ' + tipo.value);
    if (partes.length > 0) {
        estado.classList.remove('d-none');
        texto.textContent = partes.join(' | ') + ' (' + datosTurnosAsistencia.length + ' resultado' + (datosTurnosAsistencia.length !== 1 ? 's' : '') + ')';
    } else {
        estado.classList.add('d-none');
    }
}

function cargarTurnosParaAsistencia() {
    fetch('servidores_actions.php?action=listar_turnos')
        .then(r => r.json())
        .then(data => {
            const sel = document.getElementById('selectTurnoAsistencia');
            sel.innerHTML = '<option value="">Seleccionar turno...</option>';
            if (!data.success || !data.turnos) return;
            data.turnos.forEach(function(t) {
                const opt = document.createElement('option');
                opt.value = t.ID;
                const fecha = t.FECHA_TURNO ? new Date(t.FECHA_TURNO + 'T00:00:00').toLocaleDateString('es-CL') : '';
                opt.textContent = (t.TIPO_TURNO || '') + ' — ' + fecha;
                sel.appendChild(opt);
            });
        })
        .catch(function() {});
}

document.getElementById('selectTurnoAsistencia').addEventListener('change', function() {
    const id = parseInt(this.value, 10);
    idTurnoAsistenciaActual = id;
    if (!id) {
        document.getElementById('contenedorListaServidoresAsistencia').classList.add('d-none');
        document.getElementById('sinTurnoAsistencia').classList.remove('d-none');
        return;
    }
    document.getElementById('sinTurnoAsistencia').classList.add('d-none');
    document.getElementById('tbodyServidoresAsistencia').innerHTML = '<tr><td colspan="4" class="text-center"><span class="spinner-border spinner-border-sm"></span> Cargando...</td></tr>';
    document.getElementById('contenedorListaServidoresAsistencia').classList.remove('d-none');
    fetch('servidores_actions.php?action=listar_servidores_asistencia_turno&id_turno=' + id)
        .then(r => r.json())
        .then(data => {
            datosServidoresAsistenciaTurno = data.success ? (data.servidores || []) : [];
            renderServidoresAsistenciaTurno(datosServidoresAsistenciaTurno);
        })
        .catch(function() {
            document.getElementById('tbodyServidoresAsistencia').innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error al cargar</td></tr>';
        });
});

function renderServidoresAsistenciaTurno(lista) {
    const tbody = document.getElementById('tbodyServidoresAsistencia');
    tbody.innerHTML = '';
    if (lista.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No hay servidores de alta</td></tr>';
        return;
    }
    const idTurno = idTurnoAsistenciaActual;
    lista.forEach(function(s) {
        const tr = document.createElement('tr');
        const apellidos = [s.APELLIDO_PATERNO, s.APELLIDO_MATERNO].filter(Boolean).join(' ');
        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.className = 'form-check-input checkbox-asistencia-servidor';
        chk.checked = s.asistio;
        chk.dataset.idPersona = s.ID_PERSONA;
        chk.addEventListener('change', function() {
            const fd = new FormData();
            fd.append('action', 'guardar_asistencia_servidor');
            fd.append('id_turno', idTurno);
            fd.append('id_persona', this.dataset.idPersona);
            fd.append('asistio', this.checked ? '1' : '0');
            fetch('servidores_actions.php', { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (!res.success && typeof Swal !== 'undefined') Swal.fire('Error', res.message || 'Error', 'error');
                    if (res.success) {
                        const idx = datosServidoresAsistenciaTurno.findIndex(function(x) { return x.ID_PERSONA === s.ID_PERSONA; });
                        if (idx !== -1) datosServidoresAsistenciaTurno[idx].asistio = chk.checked;
                    }
                })
                .catch(function() {
                    chk.checked = !chk.checked;
                    if (typeof Swal !== 'undefined') Swal.fire('Error', 'Error de conexión', 'error');
                });
        });
        const tdChk = document.createElement('td');
        tdChk.className = 'text-center';
        tdChk.appendChild(chk);
        tr.appendChild(tdChk);
        tr.appendChild(document.createElement('td')).textContent = s.ID_PERSONA;
        tr.appendChild(document.createElement('td')).textContent = s.NOMBRES || '';
        tr.appendChild(document.createElement('td')).textContent = apellidos;
        tr.dataset.nombreBusqueda = ((s.NOMBRES || '') + ' ' + apellidos + ' ' + (s.ID_PERSONA || '')).toLowerCase();
        tbody.appendChild(tr);
    });
}

document.getElementById('busquedaAsistenciaServidores').addEventListener('input', function() {
    const q = (this.value || '').toLowerCase().trim();
    const filas = document.querySelectorAll('#tbodyServidoresAsistencia tr');
    filas.forEach(function(tr) {
        if (!tr.dataset.nombreBusqueda) return;
        tr.style.display = q === '' || tr.dataset.nombreBusqueda.indexOf(q) !== -1 ? '' : 'none';
    });
});

<?php if ($successMessage): ?>
if (typeof Swal !== 'undefined') Swal.fire('Éxito', '<?php echo addslashes($successMessage); ?>', 'success'); else alert('<?php echo addslashes($successMessage); ?>');
<?php endif; ?>
<?php if ($errorMessage): ?>
if (typeof Swal !== 'undefined') Swal.fire('Error', '<?php echo addslashes($errorMessage); ?>', 'error'); else alert('<?php echo addslashes($errorMessage); ?>');
<?php endif; ?>

document.addEventListener('DOMContentLoaded', function() {
    mostrarBtnAccion();
    cargarServidores();
});
</script>

<?php include '../includes/footer.php'; ?>
