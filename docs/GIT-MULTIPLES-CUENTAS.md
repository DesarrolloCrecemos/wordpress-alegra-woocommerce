# Configuración de Git con Múltiples Cuentas (Personal y Laboral)

Esta guía te ayudará a usar tanto tu cuenta personal como tu cuenta laboral de Git en el mismo equipo, permitiendo alternar según sea necesario.

## 📋 Situación Actual

- **Cuenta Personal:** Ya configurada globalmente en tu equipo
- **Cuenta Laboral:** Necesita ser configurada para este proyecto
- **Objetivo:** Poder usar ambas según el proyecto

## 🎯 Solución: Configuración Local por Proyecto

Esta es la forma recomendada de manejar múltiples cuentas en Git.

---

## ✅ Paso 1: Modificar SSH Keys (Recomendado)

### 1.1 Generar Nueva SSH Key para la Cuenta Laboral

Abre PowerShell (como administrador) y ejecuta:

```powershell
# Generar SSH key para cuenta laboral
ssh-keygen -t ed25519 -C "tu-email-laboral@empresa.com" -f "$env:USERPROFILE\.ssh\id_ed25519_laboral"
```

**Instalará:**
- Archivo privado: `~\.ssh\id_ed25519_laboral`
- Archivo público: `~\.ssh\id_ed25519_laboral.pub`

### 1.2 Agregar la SSH Key a GitHub Laboral

1. Copia la clave pública:
```powershell
Get-Content "$env:USERPROFILE\.ssh\id_ed25519_laboral.pub" | Set-Clipboard
```

2. Ve a GitHub Laboral > Settings > SSH and GPG keys
3. Haz clic en "New SSH key"
4. Pega tu clave
5. Guarda

### 1.3 Configurar SSH Config

Edita o crea: `~\.ssh\config`

```
# Cuenta Personal
Host github.com-personal
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519

# Cuenta Laboral
Host github.com-laboral
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519_laboral
```

### 1.4 Probar Conexión SSH

```powershell
# Probar conexión personal
ssh -T git@github.com-personal
# Esperado: Hi tuusuario-personal! You've successfully authenticated

# Probar conexión laboral
ssh -T git@github.com-laboral
# Esperado: Hi tuusuario-laboral! You've successfully authenticated
```

---

## ✅ Paso 2: Configurar Git para Este Proyecto

### 2.1 Configuración Global (Cuenta Personal - por defecto)

```powershell
git config --global user.name "Tu Nombre Personal"
git config --global user.email "tu-email-personal@gmail.com"

# Si aún no tienes SSH global configurado
git config --global core.sshCommand "ssh -i $env:USERPROFILE\.ssh\id_ed25519"
```

### 2.2 Configuración Local para Este Proyecto (Cuenta Laboral)

En la carpeta del proyecto, ejecuta:

```powershell
# Cambiar a usuario laboral para ESTE proyecto
git config --local user.name "Tu Nombre Laboral"
git config --local user.email "tu-email-laboral@empresa.com"

# Usar SSH key laboral para este proyecto
git config --local core.sshCommand "ssh -i $env:USERPROFILE\.ssh\id_ed25519_laboral"
```

### 2.3 Verificar Configuración

```powershell
# Ver configuración global
git config --global --list | Where-Object { $_ -match "user\." }

# Ver configuración local de este proyecto
git config --local --list | Where-Object { $_ -match "user\." }
```

**Esperado:**
```
user.name=Tu Nombre Laboral
user.email=tu-email-laboral@empresa.com
```

---

## ✅ Paso 3: Configurar el Repositorio Remoto

### 3.1 Obtener URL SSH del Repositorio Laboral

En GitHub Laboral:
1. Ve a tu repositorio
2. Haz clic en "Code" (botón verde)
3. Selecciona "SSH"
4. Copia la URL: `git@github.com:...`

### 3.2 Agregar Origen Remoto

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

# Si es necesario crear 'main' (estándar moderno)
git checkout -b main
```

---

## 🔄 Paso 4: Hacer Commits y Push

Ahora cuando trabajes en este proyecto:

```powershell
# Agregar archivos
git add .

# Hacer commit (usará credenciales laborales automáticamente)
git commit -m "feat: agregar plugins de Alegra"

# Push (usará SSH key laboral)
git push -u origin main
```

**Verificación:** Los commits aparecerán con tu email laboral en GitHub 👍

---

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

## ✨ Ventajas de Cada Método

| Aspecto | SSH | HTTPS + Token |
|--------|-----|--------------|
| Seguridad | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐ |
| Facilidad | ⭐⭐⭐ | ⭐⭐⭐⭐ |
| Requiere Keys | Sí | No (solo token) |
| Requiere 2FA | Opcional | Recomendado |

**Recomendación:** SSH es más seguro para desarrollo profesional.

---

## 🐛 Troubleshooting

### Problema: "Permission denied (publickey)" al hacer push

**Causa:** Git está usando la llave incorrecta

**Solución:**
```powershell
# Verificar qué llave intenta usar
ssh -T git@github.com-laboral -v

# Asegúrate de que en .ssh/config está correcto
cat ~/.ssh/config
```

### Problema: Commits aparecen con la cuenta personal esperando laboral

**Causa:** Config local no está configurada

**Solución:**
```powershell
# Verifica config local
git config --local --list

# Si está vacío, reconfigura
git config --local user.email "tu-email-laboral@empresa.com"
git config --local user.name "Tu Nombre Laboral"
```

### Problema: "Host key verification failed"

**Causa:** Primera conexión SSH a `github.com-laboral`

**Solución:**
```powershell
# Aceptar la huella digital
ssh-keyscan -t ed25519 github.com-laboral >> ~/.ssh/known_hosts

# O simplemente hacer push y aceptar cuando pregunte
```

---

## 📋 Checklist Final

Antes de empezar a trabajar:

- [ ] ¿Creaste SSH key laboral (`id_ed25519_laboral`)?
- [ ] ¿Agregaste la SSH key pública a GitHub Laboral?
- [ ] ¿Configuraste `~\.ssh\config` correctamente?
- [ ] ¿Verificaste conexión SSH (`ssh -T git@github.com-laboral`)?
- [ ] ¿Configuraste Git local en este proyecto con email laboral?
- [ ] ¿Agregaste remote con URL `github.com-laboral:...`?
- [ ] ¿Probaste hacer un commit de prueba?

---

## 🚀 Primer Push

Una vez todo esté configurado:

```powershell
# Posicionarte en la carpeta del proyecto
cd "C:\Users\baque\OneDrive\Escritorio\Mis archivos\Crecemos\wordpress-departamentos"

# Agregar todos los archivos
git add .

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
