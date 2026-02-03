# Scripts de instalación

Todos los scripts de instalación del Sistema CDA se encuentran en esta carpeta.

| Archivo | Descripción |
|---------|-------------|
| **install.sql** | Modelo completo de la base de datos (tablas y datos iniciales). Ejecutar contra la BD ya creada. |
| **install.php** | Instalador web (pasos: MySQL, crear BD, tablas, datos, config.php). Acceso: `http://tu-servidor/siscda/install/install.php` |
| **install_github.sh** | Instalación automática desde repositorio (Linux/macOS): clonar, configurar, crear BD, ejecutar install.sql. |
| **install_github.ps1** | Igual que above para Windows (PowerShell). |
| **install.sh** | Instalador general Linux/macOS (alternativo). |
| **install.ps1** | Instalador general Windows (alternativo). |
| **setup_database.sh** | Crea BD y usuario, luego importa install.sql. Ejecutar desde la raíz del proyecto. |
| **setup_config.php** | Configuración web de la base de datos. Acceso: `http://tu-servidor/siscda/install/setup_config.php` |
| **setup_remote_config.sh** | Genera config.php con valores para servidor remoto. |
| **install_composer.sh** | Instalación de dependencias Composer (si aplica). |

**Uso típico (repositorio ya clonado):**

```bash
# Linux/macOS
./install/install_github.sh

# O solo base de datos
chmod +x install/setup_database.sh
./install/setup_database.sh
```

**Instalador web:** abrir en el navegador `http://tu-dominio/siscda/install/install.php` y seguir los pasos.

Después de instalar, se recomienda eliminar o restringir el acceso a esta carpeta por seguridad.
