# Módulo Servidores

Documentación del módulo **Servidores** del Sistema CDA: administración de servidores, turnos y asistencias.

## Descripción general

El módulo permite:

- Dar de alta y de baja a servidores (personas que cumplen roles en cultos).
- Crear y editar **turnos** por fecha y tipo, con asignación de servidores y roles.
- Tomar **asistencias de servidores** por turno; los cambios se reflejan también en las asistencias de cultos cuando existe un culto con la misma fecha y tipo.

Acceso: menú lateral → **Servidores**. Requiere permiso al módulo; las acciones de alta/baja, crear/editar turnos y borrar servidor requieren ser **Administrador del módulo**.

---

## Pestañas del módulo

### 1. Servidores

Listado de todas las personas registradas como servidores (activos e inactivos).

- **Buscar**: por nombre, apellidos o ID de persona.
- **Paginación**: navegación por páginas.
- **Columnas**: ID Persona, Nombre, Apellidos, Fecha incorporación, Estado, Acciones.

**Acciones por servidor:**

| Acción | Descripción | Permiso |
|--------|-------------|---------|
| **Ver** | Ver datos del servidor (ID, persona, fechas, estado). | Cualquier usuario del módulo |
| **Dar de baja** | Marca al servidor como inactivo (FECHA_BAJA = hoy, ESTADO = 0). | Administrador |
| **Dar de alta nuevamente** | Solo para servidores dados de baja: reactiva (ESTADO = 1, FECHA_BAJA = NULL, FECHA_INCORPORACION = hoy). | Administrador |
| **Borrar** | Elimina el registro del servidor y sus registros en asistencias de servidores y turnos asignados. | Administrador |

**Alta de servidor (botón "Alta de Servidor"):**

- Búsqueda de persona por nombre, apellidos o ID (solo personas que **no** son servidores activos).
- Fecha de incorporación obligatoria.
- Crea un registro en la tabla `servidores` (ESTADO = 1).

---

### 2. Turnos Servidores

Listado de turnos con tipo, fecha y acciones.

- **Buscar**: por tipo o fecha.
- **Paginación**: por páginas.
- **Acciones**: Ver turno, Editar turno (solo administrador), sin eliminación de turnos documentada en la interfaz.

**Crear turno (botón "Nuevo Turno"):**

- **Tipo de turno** (obligatorio): Estudio Bíblico, Oración, Central, Acción de Gracias, Hageo, Aseo, Operativo Evangelista, Otro.
- **Fecha** (obligatoria).
- **Observaciones** (opcional).
- **Servidores asignados**: agregar servidores activos con un **rol** por cada uno: Pasillo, Puerta, Altar, Aseo, Evangelismo.

**Regla de negocio – tipos que requieren culto:**

Para los tipos **Estudio Bíblico**, **Oración**, **Central**, **Acción de Gracias**, **Hageo** y **Otro** debe existir **previamente un culto con la misma fecha y el mismo tipo**. Si no existe, no se puede crear ni actualizar el turno.

Los tipos **Aseo** y **Operativo Evangelista** no requieren culto; se pueden crear turnos de forma independiente.

**Creación automática de turnos:**

Al crear un culto (módulo Cultos) cuyo tipo es uno de los que requieren turno, el sistema crea automáticamente un turno en `turnos_servidores` con la misma fecha, tipo y observaciones (si aplica).

---

### 3. Asistencias Servidores

Funciona de forma similar a “Gestión de Asistencias”: listado de turnos con filtros para tomar asistencia.

- **Filtros**: Fecha desde, Fecha hasta, Tipo de turno. Botón “Limpiar” para restablecer.
- **Tabla**: turnos con Fecha, Hora, Tipo, Descripción, cantidad de asistentes, botón **“Tomar asist.”**.
- Al hacer clic en “Tomar asist.” se selecciona el turno y se muestra la lista de **servidores activos** con casillas para marcar/desmarcar asistencia.
- Los cambios se guardan al instante (marcar/desmarcar) y son **bidireccionales**:
  - Se actualiza la tabla **asistencias_servidores**.
  - Si existe un culto con la misma fecha y tipo que el turno, se actualiza también la tabla **asistencias** (asistencia al culto): al marcar asistencia del servidor al turno se registra asistencia al culto; al desmarcar se elimina esa asistencia al culto.

Mensaje informativo en la pestaña: *“Los cambios se registran en Asistencias de servidores y, si existe un culto con la misma fecha y tipo, también en Asistencias de cultos.”*

---

## Tablas de base de datos relacionadas

- **servidores**: ID, ID_PERSONA, FECHA_INCORPORACION, FECHA_BAJA, ESTADO.
- **turnos_servidores**: ID, TIPO_TURNO, FECHA_TURNO, OBSERVACIONES, FECHA_CREACION, FECHA_ACTUALIZACION.
- **turnos_asignados**: ID_TURNO, ID_PERSONA, ROL (relación turno–servidor con rol).
- **asistencias_servidores**: ID_TURNO, ID_PERSONA, ID_USUARIO (quién registró).

La tabla **asistencias** (PERSONA_ID, CULTO_ID, …) se actualiza automáticamente cuando se marca/desmarca asistencia en un turno que tiene culto asociado (misma fecha y tipo).

---

## Dependencia con cultos

- **Al eliminar un culto**: el sistema elimina en cascada las asistencias al culto, ofrendas, visitas asociadas y los **turnos de servidores** vinculados (y sus asistencias_servidores y turnos_asignados), para mantener la integridad referencial.
- **Al crear un culto**: si el tipo de culto es uno de los que requieren turno, se crea automáticamente el turno correspondiente.

---

## Resumen de acciones del backend (referencia)

- **GET**: listar_servidores, ver_servidor, personas_sin_servidor, buscar_personas, servidores_activos, listar_turnos, listar_turnos_para_asistencia, ver_turno, listar_asistencias_servidores, listar_servidores_asistencia_turno.
- **POST**: alta_servidor, baja_servidor, alta_nueva_servidor, borrar_servidor, crear_turno, actualizar_turno, guardar_asistencia_servidor.

Archivos del módulo: `modules/servidores.php` (interfaz), `modules/servidores_actions.php` (lógica y API).
