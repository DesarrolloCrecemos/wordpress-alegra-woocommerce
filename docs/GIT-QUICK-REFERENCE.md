# Git Multi-Cuenta - Quick Reference (Todos los Proyectos)

Guía rápida para trabajar con múltiples cuentas en TODOS tus proyectos.

---

## 🎯 Una Sola Vez - Configuración Inicial

### Paso 1: Generar SSH Keys

```powershell
# Para cuenta personal
ssh-keygen -t ed25519 -C "personal@gmail.com" -f "$env:USERPROFILE\.ssh\id_ed25519"

# Para cuenta laboral
ssh-keygen -t ed25519 -C "laboral@empresa.com" -f "$env:USERPROFILE\.ssh\id_ed25519_laboral"
```

### Paso 2: Agregar a GitHub

```powershell
# Copiar clave pública personal
gc "$env:USERPROFILE\.ssh\id_ed25519.pub" | scb

# Copiar clave pública laboral
gc "$env:USERPROFILE\.ssh\id_ed25519_laboral.pub" | scb
```

Ve a GitHub Settings > SSH and GPG keys > New SSH key > Pega > Save

### Paso 3: Crear .ssh\config

Crea archivo: `C:\Users\TuUsuario\.ssh\config` (sin extensión)

```
Host github.com-personal
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519
    AddKeysToAgent yes

Host github.com-laboral
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519_laboral
    AddKeysToAgent yes
```

### Paso 4: Configurar Git Global

```powershell
git config --global user.name "Tu Nombre Personal"
git config --global user.email "personal@gmail.com"
```

### Paso 5: Verificar

```powershell
ssh -T git@github.com-personal  # Debe funcionar
ssh -T git@github.com-laboral   # Debe funcionar
```

---

## 📂 Para Cada Proyecto LABORAL

Entra en la carpeta del proyecto y ejecuta:

```powershell
cd C:\ruta\a\tu\proyecto\laboral

git config --local user.email "laboral@empresa.com"
git config --local user.name "Tu Nombre Laboral"
```

**Eso es todo.** No necesitas nada más.

---

## 📂 Para Cada Proyecto PERSONAL

**No necesitas hacer nada.** Git usará la configuración global automáticamente.

---

## 🚀 Trabajar Normalmente

### Proyecto Laboral

```powershell
# El Email aparecerá como tu email laboral
git add .
git commit -m "feat: cambio"
git push
```

### Proyecto Personal

```powershell
# El Email aparecerá como tu email personal
git add .
git commit -m "feat: cambio"
git push
```

---

## 🔧 Comandos Útiles

```powershell
# Ver qué cuenta está activa
git config user.email

# Cambiar cuenta en proyecto laboral (si ya está clonado)
git config --local user.email "laboral@empresa.com"

# Ver commits con autor
git log --format="%h %an <%ae>"

# Verificar que todo está bien
git config --list
```

---

## 💡 Lo Más Importante

1. **Configuración GLOBAL** (.gitconfig): Email personal por defecto
2. **SSH Config** (.ssh/config): Define qué clave usar según el alias
3. **Configuración LOCAL** (por proyecto): SOLO para proyectos laborales

Todo funciona automáticamente después de esto.

---

## ❌ Errores Comunes

| Error | Solución |
|-------|----------|
| Permission denied | Verifica que `~/.ssh/config` existe y tiene los aliases |
| Wrong email en commits | `git config --local user.email "laboral@..."` |
| Host key verification failed | `ssh -T git@github.com-laboral` y acepta la huella |

---

**¿Ya configuraste todo?** Pasa a [GIT-MULTIPLES-CUENTAS.md](GIT-MULTIPLES-CUENTAS.md) para detalles 👈
