# 🚀 QUICK START - Guía Rápida

Inicia el proyecto en 5 minutos con esta guía rápida.

---

## ⚡ Paso 1: Configurar Git Multi-Cuenta (2 min)

```powershell
# Ejecutar script de configuración
.\setup-git-multiaccount.ps1

# Selecciona opción 1: Generar SSH key laboral
# Selecciona opción 2: Configurar Git local (laboral)
# Selecciona opción 6: Configurar remote origin SSH
```

**Alternativa manual:**

```powershell
# Configurar como cuenta laboral
git config --local user.name "Tu Nombre Laboral"
git config --local user.email "tu-email-laboral@empresa.com"

# Agregar remote (reemplaza URL)
git remote add origin git@github.com-laboral:tu-usuario/repo.git
```

---

## ⚡ Paso 2: Configurar Credenciales Alegra (1 min)

### Plugin de Sincronización

Abre: `plugins/alegra-sincronizacion/includes/config.php`

```php
// Reemplaza con tus credenciales
define('ALEGRA_SYNC_EMAIL', 'tu-email@empresa.com');
define('ALEGRA_SYNC_TOKEN', 'tu-token-api');
```

### Plugin de Facturación

Abre: `plugins/alegra-facturacion/includes/config.php`

```php
// Reemplaza con tus credenciales
define('ALEGRA_FACTURAS_EMAIL', 'tu-email@empresa.com');
define('ALEGRA_FACTURAS_TOKEN', 'tu-token-api');
```

### Widget WhatsApp

Abre: `plugins/whatsapp-widget/includes/config.php`

```php
// Reemplaza con tu enlace
define('WHATSAPP_LINK', 'https://wa.link/TU-CODIGO');
```

---

## ⚡ Paso 3: Instalar en WordPress (1 min)

### Opción A: Copiar archivos (Windows)

```powershell
# Copia la carpeta plugins a tu sitio WordPress
Copy-Item -Path "plugins\*" -Destination "C:\ruta\a\wp-content\plugins\" -Recurse
```

### Opción B: Enlace simbólico (Windows)

```powershell
# Crear enlaces desde wp-content/plugins
New-Item -ItemType SymbolicLink `
  -Path "C:\ruta\a\wp-content\plugins\alegra-sincronizacion" `
  -Target "$(Get-Location)\plugins\alegra-sincronizacion"
```

### En WordPress Admin

1. Ve a **Plugins**
2. Busca los tres plugins
3. Haz clic en **Activar** para cada uno

---

## ⚡ Paso 4: Instalar Snippet de Checkout (1 min)

1. Instala plugin **Code Snippets** desde WordPress
2. Ve a **Code Snippets** > **Agregar nuevo**
3. Copia contenido de: `utils/checkout-localidades.php`
4. Haz clic en **Guardar y Activar**

---

## ⚡ Verificación Final (0 min)

✅ **Verificar que todo funciona:**

```bash
# 1. Ver logs creados
ls C:\ruta\a\wp-content\logs\

# 2. Ver commits
git log --oneline

# 3. Ver configuración Git
git config --local --list
```

---

## 🔗 Comandos Git Útiles

```powershell
# Ver estado del proyecto
git status

# Ver commits
git log --oneline

# Hacer cambios
git add .
git commit -m "feat: descripción de cambios"

# Enviar a GitHub (cuenta laboral)
git push origin main

# Ver qué cuenta tiene activa
git config --local user.email
```

---

## 📚 Documentación Completa

| Necesidad | Archivo |
|-----------|---------|
| Entender todo | `docs/README.md` |
| Instalar paso a paso | `docs/INSTALACIÓN.md` |
| Configuración avanzada | `docs/CONFIGURACIÓN.md` |
| Git multi-cuenta detallado | `docs/GIT-MULTIPLES-CUENTAS.md` |
| Contribuir al proyecto | `docs/CONTRIBUYENTES.md` |
| Ver estructura | `ESTRUCTURA.md` |

---

## ⚠️ Checklist Antes de Usar en Producción

- [ ] Cambié todas las credenciales dummy
- [ ] Configuré Git con cuenta laboral
- [ ] Probé sincronización en modo testing
- [ ] Probé facturación en modo testing
- [ ] Lec la documentación de CONFIGURACIÓN.md
- [ ] Hice un commit de prueba

---

## 🆘 Problemas Comunes

### Error: "Connection refused"
→ Verifica que Alegra está activo y credenciales son correctas

### Error: "Git: Permission denied"
→ Corre el script: `.\setup-git-multiaccount.ps1` y selecciona opción 5

### Los logs no se crean
→ Verifica permisos en `wp-content\logs\` (755 o 777)

---

¿Necesitas más ayuda? Lee el archivo específico en `/docs/`
