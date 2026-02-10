<?php
// ==========================
// CONFIGURACIÓN
// ==========================
define('AUTH_HEADER', 'Authorization: Basic ');
define('CONTENT_TYPE_HEADER', "Content-Type: application/json\r\n");
define('ALEGRA_EMAIL', getenv('ALEGRA_EMAIL') ?: 'TU_EMAIL@tu-empresa.com');
define('ALEGRA_TOKEN', getenv('ALEGRA_TOKEN') ?: 'TU_TOKEN_API');

// ==========================
// LOG BÁSICO SOLO PARA RESPUESTA DE AJUSTE
// ==========================
function alegraLogRespuesta($mensaje) {
    $archivo = WP_CONTENT_DIR . '/alegra-respuesta.log';
    $fecha = date('Y-m-d H:i:s');
    file_put_contents($archivo, "[$fecha] $mensaje\n", FILE_APPEND);
}

// ==========================
// INVENTARIO: BUSCAR PRODUCTO
// ==========================
function buscarProductoAlegraPorSku($sku, $auth) {
    $url = 'https://api.alegra.com/api/v1/items?reference=' . urlencode($sku);
    $options = array(
        'http' => array(
            'header'  => AUTH_HEADER . $auth . "\r\n",
            'method'  => 'GET',
        ),
    );
    $context  = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    $productos = json_decode($result, true);
    if (!empty($productos) && isset($productos[0]['id'])) {
        return $productos[0];
    }
    return null;
}

// ==========================
// INVENTARIO: AJUSTE DE SALIDA
// ==========================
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
            'header'  => AUTH_HEADER . $auth . "\r\n" . CONTENT_TYPE_HEADER,
            'method'  => 'POST',
            'content' => json_encode($data),
        ),
    );
    $context  = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    alegraLogRespuesta('Ajuste inventario: ' . $result);
    return $result;
}

// ==========================
// PROCESAR INVENTARIO POR PEDIDO
// ==========================
function descontarInventarioAlegraDesdePedido($order_id) {
    if (!$order_id) {
        return;
    }
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }
    $auth = base64_encode(ALEGRA_EMAIL . ':' . ALEGRA_TOKEN);
    $items = array();
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        $sku = $product ? $product->get_sku() : '';
        $quantity = $item->get_quantity();
        $alegra_producto = buscarProductoAlegraPorSku($sku, $auth);
        if (!$alegra_producto || !isset($alegra_producto['id'])) {
            continue;
        }
        $unitCost = isset($alegra_producto['inventory']['unitCost']) ? $alegra_producto['inventory']['unitCost'] : 0;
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

// ==========================
// HOOKS
// ==========================
add_action('woocommerce_thankyou', 'descontarInventarioAlegraDesdePedido', 20, 1);