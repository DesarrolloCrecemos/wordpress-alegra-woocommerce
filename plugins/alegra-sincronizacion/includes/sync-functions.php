<?php
/**
 * Funciones principales de sincronización
 * 
 * Incluye funciones para buscar productos, ajustar inventario y sincronizar
 * 
 * @package Alegra_Sync
 * @subpackage Functions
 * @since 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// ==========================
// REGISTRO DE LOGS
// ==========================

/**
 * Registra mensajes de sincronización en archivos log
 * 
 * @param string $mensaje El mensaje a registrar
 * @param string $tipo El tipo de log: 'info', 'error', 'warning'
 */
function alegra_sync_log($mensaje, $tipo = 'info') {
    $archivo = ALEGRA_SYNC_LOG_DIR . 'sync-' . date('Y-m-d') . '.log';
    $fecha = date('Y-m-d H:i:s');
    $nivel = strtoupper($tipo);
    $linea = "[$fecha] [$nivel] $mensaje\n";
    file_put_contents($archivo, $linea, FILE_APPEND);
}

// ==========================
// INVENTARIO: BUSCAR PRODUCTO
// ==========================

/**
 * Busca un producto en Alegra por SKU
 * 
 * @param string $sku El SKU del producto
 * @param string $auth Autenticación Base64 codificada
 * @return array|null Datos del producto o null si no existe
 */
function buscarProductoAlegraPorSku($sku, $auth) {
    $url = 'https://api.alegra.com/api/v1/items?reference=' . urlencode($sku);
    $options = array(
        'http' => array(
            'header'  => "Authorization: Basic {$auth}\r\n",
            'method'  => 'GET',
        ),
    );
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    if ($result === false) {
        alegra_sync_log("Error buscando producto SKU: {$sku}", 'error');
        return null;
    }
    
    $productos = json_decode($result, true);
    
    if (!empty($productos) && isset($productos[0]['id'])) {
        return $productos[0];
    }
    
    return null;
}

// ==========================
// INVENTARIO: AJUSTE DE SALIDA
// ==========================

/**
 * Ajusta el inventario en Alegra (descarga de inventario por venta)
 * 
 * @param array $items Items a ajustar
 * @param string $auth Autenticación Base64 codificada
 * @return string Respuesta de la API
 */
function ajustarInventarioAlegraSalida($items, $auth) {
    $url = 'https://api.alegra.com/api/v1/inventory-adjustments';
    
    $data = array(
        'date' => date('Y-m-d'),
        'observations' => 'Venta WooCommerce',
        'warehouse' => array('id' => '1'),
        'costCenter' => array('id' => '1'),
        'items' => array_map(function($item) {
            return array(
                'id' => strval($item['id']),
                'type' => 'out',
                'unitCost' => $item['unitCost'],
                'quantity' => $item['quantity']
            );
        }, $items)
    );
    
    $options = array(
        'http' => array(
            'header'  => "Authorization: Basic {$auth}\r\nContent-Type: application/json\r\n",
            'method'  => 'POST',
            'content' => json_encode($data),
        ),
    );
    
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    alegra_sync_log('Ajuste inventario: ' . $result);
    
    return $result;
}

// ==========================
// PROCESAR INVENTARIO POR PEDIDO
// ==========================

/**
 * Descuenta el inventario en Alegra basado en un pedido de WooCommerce
 * 
 * @param int $order_id ID del pedido de WooCommerce
 */
function descontarInventarioAlegraDesdePedido($order_id) {
    if (!$order_id) {
        return;
    }
    
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }
    
    $auth = base64_encode(ALEGRA_SYNC_EMAIL . ':' . ALEGRA_SYNC_TOKEN);
    $items = array();
    
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        $sku = $product ? $product->get_sku() : '';
        $quantity = $item->get_quantity();
        
        $alegra_producto = buscarProductoAlegraPorSku($sku, $auth);
        
        if (!$alegra_producto || !isset($alegra_producto['id'])) {
            continue;
        }
        
        $unitCost = isset($alegra_producto['inventory']['unitCost']) ? 
                    $alegra_producto['inventory']['unitCost'] : 0;
        
        $items[] = array(
            'id' => $alegra_producto['id'],
            'type' => 'out',
            'unitCost' => $unitCost,
            'quantity' => $quantity
        );
    }
    
    if (!empty($items)) {
        ajustarInventarioAlegraSalida($items, $auth);
    }
}
