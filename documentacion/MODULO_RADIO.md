# Módulo Radio

Administra los archivos de audio del AutoDJ de **SonicPanel** (`sonicpanel.chileservidores.cl`) por **FTP** (puerto 21, sin FTPS).
En SonicPanel cada carpeta de la raíz FTP se puede usar como lista de reproducción: en este módulo cada carpeta es un **bloque** (meta ~1 hora).

Acceso: menú lateral → **Radio**.

| Privilegio | Puede |
|------------|-------|
| Administrador | Todo: actualizar desde el servidor, indexar, subir, eliminar y crear carpetas |
| Usuario | Solo ver bloques, archivos, espacio, duplicados y actividad |

## Instalación

1. `composer install` (agrega `james-heinrich/getid3` para leer duraciones; sin él se usa una estimación para MP3).
2. Copiar `config_radio.example.php` como `config_radio.php` y escribir la contraseña FTP en `RADIO_FTP_PASS`.
   `config_radio.php` está en `.gitignore`: **no subirlo a GitHub**.
   `RADIO_FTP_MODO` = `auto` prueba pasivo, activo y pasivo con la IP del host, y recuerda el que funcionó (SonicPanel funciona en activo con FileZilla).
3. Registrar el módulo: `php scripts/inicializar_modulos.php` (crea "Radio" si no existe) y asignar privilegios en **Módulos y Privilegios**.
4. PHP (`/etc/php/8.3/apache2/php.ini`), para archivos de hasta 30 MB:
   ```
   upload_max_filesize = 32M
   post_max_size = 40M
   max_execution_time = 300
   ```
   y reiniciar Apache (`sudo systemctl restart apache2`).
5. Las tablas (`radio_archivos`, `radio_auditoria`, `radio_estado`) se crean solas la primera vez que se abre el módulo.

## Uso

1. **Actualizar desde el servidor**: recorre el FTP, actualiza el catálogo y mide el espacio usado.
2. **Indexar catálogo**: descarga cada archivo sin indexar (de a 2 por petición) para calcular su huella SHA1 y su duración. La primera vez demora, porque baja todo lo que hay en el AutoDJ (~3,5 GB).
3. **Bloques**: carpetas con cantidad de archivos, tamaño, duración total y estado (~1 hora / Corto / Largo, meta 60 ± 5 min, configurable).
4. **Archivos**: lista por carpeta; el administrador sube (varios a la vez, uno por petición, con barra de progreso) y elimina.
5. **Duplicados**: grupos de archivos con contenido idéntico y espacio que se puede liberar.
6. **Actividad**: quién subió, eliminó o creó qué y cuándo.

## Reglas al subir

- Formatos: mp3, aac, m4a, ogg. Máximo 30 MB. Se verifica el tipo real del archivo (no solo la extensión).
- Se rechaza un archivo con **contenido idéntico** a otro ya catalogado (por eso conviene indexar antes).
- Se rechaza si no cabe en la cuota (`RADIO_CUOTA_MB` menos `RADIO_RESERVA_MB`). Avisos al 80 % y 95 %.
- La carpeta destino debe existir en el FTP y no puede haber otro archivo con el mismo nombre.

## Pendiente (siguientes fases)

- Coordinar con la programación de ZaraRadio (lista de eventos / parrilla semanal): mostrar en qué horarios suena cada bloque.
- Nota: el uso de disco que mide el módulo es la suma de los archivos del FTP; el panel puede mostrar un poco más (logs u otros archivos).
