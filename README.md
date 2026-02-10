# 🚀 WordPress + Alegra + WooCommerce - Proyecto Integrado

Repositorio con integración completa entre WordPress, Alegra (ERP contable) y WooCommerce.

## ⚡ Comienza Aquí

1. **📖 [Guía Rápida](docs/QUICK-START.md)** - 5 minutos para empezar
2. **🔧 [Git Multi-Cuenta](docs/GIT-QUICK-REFERENCE.md)** - Configurar cuentas laborales/personales
3. **📚 [Documentación Completa](docs/README.md)** - Descripción detallada

## 📁 Estructura del Proyecto

```
wordpress-departamentos/
├── plugins/                    ← Plugins de WordPress listos para instalar
│   ├── alegra-sincronizacion/ ✨ Sincroniza inventario automáticamente
│   ├── alegra-facturacion/    ✨ Genera facturas en Alegra
│   └── whatsapp-widget/        ✨ Botón flotante de WhatsApp
│
├── utils/                      ← Código snippets y utilidades
│   └── checkout-localidades.php
│
├── docs/                       ← Documentación completa
│   ├── README.md             (Descripción general)
│   ├── QUICK-START.md        (Inicio rápido)
│   ├── INSTALACIÓN.md        (Paso a paso)
│   ├── CONFIGURACIÓN.md      (Parámetros avanzados)
│   ├── ESTRUCTURA.md         (Referencia de archivos)
│   ├── GIT-MULTIPLES-CUENTAS.md  (Guía detallada Git)
│   ├── GIT-QUICK-REFERENCE.md    (Referencia rápida Git)
│   └── GIT-VISUAL-GUIDE.md   (Explicación visual)
│
├── scripts/                    ← Scripts de automatización
│   └── setup-git-multiaccount.ps1 (Configurar Git multi-cuenta)
│
├── archive/                    ← Archivos originales (histórico)
│   └── (Versiones antiguas para referencia)
│
└── .gitignore                  ← Configuración de Git
```

## 🎯 Características Principales

✅ **Sincronización de Inventario** - Alegra ↔ WooCommerce automáticamente
✅ **Facturación Automática** - Genera facturas en Alegra desde pedidos
✅ **Widget WhatsApp** - Botón flotante personalizable
✅ **Checkout Personalizado** - Campos y tarifas por localidad
✅ **Documentación Profesional** - Para todos los niveles
✅ **Git Multi-Cuenta** - Usar personal y laboral en el mismo equipo

## 🚀 Instalación Rápida

### 1. Leer Documentación
```bash
cd docs/
# Lee: QUICK-START.md
# Lee: README.md
```

### 2. Configurar Git (Si es necesario)
```powershell
# Para múltiples cuentas en todos tus proyectos
.\scripts\setup-git-multiaccount.ps1
```

### 3. Instalar en WordPress
```bash
# Copiar plugins a wp-content/plugins/
cp -r plugins/* /ruta/a/wp-content/plugins/

# Activar en WordPress Admin > Plugins
```

## 📖 Documentación

| Necesitas | Archivo |
|-----------|---------|
| Empezar en 5 min | [QUICK-START.md](docs/QUICK-START.md) |
| Explicación visual | [GIT-VISUAL-GUIDE.md](docs/GIT-VISUAL-GUIDE.md) |
| Guía detallada | [README.md](docs/README.md) |
| Pasos de instalación | [INSTALACIÓN.md](docs/INSTALACIÓN.md) |
| Parámetros avanzados | [CONFIGURACIÓN.md](docs/CONFIGURACIÓN.md) |
| Git en múltiples proyectos | [GIT-MULTIPLES-CUENTAS.md](docs/GIT-MULTIPLES-CUENTAS.md) |
| Git referencia rápida | [GIT-QUICK-REFERENCE.md](docs/GIT-QUICK-REFERENCE.md) |
| Estructura del proyecto | [ESTRUCTURA.md](docs/ESTRUCTURA.md) |

## 🔧 Requisitos

- WordPress 5.0+
- WooCommerce 5.0+
- PHP 7.4+
- Cuenta Alegra con acceso a API
- HTTPS/SSL habilitado

## 💡 Características Principales

### Plugins Incluidos

1. **Sincronización Alegra ↔ WooCommerce**
   - Busca productos por SKU
   - Descuenta automáticamente el inventario
   - Sistema de logs detallado
   - Modo testing seguro

2. **Facturación Automática en Alegra**
   - Crea clientes automáticamente
   - Genera facturas desde pedidos
   - Soporte para DIAN (opcional)
   - Manejo de errores robusto

3. **Widget WhatsApp Flotante**
   - Botón animado en esquina
   - Responsive design
   - Customizable por config

### Snippets de Código

- **Checkout Personalizado**
  - Campos personalizados
  - Selector de localidades
  - Cálculo automático de tarifas

## 🎓 Configuración Git Multi-Cuenta

Si necesitas usar múltiples cuentas de GitHub/GitLab:

```powershell
# Ejecutar el script una sola vez
.\scripts\setup-git-multiaccount.ps1

# Seguir las opciones del menú interactivo
```

Después:
- **Proyectos personales:** Funcionan automáticamente
- **Proyectos laborales:** Ejecuta una línea por proyecto
- Ver: [GIT-QUICK-REFERENCE.md](docs/GIT-QUICK-REFERENCE.md)

## 📊 Estado del Proyecto

```
✅ Estructura organizizada
✅ Plugins funcionales
✅ Documentación completa
✅ Git configurado
✅ Sistema de logs
✅ Código documentado
```

## 📞 Soporte

- 📖 Leer documentación en `/docs/`
- 🔍 Revisar logs en `/wp-content/logs/` (después de instalar)
- 💬 Consultar troubleshooting en docs específicas

## 📜 Licencia

MIT License

---

**¿Por dónde empiezo?** → [QUICK-START.md](docs/QUICK-START.md) ⚡
