<?php
/**
 * Funciones de Facturas en Alegra
 * 
 * Gestiona la creación de facturas automáticas en Alegra
 * 
 * @package Alegra_Facturas
 * @subpackage Invoice_Functions
 * @since 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Crea una factura en Alegra desde un pedido de WooCommerce
 * 
 * @param WC_Order $order El pedido de WooCommerce
 * @param int $cliente_id ID del cliente en Alegra
 * @param string $auth Autenticación Base64
 * @return bool true si se creó exitosamente, false si hay error
 */
function alegra_crear_factura($order, $cliente_id, $auth) {
    if (!ALEGRA_DRY_RUN) {
        /* Crear factura real */
        $items = array();
        
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $items[] = array(
                'description' => $product->get_name(),
                'quantity' => $item->get_quantity(),
                'unitPrice' => intval($item->get_subtotal() / $item->get_quantity() * 100),
                'tax' => array(
                    'id' => ALEGRA_IMPUESTO_IVA_ID,
                    'type' => '%'
                )
            );
        }
        
        $data = array(
            'client' => array('id' => $cliente_id),
            'date' => date('Y-m-d'),
            'dueDate' => date('Y-m-d', strtotime('+15 days')),
            'items' => $items,
            'numberTemplate' => array('id' => ALEGRA_NUMBER_TEMPLATE_ID),
            'warehouse' => array('id' => ALEGRA_WAREHOUSE_ID),
            'observations' => 'Factura desde WooCommerce - Pedido #' . $order->get_order_number(),
            'status' => ALEGRA_MODO_TESTING ? 'draft' : 'open',
        );
        
        $url = 'https://api.alegra.com/api/v1/invoices';
        $options = array(
            'http' => array(
                'header' => ALEGRA_AUTH_HEADER . $auth . "\r\n" . ALEGRA_CONTENT_TYPE,
                'method' => 'POST',
                'content' => json_encode($data),
            ),
        );
        
        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);
        
        if ($result) {
            $factura = json_decode($result, true);
            if (isset($factura['id'])) {
                alegra_log_factura('Factura creada: ' . $factura['id'] . ' para pedido #' . $order->get_order_number());
                $order->add_meta_data('_alegra_invoice_id', $factura['id'], true);
                $order->save();
                return true;
            }
        }
        
        alegra_log_factura('Error creando factura para pedido #' . $order->get_order_number() . ': ' . ($result ?: 'Sin respuesta'), 'error');
    } else {
        alegra_log_factura('DRY RUN: Factura simulada para pedido #' . $order->get_order_number());
    }
    
    return false;
}

/**
 * Procesa un pedido para generar factura en Alegra
 * 
 * @param int $order_id ID del pedido de WooCommerce
 */
function alegra_procesar_pedido($order_id) {
    if (!$order_id) {
        return;
    }
    
    // Evitar procesar pedidos que ya tienen factura
    $order = wc_get_order($order_id);
    if ($order->get_meta('_alegra_invoice_id')) {
        return;
    }
    
    $auth = alegra_get_auth();
    
    // Buscar o crear cliente
    $cliente_id = alegra_buscar_o_crear_cliente($order, $auth);
    if (!$cliente_id) {
        alegra_log_factura('No se pudo obtener cliente para pedido #' . $order->get_order_number(), 'error');
        return;
    }
    
    // Crear factura
    alegra_crear_factura($order, $cliente_id, $auth);
}
