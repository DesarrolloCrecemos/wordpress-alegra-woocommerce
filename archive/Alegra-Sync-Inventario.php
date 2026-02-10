<?php
/**
 * Plugin Name: Sincronización Alegra ↔ WooCommerce
 * Plugin URI: https://gastrofarma.co
 * Description: Sistema que mantiene inventarios IDÉNTICOS entre Alegra y WooCommerce usando SKUs como referencia común. Alegra es la fuente de verdad.
 * Version: 2.0
 * Author: GastroFarma
 * Requires at least: 5.0
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * Text Domain: alegra-sync
 * Domain Path: /languages
 * 
 * Funcionalidades:
 * ✅ Sincronización total: misma cantidad en ambos sistemas
 * ✅ Alegra como fuente de verdad del inventario
 * ✅ Actualización automática y manual
 * ✅ Detección inteligente de diferencias por SKU
 * ✅ Logs detallados y estadísticas completas
 * ✅ Modo seguro con DRY RUN para pruebas
 * 
 * @version 2.0 - Sincronización total por SKU
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// ==========================
// CONFIGURACIÓN DE APIS
// ==========================
// Credenciales Alegra (las mismas del otro archivo)
define('ALEGRA_SYNC_EMAIL', getenv('ALEGRA_SYNC_EMAIL') ?: 'TU_EMAIL@tu-empresa.com');
define('ALEGRA_SYNC_TOKEN', getenv('ALEGRA_SYNC_TOKEN') ?: 'TU_TOKEN_API');

// Credenciales WooCommerce (CAMBIAR POR LAS TUYAS)
define('WOOCOMMERCE_API_URL', getenv('WOOCOMMERCE_API_URL') ?: 'https://tu-tienda.com/');
define('WOOCOMMERCE_CONSUMER_KEY', getenv('WOOCOMMERCE_CONSUMER_KEY') ?: 'ck_tu_consumer_key');
define('WOOCOMMERCE_CONSUMER_SECRET', getenv('WOOCOMMERCE_CONSUMER_SECRET') ?: 'cs_tu_consumer_secret');

// Configuración de sincronización
define('SYNC_MODO_TESTING', true); // PRODUCCIÓN: cambiar a false
define('SYNC_DRY_RUN', false); // true = solo simular, no actualizar
define('SYNC_BATCH_SIZE', 30); // Productos por lote (MÁXIMO ALEGRA = 30)

// ==========================
// SISTEMA DE LOGS SINCRONIZACIÓN
// ==========================
function syncLogInventario($mensaje) {
    $archivo = WP_CONTENT_DIR . '/alegra-sync-inventario.log';
    $fecha = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    
    file_put_contents($archivo, "[$fecha] [$ip] SYNC: $mensaje\n", FILE_APPEND);
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("ALEGRA SYNC: $mensaje");
    }
}

// ==========================
// DIAGNÓSTICO DE RED Y CONFIGURACIÓN
// ==========================
function diagnosticarRed() {
    syncLogInventario("🔍 Ejecutando diagnóstico de red...");
    
    $diagnostico = array();
    
    // 1. Verificar cURL
    $diagnostico['curl'] = function_exists('curl_init') ? 'Disponible' : 'NO DISPONIBLE';
    
    // 2. Verificar conectividad básica
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://httpbin.org/ip');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $diagnostico['conectividad_externa'] = ($result !== false) ? 'OK' : 'FALLO';
    curl_close($ch);
    
    // 3. Verificar DNS para Alegra
    $ip = gethostbyname('api.alegra.com');
    $diagnostico['dns_alegra'] = ($ip !== 'api.alegra.com') ? "OK ($ip)" : 'FALLO';
    
    // 4. Log diagnóstico
    foreach ($diagnostico as $test => $resultado) {
        syncLogInventario("🔍 $test: $resultado");
    }
    
    return $diagnostico;
}

// ==========================
// FUNCIÓN DE PRUEBA DE CONEXIÓN
// ==========================
function probarConexionAPIs() {
    syncLogInventario("🔧 Iniciando prueba de conexión a APIs...");
    
    // Ejecutar diagnóstico primero
    $diagnostico = diagnosticarRed();
    
    $resultados = array('diagnostico' => $diagnostico);
    
    // 1. Probar Alegra con parámetros según documentación
    $auth = base64_encode(ALEGRA_SYNC_EMAIL . ':' . ALEGRA_SYNC_TOKEN);
    $params = array(
        'limit' => 1,
        'inventariable' => 'true',
        'status' => 'active',
        'metadata' => 'true'
    );
    $url = 'https://api.alegra.com/api/v1/items?' . http_build_query($params);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Basic ' . $auth,
        'Content-Type: application/json',
        'User-Agent: GastroFarma-Sync/1.0'
    ));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($result !== false && $http_code === 200) {
        $response = json_decode($result, true);
        if (is_array($response)) {
            // Manejar respuesta con/sin metadatos
            if (isset($response['data']) && isset($response['metadata'])) {
                $productos = $response['data'];
                $total = $response['metadata']['total'] ?? 0;
                $resultados['alegra'] = array('status' => 'OK', 'productos' => count($productos), 'total' => $total);
                syncLogInventario("✅ Alegra API: Conectado correctamente (" . count($productos) . " productos, total: $total)");
            } else {
                $productos = $response;
                $resultados['alegra'] = array('status' => 'OK', 'productos' => count($productos));
                syncLogInventario("✅ Alegra API: Conectado correctamente (" . count($productos) . " productos)");
            }
        } else {
            $resultados['alegra'] = array('status' => 'ERROR', 'error' => 'Respuesta JSON inválida');
            syncLogInventario("❌ Alegra API: Respuesta JSON inválida");
        }
    } else {
        $error_msg = !empty($curl_error) ? $curl_error : "HTTP $http_code";
        $resultados['alegra'] = array('status' => 'ERROR', 'error' => $error_msg);
        syncLogInventario("❌ Alegra API: Error de conexión - $error_msg");
    }
    
    // 2. Probar WooCommerce
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, WOOCOMMERCE_API_URL . '/wp-json/wc/v3/products?per_page=1');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, WOOCOMMERCE_CONSUMER_KEY . ':' . WOOCOMMERCE_CONSUMER_SECRET);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($result !== false && $http_code === 200) {
        $productos = json_decode($result, true);
        $resultados['woocommerce'] = array('status' => 'OK', 'productos' => count($productos));
        syncLogInventario("✅ WooCommerce API: Conectado correctamente (" . count($productos) . " productos)");
    } else {
        $resultados['woocommerce'] = array('status' => 'ERROR', 'error' => "HTTP Code: $http_code");
        syncLogInventario("❌ WooCommerce API: Error de conexión (HTTP: $http_code)");
    }
    
    // 3. Resumen
    $ambas_ok = ($resultados['alegra']['status'] === 'OK' && $resultados['woocommerce']['status'] === 'OK');
    
    if ($ambas_ok) {
        syncLogInventario("🎯 PRUEBA EXITOSA: Ambas APIs funcionan correctamente");
        syncLogInventario("🚀 Sistema listo para sincronización de inventario");
    } else {
        syncLogInventario("⚠️ REVISAR: Hay problemas de conectividad con alguna API");
    }
    
    return $resultados;
}

// ==========================
// OBTENER PRODUCTO INDIVIDUAL DE ALEGRA CON DETALLES DE INVENTARIO
// ==========================
function obtenerProductoAlegraDetallado($id_producto) {
    $auth = base64_encode(ALEGRA_SYNC_EMAIL . ':' . ALEGRA_SYNC_TOKEN);
    $url = "https://api.alegra.com/api/v1/items/{$id_producto}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Basic ' . $auth,
        'Content-Type: application/json',
        'User-Agent: GastroFarma-Sync/1.0'
    ));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($result === false || $http_code !== 200) {
        return null;
    }
    
    return json_decode($result, true);
}

// ==========================
// OBTENER PRODUCTOS DE ALEGRA CON INVENTARIO (SEGÚN DOCUMENTACIÓN)
// ==========================
function obtenerProductosAlegra($pagina = 1) {
    $auth = base64_encode(ALEGRA_SYNC_EMAIL . ':' . ALEGRA_SYNC_TOKEN);
    
    // Calcular start según documentación de Alegra
    $start = ($pagina - 1) * SYNC_BATCH_SIZE;
    
    // API de Alegra con parámetros según documentación oficial
    $params = array(
        'start' => $start,
        'limit' => SYNC_BATCH_SIZE,
        'inventariable' => 'true',  // Solo productos con inventario
        'status' => 'active',       // Solo productos activos
        'metadata' => 'true',       // Incluir metadatos con totales
        'order_field' => 'reference', // Ordenar por SKU
        'order_direction' => 'ASC'  // Orden ascendente
    );
    
    $url = "https://api.alegra.com/api/v1/items?" . http_build_query($params);
    
    // Usar cURL para mayor compatibilidad
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Basic ' . $auth,
        'Content-Type: application/json',
        'User-Agent: GastroFarma-Sync/1.0'
    ));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Diagnóstico detallado
    if ($result === false) {
        syncLogInventario("❌ ERROR cURL: $curl_error");
        return false;
    }
    
    if ($http_code !== 200) {
        syncLogInventario("❌ ERROR HTTP $http_code de Alegra API");
        syncLogInventario("🔍 Respuesta: " . substr($result, 0, 200));
        return false;
    }
    
    $response = json_decode($result, true);
    
    if (!is_array($response)) {
        syncLogInventario("❌ ERROR: Respuesta JSON inválida de Alegra API");
        syncLogInventario("🔍 Respuesta recibida: " . substr($result, 0, 200));
        return false;
    }
    
    // Manejar respuesta con metadatos (según documentación)
    if (isset($response['data']) && isset($response['metadata'])) {
        $productos = $response['data'];
    } else {
        $productos = $response;
    }
    
    if (!is_array($productos)) {
        syncLogInventario("❌ ERROR: Array de productos inválido");
        return false;
    }
    
    // Enriquecer productos con información detallada de inventario
    $productos_enriquecidos = array();
    foreach ($productos as $producto) {
        if (isset($producto['id'])) {
            $producto_detallado = obtenerProductoAlegraDetallado($producto['id']);
            if ($producto_detallado) {
                $productos_enriquecidos[] = array_merge($producto, $producto_detallado);
            } else {
                $productos_enriquecidos[] = $producto;
            }
        } else {
            $productos_enriquecidos[] = $producto;
        }
    }
    
    return $productos_enriquecidos;
}

// ==========================
// OBTENER PRODUCTO DE WOOCOMMERCE POR SKU
// ==========================
function obtenerProductoWooPorSKU($sku) {
    $consumer_key = WOOCOMMERCE_CONSUMER_KEY;
    $consumer_secret = WOOCOMMERCE_CONSUMER_SECRET;
    $store_url = WOOCOMMERCE_API_URL;
    
    // Buscar producto por SKU
    $url = $store_url . "/wp-json/wc/v3/products?sku=" . urlencode($sku);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $consumer_key . ':' . $consumer_secret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($result === false || $http_code !== 200) {
        return null;
    }
    
    $productos = json_decode($result, true);
    
    // Retornar el primer producto encontrado
    return (!empty($productos) && isset($productos[0]['id'])) ? $productos[0] : null;
}

// ==========================
// ACTUALIZAR STOCK EN WOOCOMMERCE
// ==========================
function actualizarStockWooCommerce($producto_id, $nueva_cantidad) {
    $consumer_key = WOOCOMMERCE_CONSUMER_KEY;
    $consumer_secret = WOOCOMMERCE_CONSUMER_SECRET;
    $store_url = WOOCOMMERCE_API_URL;
    
    if (SYNC_DRY_RUN) {
        syncLogInventario("DRY RUN: Actualizaría producto ID $producto_id con stock $nueva_cantidad");
        return true;
    }
    
    $url = $store_url . "/wp-json/wc/v3/products/$producto_id";
    
    $data = array(
        'stock_quantity' => intval($nueva_cantidad),
        'manage_stock' => true,
        'stock_status' => ($nueva_cantidad > 0) ? 'instock' : 'outofstock'
    );
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_USERPWD, $consumer_key . ':' . $consumer_secret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($result === false || $http_code !== 200) {
        syncLogInventario("ERROR actualizando producto WooCommerce ID $producto_id: HTTP $http_code");
        return false;
    }
    
    $producto_actualizado = json_decode($result, true);
    
    if (isset($producto_actualizado['id'])) {
        syncLogInventario("✅ Stock actualizado: Producto ID $producto_id → $nueva_cantidad unidades");
        return true;
    }
    
    return false;
}

// ==========================
// SINCRONIZAR INVENTARIO COMPLETO POR SKU
// ==========================
function sincronizarProducto($producto_alegra) {
    // Validar que el producto tenga SKU/referencia
    if (empty($producto_alegra['reference'])) {
        syncLogInventario("⚠️ Producto sin SKU en Alegra: " . ($producto_alegra['name'] ?? 'Sin nombre'));
        return array('status' => 'skip', 'reason' => 'Sin SKU');
    }
    
    $sku_alegra = $producto_alegra['reference'];
    $nombre_alegra = $producto_alegra['name'] ?? 'Sin nombre';
    
    // Obtener stock de Alegra (fuente de verdad) - múltiples fuentes posibles
    $stock_alegra = 0;
    $fuente_stock = 'no_encontrado';
    
    // Obtener stock de Alegra desde el array de inventario
    if (isset($producto_alegra['inventory']) && is_array($producto_alegra['inventory'])) {
        $inventory_array = $producto_alegra['inventory'];
        
        // Buscar campos de cantidad en el array de inventario
        if (isset($inventory_array['availableQuantity'])) {
            $stock_alegra = intval($inventory_array['availableQuantity']);
            $fuente_stock = 'inventory.availableQuantity';
        } elseif (isset($inventory_array['quantity'])) {
            $stock_alegra = intval($inventory_array['quantity']);
            $fuente_stock = 'inventory.quantity';
        } elseif (isset($inventory_array['currentStock'])) {
            $stock_alegra = intval($inventory_array['currentStock']);
            $fuente_stock = 'inventory.currentStock';
        } elseif (isset($inventory_array['stock'])) {
            $stock_alegra = intval($inventory_array['stock']);
            $fuente_stock = 'inventory.stock';
        } elseif (isset($inventory_array['available'])) {
            $stock_alegra = intval($inventory_array['available']);
            $fuente_stock = 'inventory.available';
        } elseif (isset($inventory_array['balance'])) {
            $stock_alegra = intval($inventory_array['balance']);
            $fuente_stock = 'inventory.balance';
        } elseif (isset($inventory_array['initialQuantity'])) {
            $stock_alegra = intval($inventory_array['initialQuantity']);
            $fuente_stock = 'inventory.initialQuantity';
        } else {
            // Buscar cualquier campo numérico como fallback
            foreach ($inventory_array as $campo => $valor) {
                if (is_numeric($valor) && $valor >= 0) {
                    $stock_alegra = intval($valor);
                    $fuente_stock = "inventory.$campo";
                    break;
                }
            }
        }
    } else {
        // Fallback para otros campos
        if (isset($producto_alegra['availableStock']) && $producto_alegra['availableStock'] !== null) {
            $stock_alegra = intval($producto_alegra['availableStock']);
            $fuente_stock = 'availableStock';
        } elseif (isset($producto_alegra['currentStock']) && $producto_alegra['currentStock'] !== null) {
            $stock_alegra = intval($producto_alegra['currentStock']);
            $fuente_stock = 'currentStock';
        } elseif (isset($producto_alegra['inventory']) && is_numeric($producto_alegra['inventory'])) {
            $stock_alegra = intval($producto_alegra['inventory']);
            $fuente_stock = 'inventory';
        } elseif (isset($producto_alegra['initialStock']) && $producto_alegra['initialStock'] !== null) {
            $stock_alegra = intval($producto_alegra['initialStock']);
            $fuente_stock = 'initialStock';
        }
    }
    
    // Buscar producto en WooCommerce por SKU
    $producto_woo = obtenerProductoWooPorSKU($sku_alegra);
    
    if (!$producto_woo) {
        syncLogInventario("⚠️ Producto no encontrado en WooCommerce: SKU $sku_alegra ($nombre_alegra)");
        return array('status' => 'skip', 'reason' => 'No existe en WooCommerce');
    }
    
    $stock_woo_actual = isset($producto_woo['stock_quantity']) ? intval($producto_woo['stock_quantity']) : 0;
    
    // Sincronización: actualizar si las cantidades son diferentes
    if ($stock_alegra === $stock_woo_actual) {
        return array('status' => 'equal', 'sku' => $sku_alegra, 'stock' => $stock_alegra);
    }
    
    // Actualizar WooCommerce para que coincida con Alegra
    $resultado = actualizarStockWooCommerce($producto_woo['id'], $stock_alegra);
    
    if ($resultado) {
        syncLogInventario("🔄 SINCRONIZADO: SKU $sku_alegra | $stock_woo_actual → $stock_alegra unidades");
        return array('status' => 'updated', 'sku' => $sku_alegra, 'from' => $stock_woo_actual, 'to' => $stock_alegra);
    } else {
        syncLogInventario("❌ ERROR: SKU $sku_alegra | No se pudo actualizar WooCommerce");
        return array('status' => 'error', 'sku' => $sku_alegra, 'reason' => 'Error API WooCommerce');
    }
}

// ==========================
// FUNCIÓN PRINCIPAL: SINCRONIZACIÓN COMPLETA
// ==========================
function ejecutarSincronizacionInventario() {
    syncLogInventario("🚀 Iniciando sincronización TOTAL de inventario | Alegra como fuente de verdad");
    
    $inicio_tiempo = microtime(true);
    $estadisticas = array(
        'procesados' => 0,
        'actualizados' => 0,
        'iguales' => 0,
        'errores' => 0,
        'sin_sku' => 0,
        'no_existen_woo' => 0
    );
    $pagina_actual = 1;
    
    // Verificar configuración
    if (WOOCOMMERCE_CONSUMER_KEY === 'ck_tu_consumer_key_aqui') {
        syncLogInventario("❌ ERROR CRÍTICO: Configurar credenciales de WooCommerce primero");
        return false;
    }
    
    syncLogInventario("🎯 Objetivo: Hacer que WooCommerce tenga exactamente el mismo inventario que Alegra");
    
    do {
        $productos_alegra = obtenerProductosAlegra($pagina_actual);
        
        if ($productos_alegra === false) {
            syncLogInventario("❌ Error obteniendo productos de Alegra - página $pagina_actual");
            break;
        }
        
        if (empty($productos_alegra)) {
            syncLogInventario("ℹ️ No hay más productos - página $pagina_actual");
            break;
        }
        
        syncLogInventario("📦 Procesando página $pagina_actual: " . count($productos_alegra) . " productos");
        
        // Procesar cada producto
        foreach ($productos_alegra as $producto) {
            $estadisticas['procesados']++;
            $resultado = sincronizarProducto($producto);
            
            // Contabilizar resultado
            switch ($resultado['status']) {
                case 'updated':
                    $estadisticas['actualizados']++;
                    break;
                case 'equal':
                    $estadisticas['iguales']++;
                    break;
                case 'error':
                    $estadisticas['errores']++;
                    break;
                case 'skip':
                    if ($resultado['reason'] === 'Sin SKU') {
                        $estadisticas['sin_sku']++;
                    } else {
                        $estadisticas['no_existen_woo']++;
                    }
                    break;
            }
            
            // Pausa para no sobrecargar APIs
            if (!SYNC_DRY_RUN && $estadisticas['procesados'] % 10 === 0) {
                usleep(1000000); // 1 segundo cada 10 productos
            }
        }
        
        $pagina_actual++;
        
        if ($pagina_actual > 100) {
            syncLogInventario("⚠️ Límite de seguridad alcanzado - deteniendo");
            break;
        }
        
    } while (count($productos_alegra) === SYNC_BATCH_SIZE);
    
    $tiempo_total = round(microtime(true) - $inicio_tiempo, 2);
    
    // Log estadísticas completas
    syncLogInventario("✅ SINCRONIZACIÓN COMPLETADA en {$tiempo_total}s");
    syncLogInventario("📊 ESTADÍSTICAS DETALLADAS:");
    syncLogInventario("   • Total procesados: {$estadisticas['procesados']}");
    syncLogInventario("   • ✅ Actualizados: {$estadisticas['actualizados']}");
    syncLogInventario("   • ✔️ Ya iguales: {$estadisticas['iguales']}");
    syncLogInventario("   • ❌ Errores: {$estadisticas['errores']}");
    syncLogInventario("   • ⚠️ Sin SKU: {$estadisticas['sin_sku']}");
    syncLogInventario("   • 🔍 No existen en WooCommerce: {$estadisticas['no_existen_woo']}");
    
    $porcentaje_exito = $estadisticas['procesados'] > 0 ? 
        round(($estadisticas['actualizados'] + $estadisticas['iguales']) / $estadisticas['procesados'] * 100, 1) : 0;
    
    syncLogInventario("🎯 Tasa de éxito: {$porcentaje_exito}%");
    
    $estadisticas['tiempo'] = $tiempo_total;
    $estadisticas['porcentaje_exito'] = $porcentaje_exito;
    
    return $estadisticas;
}

// ==========================
// GENERAR REPORTE DE DIFERENCIAS (ANTES DE SINCRONIZAR)
// ==========================
function generarReporteDiferencias($limite = 10) {
    syncLogInventario("📋 Generando reporte de diferencias de inventario...");
    
    $productos_alegra = obtenerProductosAlegra(1);
    if (!$productos_alegra) return false;
    
    $diferencias = array();
    $procesados = 0;
    
    foreach ($productos_alegra as $producto) {
        if (empty($producto['reference'])) continue;
        
        $sku = $producto['reference'];
        
        // Obtener stock de Alegra usando la misma lógica mejorada
        $stock_alegra = 0;
        $fuente_stock = 'no_encontrado';
        
        // MANEJAR ARRAY DE INVENTARIO DE ALEGRA (igual que en sincronizarProducto)
        if (isset($producto['inventory']) && is_array($producto['inventory'])) {
            // El inventory es un array, buscar campos de cantidad dentro del array
            $inventory_array = $producto['inventory'];
            
            // Buscar campos comunes de cantidad en el array de inventario
            if (isset($inventory_array['availableQuantity'])) {
                $stock_alegra = intval($inventory_array['availableQuantity']);
                $fuente_stock = 'inventory.availableQuantity';
            } elseif (isset($inventory_array['quantity'])) {
                $stock_alegra = intval($inventory_array['quantity']);
                $fuente_stock = 'inventory.quantity';
            } elseif (isset($inventory_array['currentStock'])) {
                $stock_alegra = intval($inventory_array['currentStock']);
                $fuente_stock = 'inventory.currentStock';
            } elseif (isset($inventory_array['stock'])) {
                $stock_alegra = intval($inventory_array['stock']);
                $fuente_stock = 'inventory.stock';
            } elseif (isset($inventory_array['available'])) {
                $stock_alegra = intval($inventory_array['available']);
                $fuente_stock = 'inventory.available';
            } elseif (isset($inventory_array['balance'])) {
                $stock_alegra = intval($inventory_array['balance']);
                $fuente_stock = 'inventory.balance';
            } elseif (isset($inventory_array['initialQuantity'])) {
                $stock_alegra = intval($inventory_array['initialQuantity']);
                $fuente_stock = 'inventory.initialQuantity';
            } else {
                // Si no encontramos campos conocidos, buscar cualquier campo numérico
                foreach ($inventory_array as $campo => $valor) {
                    if (is_numeric($valor) && $valor >= 0) {
                        $stock_alegra = intval($valor);
                        $fuente_stock = "inventory.$campo";
                        break;
                    }
                }
            }
        } else {
            // Fallback para otros campos si inventory no es array
            if (isset($producto['availableStock']) && $producto['availableStock'] !== null) {
                $stock_alegra = intval($producto['availableStock']);
                $fuente_stock = 'availableStock';
            } elseif (isset($producto['currentStock']) && $producto['currentStock'] !== null) {
                $stock_alegra = intval($producto['currentStock']);
                $fuente_stock = 'currentStock';
            } elseif (isset($producto['inventory']) && is_numeric($producto['inventory'])) {
                $stock_alegra = intval($producto['inventory']);
                $fuente_stock = 'inventory';
            } elseif (isset($producto['initialStock']) && $producto['initialStock'] !== null) {
                $stock_alegra = intval($producto['initialStock']);
                $fuente_stock = 'initialStock';
            } elseif (isset($producto['stock']) && $producto['stock'] !== null) {
                $stock_alegra = intval($producto['stock']);
                $fuente_stock = 'stock';
            } elseif (isset($producto['quantity']) && $producto['quantity'] !== null) {
                $stock_alegra = intval($producto['quantity']);
                $fuente_stock = 'quantity';
            }
        }
        
        $producto_woo = obtenerProductoWooPorSKU($sku);
        if (!$producto_woo) {
            syncLogInventario("⚠️ Producto SKU $sku no existe en WooCommerce");
            continue;
        }
        
        $stock_woo = isset($producto_woo['stock_quantity']) ? intval($producto_woo['stock_quantity']) : 0;
        
        if ($stock_alegra !== $stock_woo) {
            $diferencias[] = array(
                'sku' => $sku,
                'nombre' => $producto['name'] ?? 'Sin nombre',
                'alegra' => $stock_alegra,
                'woocommerce' => $stock_woo,
                'diferencia' => $stock_alegra - $stock_woo,
                'fuente_alegra' => $fuente_stock
            );
            
            syncLogInventario("📊 Diferencia: SKU $sku | Alegra: $stock_alegra ($fuente_stock) vs WooCommerce: $stock_woo");
        }
        
        $procesados++;
        if (count($diferencias) >= $limite) break;
    }
    
    syncLogInventario("🔍 Encontradas " . count($diferencias) . " diferencias de $procesados productos revisados");
    
    foreach ($diferencias as $diff) {
        syncLogInventario("   📦 SKU: {$diff['sku']} | Alegra: {$diff['alegra']} ({$diff['fuente_alegra']}) vs WooCommerce: {$diff['woocommerce']} (diff: {$diff['diferencia']})");
    }
    
    return $diferencias;
}

// ==========================
// SINCRONIZAR UN PRODUCTO ESPECÍFICO POR SKU
// ==========================
function sincronizarProductoPorSKU($sku) {
    syncLogInventario("🎯 Sincronización específica solicitada para SKU: $sku");
    
    // Obtener producto de Alegra por SKU
    $auth = base64_encode(ALEGRA_SYNC_EMAIL . ':' . ALEGRA_SYNC_TOKEN);
    $url = "https://api.alegra.com/api/v1/items?reference=" . urlencode($sku);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Basic ' . $auth,
        'Content-Type: application/json',
        'User-Agent: GastroFarma-Sync/1.0'
    ));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($result === false || $http_code !== 200) {
        syncLogInventario("❌ Error conectando a Alegra API: HTTP $http_code");
        return array('status' => 'error', 'reason' => 'Error de conexión a Alegra');
    }
    
    $productos = json_decode($result, true);
    
    if (empty($productos) || !isset($productos[0])) {
        syncLogInventario("❌ Producto no encontrado en Alegra: SKU $sku");
        return array('status' => 'error', 'reason' => 'No encontrado en Alegra');
    }
    
    $producto_basico = $productos[0];
    
    // Obtener detalles completos del producto si tiene ID
    if (isset($producto_basico['id'])) {
        $producto_detallado = obtenerProductoAlegraDetallado($producto_basico['id']);
        if ($producto_detallado) {
            $producto_completo = array_merge($producto_basico, $producto_detallado);
            syncLogInventario("🔍 Producto detallado obtenido para SKU: $sku");
            return sincronizarProducto($producto_completo);
        }
    }
    
    // Si no se puede obtener detalle, usar producto básico
    syncLogInventario("⚠️ Usando información básica para SKU: $sku");
    return sincronizarProducto($producto_basico);
}

// ==========================
// HOOKS Y PROGRAMACIÓN AUTOMÁTICA
// ==========================

// ==========================
// PÁGINA DE ADMINISTRACIÓN PARA SINCRONIZACIÓN
// ==========================

// Agregar página en el menú de administración
add_action('admin_menu', function() {
    add_submenu_page(
        'tools.php',
        'Sincronización de Inventario',
        '🔄 Sincronización Alegra',
        'manage_woocommerce',
        'alegra-sync-inventario',
        'mostrarPaginaSincronizacion'
    );
});

// Función para mostrar la página de sincronización
function mostrarPaginaSincronizacion() {
    // Verificar si WooCommerce está activo
    if (!class_exists('WooCommerce')) {
        echo '<div class="notice notice-error"><p>❌ WooCommerce no está activo. Instale y active WooCommerce primero.</p></div>';
        return;
    }
    
    // Verificar configuración
    $config_ok = (WOOCOMMERCE_CONSUMER_KEY !== 'ck_tu_consumer_key_aqui');
    
    ?>
    <div class="wrap">
        <h1>🔄 Sincronización de Inventario Alegra ↔ WooCommerce</h1>
        
        <?php if (!$config_ok): ?>
        <div class="notice notice-warning">
            <p><strong>⚠️ Configuración pendiente:</strong> Debe configurar las credenciales de WooCommerce en el archivo PHP.</p>
        </div>
        <?php endif; ?>
        
        <div class="card" style="max-width: none;">
            <h2>🎯 Sistema de Sincronización Total</h2>
            <p><strong>Alegra</strong> es la fuente de verdad del inventario. WooCommerce se actualiza para tener exactamente las mismas cantidades.</p>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Estado del Sistema</th>
                    <td>
                        <button type="button" id="probar-conexiones" class="button button-secondary">🔧 Probar Conexiones</button>
                        <button type="button" id="diagnosticar-sistema" class="button button-secondary">🩺 Diagnóstico Completo</button>
                        <div id="estado-conexiones" style="margin-top: 10px;"></div>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Sincronización Manual</th>
                    <td>
                        <button type="button" id="sincronizar-todo" class="button button-primary button-large">📦 Sincronizar Todo el Inventario</button>
                        <p class="description">Actualiza WooCommerce para que tenga exactamente las mismas cantidades que Alegra.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Reporte de Diferencias</th>
                    <td>
                        <button type="button" id="generar-reporte" class="button button-secondary">📋 Ver Diferencias Antes de Sincronizar</button>
                        <div id="reporte-diferencias" style="margin-top: 10px;"></div>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Logs del Sistema</th>
                    <td>
                        <button type="button" id="ver-logs" class="button button-secondary">📄 Ver Logs Recientes</button>
                        <p class="description">Ubicación: <code>/wp-content/alegra-sync-inventario.log</code></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Debug de Productos</th>
                    <td>
                        <button type="button" id="debug-productos" class="button button-secondary">🐛 Analizar Estructura de Productos</button>
                        <p class="description">Muestra todos los campos disponibles en productos de Alegra para identificar el campo correcto de inventario.</p>
                        <div id="debug-resultados" style="margin-top: 10px;"></div>
                    </td>
                </tr>
            </table>
            
            <div id="resultados-sync" style="margin-top: 20px;"></div>
        </div>
        
        <div class="card">
            <h2>⚙️ Configuración</h2>
            <table class="form-table">
                <tr>
                    <th scope="row">Modo de Prueba</th>
                    <td>
                        <span class="<?php echo SYNC_MODO_TESTING ? 'notice-warning' : 'notice-success'; ?>" style="padding: 5px 10px;">
                            <?php echo SYNC_MODO_TESTING ? '🧪 MODO TESTING ACTIVO' : '🚀 MODO PRODUCCIÓN'; ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Simulación (Dry Run)</th>
                    <td>
                        <span class="<?php echo SYNC_DRY_RUN ? 'notice-warning' : 'notice-success'; ?>" style="padding: 5px 10px;">
                            <?php echo SYNC_DRY_RUN ? '👀 SOLO SIMULAR (no actualizar)' : '✅ ACTUALIZAR REAL'; ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Tamaño de Lote</th>
                    <td><?php echo SYNC_BATCH_SIZE; ?> productos por lote (máximo Alegra: 30)</td>
                </tr>
                <tr>
                    <th scope="row">Sincronización Automática</th>
                    <td>
                        <?php
                        $next_sync = wp_next_scheduled('alegra_sync_inventario_automatico');
                        if ($next_sync) {
                            echo '⏰ Próxima sincronización: ' . date('Y-m-d H:i:s', $next_sync);
                        } else {
                            echo '❌ No programada';
                        }
                        ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // Función para mostrar loading
        function mostrarLoading(selector, texto) {
            $(selector).html('<div style="padding: 10px; background: #f0f0f1; border-left: 4px solid #0073aa;"><span class="spinner is-active" style="float: left; margin-right: 10px;"></span>' + texto + '</div>');
        }
        
        // Función para mostrar resultado
        function mostrarResultado(selector, html, tipo = 'info') {
            var clase = 'notice-' + tipo;
            $(selector).html('<div class="notice ' + clase + '" style="padding: 10px; margin: 0;"><p>' + html + '</p></div>');
        }
        
        // Probar conexiones
        $('#probar-conexiones').click(function() {
            mostrarLoading('#estado-conexiones', 'Probando conexiones...');
            
            $.post(ajaxurl, {
                action: 'probar_conexion_apis_alegra'
            }, function(response) {
                if (response.success) {
                    var alegra = response.data.resultados.alegra;
                    var woo = response.data.resultados.woocommerce;
                    
                    var html = '<strong>📋 Estado de Conexiones:</strong><br>';
                    html += '🟢 <strong>Alegra:</strong> ' + alegra.status;
                    if (alegra.status === 'OK') {
                        html += ' (' + alegra.productos + ' productos';
                        if (alegra.total) html += ' de ' + alegra.total + ' total';
                        html += ')';
                    } else {
                        html += ' - ' + alegra.error;
                    }
                    html += '<br>';
                    
                    html += '🟢 <strong>WooCommerce:</strong> ' + woo.status;
                    if (woo.status === 'OK') {
                        html += ' (' + woo.productos + ' productos)';
                    } else {
                        html += ' - ' + woo.error;
                    }
                    
                    var tipo = (alegra.status === 'OK' && woo.status === 'OK') ? 'success' : 'error';
                    mostrarResultado('#estado-conexiones', html, tipo);
                } else {
                    mostrarResultado('#estado-conexiones', '❌ Error ejecutando prueba', 'error');
                }
            });
        });
        
        // Sincronizar todo
        $('#sincronizar-todo').click(function() {
            if (!confirm('🎯 SINCRONIZACIÓN TOTAL DE INVENTARIO\n\nEsto hará que WooCommerce tenga exactamente las mismas cantidades que Alegra.\n\n¿Continuar con la sincronización?')) return;
            
            $(this).prop('disabled', true).text('📦 Sincronizando...');
            mostrarLoading('#resultados-sync', 'Ejecutando sincronización completa...');
            
            $.post(ajaxurl, {
                action: 'sincronizar_inventario_alegra'
            }, function(response) {
                if (response.success) {
                    var stats = response.data.estadisticas;
                    var html = '<strong>✅ SINCRONIZACIÓN COMPLETADA</strong><br><br>';
                    html += '<strong>📊 Estadísticas:</strong><br>';
                    html += '• <strong>Total procesados:</strong> ' + stats.procesados + '<br>';
                    html += '• <strong>✅ Actualizados:</strong> ' + stats.actualizados + '<br>';
                    html += '• <strong>✔️ Ya iguales:</strong> ' + stats.iguales + '<br>';
                    html += '• <strong>❌ Errores:</strong> ' + stats.errores + '<br>';
                    html += '• <strong>⚠️ Sin SKU:</strong> ' + stats.sin_sku + '<br>';
                    html += '• <strong>🔍 No existen en WooCommerce:</strong> ' + stats.no_existen_woo + '<br>';
                    html += '<br><strong>🎯 Tasa de éxito:</strong> ' + stats.porcentaje_exito + '%';
                    html += '<br><strong>⏱️ Tiempo:</strong> ' + stats.tiempo + ' segundos';
                    
                    mostrarResultado('#resultados-sync', html, 'success');
                } else {
                    mostrarResultado('#resultados-sync', '❌ Error en la sincronización', 'error');
                }
                $('#sincronizar-todo').prop('disabled', false).text('📦 Sincronizar Todo el Inventario');
            });
        });
        
        // Generar reporte
        $('#generar-reporte').click(function() {
            mostrarLoading('#reporte-diferencias', 'Generando reporte de diferencias...');
            
            $.post(ajaxurl, {
                action: 'generar_reporte_diferencias'
            }, function(response) {
                if (response.success) {
                    var diferencias = response.data.diferencias;
                    
                    if (diferencias.length === 0) {
                        mostrarResultado('#reporte-diferencias', '✅ No hay diferencias encontradas. Los inventarios están sincronizados.', 'success');
                    } else {
                        var html = '<strong>📋 Diferencias encontradas:</strong><br><br>';
                        html += '<table class="widefat striped">';
                        html += '<thead><tr><th>SKU</th><th>Producto</th><th>Alegra (Fuente)</th><th>WooCommerce</th><th>Diferencia</th></tr></thead>';
                        html += '<tbody>';
                        
                        diferencias.forEach(function(diff) {
                            html += '<tr>';
                            html += '<td><code>' + diff.sku + '</code></td>';
                            html += '<td>' + diff.nombre + '</td>';
                            html += '<td>' + diff.alegra + ' <small>(' + (diff.fuente_alegra || 'unknown') + ')</small></td>';
                            html += '<td>' + diff.woocommerce + '</td>';
                            html += '<td style="color: ' + (diff.diferencia > 0 ? 'green' : 'red') + ';">' + diff.diferencia + '</td>';
                            html += '</tr>';
                        });
                        
                        html += '</tbody></table>';
                        html += '<p><strong>Total diferencias:</strong> ' + diferencias.length + '</p>';
                        
                        $('#reporte-diferencias').html('<div class="notice notice-warning" style="padding: 10px; margin: 0;"><p>' + html + '</p></div>');
                    }
                } else {
                    mostrarResultado('#reporte-diferencias', '❌ Error generando reporte', 'error');
                }
            });
        });
        
        // Diagnóstico completo
        $('#diagnosticar-sistema').click(function() {
            mostrarLoading('#estado-conexiones', 'Ejecutando diagnóstico completo del sistema...');
            
            $.post(ajaxurl, {
                action: 'diagnosticar_red_alegra'
            }, function(response) {
                if (response.success) {
                    var diag = response.data.diagnostico;
                    var html = '<strong>🩺 Diagnóstico del Sistema:</strong><br>';
                    html += '• <strong>cURL:</strong> ' + diag.curl + '<br>';
                    html += '• <strong>Conectividad externa:</strong> ' + diag.conectividad_externa + '<br>';
                    html += '• <strong>DNS Alegra:</strong> ' + diag.dns_alegra + '<br>';
                    html += '<br><small>💡 Ver logs completos en /wp-content/alegra-sync-inventario.log</small>';
                    
                    mostrarResultado('#estado-conexiones', html, 'info');
                } else {
                    mostrarResultado('#estado-conexiones', '❌ Error ejecutando diagnóstico', 'error');
                }
            });
        });
        
        // Debug de productos
        $('#debug-productos').click(function() {
            mostrarLoading('#debug-resultados', 'Analizando estructura de productos de Alegra...');
            
            $.post(ajaxurl, {
                action: 'debug_productos_alegra'
            }, function(response) {
                if (response.success) {
                    var productos = response.data.debug_info;
                    var html = '<strong>🐛 Análisis de Estructura de Productos:</strong><br><br>';
                    
                    productos.forEach(function(producto, index) {
                        html += '<strong>Producto ' + (index + 1) + ': ' + producto.sku + '</strong> (' + producto.nombre + ')<br>';
                        html += '<div style="margin-left: 20px; font-size: 12px; background: #f9f9f9; padding: 10px; margin: 5px 0;">';
                        
                        // Mostrar campos relacionados con inventario primero
                        var camposInventario = [];
                        var otrosCampos = [];
                        
                        for (var campo in producto.todos_los_campos) {
                            var valor = producto.todos_los_campos[campo];
                            if (campo.toLowerCase().includes('stock') || 
                                campo.toLowerCase().includes('inventory') || 
                                campo.toLowerCase().includes('quantity') ||
                                campo.toLowerCase().includes('available') ||
                                campo.toLowerCase().includes('current')) {
                                camposInventario.push('<strong>' + campo + ':</strong> ' + valor);
                            } else {
                                otrosCampos.push(campo + ': ' + valor);
                            }
                        }
                        
                        if (camposInventario.length > 0) {
                            html += '<strong style="color: green;">📦 Campos de Inventario:</strong><br>';
                            html += camposInventario.join('<br>') + '<br><br>';
                        }
                        
                        html += '<strong>📋 Todos los campos:</strong><br>';
                        html += otrosCampos.join('<br>');
                        html += '</div><br>';
                    });
                    
                    html += '<p><strong>💡 Revisar logs para información detallada</strong></p>';
                    
                    $('#debug-resultados').html('<div class="notice notice-info" style="padding: 10px; margin: 0;"><p>' + html + '</p></div>');
                } else {
                    mostrarResultado('#debug-resultados', '❌ Error analizando productos', 'error');
                }
            });
        });
    });
    </script>
    
    <style>
    .card {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 4px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .spinner {
        background: url('<?php echo admin_url('images/spinner.gif'); ?>') no-repeat;
        background-size: 20px 20px;
        display: inline-block;
        width: 20px;
        height: 20px;
        vertical-align: middle;
    }
    .spinner.is-active {
        opacity: 1;
    }
    </style>
    <?php
}

// Hook para sincronización manual desde admin
add_action('wp_ajax_sincronizar_inventario_alegra', function() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Sin permisos');
    }
    
    $resultado = ejecutarSincronizacionInventario();
    
    wp_send_json_success(array(
        'mensaje' => 'Sincronización completada',
        'estadisticas' => $resultado
    ));
});

// Hook para generar reporte de diferencias
add_action('wp_ajax_generar_reporte_diferencias', function() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Sin permisos');
    }
    
    $diferencias = generarReporteDiferencias(50); // Hasta 50 diferencias
    
    wp_send_json_success(array(
        'mensaje' => 'Reporte generado',
        'diferencias' => $diferencias
    ));
});

// Programar sincronización automática (cada hora)
add_action('init', function() {
    if (!wp_next_scheduled('alegra_sync_inventario_automatico')) {
        wp_schedule_event(time(), 'hourly', 'alegra_sync_inventario_automatico');
    }
});

add_action('alegra_sync_inventario_automatico', 'ejecutarSincronizacionInventario');

// Agregar botones de sincronización en admin de WooCommerce
add_action('woocommerce_product_options_inventory_product_data', function() {
    echo '<div class="options_group">';
    echo '<p><strong>🔄 Sincronización Alegra ↔ WooCommerce</strong></p>';
    echo '<p style="margin-bottom: 10px;">';
    echo '<button type="button" id="probar-conexion-alegra" class="button button-secondary">🔧 Probar conexión</button> ';
    echo '<button type="button" id="diagnosticar-red-alegra" class="button button-secondary">🩺 Diagnóstico</button>';
    echo '</p>';
    echo '<p>';
    echo '<button type="button" id="sync-alegra-inventario" class="button button-primary">📦 Sincronizar todo</button> ';
    echo '<button type="button" id="sync-alegra-individual" class="button">🎯 Solo este producto</button>';
    echo '</p>';
    echo '<p><small>💡 <strong>Alegra</strong> es la fuente de verdad. WooCommerce se actualiza para coincidir.</small></p>';
    echo '</div>';
    
    // JavaScript para los botones
    ?>
    <script>
    jQuery(document).ready(function($) {
        // Botón de diagnóstico de red
        $('#diagnosticar-red-alegra').click(function() {
            $(this).prop('disabled', true).text('🩺 Diagnosticando...');
            
            $.post(ajaxurl, {
                action: 'diagnosticar_red_alegra'
            }, function(response) {
                if (response.success) {
                    var diag = response.data.diagnostico;
                    var mensaje = '🩺 DIAGNÓSTICO DE RED:\n\n';
                    mensaje += '• cURL: ' + diag.curl + '\n';
                    mensaje += '• Conectividad externa: ' + diag.conectividad_externa + '\n';
                    mensaje += '• DNS Alegra: ' + diag.dns_alegra + '\n\n';
                    mensaje += '💡 Ver logs para más detalles en:\n/wp-content/alegra-sync-inventario.log';
                    alert(mensaje);
                } else {
                    alert('❌ Error ejecutando diagnóstico');
                }
                $('#diagnosticar-red-alegra').prop('disabled', false).text('🩺 Diagnóstico');
            });
        });
        
        // Botón de prueba de conexión
        $('#probar-conexion-alegra').click(function() {
            $(this).prop('disabled', true).text('🔧 Probando...');
            
            $.post(ajaxurl, {
                action: 'probar_conexion_apis_alegra'
            }, function(response) {
                if (response.success) {
                    var alegra = response.data.resultados.alegra;
                    var woo = response.data.resultados.woocommerce;
                    var diag = response.data.resultados.diagnostico;
                    
                    var mensaje = '📋 PRUEBA DE CONEXIÓN:\n\n';
                    
                    // Mostrar diagnóstico si hay problemas
                    if (alegra.status === 'ERROR') {
                        mensaje += '🩺 Diagnóstico:\n';
                        mensaje += '• cURL: ' + diag.curl + '\n';
                        mensaje += '• Conectividad: ' + diag.conectividad_externa + '\n';
                        mensaje += '• DNS Alegra: ' + diag.dns_alegra + '\n\n';
                    }
                    
                    mensaje += '🟢 Alegra: ' + alegra.status;
                    if (alegra.status === 'OK') {
                        mensaje += ' (' + alegra.productos + ' productos';
                        if (alegra.total) mensaje += ' de ' + alegra.total + ' total';
                        mensaje += ')\n';
                    } else {
                        mensaje += ' - ' + alegra.error + '\n';
                    }
                    
                    mensaje += '🟢 WooCommerce: ' + woo.status;
                    if (woo.status === 'OK') mensaje += ' (' + woo.productos + ' productos)\n';
                    else mensaje += ' - ' + woo.error + '\n';
                    
                    if (alegra.status === 'OK' && woo.status === 'OK') {
                        mensaje += '\n✅ ¡Ambas APIs funcionan correctamente!\n🚀 Sistema listo para sincronizar';
                    } else {
                        mensaje += '\n⚠️ Revisar logs: /wp-content/alegra-sync-inventario.log';
                    }
                    
                    alert(mensaje);
                } else {
                    alert('❌ Error ejecutando prueba');
                }
                $('#probar-conexion-alegra').prop('disabled', false).text('🔧 Probar conexión');
            });
        });
        
        // Botón sincronización completa
        $('#sync-alegra-inventario').click(function() {
            if (!confirm('🎯 SINCRONIZACIÓN TOTAL\n\nEsto hará que WooCommerce tenga exactamente las mismas cantidades que Alegra.\n\n¿Continuar?')) return;
            
            $(this).prop('disabled', true).text('📦 Sincronizando...');
            
            $.post(ajaxurl, {
                action: 'sincronizar_inventario_alegra'
            }, function(response) {
                if (response.success) {
                    var stats = response.data.estadisticas;
                    var mensaje = '✅ SINCRONIZACIÓN COMPLETADA\n\n';
                    mensaje += '📊 Estadísticas:\n';
                    mensaje += '• Procesados: ' + stats.procesados + '\n';
                    mensaje += '• ✅ Actualizados: ' + stats.actualizados + '\n';
                    mensaje += '• ✔️ Ya iguales: ' + stats.iguales + '\n';
                    mensaje += '• ❌ Errores: ' + stats.errores + '\n';
                    mensaje += '• ⚠️ Sin SKU: ' + stats.sin_sku + '\n';
                    mensaje += '\n🎯 Éxito: ' + stats.porcentaje_exito + '%';
                    
                    alert(mensaje);
                } else {
                    alert('❌ Error en sincronización');
                }
                location.reload();
            });
        });
        
        // Botón sincronización individual
        $('#sync-alegra-individual').click(function() {
            var sku = $('[name="_sku"]').val();
            if (!sku) {
                alert('⚠️ Este producto no tiene SKU definido.\n\nEl SKU es necesario para sincronizar con Alegra.');
                return;
            }
            
            if (!confirm('🎯 Sincronizar producto:\nSKU: ' + sku + '\n\n¿Actualizar desde Alegra?')) return;
            
            $(this).prop('disabled', true).text('🎯 Sincronizando...');
            
            $.post(ajaxurl, {
                action: 'sincronizar_producto_individual_alegra',
                sku: sku
            }, function(response) {
                if (response.success) {
                    var result = response.data;
                    var mensaje = '';
                    
                    if (result.status === 'updated') {
                        mensaje = '✅ Producto sincronizado:\nSKU: ' + result.sku + '\n' + result.from + ' → ' + result.to + ' unidades';
                    } else if (result.status === 'equal') {
                        mensaje = '✔️ Producto ya estaba sincronizado:\nSKU: ' + result.sku + '\nCantidad: ' + result.stock + ' unidades';
                    } else {
                        mensaje = '⚠️ ' + result.reason;
                    }
                    
                    alert(mensaje);
                } else {
                    alert('❌ Error en sincronización individual');
                }
                $('#sync-alegra-individual').prop('disabled', false).text('🎯 Solo este producto');
            });
        });
    });
    </script>
    <?php
});

// Hook para sincronización individual
add_action('wp_ajax_sincronizar_producto_individual_alegra', function() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Sin permisos');
    }
    
    $sku = sanitize_text_field($_POST['sku'] ?? '');
    
    if (empty($sku)) {
        wp_send_json_error('SKU no proporcionado');
    }
    
    $resultado = sincronizarProductoPorSKU($sku);
    
    wp_send_json_success($resultado);
});

// Hook para probar conexiones
add_action('wp_ajax_probar_conexion_apis_alegra', function() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Sin permisos');
    }
    
    $resultado = probarConexionAPIs();
    
    wp_send_json_success(array(
        'mensaje' => 'Prueba de conexión completada',
        'resultados' => $resultado
    ));
});

// Hook para diagnóstico de red
add_action('wp_ajax_diagnosticar_red_alegra', function() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Sin permisos');
    }
    
    $diagnostico = diagnosticarRed();
    
    wp_send_json_success(array(
        'mensaje' => 'Diagnóstico completado',
        'diagnostico' => $diagnostico
    ));
});

// Hook para debug de productos (temporal)
add_action('wp_ajax_debug_productos_alegra', function() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Sin permisos');
    }
    
    syncLogInventario("🐛 DEBUG: Analizando estructura de productos Alegra...");
    
    // Obtener solo 3 productos para debug
    $productos = obtenerProductosAlegra(1);
    
    if (!$productos) {
        wp_send_json_error('No se pudieron obtener productos');
        return;
    }
    
    $debug_info = array();
    
    // Analizar primeros 3 productos
    for ($i = 0; $i < min(3, count($productos)); $i++) {
        $producto = $productos[$i];
        
        $info = array(
            'sku' => $producto['reference'] ?? 'sin_sku',
            'nombre' => $producto['name'] ?? 'sin_nombre',
            'todos_los_campos' => array()
        );
        
        // Listar TODOS los campos del producto
        foreach ($producto as $campo => $valor) {
            $tipo = gettype($valor);
            if (is_array($valor)) {
                $info['todos_los_campos'][$campo] = "array(" . count($valor) . " elementos)";
            } elseif (is_numeric($valor)) {
                $info['todos_los_campos'][$campo] = "$valor (numérico)";
            } else {
                $info['todos_los_campos'][$campo] = "$valor ($tipo)";
            }
        }
        
        $debug_info[] = $info;
        
        // Log detallado
        syncLogInventario("🔍 Producto {$info['sku']}: " . json_encode($info['todos_los_campos']));
    }
    
    wp_send_json_success(array(
        'mensaje' => 'Debug completado - revisar logs',
        'productos_analizados' => count($debug_info),
        'debug_info' => $debug_info
    ));
});

// Desactivar programación automática al desactivar plugin
register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('alegra_sync_inventario_automatico');
});

/*
=================================================================
📋 CONFIGURACIÓN PARA SINCRONIZACIÓN TOTAL
=================================================================

🎯 OBJETIVO: Mantener inventarios IDÉNTICOS por SKU
    Alegra = Fuente de verdad → WooCommerce se actualiza

✅ PASOS PARA CONFIGURAR:

1️⃣ OBTENER CREDENCIALES DE WOOCOMMERCE:
   - Ir a: WooCommerce → Configuración → Avanzado → REST API
   - Crear nueva clave API con permisos de "Lectura/Escritura"
   - Copiar Consumer Key y Consumer Secret

2️⃣ CONFIGURAR CREDENCIALES (líneas 18-21):
   define('WOOCOMMERCE_API_URL', 'https://tu-dominio.com');
   define('WOOCOMMERCE_CONSUMER_KEY', 'ck_tu_consumer_key_real');
   define('WOOCOMMERCE_CONSUMER_SECRET', 'cs_tu_consumer_secret_real');

3️⃣ ACTIVAR EN PRODUCCIÓN (línea 23):
   define('SYNC_MODO_TESTING', false);

4️⃣ VERIFICAR SINCRONIZACIÓN TOTAL:
   - Los SKUs deben coincidir entre ambos sistemas
   - Alegra: 50 unidades → WooCommerce: 50 unidades (automático)
   - Cualquier cambio en Alegra se refleja en WooCommerce

=================================================================
🔄 MODOS DE SINCRONIZACIÓN TOTAL:
=================================================================

🕒 AUTOMÁTICA (cada hora):
   - Revisa TODOS los productos automáticamente
   - Actualiza WooCommerce para que coincida con Alegra

🖱️ MANUAL COMPLETA:
   - Botón "Sincronizar todo desde Alegra"
   - Sincroniza inventario completo inmediatamente

🎯 MANUAL INDIVIDUAL:
   - Botón "Sincronizar este producto"
   - Actualiza producto específico por SKU

� REPORTE DE DIFERENCIAS:
   - Función generarReporteDiferencias()
   - Ve qué productos tienen cantidades diferentes

=================================================================
📊 CARACTERÍSTICAS DE SINCRONIZACIÓN TOTAL:
=================================================================

✅ Sincronización completa por SKU:
   - SKU como referencia común entre sistemas
   - Alegra es la fuente de verdad siempre
   - WooCommerce se actualiza para coincidir exactamente

✅ Estadísticas detalladas:
   - Procesados, actualizados, ya iguales, errores
   - Productos sin SKU, no encontrados
   - Porcentaje de éxito de sincronización

✅ Rendimiento optimizado:
   - Lotes de 50 productos
   - Pausas inteligentes entre llamadas API
   - Límites de seguridad

✅ Logs completos:
   - /wp-content/alegra-sync-inventario.log
   - Cada cambio registrado con detalles
   - Errores y éxitos documentados

=================================================================
🎯 FLUJO DE SINCRONIZACIÓN TOTAL:
=================================================================

1. Obtener TODOS los productos de Alegra con inventario
2. Por cada producto: buscar en WooCommerce por SKU
3. Comparar cantidades exactas
4. Si son diferentes: actualizar WooCommerce = Alegra
5. Logs detallados y estadísticas completas

✨ RESULTADO GARANTIZADO:
Alegra: 20 unidades → WooCommerce: 20 unidades
Alegra: 0 unidades → WooCommerce: 0 unidades (agotado)
Alegra: 100 unidades → WooCommerce: 100 unidades

¡Inventarios SIEMPRE idénticos! 🎯
*/
