# Guía de Instalación

## 📋 Pre-requisitos

Antes de instalar, asegúrate de tener:

- [x] WordPress 5.0 o superior
- [x] WooCommerce 5.0 o superior
- [x] PHP 7.4 o superior
- [x] Cuenta activa en Alegra con acceso a API
- [x] HTTPS/SSL habilitado en tu sitio

## 🚀 Procedimiento de Instalación

### 1. Clonar el Repositorio

Accede por SSH a tu servidor y clona el repositorio:

```bash
cd /ruta/a/wp-content/plugins/
git clone https://github.com/tuusuario/wordpress-departamentos.git
chmod -R 755 wordpress-departamentos
```

### 2. Activar los Plugins

En el panel de administración de WordPress:

1. Ve a **Plugins** > **Plugins instalados**
2. Busca los siguientes plugins:
   - "Sincronización Alegra ↔ WooCommerce"
   - "Integración Alegra - Facturación"
   - "Botón WhatsApp Flotante"
3. Haz clic en **Activar** para cada uno

## ⚙️ Configuración Requerida

### Paso 1: Obtener Credenciales de Alegra

1. Inicia sesión en [Alegra](https://alegra.com)
2. Ve a **Configuración** > **Integraciones** > **API**
3. Copia tu **Email** y **Token API**

### Paso 2: Actualizar Configuraciones

#### Plugin de Sincronización de Inventario

Abre: `plugins/alegra-sincronizacion/includes/config.php`

Reemplaza:
```php
define('ALEGRA_SYNC_EMAIL', 'TU_EMAIL@tudominio.com');
define('ALEGRA_SYNC_TOKEN', 'TU_TOKEN_API');
define('WOOCOMMERCE_API_URL', 'https://tudominio.com/');
define('WOOCOMMERCE_CONSUMER_KEY', 'ck_tu_consumer_key');
define('WOOCOMMERCE_CONSUMER_SECRET', 'cs_tu_consumer_secret');
```

#### Plugin de Facturación

Abre: `plugins/alegra-facturacion/includes/config.php`

Reemplaza:
```php
define('ALEGRA_FACTURAS_EMAIL', 'TU_EMAIL@tudominio.com');
define('ALEGRA_FACTURAS_TOKEN', 'TU_TOKEN_API');
```

#### Plugin WhatsApp

Abre: `plugins/whatsapp-widget/includes/config.php`

Reemplaza:
```php
define('WHATSAPP_LINK', 'https://wa.link/TU_CODIGO_WHATSAPP');
define('WHATSAPP_TOOLTIP', '¡Contáctanos!'); // Opcional
```

### Paso 3: Instalar Snippet de Checkout

Si quieres usar el checkout personalizado con localidades:

1. Instala el plugin **Code Snippets** desde WordPress
2. Ve a **Code Snippets** > **Agregar nuevo**
3. Copia todo el contenido de: `utils/checkout-localidades.php`
4. Clic en **Guardar y Activar**

## ✅ Verificación de Instalación

Después de completar los pasos anteriores:

1. **Verifica que los plugins estén activos:**
   - Ve a **Plugins** en el panel de administración
   - Confirma que los tres plugins aparezcan como "Activo"

2. **Verifica que los logs se crean:**
   - Accede al servidor por SFTP
   - Navega a `/wp-content/logs/`
   - Deberías ver carpetas: `alegra-sync/` y `alegra-facturas/`

3. **Prueba la sincronización:**
   - Realiza una compra de prueba en WooCommerce
   - Verificar en `/wp-content/logs/alegra-facturas/facturas-YYYY-MM-DD.log`

## 🧪 Modo Testing

La instalación incluye modo testing seguro:

### Para Sincronización:
```php
// En plugins/alegra-sincronizacion/includes/config.php
define('SYNC_MODO_TESTING', true);  // true = no afectar inventario real
define('SYNC_DRY_RUN', false);       // false = procesar normalmente
```

### Para Facturación:
```php
// En plugins/alegra-facturacion/includes/config.php
define('ALEGRA_MODO_TESTING', false);           // false = facturas normales
define('ALEGRA_GENERAR_FACTURA_ELECTRONICA', false); // false = SIN timbre DIAN
define('ALEGRA_DRY_RUN', false);                // false = crear realmente
```

## 🐛 Troubleshooting

### Error: "Failed to connect to Alegra API"

**Causas comunes:**
- Email o Token API incorrectos
- HTTPS no está habilitado
- Firewall bloqueando conexiones a api.alegra.com

**Solución:**
1. Verifica credenciales en config.php
2. Verifica que HTTPS esté habilitado
3. Contacta al proveedor de hosting

### Error: "DRY RUN simulation"

Este mensaje en los logs es normal. Significa que el sistema está en modo testing.

**Solución:** Cambia `SYNC_DRY_RUN` o `ALEGRA_DRY_RUN` a `false` en la configuración.

### No se pueden leer los logs

**Causas:**
- Permisos insuficientes en `/wp-content/logs/`

**Solución:**
```bash
chmod -R 755 /wp-content/logs/
```

## 📝 Próximos Pasos

1. [Leer la documentación de configuración avanzada](CONFIGURACIÓN.md)
2. [Personalizar según tus necesidades](CONTRIBUYENTES.md)
3. Realizar pruebas completas antes de pasar a producción

---

¿Problemas? Consulta los logs en `/wp-content/logs/` para más detalles.
