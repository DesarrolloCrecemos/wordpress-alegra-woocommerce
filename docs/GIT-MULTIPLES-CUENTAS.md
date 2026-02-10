# Configuración de Git con Múltiples Cuentas (Personal y Laboral)

Esta guía te ayudará a usar tanto tu cuenta personal como tu cuenta laboral de Git en el mismo equipo, permitiendo alternar según sea necesario **en todos tus proyectos**.

## 📋 Situación Actual

- **Cuenta Personal:** Ya configurada en tu equipo
- **Cuenta Laboral:** Necesita ser configurada para todos los proyectos
- **Objetivo:** Poder usar ambas según el proyecto, en cualquier directorio

## 🎯 Solución: Configuración Local por Proyecto

Esta es la forma recomendada de manejar múltiples cuentas en Git.

---

## ✅ Paso 1: Generar SSH Keys (Una sola vez, para todo el equipo)

### 1.1 Generar SSH Key para Cuenta Personal

Abre PowerShell (como administrador) y ejecuta:

```powershell
# Generar SSH key para cuenta personal (si no lo hiciste aún)
ssh-keygen -t ed25519 -C "tu-email-personal@gmail.com" -f "$env:USERPROFILE\.ssh\id_ed25519"
```

### 1.2 Generar SSH Key para Cuenta Laboral

```powershell
# Generar SSH key para cuenta laboral
ssh-ke3 Agregar SSH Keys a GitHub (Ambas Cuentas)

#### Para Cuenta Laboral:

1. Copia la clave pública:
```powershell
Get-Content "$env:USERPROFILE\.ssh\id_ed25519_laboral.pub" | Set-Clipboard
```

2. Ve a tu cuenta GitHub Laboral > Settings > SSH and GPG keys
3. Haz clic en "New SSH key"
4. Pega tu clave
5. Guarda

#### Para Cuenta Personal (si no lo hiciste):

1. Copia la clave pública:
```powershell
Get-Content "$env:USERPROFILE\.ssh\id_ed25519.pub" | Set-Clipboard
```4 Configurar SSH Config (Archivo de Configuración Global)

Edita o crea: `~\.ssh\config`

**Importante:** Este archivo es para TODO el equipo, no solo para un proyecto.

```
# =====================================================
# CONFIGURACIÓN PARA MÚLTIPLES CUENTAS EN WINDOWS
# =====================================================

# Alias para Cuenta Personal (GitHub, GitLab, etc)
Host github.com-personal
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519
    AddKeysToAgent yes

# Alias para Cuenta Laboral (GitHub, GitLab, etc)
Host github.com-laboral
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519_laboral
    AddKeysToAgent yes

# Para usar con GitLab (si aplica)
Host gitlab.com-personal
    HostName gitlab.com
    User git
    IdentityFile ~/.ssh/id_ed25519
    AddKeysToAgent yes

Host gitlab.com-laboración Global de Git (A Nivel de Todo el Equipo)

### 2.1 Configuración Global - Cuenta Personal por Defecto

```powershell
# Configurar nombre y email global (cuenta personal por defecto)
git config --global user.name "Tu Nombre Personal"
git config --global user.email "tu-email-personal@gmail.com"
```

**Esta será la config por defecto en todos tus proyectos personales.**

### 2.2 Verificar Configuración Global

```powershell
git config --global --list | Where-Object { $_ -match "user\." }
```

---

## ✅ Paso 3: Configurar Git en Cada Proyecto (Según Necesites)

La clave es: **cada proyecto solo necesita config local si usa cuenta laboral.**

### 3.1 Para Proyectos de Cuenta Laboral

En la carpeta del proyecto laboral, ejecuta:

```powershell
cd "C:\ruta\a\tu\proyecto\laboral"

# Cambiar a usuario laboral para ESTE proyecto
git config --local user.name "Tu Nombre Laboral"
git config --local user.email "tu-email-laboral@empresa.com"
```

**Eso es todo.** Git sabrá automáticamente usar la SSH key `id_ed25519_laboral` del `.ssh\config`

### 3.2 Para Proyectos de Cuenta Personal

**No necesitas hacer nada.** Usará la configuración global automáticamente.

### 3.3 Verificar Configuración

```powershell
# En proyecto laboral (ver config LOCAL que sobrescribe GLOBAL)
git config --local user.email
# Resultado: tu-email-laboral@empresa.com ✓

# En proyecto personal (no hay config local, usa GLOBAL)
git config user.email
# Resultado: tu-email-personal@gmail.com ✓
```powershell
git config --global user.name "Tu Nombre Personal"
git config --global user.email "tu-email-personal@gmail.com"

# Si aún no tienes SSH global configurado
git config4: Configurar Repositorios Remotos

### 4.1 URL SSH Correcta - **MUY IMPORTANTE**

Aquí está la clave del sistema. Debes usar los aliases del `.ssh\config`:

**Para repositorio PERSONAL:**
```powershell
git remote add origin git@github.com-personal:tu-usuario-personal/repo.git
```

**Para repositorio LABORAL:**
```powershell
git remote add origin git@github.com-laboral:tu-usuario-laboral/repo.git
```

### 4.2 Verificar Configuración

```powershell
# Ver el remote
git remote -v

# Esperado (laboral):
# origin  git@github.com-laboral:tu-usuario-laboral/repo.git (fetch)
# origin  git@github.com-laboral:tu-usuario-laboral/repo.git (push)
```

### 4.3 Por Qué Funciona

El archivo `.ssh\config` hace la magia:
- `github.com-personal` → usa `id_ed25519` (cuenta personal)
- `github.com-laboral` → usa `id_ed25519_laboral` (cuenta laboral)

Git✅ Paso 5: Trabajar en Cualquier Proyecto

### En Proyecto Laboral

```powershell
cd C:\ruta\a\proyecto-laboral

# Los commits aparecerán con tu email laboral
git add .
git commit -m "feat: nuevo cambio"
git push origin main
```

### En Proyecto Personal

```powershell
cd C:\ruta\a\proyecto-personal

# Los commits aparecerán con tu email personal (automáticamente)
git add .
git commit -m "feat: nuevo cambio"
git push origin main
```

**Cada proyecto usa sus credenciales correctas automáticamente** ✓

```powershell
# Reemplaza con tu URL - IMPORTANTE: usa github.com-laboral (no github.com)
git remote add origin git@github.com-laboral:tu-usuario-laboral/nombre-repo.git

# Verificar
git remote -v
# Esperado: origin  git@github.com-laboral:...
```

### 3.3 Primera Ramificación

```powershell
# Ver rama actual (debería ser 'master')
git branch -a
Identificador Rápido - Qué Cuenta Se Usará

```powershell
# En cualquier directorio de proyecto, ejecuta:
git config user.email

# En proyecto laboral (con config local):
# tu-email-laboral@empresa.com ✓

# En proyecto personal (sin config local):
# tu-email-personal@gmail.com ✓
```

**No necesitas hacer nada más. Es automático.**
## 🔀 Alternancia Rápida Entre Cuentas

### Cambiar a Cuenta Laboral (en otro proyecto)

```powershell
# En la carpeta del proyecto laboral
git config --local user.name "Tu Nombre Laboral"
git config --local user.email "tu-email-laboral@empresa.com"
git config --local core.sshCommand "ssh -i $env:USERPROFILE\.ssh\id_ed25519_laboral"
```

### Cambiar a Cuenta Personal (en otro proyecto)

```powershell
# En la carpeta del proyecto personal
git config --local user.name "Tu Nombre Personal"
git config --local user.email "tu-email-personal@gmail.com"
git config --local core.sshCommand "ssh -i $env:USERPROFILE\.ssh\id_ed25519"
```

### Ver Cuál Cuenta Activa Hay Actualmente

```powershell
git config --local user.email
# Mostrará la email configurada para este proyecto
```

---

## 🛠️ Método Alternativo: HTTPS con Personal Access Token

Si prefieres usar HTTPS en lugar de SSH:

### 1. Generar Personal Access Token (Laboral)

En GitHub Laboral:
1. Settings > Developer settings > Personal access tokens > Tokens (classic)
2. "Generate new token (classic)"
3. Dale acceso a `repo` (principalmente)
4. Copia el token

### 2. Configurar Git Credential Manager

```powershell
# Windows reconoce automáticamente múltiples cuentas
git config --local credential.useHttpPath true
```

### 3. Usar HTTPS URL

```powershell
git remote add origin https://github.com/tu-usuario-laboral/nombre-repo.git

# En el primer push, Git te pedirá credenciales
git push -u origin main

# La primera vez que hagas push:
# - Username: tu-usuario-laboral
# - Password: token-que-generaste
```

---
🎯 Resumen de la Arquitectura

```
┌─────────────────────────────────────────────────────┐
│           Tu Computadora (Windows)                   │
├─────────────────────────────────────────────────────┤
│                                                      │
│  ~/.ssh/                                             │
│  ├── id_ed25519 (Cuenta Personal)                   │
│  ├── id_ed25519.pub                                 │
│  ├── id_ed25519_laboral (Cuenta Laboral)            │
│  ├── id_ed25519_laboral.pub                         │
│  └── config ← Define aliases github.com-personal    │
│              y github.com-laboral                    │
│                                                      │
│  ~/.gitconfig (Global)                              │
│  ├── user.name = "Tu Nombre Personal"               │
│  └── user.email = "email-personal@..."             │
│                                                      │
├── Proyecto Personal                                 │
│   ├── .git/config (VACÍO localmente)                │
│   └── UsaSSH no encuentra la key correcta

**Soluciones:**
```powershell
# 1. Verificar que `.ssh/config` existe y tiene los aliases
cat ~/.ssh/config

# 2. Verificar que la SSH key existe
ls ~/.ssh/id_ed25519*
ls ~/.ssh/id_ed25519_laboral*

# 3. Probar conexión específica
ssh -T git@github.com-laboral -v

# 4. Verificar que la key está agregada a GitHub
# Ve a Settings > SSH and GPG keys en GitHub
```

### Problema: Commits aparecen con email incorrecto

**Causa:** Config local no está configurada para proyecto laboral

**Verificación:**
```powershell
# En la carpeta del proyecto
git config user.email

# Si muestra email PERSONAL pero debería ser LABORAL:
git config --local user.email "tu-email-laboral@empresa.com"
```

### Problema: Git no reconoce los aliases (github.com-personal/laboral)

**Causa:** `.ssh/config` no está bien formado

**Solución:**
```powershell
# Editar archivo (en notepad o VSCode)
notepad $env:USERPROFILE\.ssh\config

# Verificar formato (ver sección "Paso 1.4")
# Importante: Sin espacios mal colocados
```

### Problema: "Host key verification failed"

**Causa:** Primera conexión SSH nunca fue establecida

**Solución:**
```powershell
# Aceptar la huella digital automáticamente
ssh-keyscan -t ed25519 github.com >> ~/.ssh/known_hosts

# O simplemente hacer push y aceptar "yes"
**Solución:**
```powershell
# Verifica config local
git config --local --list

# Si está vacío, reconfigura
git config --local user.email "tu-email-laboral@empresa.com"
git config --local user.name "Tu Nombre Laboral"
```

### Problema: "Host k (Una Sola Vez)

- [ ] ¿Creaste SSH key personal (`id_ed25519`)?
- [ ] ¿Creaste SSH key laboral (`id_ed25519_laboral`)?
- [ ] ¿Agregaste ambas keys públicas a GitHub?
- [ ] ¿Creaste/editaste `~\.ssh\config` con ambos aliases?
- [ ] ¿Probaste conexión SSH (`ssh -T git@github.com-laboral`)?
- [ ] ¿Configuraste Git global con email personal?

---

## 📋 Checklist Por Proyecto Laboral

Para cada proyecto laboral:

- [ ] ¿Está en repositorio Git?
- [ ] ¿Configuraste email laboral local (`git config --local user.email "..."`)?
- [ ] ¿El remote usa `github.com-laboral:...`?
- [ ] ¿Hiciste un commit de prueba?

Para proyectos personales:
- [ ] **No necesitas hacer nada especial** ✓

---

## 📋 Checklist Final

An═ VER CONFIGURACIÓN ═
git config --global user.email              # Email GLOBAL (personal por defecto)
git config --local user.email               # Email LOCAL (proyecto actual)
git config user.email                       # Email ACTIVO (local si existe, si no global)
git config --list                           # Ver TODA la configuración

# ═ CONFIGURAR PROYECTO LABORAL ═
git config --local user.name "Nombre"
git config --local user.email "laboral@empresa.com"

# ═ VER COMMITS WITH AUTHOR ═
git log --oneline --format="%h - %an <%ae>"

# ═ VERIFICAR REMOTE ═
git remote -v                               # Ver URL del remoto

# ═ SSH ═
ssh -T git@github.com-personal              # Probar conexión personal
ssh -T git@github.com-laboral               # Probar conexión laboral
```

---

## 📖 Flujo Típico (Después de Configurar)

```
1. Trabajar en cualquier proyecto (personal o laboral)
   ↓
2. git add .
   ↓
3. git commit -m "mensaje"
   ↓
4. Git verifica configuración:
   - ¿Hay config LOCAL? → Usa esa
   - ¿No hay? → Usa config GLOBAL
   ↓
5. Git busca SSH key según el alias del remote
   - github.com-personal → id_ed25519
   - github.com-laboral → id_ed25519_laboral
   ↓
6. git push origin main
   ↓
7. Commit aparece con el email correcto en GitHub ✓
```

---

¿Preguntas? Revisa la [tabla de comparación](#-ventajas-de-cada-método) o consulta los logs de terminal con `-v`
git push origin main
# ✓ Commit aparece con tu email personal
```

**¡Sin necesidad de cambiar configuración!**
# Hacer commit inicial
git commit -m "feat: agregar estructura inicial con plugins Alegra

- Plugin de sincronización de inventario
- Plugin de facturación automática
- Plugin de widget WhatsApp
- Snippet de checkout personalizado
- Documentación completa"

# Push a la rama main
git push -u origin main
```

---

## 📚 Referencia Rápida

```powershell
# Mostrar configuraciones activas
git config --local user.email

# Cambiar email para este proyecto
git config --local user.email "nuevo@email.com"

# Ver commits con autor
git log --oneline --format="%h - %an <%ae>"

# Ver configuración completa
git config --list
```

---

¿Preguntas? Consulta con tu equipo de desarrollo o la documentación oficial de Git.
