<?php
/**
 * Funciones de Clientes en Alegra
 * 
 * Gestiona la búsqueda y creación de clientes en Alegra
 * 
 * @package Alegra_Facturas
 * @subpackage Client_Functions
 * @since 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Obtiene la identificación del cliente desde el pedido
 * 
 * @param WC_Order $order El pedido de WooCommerce
 * @return array Array con 'type' y 'number' del documento
 */
function alegra_obtener_identificacion_cliente($order) {
    $documento_numero = $order->get_meta('numero_documento');
    $documento_tipo = $order->get_meta('tipo_documento');
    
    // Fallback: buscar en campos alternativos
    if (empty($documento_numero)) {
        $campos = array(
            '_billing_document', '_billing_cedula', '_billing_identification',
            '_billing_documento', '_billing_nit', 'billing_document'
        );
        
        foreach ($campos as $campo) {
            $valor = $order->get_meta($campo);
            if (!empty($valor)) {
                $documento_numero = sanitize_text_field($valor);
                break;
            }
        }
    }
    
    // Fallback final: generar documento único
    if (empty($documento_numero)) {
        $email_hash = substr(md5($order->get_billing_email()), 0, 8);
        $documento_numero = '99' . $email_hash;
    }
    
    // Determinar tipo de documento
    if (empty($documento_tipo)) {
        $documento_tipo = (strlen($documento_numero) > 10) ? 'NIT' : 'CC';
    }
    
    // Mapear a tipos válidos de Alegra Colombia
    $tipos_validos = array(
        'CC' => 'CC', 'CE' => 'CE', 'PP' => 'PP', 'TI' => 'TI',
        'RC' => 'CC', 'NIT' => 'NIT'
    );
    
    $tipo_final = isset($tipos_validos[$documento_tipo]) ? $tipos_validos[$documento_tipo] : 'CC';
    
    return array(
        'type' => $tipo_final,
        'number' => sanitize_text_field($documento_numero)
    );
}

/**
 * Busca o crea un cliente en Alegra
 * 
 * @param WC_Order $order El pedido de WooCommerce
 * @param string $auth Autenticación Base64
 * @return int|false ID del cliente o false si hay error
 */
function alegra_buscar_o_crear_cliente($order, $auth) {
    $email = $order->get_billing_email();
    $nombre = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
    
    // Buscar cliente por email
    $url = 'https://api.alegra.com/api/v1/contacts?email=' . urlencode($email);
    $options = array(
        'http' => array(
            'header' => ALEGRA_AUTH_HEADER . $auth . "\r\n",
            'method' => 'GET',
        ),
    );
    
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    if ($result) {
        $clientes = json_decode($result, true);
        if (!empty($clientes) && isset($clientes[0]['id'])) {
            alegra_log_factura('Cliente encontrado: ' . $clientes[0]['id']);
            return $clientes[0]['id'];
        }
    }
    
    // Crear nuevo cliente
    $identificacion = alegra_obtener_identificacion_cliente($order);
    $telefono = $order->get_billing_phone() ?: '0000000000';
    
    $data = array(
        'name' => $nombre,
        'email' => $email,
        'mobile' => $telefono,
        'address' => array(
            'address' => $order->get_billing_address_1() ?: '',
            'city' => $order->get_billing_city() ?: 'Bogotá'
        ),
        'type' => array('client'),
        'kindOfPerson' => 'natural',
        'identification' => $identificacion
    );
    
    $url = 'https://api.alegra.com/api/v1/contacts';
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
        $cliente = json_decode($result, true);
        if (isset($cliente['id'])) {
            alegra_log_factura('Cliente creado: ' . $cliente['id']);
            return $cliente['id'];
        }
    }
    
    alegra_log_factura('Error creando cliente: ' . ($result ?: 'Sin respuesta'), 'error');
    return false;
}
