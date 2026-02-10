# 🎨 Visual: Cómo Funciona Git Multi-Cuenta

## El Sistema Completo Explicado Visualmente

### 1️⃣ INICIO: Tú (Un Usuario, Dos Cuentas)

```
                    TU COMPUTADORA (Windows)
        ┌──────────────────────────────────────┐
        │                                      │
        │    Cuenta Personal                   │
        │    - Email: personal@gmail.com       │
        │    - Desde: GitHub personal         │
        │    - Proyectos: Personales           │
        │                                      │
        │    Cuenta Laboral                    │
        │    - Email: laboral@empresa.com      │
        │    - Desde: GitHub laboral          │
        │    - Proyectos: Laborales            │
        │                                      │
        └──────────────────────────────────────┘
```

---

### 2️⃣ SSH KEYS: Las Llaves

```
              ~/.ssh/ (carpeta oculta)
        ┌─────────────────────────────┐
        │                             │
        │  id_ed25519 (Privada)      │  ← Cuenta Personal
        │  id_ed25519.pub (Pública)  │     (guardada en GitHub)
        │                             │
        │  id_ed25519_laboral (Privada)     │  ← Cuenta Laboral
        │  id_ed25519_laboral.pub (Pública) │     (guardada en GitHub)
        │                             │
        │  config ← ¡LA MAGIA!       │
        │  (Archivo de Configuración)│
        │                             │
        └─────────────────────────────┘
```

---

### 3️⃣ SSH CONFIG: El Enrutador Mágico

```
File: ~/.ssh/config

┌─────────────────────────────────────┐
│                                     │
│  Cuando Git dice:                   │
│  → "Conectar a github.com-personal" │
│    • Usa: ~/.ssh/id_ed25519         │
│    • Conecta como: usuario personal │
│                                     │
│  Cuando Git dice:                   │
│  → "Conectar a github.com-laboral"  │
│    • Usa: ~/.ssh/id_ed25519_laboral │
│    • Conecta como: usuario labor   │
│                                     │
└─────────────────────────────────────┘

               ↓↓↓

    GitHub Personal         GitHub Laboral
    ├─ ssh-key 1 ✓         ├─ ssh-key 2 ✓
    └─ Tus repos           └─ Repos empresa
```

---

### 4️⃣ GIT CONFIGURATION: Por Defecto + Overrides

```
~/.gitconfig (GLOBAL - Por Defecto)
┌─────────────────────────────────┐
│ user.name = "Tu Nombre"         │
│ user.email = personal@gmail.com │
└─────────────────────────────────┘
                ↓
        Usado en TODOS los proyectos
        (a menos que se overridee)


Proyecto Personal/.git/config
┌─────────────────────────────────┐
│ (VACÍO o se hereda del global)  │
│                                 │
│ Resultado:                      │
│ • Email: personal@gmail.com ✓   │
└─────────────────────────────────┘


Proyecto Laboral/.git/config
┌─────────────────────────────────┐
│ [user]                          │
│ name = "Tu Nombre Laboral"      │
│ email = laboral@empresa.com     │
│                                 │
│ (Overridea el global)           │
│ • Email: laboral@empresa.com ✓  │
└─────────────────────────────────┘
```

---

### 5️⃣ REMOTE URL: El Identificador

```
Proyecto Personal
git remote -v
│
└─→ origin: git@github.com-personal:usuario/repo.git
           └─ github.com-personal ← Git busca en SSH config
                                    └─ Encuentra id_ed25519 ✓


Proyecto Laboral
git remote -v
│
└─→ origin: git@github.com-laboral:usuario/repo.git
           └─ github.com-laboral ← Git busca en SSH config
                                  └─ Encuentra id_ed25519_laboral ✓
```

---

### 6️⃣ FLUJO COMPLETO: De Proyecto a GitHub

```
┌─────────────────────────────────────────────────┐
│  PROYECTO LABORAL                               │
├─────────────────────────────────────────────────┤
│                                                 │
│  1. git add .                                   │
│                                                 │
│  2. git commit -m "feat: cambio"                │
│     ↓                                           │
│     Git busca: user.name y user.email           │
│     Encontró: config LOCAL (laboral@empresa...) │
│     ✓ Commit marcado con email laboral         │
│                                                 │
│  3. git push origin main                        │
│     ↓                                           │
│     Git ve: git@github.com-laboral:...         │
│     Busca en SSH config el alias github.com-lab │
│     Encontró: IdentityFile ~/.ssh/id_ed25519_lab│
│     ✓ Usa SSH key laboral                       │
│     ↓                                           │
│     SSH Key abre puerta en GitHub Laboral      │
│     ✓ Commit enviado!                           │
│     ✓ Aparece con email laboral                │
│                                                 │
└─────────────────────────────────────────────────┘
```

---

## 🎯 Diagrama de Decisión

```
┌─ ¿Nuevo Proyecto?
│
├─ ¿Es LABORAL?
│  │
│  ├─ SÍ
│  │  └─→ git config --local user.email "laboral@..."
│  │
│  └─ NO (Es personal)
│     └─→ No hagas nada, Git usa global automáticamente
│
└─→ git add . && git commit && git push
   ↓
   ✓ Email correcto automáticamente
   ✓ SSH key correcta automáticamente
```

---

## 📊 Checklist Visual

```
┌─────────────────────────────────────────┐
│   CONFIGURACIÓN INICIAL (Una vez)       │
├─────────────────────────────────────────┤
│ ☐ SSH Key personal (id_ed25519)         │
│ ☐ SSH Key laboral (id_ed25519_laboral)  │
│ ☐ Ambas en GitHub Settings              │
│ ☐ ~/.ssh/config creado/editado          │
│ ☐ Git global configurado con personal   │
└─────────────────────────────────────────┘

┌─────────────────────────────────────────┐
│   POR CADA PROYECTO LABORAL             │
├─────────────────────────────────────────┤
│ ☐ git config --local user.email "lab..." │
│ ☐ ¡Listo!                               │
└─────────────────────────────────────────┘

┌─────────────────────────────────────────┐
│   POR CADA PROYECTO PERSONAL            │
├─────────────────────────────────────────┤
│ ☐ No necesitas hacer nada               │
└─────────────────────────────────────────┘
```

---

## 🔄 Comparación: Antes vs Después

### ❌ ANTES (Problemático)

```
Una sola cuenta global
↓
Todos los commits aparecen con el mismo email
↓
Imposible alternar entre proyectos personales/laborales
```

### ✅ DESPUÉS (Solución)

```
SSH Keys organizadas por alias
         ↓
Git Config por niveles (global + local)
         ↓
Remote URLs con alias específicos
         ↓
Alternancia automática según proyecto
         ↓
Cada commit aparece con el email correcto ✓
```

---

## 🚀 Flujo de Trabajo Típico

```
Lunes (Proyecto Personal)
  cd ~/proyectos/personal-website
  git add .
  git commit -m "fix: bug en homepage"
  
  ✓ Git usa: config GLOBAL
  ✓ Email aparece: personal@gmail.com
  ✓ SSH key usa: id_ed25519

             ↓↓↓

Martes (Proyecto Laboral)
  cd ~/proyectos/empresa-app
  git add .
  git commit -m "feat: nueva funcionalidad"
  
  ✓ Git usa: config LOCAL (sobrescribe global)
  ✓ Email aparece: laboral@empresa.com
  ✓ SSH key usa: id_ed25519_laboral

             ↓↓↓

Miércoles (Otro Personal)
  cd ~/proyectos/otro-personal
  git add .
  git commit -m "docs: actualizar readme"
  
  ✓ Git usa: config GLOBAL (no necesitas hacer nada)
  ✓ Email aparece: personal@gmail.com
  ✓ SSH key usa: id_ed25519

```

---

## ⚡ LA CLAVE ESTÁ AQUÍ

```
┌─────────────────────────────────────────────┐
│   ~/.ssh/config es el Corazón del Sistema   │
├─────────────────────────────────────────────┤
│                                             │
│  Define AUTOMÁTICAMENTE qué SSH key        │
│  usar según el hostname en la URL:          │
│                                             │
│  • github.com-personal → id_ed25519        │
│  • github.com-laboral → id_ed25519_laboral │
│                                             │
│  No needed esperar a que lo especifiques.  │
│  ¡Es completamente automático!             │
│                                             │
└─────────────────────────────────────────────┘
```

---

## 📚 Documentación Relacionada

- **GIT-QUICK-REFERENCE.md** ← Referencia rápida (5 min)
- **GIT-MULTIPLES-CUENTAS.md** ← Guía completa con pasos
- Este documento ← Explicación visual

¡Elige el que mejor se adapte a tu estilo de aprendizaje! 😊
