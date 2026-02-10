# Integración WordPress + Alegra + WooCommerce

Sistema completo de integración de WordPress con Alegra (ERP contable colombiano) y WooCommerce. Incluye sincronización automática de inventario y generación de facturas electrónicas.

## 📋 Contenido

- [Características](#características)
- [Estructura del Proyecto](#estructura-del-proyecto)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Configuración](#configuración)
- [Plugins Incluidos](#plugins-incluidos)
- [Snippets de Código](#snippets-de-código)
- [Logs y Debugging](#logs-y-debugging)
- [Contribución](#contribución)

## ✨ Características

### Sincronización de Inventario
- ✅ Sincronización bidireccional: Alegra ↔ WooCommerce
- ✅ Alegra como fuente de verdad del inventario
- ✅ Detección inteligente de diferencias por SKU
- ✅ Actualización automática y manual
- ✅ Modo testing seguro con DRY RUN
- ✅ Logs detallados y estadísticas completas

### Facturación Automática
- ✅ Generación automática de facturas en Alegra desde pedidos WooCommerce
- ✅ Creación automática de clientes en Alegra
- ✅ Soporte para facturación electrónica DIAN (opcional)
- ✅ Manejo robusto de errores
- ✅ Logs detallados de todas las transacciones

### Personalización de Checkout
- ✅ Campos personalizados: médico tratante
- ✅ Selector de localidades de Bogotá
- ✅ Cálculo automático de tarifa por localidad
- ✅ Validaciones integradas

### Widget Flotante
- ✅ Botón flotante de WhatsApp
- ✅ Animaciones suaves
- ✅ Responsive design
- ✅ Fácil de personalizar

## 📁 Estructura del Proyecto

```
wordpress-departamentos/
├── plugins/
│   ├── alegra-sincronizacion/
│   │   ├── plugin.php
│   │   └── includes/
│   │       ├── config.php
│   │       ├── sync-functions.php
│   │       └── hooks.php
│   ├── alegra-facturacion/
│   │   ├── plugin.php
│   │   └── includes/
│   │       ├── config.php
│   │       ├── client-functions.php
│   │       ├── invoice-functions.php
│   │       └── hooks.php
│   └── whatsapp-widget/
│       ├── plugin.php
│       └── includes/
│           ├── config.php
│           └── frontend.php
├── utils/
│   └── checkout-localidades.php
├── docs/
│   ├── README.md (este archivo)
│   ├── INSTALACIÓN.md
│   ├── CONFIGURACIÓN.md
│   └── CONTRIBUYENTES.md
└── .gitignore
```

## 📦 Requisitos

- **WordPress:** 5.0 o superior
- **WooCommerce:** 5.0 o superior
- **PHP:** 7.4 o superior
- **Cuenta Alegra:** Con acceso a API
- **SSL/HTTPS:** Requerido para Alegra

## 🚀 Instalación

### Paso 1: Descarga e Instalación Básica

1. Clona este repositorio en la carpeta de plugins de WordPress:
```bash
git clone https://github.com/tuusuario/wordpress-departamentos.git /ruta/a/wp-content/plugins/wordpress-departamentos
```

2. Activa los plugins en el panel de administración de WordPress:
   - Sincronización Alegra ↔ WooCommerce
   - Integración Alegra - Facturación
   - Botón WhatsApp Flotante

3. Para el snippet de Checkout, usa el plugin **Code Snippets**:
   - Instala el plugin "Code Snippets"
   - Ve a *Snippets > Añadir nuevo*
   - Copia el contenido de `utils/checkout-localidades.php`
   - Activa el snippet

### Paso 2: Configuración

Ver archivo [CONFIGURACIÓN.md](docs/CONFIGURACIÓN.md)

## ⚙️ Configuración

Cada plugin requiere configuración de credenciales de Alegra. Los archivos de configuración están en:

- `plugins/alegra-sincronizacion/includes/config.php`
- `plugins/alegra-facturacion/includes/config.php`
- `plugins/whatsapp-widget/includes/config.php`

**⚠️ IMPORTANTE:** Reemplaza las credenciales dummy con las tuyas reales.

Ver detalles en [CONFIGURACIÓN.md](docs/CONFIGURACIÓN.md)

## 🔌 Plugins Incluidos

### 1. Sincronización Alegra ↔ WooCommerce
**Ubicación:** `/plugins/alegra-sincronizacion/`

Mantiene el inventario sincronizado entre Alegra y WooCommerce.

**Hooks utilizados:**
- `woocommerce_thankyou` - Descuenta inventario automáticamente cuando se completa un pedido

**Configuración:**
- `ALEGRA_SYNC_EMAIL` - Email de la cuenta Alegra
- `ALEGRA_SYNC_TOKEN` - Token de API de Alegra
- `SYNC_BATCH_SIZE` - Cantidad de productos por lote (máximo 30)

### 2. Integración Alegra - Facturación
**Ubicación:** `/plugins/alegra-facturacion/`

Genera facturas automáticamente en Alegra desde pedidos de WooCommerce.

**Hooks utilizados:**
- `woocommerce_thankyou` - Crea factura cuando el cliente confirma compra

**Configuración:**
- `ALEGRA_GENERAR_FACTURA_ELECTRONICA` - true/false para DIAN
- `ALEGRA_MODO_TESTING` - true/false para modo prueba
- `ALEGRA_DRY_RUN` - true/false para simular sin crear

### 3. Botón WhatsApp Flotante
**Ubicación:** `/plugins/whatsapp-widget/`

Agrega un botón flotante de WhatsApp customizable.

**Configuración:**
- `WHATSAPP_LINK` - Enlace de WhatsApp (ej: https://wa.link/xxxxx)
- `WHATSAPP_TOOLTIP` - Texto del tooltip

## 📝 Snippets de Código

### Checkout Personalizado
**Ubicación:** `utils/checkout-localidades.php`

Personaliza el checkout agregando:
- Selector de localidades de Bogotá
- Campo de médico tratante
- Cálculo automático de tarifa por localidad

Este código debe instalarse usando el plugin **Code Snippets** o copiarse directamente en `functions.php` del tema.

## 📊 Logs y Debugging

Todos los logs se guardan en:
- `/wp-content/logs/alegra-sync/` - Logs de sincronización
- `/wp-content/logs/alegra-facturas/` - Logs de facturación

**Formato de logs:**
```
[YYYY-MM-DD HH:MM:SS] [IP_ADDRESS] [USERNAME] [LEVEL] Mensaje
```

## 🛠️ Desarrollo

### Estructura de Funciones

Cada plugin sigue esta estructura:

```php
// config.php - Configuración y constantes
define('CONSTANTE', 'valor');

// {feature}-functions.php - Lógica de negocio
function hacer_algo() { }

// hooks.php - Integración con WordPress
add_action('hook_wordpress', 'hacer_algo');
```

### Estándares de Código

- Usar comentarios de bloque documentados con estándar WordPress
- Nombres descriptivos en español
- Usar `sanitize_*` y `esc_*` para seguridad
- Agregar logs para debugging

## 📖 Contribución

Consulta [CONTRIBUYENTES.md](docs/CONTRIBUYENTES.md) para:
- Cómo reportar bugs
- Cómo sugerir features
- Estándares de código
- Proceso de pull requests

## 📄 Licencia

Este proyecto está bajo licencia MIT.

## ✉️ Contacto

Para soporte o consultas:
- Email: support@gastrofarma.co
- WhatsApp: https://wa.link/gh4t3n
