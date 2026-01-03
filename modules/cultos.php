<?php 
require_once dirname(__DIR__) . '/session_config.php';
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/auth_functions.php';

// Verificar autenticación
verificarAutenticacion();

// Verificar acceso al módulo de Cultos
verificarAccesoModulo('Cultos');

// Verificar si el usuario es Administrador del módulo
$esAdministrador = esAdministradorModulo($_SESSION['usuario_id'], 'Cultos');

include '../includes/header.php'; 
?>

<style>
/* Estilos para el modal de asistentes */
#modalAsistentes .modal-dialog {
    max-width: 900px;
}

#modalAsistentes .table th {
    background-color: #343a40;
    color: white;
    font-weight: 600;
    border: none;
}

#modalAsistentes .table td {
    vertical-align: middle;
    border-color: #dee2e6;
}

#modalAsistentes .table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.1);
}

#cargandoAsistentes {
    padding: 40px 20px;
}

#sinAsistentes {
    padding: 40px 20px;
    color: #6c757d;
}

.info-culto {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 15px;
    margin-bottom: 20px;
}

.info-culto strong {
    color: #495057;
}
</style>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Gestión de Cultos</h1>
    <?php if ($esAdministrador): ?>
    <button class="btn btn-primary" onclick="nuevoCulto()">
        <i class="fas fa-plus"></i> Nuevo Culto
    </button>
    <?php endif; ?>
</div>

<?php
// Variables para SweetAlert2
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

// Calcular fechas por defecto para los filtros
$fechaHasta = date('Y-m-d'); // Fecha actual
$fechaDesde = date('Y-m-d', strtotime('-1 month')); // Un mes atrás
?>

<!-- Controles de búsqueda y filtros -->
<div class="card shadow mb-4">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <div class="mb-3">
                    <label for="filtroFechaDesde" class="form-label">Fecha Desde</label>
                    <input type="date" class="form-control" id="filtroFechaDesde" value="<?php echo htmlspecialchars($fechaDesde); ?>" onchange="aplicarFiltros()">
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <div class="mb-3">
                    <label for="filtroFechaHasta" class="form-label">Fecha Hasta</label>
                    <input type="date" class="form-control" id="filtroFechaHasta" value="<?php echo htmlspecialchars($fechaHasta); ?>" onchange="aplicarFiltros()">
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <div class="mb-3">
                    <label for="filtroTipoCulto" class="form-label">Tipo de Culto</label>
                    <select class="form-select" id="filtroTipoCulto" onchange="aplicarFiltros()">
                        <option value="">Todos los tipos</option>
                        <!-- Se llenará dinámicamente -->
                    </select>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <div class="mb-3">
                    <label class="form-label d-block">&nbsp;</label>
                    <button class="btn btn-outline-danger w-100" type="button" onclick="limpiarFiltros()" title="Limpiar filtros">
                        <i class="fas fa-times"></i> Limpiar
                    </button>
                </div>
            </div>
        </div>
        <div id="estadoFiltros" class="alert alert-info d-none" role="alert">
            <i class="fas fa-filter"></i> <span id="textoFiltros"></span>
        </div>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Listado de Cultos</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0" id="tablaCultos">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Tipo de Culto</th>
                        <th>Observaciones</th>
                        <th>Fecha Creación</th>
                        <th>Asistentes</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbodyCultos">
                    <!-- Se llenará dinámicamente con JavaScript -->
                </tbody>
            </table>
        </div>
        
        <!-- Paginación -->
        <nav aria-label="Paginación de cultos">
            <ul class="pagination justify-content-center" id="paginacionCultos">
                <!-- Se generará dinámicamente -->
            </ul>
        </nav>
    </div>
</div>

<!-- Modal para Culto -->
<div class="modal fade" id="modalCulto" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCultoTitle">Nuevo Culto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="cultos_actions.php" method="POST" id="formCulto">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="crear">
                    <input type="hidden" name="id" id="cultoId" value="">
                    <div class="mb-3">
                        <label for="fecha" class="form-label">Fecha *</label>
                        <input type="date" class="form-control" name="fecha" id="fecha" required>
                    </div>
                    <div class="mb-3">
                        <label for="tipo_culto" class="form-label">Tipo de Culto *</label>
                        <select class="form-select" name="tipo_culto" id="tipo_culto" required>
                            <option value="">Seleccionar tipo</option>
                            <option value="Estudio Bíblico">Estudio Bíblico</option>
                            <option value="Oración">Oración</option>
                            <option value="Central">Central</option>
                            <option value="Acción de Gracias">Acción de Gracias</option>
                            <option value="Hageo">Hageo</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="observaciones" class="form-label">Observaciones</label>
                        <textarea class="form-control" name="observaciones" id="observaciones" rows="3" placeholder="Observaciones adicionales del culto..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>



<script>
// Variables globales
let datosCultos = [];
let datosFiltrados = [];
let paginaActual = 1;
const elementosPorPagina = 10;
let tiposCulto = [];

// Función para establecer fechas por defecto (solo si no tienen valor)
function establecerFechasPorDefecto() {
    const fechaHasta = new Date();
    const fechaDesde = new Date();
    fechaDesde.setMonth(fechaDesde.getMonth() - 1);
    
    const fechaDesdeStr = fechaDesde.toISOString().split('T')[0];
    const fechaHastaStr = fechaHasta.toISOString().split('T')[0];
    
    const inputDesde = document.getElementById('filtroFechaDesde');
    const inputHasta = document.getElementById('filtroFechaHasta');
    
    // Solo establecer si no tienen valor (por si se limpian los filtros)
    if (inputDesde && !inputDesde.value) {
        inputDesde.value = fechaDesdeStr;
    }
    if (inputHasta && !inputHasta.value) {
        inputHasta.value = fechaHastaStr;
    }
}

// Función para cargar cultos
function cargarCultos() {
    const inputDesde = document.getElementById('filtroFechaDesde');
    const inputHasta = document.getElementById('filtroFechaHasta');
    const selectTipo = document.getElementById('filtroTipoCulto');
    
    // Obtener valores de los campos - leer de value primero, luego de getAttribute
    let filtroFechaDesde = '';
    let filtroFechaHasta = '';
    
    if (inputDesde) {
        filtroFechaDesde = inputDesde.value || inputDesde.getAttribute('value') || '';
        filtroFechaDesde = filtroFechaDesde.trim();
    }
    
    if (inputHasta) {
        filtroFechaHasta = inputHasta.value || inputHasta.getAttribute('value') || '';
        filtroFechaHasta = filtroFechaHasta.trim();
    }
    
    const filtroTipo = selectTipo ? selectTipo.value : '';
    
    // Si las fechas están vacías, establecer valores por defecto
    if (!filtroFechaDesde) {
        const fechaDesde = new Date();
        fechaDesde.setMonth(fechaDesde.getMonth() - 1);
        filtroFechaDesde = fechaDesde.toISOString().split('T')[0];
        if (inputDesde) {
            inputDesde.value = filtroFechaDesde;
        }
    }
    
    if (!filtroFechaHasta) {
        const fechaHasta = new Date();
        filtroFechaHasta = fechaHasta.toISOString().split('T')[0];
        if (inputHasta) {
            inputHasta.value = filtroFechaHasta;
        }
    }
    
    // Construir URL con los filtros - SIEMPRE incluir las fechas
    let url = 'cultos_actions.php?action=obtener_cultos';
    url += '&filtro_fecha_desde=' + encodeURIComponent(filtroFechaDesde);
    url += '&filtro_fecha_hasta=' + encodeURIComponent(filtroFechaHasta);
    
    if (filtroTipo) {
        url += '&filtro_tipo=' + encodeURIComponent(filtroTipo);
    }
    
    // Debug: mostrar URL y valores en consola
    console.log('Cargando cultos - Fecha Desde:', filtroFechaDesde, 'Fecha Hasta:', filtroFechaHasta);
    console.log('URL completa:', url);
    
    // Mostrar loading en la tabla
    const tbody = document.getElementById('tbodyCultos');
    if (tbody) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border spinner-border-sm" role="status"></div> Cargando...</td></tr>';
    }
    
    fetch(url)
        .then(response => {
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor: ' + response.status);
            }
            return response.text().then(text => {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Error al parsear JSON:', text);
                    throw new Error('Respuesta inválida del servidor: ' + text.substring(0, 100));
                }
            });
        })
        .then(data => {
            console.log('Respuesta del servidor:', data);
            if (data.success) {
                datosCultos = data.cultos || [];
                tiposCulto = data.tipos || [];
                datosFiltrados = [...datosCultos];
                console.log('Cultos recibidos:', datosCultos.length);
                llenarSelectTipos();
                paginaActual = 1;
                mostrarCultos();
            } else {
                console.error('Error del servidor:', data);
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error al cargar los cultos: ' + (data.message || 'Error desconocido') + '</td></tr>';
                }
                Swal.fire('Error', data.message || 'Error al cargar los cultos', 'error');
            }
        })
        .catch(error => {
            console.error('Error al cargar cultos:', error);
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error al cargar los cultos</td></tr>';
            }
            Swal.fire('Error', 'Error al cargar los cultos: ' + error.message, 'error');
        });
}

// Función para llenar el selector de tipos de culto
function llenarSelectTipos() {
    const select = document.getElementById('filtroTipoCulto');
    if (!select) return;
    
    // Mantener el valor seleccionado
    const valorActual = select.value;
    
    // Limpiar opciones excepto "Todos los tipos"
    select.innerHTML = '<option value="">Todos los tipos</option>';
    
    // Agregar tipos
    tiposCulto.forEach(tipo => {
        const option = document.createElement('option');
        option.value = tipo;
        option.textContent = tipo;
        if (tipo === valorActual) {
            option.selected = true;
        }
        select.appendChild(option);
    });
}

// Función para aplicar filtros (recarga datos del servidor)
function aplicarFiltros() {
    paginaActual = 1;
    cargarCultos();
}

// Función para limpiar filtros
function limpiarFiltros() {
    // Restablecer a valores por defecto
    const fechaHasta = new Date();
    const fechaDesde = new Date();
    fechaDesde.setMonth(fechaDesde.getMonth() - 1);
    
    const fechaDesdeStr = fechaDesde.toISOString().split('T')[0];
    const fechaHastaStr = fechaHasta.toISOString().split('T')[0];
    
    document.getElementById('filtroFechaDesde').value = fechaDesdeStr;
    document.getElementById('filtroFechaHasta').value = fechaHastaStr;
    document.getElementById('filtroTipoCulto').value = '';
    aplicarFiltros();
}

// Función para mostrar cultos
function mostrarCultos() {
    const tbody = document.getElementById('tbodyCultos');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    const inicio = (paginaActual - 1) * elementosPorPagina;
    const fin = inicio + elementosPorPagina;
    const cultosPagina = datosFiltrados.slice(inicio, fin);
    
    if (cultosPagina.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">No hay cultos registrados</td></tr>';
        document.getElementById('paginacionCultos').innerHTML = '';
        return;
    }
    
    cultosPagina.forEach(culto => {
        const row = document.createElement('tr');
        const fechaFormateada = new Date(culto.FECHA + 'T00:00:00').toLocaleDateString('es-CL');
        const fechaCreacion = culto.FECHA_CREACION ? new Date(culto.FECHA_CREACION).toLocaleString('es-CL') : '-';
        const observaciones = culto.OBSERVACIONES || '-';
        const asistentes = culto.asistentes || 0;
        
        row.innerHTML = `
            <td>${culto.ID}</td>
            <td>${fechaFormateada}</td>
            <td>${culto.TIPO_CULTO}</td>
            <td>${observaciones}</td>
            <td>${fechaCreacion}</td>
            <td>${asistentes}</td>
            <td>
                ${<?php echo $esAdministrador ? 'true' : 'false'; ?> ? `
                <button class="btn btn-sm btn-info me-1" onclick="editarCulto(${culto.ID})" title="Editar">
                    <i class="fas fa-edit"></i>
                </button>
                ` : ''}
                <button class="btn btn-sm btn-success me-1" onclick="tomarAsistencia(${culto.ID})" title="Tomar Asistencia">
                    <i class="fas fa-clipboard-check"></i>
                </button>
                ${<?php echo $esAdministrador ? 'true' : 'false'; ?> ? `
                <button class="btn btn-sm btn-danger" onclick="eliminarCulto(${culto.ID}, event); return false;" title="Eliminar">
                    <i class="fas fa-trash"></i>
                </button>
                ` : ''}
            </td>
        `;
        tbody.appendChild(row);
    });
    
    // Actualizar paginación
    actualizarPaginacion();
    
    // Actualizar estado de filtros
    actualizarEstadoFiltros();
}

// Función para actualizar paginación
function actualizarPaginacion() {
    const totalPaginas = Math.ceil(datosFiltrados.length / elementosPorPagina);
    const paginacion = document.getElementById('paginacionCultos');
    
    if (!paginacion) return;
    
    if (totalPaginas <= 1) {
        paginacion.innerHTML = '';
        return;
    }
    
    let html = '';
    
    // Botón anterior
    html += `<li class="page-item ${paginaActual === 1 ? 'disabled' : ''}">
        <a class="page-link" href="#" onclick="cambiarPagina(${paginaActual - 1}); return false;">Anterior</a>
    </li>`;
    
    // Números de página
    for (let i = 1; i <= totalPaginas; i++) {
        if (i === 1 || i === totalPaginas || (i >= paginaActual - 2 && i <= paginaActual + 2)) {
            html += `<li class="page-item ${i === paginaActual ? 'active' : ''}">
                <a class="page-link" href="#" onclick="cambiarPagina(${i}); return false;">${i}</a>
            </li>`;
        } else if (i === paginaActual - 3 || i === paginaActual + 3) {
            html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }
    
    // Botón siguiente
    html += `<li class="page-item ${paginaActual === totalPaginas ? 'disabled' : ''}">
        <a class="page-link" href="#" onclick="cambiarPagina(${paginaActual + 1}); return false;">Siguiente</a>
    </li>`;
    
    paginacion.innerHTML = html;
}

// Función para cambiar página
function cambiarPagina(pagina) {
    if (pagina < 1) return;
    const totalPaginas = Math.ceil(datosFiltrados.length / elementosPorPagina);
    if (pagina > totalPaginas) return;
    
    paginaActual = pagina;
    mostrarCultos();
}

// Función para actualizar estado de filtros
function actualizarEstadoFiltros() {
    const filtroFechaDesde = document.getElementById('filtroFechaDesde').value;
    const filtroFechaHasta = document.getElementById('filtroFechaHasta').value;
    const filtroTipo = document.getElementById('filtroTipoCulto').value;
    const estadoFiltros = document.getElementById('estadoFiltros');
    const textoFiltros = document.getElementById('textoFiltros');
    
    if (!estadoFiltros || !textoFiltros) return;
    
    const filtrosActivos = [];
    if (filtroFechaDesde || filtroFechaHasta) {
        const rangoFecha = [];
        if (filtroFechaDesde) {
            rangoFecha.push(`Desde: ${filtroFechaDesde}`);
        }
        if (filtroFechaHasta) {
            rangoFecha.push(`Hasta: ${filtroFechaHasta}`);
        }
        filtrosActivos.push(rangoFecha.join(' - '));
    }
    if (filtroTipo) {
        filtrosActivos.push(`Tipo: ${filtroTipo}`);
    }
    
    if (filtrosActivos.length > 0) {
        estadoFiltros.classList.remove('d-none');
        textoFiltros.textContent = filtrosActivos.join(' | ') + ` (${datosFiltrados.length} resultado${datosFiltrados.length !== 1 ? 's' : ''})`;
    } else {
        estadoFiltros.classList.add('d-none');
    }
}

// Función para nuevo culto
function nuevoCulto() {
    // Resetear formulario
    document.getElementById('formCulto').reset();
    document.getElementById('modalCultoTitle').textContent = 'Nuevo Culto';
    document.getElementById('formAction').value = 'crear';
    document.getElementById('cultoId').value = '';
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('modalCulto'));
    modal.show();
}

// Limpiar modal cuando se cierre (solo si el modal existe)
const modalAsistentes = document.getElementById('modalAsistentes');
if (modalAsistentes) {
    modalAsistentes.addEventListener('hidden.bs.modal', function () {
        const cuerpoTabla = document.getElementById('cuerpoTablaAsistentes');
        const totalAsistentes = document.getElementById('totalAsistentes');
        const tablaAsistentes = document.getElementById('tablaAsistentes');
        const sinAsistentes = document.getElementById('sinAsistentes');
        const cargandoAsistentes = document.getElementById('cargandoAsistentes');
        
        if (cuerpoTabla) cuerpoTabla.innerHTML = '';
        if (totalAsistentes) totalAsistentes.textContent = '0';
        if (tablaAsistentes) tablaAsistentes.style.display = 'none';
        if (sinAsistentes) sinAsistentes.style.display = 'none';
        if (cargandoAsistentes) cargandoAsistentes.style.display = 'none';
    });
}

// Funciones del módulo de cultos
function editarCulto(id) {
    // Cargar datos del culto
    fetch('cultos_actions.php?action=obtener&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const culto = data.culto;
                
                // Cambiar título del modal
                document.getElementById('modalCultoTitle').textContent = 'Editar Culto';
                
                // Cambiar acción del formulario
                document.getElementById('formAction').value = 'editar';
                document.getElementById('cultoId').value = culto.ID;
                
                // Llenar campos
                document.getElementById('fecha').value = culto.FECHA;
                document.getElementById('tipo_culto').value = culto.TIPO_CULTO;
                document.getElementById('observaciones').value = culto.OBSERVACIONES || '';
                
                // Mostrar modal
                const modal = new bootstrap.Modal(document.getElementById('modalCulto'));
                modal.show();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'No se pudo cargar la información del culto'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al cargar la información del culto'
            });
        });
}

// Limpiar modal cuando se cierre para crear nuevo culto (solo si el modal existe)
const modalCulto = document.getElementById('modalCulto');
if (modalCulto) {
    modalCulto.addEventListener('hidden.bs.modal', function () {
        const formCulto = document.getElementById('formCulto');
        const modalCultoTitle = document.getElementById('modalCultoTitle');
        const formAction = document.getElementById('formAction');
        const cultoId = document.getElementById('cultoId');
        
        if (formCulto) formCulto.reset();
        if (modalCultoTitle) modalCultoTitle.textContent = 'Nuevo Culto';
        if (formAction) formAction.value = 'crear';
        if (cultoId) cultoId.value = '';
    });
}

function tomarAsistencia(id) {
    window.location.href = 'asistencias.php?culto_id=' + id;
}



function eliminarCulto(id, event) {
    // Prevenir cualquier comportamiento por defecto y propagación del evento
    if (event) {
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
    }
    
    // Verificar que Swal esté disponible
    if (typeof Swal === 'undefined') {
        console.error('SweetAlert2 no está disponible');
        return false;
    }
    
    // Usar SweetAlert2 directamente - solo una alerta
    Swal.fire({
        icon: 'warning',
        title: '¿Está seguro?',
        text: '¿Realmente desea eliminar este culto? Esta acción no se puede deshacer.',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        reverseButtons: true,
        allowOutsideClick: false,
        allowEscapeKey: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'cultos_actions.php?action=eliminar&id=' + id;
        }
    });
    
    return false;
}

// Mostrar alertas de sesión con SweetAlert2
<?php if ($successMessage): ?>
SwalUtils.showSuccess('<?php echo addslashes($successMessage); ?>');
<?php endif; ?>

<?php if ($errorMessage): ?>
SwalUtils.showError('<?php echo addslashes($errorMessage); ?>');
<?php endif; ?>

// Cargar cultos al iniciar
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOMContentLoaded - Iniciando carga de cultos');
    
    // Leer valores directamente del HTML usando getAttribute primero
    const inputDesde = document.getElementById('filtroFechaDesde');
    const inputHasta = document.getElementById('filtroFechaHasta');
    
    console.log('Input Desde encontrado:', inputDesde !== null);
    console.log('Input Hasta encontrado:', inputHasta !== null);
    
    // Asegurar que los valores estén establecidos
    if (inputDesde) {
        // Leer del atributo value del HTML si .value está vacío
        let valorDesde = inputDesde.value;
        console.log('Valor Desde inicial:', valorDesde);
        if (!valorDesde || valorDesde.trim() === '') {
            valorDesde = inputDesde.getAttribute('value') || '';
            console.log('Valor Desde desde getAttribute:', valorDesde);
        }
        if (!valorDesde || valorDesde.trim() === '') {
            const fechaDesde = new Date();
            fechaDesde.setMonth(fechaDesde.getMonth() - 1);
            valorDesde = fechaDesde.toISOString().split('T')[0];
            inputDesde.value = valorDesde;
            console.log('Valor Desde establecido por defecto:', valorDesde);
        } else {
            // Asegurar que el valor esté en la propiedad value
            inputDesde.value = valorDesde;
        }
    }
    
    if (inputHasta) {
        // Leer del atributo value del HTML si .value está vacío
        let valorHasta = inputHasta.value;
        console.log('Valor Hasta inicial:', valorHasta);
        if (!valorHasta || valorHasta.trim() === '') {
            valorHasta = inputHasta.getAttribute('value') || '';
            console.log('Valor Hasta desde getAttribute:', valorHasta);
        }
        if (!valorHasta || valorHasta.trim() === '') {
            const fechaHasta = new Date();
            valorHasta = fechaHasta.toISOString().split('T')[0];
            inputHasta.value = valorHasta;
            console.log('Valor Hasta establecido por defecto:', valorHasta);
        } else {
            // Asegurar que el valor esté en la propiedad value
            inputHasta.value = valorHasta;
        }
    }
    
    // Cargar cultos inmediatamente - los valores ya están en el HTML
    console.log('Llamando a cargarCultos()');
    cargarCultos();
});
</script>

<?php include '../includes/footer.php'; ?>
