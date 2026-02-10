# Guía de Configuración Avanzada

## 📊 Parámetros de Configuración

### Plugin: Sincronización Alegra ↔ WooCommerce

**Archivo:** `plugins/alegra-sincronizacion/includes/config.php`

#### Credenciales de Alegra

```php
define('ALEGRA_SYNC_EMAIL', 'correo@tu-empresa.com');
define('ALEGRA_SYNC_TOKEN', 'tu_token_de_30_caracteres');
```

**¿Cómo obtenerlo?**
1. Login en [Alegra](https://alegra.com)
2. Menú > Configuración > Integraciones > API
3. Copia Email y Token

#### Credenciales de WooCommerce

```php
define('WOOCOMMERCE_API_URL', 'https://tu-tienda.com/');
define('WOOCOMMERCE_CONSUMER_KEY', 'ck_...');
define('WOOCOMMERCE_CONSUMER_SECRET', 'cs_...');
```

**¿Cómo obtenerlo?**
1. WordPress Admin > WooCommerce > Configuración > Avanzado > API REST
2. Crea una nueva key
3. Copia Consumer Key y Consumer Secret

#### Configuración de Sincronización

```php
// Modo de prueba (true = pruebas seguras, false = producción)
define('SYNC_MODO_TESTING', true);

// DRY RUN: Simular sin actualizar (true = simular, false = realizar cambios)
define('SYNC_DRY_RUN', false);

// Cantidad de productos por lote (máximo 30 en Alegra)
define('SYNC_BATCH_SIZE', 30);
```

---

### Plugin: Integración Alegra - Facturación

**Archivo:** `plugins/alegra-facturacion/includes/config.php`

#### Credenciales

```php
define('ALEGRA_FACTURAS_EMAIL', 'correo@tu-empresa.com');
define('ALEGRA_FACTURAS_TOKEN', 'tu_token_api');
```

#### Configuración de IDs Alegra

```php
// ID del template de numeración en Alegra
define('ALEGRA_NUMBER_TEMPLATE_ID', 1);

// ID de la bodega principal
define('ALEGRA_WAREHOUSE_ID', 1);

// ID del centro de costos
define('ALEGRA_COST_CENTER_ID', 1);

// ID del impuesto IVA (generalmente 3 para IVA 19% en Colombia)
define('ALEGRA_IMPUESTO_IVA_ID', 3);
```

**¿Cómo encontrar estos IDs?**
1. En Alegra, ve a Configuración > Empresa
2. Consulta los IDs en cada sección
3. Alterna el ID hasta que funcione correctamente

#### Modo de Operación

```php
// Generar factura electrónica con sello DIAN
define('ALEGRA_GENERAR_FACTURA_ELECTRONICA', false); // PRODUCCIÓN: true

// Modo testing: facturas como "borrador"
define('ALEGRA_MODO_TESTING', false); // PRODUCCIÓN: false

// DRY RUN: Simular sin crear
define('ALEGRA_DRY_RUN', false); // PRODUCCIÓN: false
```

---

### Plugin: Botón WhatsApp Flotante

**Archivo:** `plugins/whatsapp-widget/includes/config.php`

```php
// URL del enlace de WhatsApp
define('WHATSAPP_LINK', 'https://wa.link/GH4T3N');

// Texto del tooltip (message flotante)
define('WHATSAPP_TOOLTIP', '¡Escríbenos!');
```

**¿Cómo generar tu link?**
1. Ve a [WhatsApp Business](https://www.whatsapp.com/business/)
2. O usa [wa.me](https://wa.me) para crear enlaces directos

---

### Snippet: Checkout Personalizado

**Archivo:** `utils/checkout-localidades.php`

#### Configurar Localidades

```php
function gf_get_localidades_bogota() {
    return array(
        ''                    => 'Selecciona tu localidad',
        'Usaquén'             => 'Usaquén',
        'Chapinero'           => 'Chapinero',
        // ... más localidades
    );
}
```

**Agregar más localidades:**
1. Añade entradas al array dentro de `gf_get_localidades_bogota()`
2. Formato: `'codigo' => 'Nombre Visible'`

#### Configurar Tarifas por Localidad

```php
function gf_get_tarifa_localidad($localidad) {
    $tarifas = array(
        'Usaquén'        => 8000,   // Tarifa en pesos
        'Chapinero'      => 8500,
        'Suba'           => 9000,
        // ...
    );
    
    return isset($tarifas[$localidad]) ? $tarifas[$localidad] : 9000;
}
```

**Modificar tarifas:**
1. Edita los valores dentro del array `$tarifas`
2. Los valores están en pesos colombianos
3. El valor por defecto es 9000

---

## 🔐 Consideraciones de Seguridad

### 1. Proteger Credenciales

**❌ RIESGO:** Guardar credenciales en texto plano

**✅ SOLUCIÓN:** Usar variables de entorno

```php
// En lugar de:
define('ALEGRA_FACTURAS_TOKEN', 'tu_token');

// Usa:
define('ALEGRA_FACTURAS_TOKEN', getenv('ALEGRA_TOKEN'));
```

Y en tu `.env`:
```
ALEGRA_TOKEN=tu_token_secreto
```

### 2. Limitar Acceso a API

En Alegra:
1. Ve a Configuración > API
2. Crea una key con permisos limitados
3. Habilita solo los módulos necesarios

### 3. Usar HTTPS

**Obligatorio** para comunicación con Alegra.

Verifica:
```bash
curl -I https://tu-sitio.com
# Deberías ver: HTTP/1.1 200 OK
```

---

## 📊 Logs y Monitoreo

### Ubicación de Logs

```
/wp-content/logs/
├── alegra-sync/
│   └── sync-YYYY-MM-DD.log
└── alegra-facturas/
    └── facturas-YYYY-MM-DD.log
```

### Formato de Logs

```
[2026-02-10 14:30:45] [192.168.1.100] [admin] [INFO] Factura creada: 123456
[2026-02-10 14:35:20] [192.168.1.100] [guest] [ERROR] Error creando cliente
[2026-02-10 14:40:00] [CLI] [wordpress] [WARNING] DRY RUN: Sincronización simulada
```

### Monitoreo Recomendado

1. **Revisar logs diariamente:**
   ```bash
   tail -f /wp-content/logs/alegra-sync/sync-*.log
   ```

2. **Buscar errores:**
   ```bash
   grep "\[ERROR\]" /wp-content/logs/alegra-facturas/facturas-*.log
   ```

3. **Estadísticas de sincronización:**
   ```bash
   grep "\[INFO\]" /wp-content/logs/alegra-sync/sync-*.log | wc -l
   ```

---

## 🔧 Troubleshooting

### Problema: Las credenciales no funcionan

**Verificación:**
1. Copia exactamente desde Alegra (sin espacios)
2. Verifica que no haya caracteres invisibles
3. Prueba con una nueva key/token

### Problema: Los logs no se crean

**Verificación:**
```bash
ls -la /wp-content/logs/
# Debería mostrar permisos 755 o 777
```

**Solución:**
```bash
chmod 755 /wp-content/logs/
chmod 755 /wp-content/logs/alegra-sync/
chmod 755 /wp-content/logs/alegra-facturas/
```

### Problema: Las tarifas no se aplican

**Verificación:**
1. Verifica que el snippet esté activo
2. En la consola del navegador, busca errores JavaScript
3. Revisa que los nombres de localidades coincidan exactamente

---

## 🚀 Optimizaciones

### 1. Reducir Tamaño de Logs

```bash
# Comprimir logs viejos
gzip /wp-content/logs/alegra-*/sync-2026-01-*.log

# Eliminar logs con más de 30 días
find /wp-content/logs/ -name "*.log" -mtime +30 -delete
```

### 2. Incrementar Control de Batch

```php
// Para sincronización más rápida:
define('SYNC_BATCH_SIZE', 30); // Máximo permitido

// Para sincronización más segura:
define('SYNC_BATCH_SIZE', 10);
```

### 3. Programar Sincronización

Añade a `wp-cron.php`:
```php
add_action('wp_schedule_sync', 'alegra_procesar_sincronizacion');
wp_schedule_event(time(), 'hourly', 'wp_schedule_sync');
```

---

¿Necesitas ayuda? Consulta los logs en `/wp-content/logs/` para detalles específicos.
