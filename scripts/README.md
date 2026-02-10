# 🛠️ Scripts - Automatización

Esta carpeta contiene scripts de automatización para facilitar la configuración y desarrollo.

## 📋 Scripts Disponibles

### `setup-git-multiaccount.ps1`

**Descripción:** Automatiza la configuración de Git con múltiples cuentas (personal y laboral)

**Requisitos:**
- Windows con PowerShell 5.0+
- Git instalado
- Acceso administrativo (recomendado)

**Uso:**
```powershell
.\setup-git-multiaccount.ps1
```

**Funcionalidades:**
- ✅ Generar SSH keys
- ✅ Configurar SSH config
- ✅ Configurar Git local/global
- ✅ Probar conexiones SSH
- ✅ Agregar remotes

**Documentación relacionada:**
- [GIT-MULTIPLES-CUENTAS.md](../docs/GIT-MULTIPLES-CUENTAS.md)
- [GIT-QUICK-REFERENCE.md](../docs/GIT-QUICK-REFERENCE.md)
- [GIT-VISUAL-GUIDE.md](../docs/GIT-VISUAL-GUIDE.md)

## 🚀 Cómo Ejecutar

```powershell
# Navega a la carpeta raíz del proyecto
cd path/to/wordpress-departamentos

# Ejecuta el script
.\scripts\setup-git-multiaccount.ps1

# Sigue el menú interactivo
```

## 📄 Crear Nuevos Scripts

Para agregar más scripts a esta carpeta:

1. Crea el archivo con extensión `.ps1` (PowerShell) o `.sh` (Bash)
2. Incluye un bloque de comentarios explicativo:

```powershell
<#
.SYNOPSIS
Descripción breve del script

.DESCRIPTION
Descripción más detallada

.EXAMPLE
.\mi-script.ps1

.NOTES
Requisitos, autor, etc
#>
```

3. Documenta el script aquí en este README

---

**Acceso desde raíz:** `./scripts/`
