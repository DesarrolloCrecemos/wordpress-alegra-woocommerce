<?php
// ==========================
// CONFIGURACION PARA FACTURAS ALEGRA COLOMBIA
// ==========================
define('ALEGRA_FACTURAS_EMAIL', getenv('ALEGRA_FACTURAS_EMAIL') ?: 'TU_EMAIL@tu-empresa.com');
define('ALEGRA_FACTURAS_TOKEN', getenv('ALEGRA_FACTURAS_TOKEN') ?: 'TU_TOKEN_API');
define('ALEGRA_AUTH_HEADER', 'Authorization: Basic ');
define('ALEGRA_CONTENT_TYPE', "Content-Type: application/json\r\n");

// Configuracion especifica para Colombia
define('ALEGRA_NUMBER_TEMPLATE_ID', 1); // ID de tu template de numeracion
define('ALEGRA_WAREHOUSE_ID', 1); // ID de tu bodega principal
define('ALEGRA_COST_CENTER_ID', 1); // ID de tu centro de costos
define('ALEGRA_IMPUESTO_IVA_ID', 3); // ID del impuesto IVA 19% en tu Alegra

// PASO 2.5: FACTURAS NORMALES SIN DIAN (PARA VER RESULTADOS)
define('ALEGRA_GENERAR_FACTURA_ELECTRONICA', false); // false = SIN timbre DIAN (SEGURO)
define('ALEGRA_MODO_TESTING', false); // false = facturas NORMALES (visible en Alegra)
define('ALEGRA_DRY_RUN', false); // false = crear facturas REALES

// ==========================
// LOG DETALLADO PARA FACTURAS (CON DEPURACION)
// ==========================
function alegraLogFacturas($mensaje) {
    $archivo = WP_CONTENT_DIR . '/alegra-facturas.log';
    $fecha = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $usuario = is_user_logged_in() ? wp_get_current_user()->user_login : 'guest';
    
    $log_completo = "[$fecha] [$ip] [$usuario] $mensaje\n";
    file_put_contents($archivo, $log_completo, FILE_APPEND);
    
    // Tambien enviar a error_log de WordPress para depuracion
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("ALEGRA FACTURAS: $mensaje");
    }
}

// ==========================
// CLIENTE: BUSCAR O CREAR CLIENTE EN ALEGRA
// ==========================
function buscarOCrearClienteAlegra($order, $auth) {
    $email = $order->get_billing_email();
    $nombre = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
    
    // Primero buscar si el cliente existe
    $url = 'https://api.alegra.com/api/v1/contacts?email=' . urlencode($email);
    alegraLogFacturas("DEBUG: Buscando cliente con URL: $url");
    $options = array(
        'http' => array(
            'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n",
            'method'  => 'GET',
        ),
    );
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    alegraLogFacturas("DEBUG: Respuesta busqueda cliente: " . ($result ? $result : 'VACIA/FALSE'));
    $clientes = json_decode($result, true);
    
    // Si existe, retornar el ID
    if (!empty($clientes) && isset($clientes[0]['id'])) {
        alegraLogFacturas('Cliente encontrado: ' . $clientes[0]['id']);
        return $clientes[0]['id'];
    }
    
    // Si no existe, crear nuevo cliente (estructura corregida segun API)
    $url = 'https://api.alegra.com/api/v1/contacts';
    $data = array(
        'name' => $nombre,
        'email' => $email,
        'mobile' => $order->get_billing_phone() ?: '', // Asegurar que no sea null
        'address' => array(
            'address' => $order->get_billing_address_1() ?: '',
            'city' => $order->get_billing_city() ?: ''
        ),
        'type' => array('client'), // Debe ser array segun documentacion
        'kindOfPerson' => 'natural', // natural o juridica
        'identification' => array(
            'type' => 'CC', // Cedula de ciudadania por defecto para Colombia
            'number' => $order->get_billing_phone() ?: '00000000' // Usar telefono como fallback
        )
    );
    
    alegraLogFacturas("DEBUG: Creando cliente con datos: " . json_encode($data));
    
    $options = array(
        'http' => array(
            'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n" . ALEGRA_CONTENT_TYPE,
            'method'  => 'POST',
            'content' => json_encode($data),
        ),
    );
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    alegraLogFacturas("DEBUG: Respuesta crear cliente: " . ($result ? $result : 'VACIA/FALSE'));
    
    // Verificar si hay headers de error HTTP
    if (isset($http_response_header)) {
        alegraLogFacturas("DEBUG: Headers HTTP completos: " . implode(' | ', $http_response_header));
        // Buscar codigo de estado HTTP
        foreach ($http_response_header as $header) {
            if (strpos($header, 'HTTP/') === 0) {
                alegraLogFacturas("DEBUG: Codigo HTTP: $header");
            }
        }
    }
    
    $cliente = json_decode($result, true);
    
    if (isset($cliente['id'])) {
        alegraLogFacturas('Cliente creado: ' . $cliente['id']);
        return $cliente['id'];
    }
    
    alegraLogFacturas('Error creando cliente: ' . $result);
    return null;
}

// ==========================
// FUNCION PARA OBTENER IMPUESTOS DE ITEM (IVA COLOMBIA)
// ==========================
function obtenerImpuestosItem($precio_base, $cantidad) {
    // Por defecto sin impuestos - configurar segun tu empresa
    return array();
    
    // Ejemplo para activar IVA 19%:
    // Descomenta las siguientes lineas y ajusta el ID segun tu configuracion en Alegra
    /*
    return array(
        array(
            'id' => 3, // ID del impuesto IVA 19% en tu cuenta de Alegra
            'value' => round($precio_base * $cantidad * 0.19, 2)
        )
    );
    */
}

// ==========================
// DETERMINAR FORMA DE PAGO SEGUN WOOCOMMERCE
// ==========================
function determinarFormaPago($order) {
    $payment_method = $order->get_payment_method();
    
    // Metodos que se consideran al contado
    $metodos_contado = array('cod', 'bacs', 'cheque', 'paypal', 'stripe');
    
    if (in_array($payment_method, $metodos_contado)) {
        return 'CASH';
    }
    
    // Por defecto credito para otros metodos
    return 'CREDIT';
}

// ==========================
// DETERMINAR METODO DE PAGO ESPECIFICO PARA COLOMBIA
// ==========================
function determinarMetodoPago($order) {
    $payment_method = $order->get_payment_method();
    
    // Mapear metodos de WooCommerce a codigos de Alegra para Colombia
    $mapeo_metodos = array(
        'cod' => 'CASH', // Contra entrega
        'bacs' => 'TRANSFER', // Transferencia bancaria
        'cheque' => 'CHECK', // Cheque
        'paypal' => 'TRANSFER', // PayPal como transferencia
        'stripe' => 'CREDIT_CARD', // Tarjeta de credito
        'mercadopago' => 'CREDIT_CARD' // MercadoPago como tarjeta
    );
    
    return isset($mapeo_metodos[$payment_method]) ? $mapeo_metodos[$payment_method] : 'CASH';
}

// ==========================
// BUSCAR PRODUCTO POR SKU PARA FACTURAS
// ==========================
function buscarProductoAlegraPorSkuFactura($sku, $auth) {
    $url = 'https://api.alegra.com/api/v1/items?reference=' . urlencode($sku);
    $options = array(
        'http' => array(
            'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n",
            'method'  => 'GET',
        ),
    );
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    $productos = json_decode($result, true);
    
    if (!empty($productos) && isset($productos[0]['id'])) {
        return $productos[0];
    }
    return null;
}

// ==========================
// CREAR FACTURA EN ALEGRA
// ==========================
function crearFacturaAlegra($order_id) {
    alegraLogFacturas("DEBUG: Iniciando creacion de factura para orden #$order_id");
    
    if (!$order_id) {
        alegraLogFacturas('ERROR: No se proporciono order_id');
        return false;
    }
    
    $order = wc_get_order($order_id);
    if (!$order) {
        alegraLogFacturas("ERROR: No se pudo obtener la orden #$order_id");
        return false;
    }
    
    alegraLogFacturas("DEBUG: Orden obtenida - Cliente: " . $order->get_billing_email() . " - Total: " . $order->get_total());
    
    $auth = base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
    alegraLogFacturas("DEBUG: Token de autenticacion generado para " . ALEGRA_FACTURAS_EMAIL);
    
    // 1. Buscar o crear cliente
    alegraLogFacturas("DEBUG: Buscando/creando cliente para email: " . $order->get_billing_email());
    $cliente_id = buscarOCrearClienteAlegra($order, $auth);
    if (!$cliente_id) {
        alegraLogFacturas("ERROR: No se pudo crear/encontrar cliente para orden #$order_id");
        return false;
    }
    alegraLogFacturas("DEBUG: Cliente obtenido/creado con ID: $cliente_id");
    
    // 2. Preparar items de la factura
    $items = array();
    alegraLogFacturas("DEBUG: Procesando " . count($order->get_items()) . " items de la orden");
    
    foreach ($order->get_items() as $item_id => $item) {
        $product = $item->get_product();
        $sku = $product ? $product->get_sku() : '';
        $quantity = $item->get_quantity();
        $price = $item->get_total() / $quantity; // Precio unitario
        
        alegraLogFacturas("DEBUG: Item #$item_id - SKU: $sku - Qty: $quantity - Precio: $price");
        
        // Buscar el producto en Alegra
        alegraLogFacturas("DEBUG: Buscando producto en Alegra con SKU: $sku");
        $alegra_producto = buscarProductoAlegraPorSkuFactura($sku, $auth);
        
        if ($alegra_producto && isset($alegra_producto['id'])) {
            alegraLogFacturas("DEBUG: Producto encontrado en Alegra con ID: " . $alegra_producto['id']);
            // Si el producto existe en Alegra, usar su ID (como STRING segun documentacion)
            $items[] = array(
                'id' => strval($alegra_producto['id']), // ID como STRING (igual que inventario)
                'quantity' => floatval($quantity), // Cantidad obligatoria
                'price' => floatval($price), // Precio obligatorio (sin impuestos)
                'reference' => sanitize_text_field($sku), // Referencia del producto
                'description' => sanitize_text_field($item->get_name()),
                'tax' => obtenerImpuestosItem($price, $quantity) // Array de impuestos
            );
        } else {
            alegraLogFacturas("DEBUG: Producto NO encontrado en Alegra, creando item dinamico");
            // Si no existe, crear item dinamico segun documentacion de Alegra
            $items[] = array(
                'name' => sanitize_text_field($item->get_name()),
                'quantity' => floatval($quantity), // Obligatorio
                'price' => floatval($price), // Obligatorio (sin impuestos)
                'reference' => sanitize_text_field($sku),
                'description' => 'Producto WooCommerce - SKU: ' . sanitize_text_field($sku),
                'tax' => obtenerImpuestosItem($price, $quantity) // Array de impuestos
            );
        }
    }
    
    // 3. Agregar costos de envio si los hay (segun documentacion Colombia)
    if ($order->get_shipping_total() > 0) {
        $precio_envio = floatval($order->get_shipping_total());
        $items[] = array(
            'name' => 'Servicio de Envio',
            'quantity' => floatval(1), // Cantidad como float
            'price' => $precio_envio, // Precio sin impuestos
            'reference' => 'ENVIO-001',
            'description' => 'Costo de envio - ' . $order->get_shipping_method(),
            'tax' => obtenerImpuestosItem($precio_envio, 1) // Impuestos del envio
        );
    }
    
    // 4. Preparar datos de la factura segun documentacion de Alegra para Colombia
    $factura_data = array(
        'date' => date('Y-m-d'),
        'dueDate' => date('Y-m-d', strtotime('+30 days')), // Vencimiento 30 dias
        'client' => array('id' => strval($cliente_id)), // ID como STRING (igual que inventario)
        'items' => $items,
        'observations' => 'Factura generada desde WooCommerce - Orden #' . $order->get_order_number(),
        'status' => ALEGRA_MODO_TESTING ? 'draft' : 'open', // draft para testing, open para produccion
        'numberTemplate' => array('id' => strval(ALEGRA_NUMBER_TEMPLATE_ID)), // STRING
        'warehouse' => array('id' => strval(ALEGRA_WAREHOUSE_ID)), // STRING como en inventario
        'costCenter' => array('id' => strval(ALEGRA_COST_CENTER_ID)), // STRING como en inventario
        
        // Campos especificos para Colombia (facturacion electronica)
        'type' => 'NATIONAL', // Tipo de factura (NATIONAL por defecto)
        'operationType' => 'STANDARD', // STANDARD, AIU_SERVICE, THIRD_PARTY_INCOME
        'paymentForm' => determinarFormaPago($order), // CASH o CREDIT
        'paymentMethod' => determinarMetodoPago($order), // Metodo especifico
        
        // Configuracion para facturacion electronica DIAN Colombia
        'stamp' => array(
            'generateStamp' => ALEGRA_GENERAR_FACTURA_ELECTRONICA
        )
    );
    
    // 5. Crear la factura
    $url = 'https://api.alegra.com/api/v1/invoices';
    $options = array(
        'http' => array(
            'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n" . ALEGRA_CONTENT_TYPE,
            'method'  => 'POST',
            'content' => json_encode($factura_data),
        ),
    );
    
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    // Log de la respuesta completa con headers HTTP
    alegraLogFacturas('DEBUG FACTURA - URL utilizada: ' . $url);
    alegraLogFacturas('DEBUG FACTURA - Datos enviados: ' . json_encode($factura_data));
    alegraLogFacturas('DEBUG FACTURA - Respuesta: ' . ($result ? $result : 'VACIA/FALSE'));
    
    // Verificar headers HTTP de la respuesta
    if (isset($http_response_header)) {
        alegraLogFacturas('DEBUG FACTURA - Headers HTTP: ' . implode(' | ', $http_response_header));
        foreach ($http_response_header as $header) {
            if (strpos($header, 'HTTP/') === 0) {
                alegraLogFacturas("DEBUG FACTURA - Codigo HTTP: $header");
            }
        }
    }
    
    if ($result === false) {
        alegraLogFacturas('Error de conexion al crear factura para orden ' . $order_id);
        return false;
    }
    
    $factura = json_decode($result, true);
    
    // Verificar si hay errores en la respuesta de Alegra
    if (isset($factura['error']) || isset($factura['errors'])) {
        $error_msg = isset($factura['error']) ? $factura['error'] : json_encode($factura['errors']);
        alegraLogFacturas('Error de API Alegra para orden ' . $order_id . ': ' . $error_msg);
        return false;
    }
    
    if (isset($factura['id']) && !empty($factura['id'])) {
        // Guardar el ID de la factura en los metadatos de la orden
        $order->update_meta_data('_alegra_factura_id', $factura['id']);
        $order->update_meta_data('_alegra_factura_number', $factura['number'] ?? '');
        $order->update_meta_data('_alegra_factura_url', $factura['permalink'] ?? '');
        $order->update_meta_data('_alegra_factura_created_date', current_time('mysql'));
        $order->save();
        
        alegraLogFacturas('Factura creada exitosamente: ID ' . $factura['id'] . ' Numero: ' . ($factura['number'] ?? 'N/A') . ' para orden ' . $order_id);
        return $factura['id'];
    } else {
        alegraLogFacturas('Respuesta inesperada de Alegra para orden ' . $order_id . ': ' . $result);
        return false;
    }
}

// ==========================
// FUNCION DE VALIDACION PREVIA (TESTING)
// ==========================
function validarEstructuraFacturaAlegra($order_id) {
    if (!$order_id) {
        return array('valida' => false, 'error' => 'No se proporciono order_id');
    }
    
    $order = wc_get_order($order_id);
    if (!$order) {
        return array('valida' => false, 'error' => 'No se pudo obtener la orden');
    }
    
    // Validaciones especificas
    $validaciones = array();
    
    // 1. Validar cliente
    if (empty($order->get_billing_email())) {
        $validaciones[] = 'Email del cliente requerido';
    }
    
    // 2. Validar productos
    $items_count = 0;
    foreach ($order->get_items() as $item) {
        $items_count++;
        $product = $item->get_product();
        if (!$product) {
            $validaciones[] = 'Producto no valido encontrado';
        }
    }
    
    if ($items_count === 0) {
        $validaciones[] = 'No hay productos en la orden';
    }
    
    // 3. Simular estructura de datos sin enviar
    $auth = base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
    $estructura_simulada = array(
        'date' => date('Y-m-d'),
        'dueDate' => date('Y-m-d', strtotime('+30 days')),
        'client' => array('id' => 'PENDIENTE_BUSQUEDA'),
        'items' => 'PENDIENTE_MAPEO',
        'paymentForm' => determinarFormaPago($order),
        'paymentMethod' => determinarMetodoPago($order),
        'status' => 'draft'
    );
    
    alegraLogFacturas('VALIDACION - Orden ' . $order_id . ' - Errores: ' . json_encode($validaciones) . ' - Estructura: ' . json_encode($estructura_simulada));
    
    return array(
        'valida' => empty($validaciones),
        'errores' => $validaciones,
        'estructura_simulada' => $estructura_simulada,
        'metodo_pago_detectado' => determinarMetodoPago($order),
        'forma_pago_detectada' => determinarFormaPago($order)
    );
}

// ==========================
// FUNCION PRINCIPAL QUE SE EJECUTA DESPUES DE LA COMPRA
// ==========================
function procesarFacturaAlegraDespuesDeCompra($order_id) {
    // Si esta en modo DRY RUN, solo validar
    if (ALEGRA_DRY_RUN) {
        $validacion = validarEstructuraFacturaAlegra($order_id);
        alegraLogFacturas('DRY RUN - Orden ' . $order_id . ' - Resultado: ' . json_encode($validacion));
        return $validacion;
    }
    
    // Verificar si ya existe una factura para esta orden
    $order = wc_get_order($order_id);
    if ($order && $order->get_meta('_alegra_factura_id')) {
        alegraLogFacturas('Factura ya existe para orden ' . $order_id);
        return;
    }
    
    // Crear la factura
    crearFacturaAlegra($order_id);
}

// ==========================
// FUNCION PARA OBTENER INFORMACION DE FACTURA
// ==========================
function obtenerInfoFacturaAlegra($order_id) {
    $order = wc_get_order($order_id);
    if (!$order) return null;
    
    return array(
        'factura_id' => $order->get_meta('_alegra_factura_id'),
        'factura_number' => $order->get_meta('_alegra_factura_number'),
        'factura_url' => $order->get_meta('_alegra_factura_url'),
        'fecha_creacion' => $order->get_meta('_alegra_factura_created_date')
    );
}

// ==========================
// FUNCION DE TESTING SIMPLIFICADA PARA SNIPPETS
// ==========================
function alegraTestearUltimaOrden() {
    if (!current_user_can('administrator')) {
        return;
    }
    
    $orders = wc_get_orders(array('limit' => 1, 'orderby' => 'date', 'order' => 'DESC'));
    if (empty($orders)) {
        alegraLogFacturas('TEST: No hay ordenes para testear');
        return;
    }
    
    $order_id = $orders[0]->get_id();
    alegraLogFacturas('TEST: Iniciando validacion de orden #' . $order_id);
    
    $validacion = validarEstructuraFacturaAlegra($order_id);
    alegraLogFacturas('TEST: Resultado validacion: ' . json_encode($validacion));
    
    return $validacion;
}

// ==========================
// FUNCION PARA PROBAR CONEXION CON ALEGRA
// ==========================
function probarConexionAlegra() {
    $auth = base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
    $url = 'https://api.alegra.com/api/v1/company';
    
    $options = array(
        'http' => array(
            'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n",
            'method'  => 'GET',
        ),
    );
    
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    alegraLogFacturas("TEST CONEXION - Email: " . ALEGRA_FACTURAS_EMAIL);
    alegraLogFacturas("TEST CONEXION - Token: " . substr(ALEGRA_FACTURAS_TOKEN, 0, 8) . "...");
    alegraLogFacturas("TEST CONEXION - URL: $url");
    alegraLogFacturas("TEST CONEXION - Respuesta: " . ($result ? $result : 'VACIA/ERROR'));
    
    // Verificar headers HTTP
    if (isset($http_response_header)) {
        alegraLogFacturas("TEST CONEXION - Headers: " . implode(' | ', $http_response_header));
    }
    
    return $result;
}

// ==========================
// SHORTCODE PARA TESTING (SOLO ADMIN)
// ==========================
function alegra_testing_shortcode($atts) {
    if (!current_user_can('administrator')) {
        return 'Acceso denegado';
    }
    
    $atts = shortcode_atts(array(
        'order_id' => '',
        'action' => 'validate'
    ), $atts);
    
    ob_start();
    
    if ($atts['action'] === 'validate') {
        echo '<h3>Validacion Alegra</h3>';
        $resultado = alegraTestearUltimaOrden();
        echo '<pre>' . print_r($resultado, true) . '</pre>';
    }
    
    // TEST DE CONEXION
    echo '<h3>Test de Conexion</h3>';
    $conexion = probarConexionAlegra();
    echo '<p>Estado: ' . ($conexion ? 'Conectado' : 'Error de conexion') . '</p>';
    
    echo '<p><strong>Configuracion:</strong></p>';
    echo '<ul>';
    echo '<li>DRY_RUN: ' . (ALEGRA_DRY_RUN ? 'SI' : 'NO') . '</li>';
    echo '<li>TESTING: ' . (ALEGRA_MODO_TESTING ? 'SI' : 'NO') . '</li>';
    echo '<li>FACTURA_ELECTRONICA: ' . (ALEGRA_GENERAR_FACTURA_ELECTRONICA ? 'SI' : 'NO') . '</li>';
    echo '</ul>';
    
    echo '<p><strong>Ver logs:</strong> /wp-content/alegra-facturas.log</p>';
    
    return ob_get_clean();
}
add_shortcode('alegra_test', 'alegra_testing_shortcode');

// ==========================
// HOOKS DE WORDPRESS
// ==========================
// Se ejecuta cuando se completa una compra (prioridad 25 para que vaya despues del inventario)
add_action('woocommerce_thankyou', 'procesarFacturaAlegraDespuesDeCompra', 25, 1);

// Tambien se puede ejecutar cuando cambia el estado a "processing" o "completed"
add_action('woocommerce_order_status_processing', 'procesarFacturaAlegraDespuesDeCompra', 10, 1);

// Hook para mostrar info de factura en admin de pedidos (opcional)
add_action('woocommerce_admin_order_data_after_billing_address', function($order) {
    $factura_info = obtenerInfoFacturaAlegra($order->get_id());
    if ($factura_info['factura_id']) {
        echo '<div class="alegra-factura-info">';
        echo '<h3>Factura Alegra</h3>';
        echo '<p><strong>ID:</strong> ' . esc_html($factura_info['factura_id']) . '</p>';
        if ($factura_info['factura_number']) {
            echo '<p><strong>Numero:</strong> ' . esc_html($factura_info['factura_number']) . '</p>';
        }
        if ($factura_info['factura_url']) {
            echo '<p><a href="' . esc_url($factura_info['factura_url']) . '" target="_blank">Ver factura en Alegra</a></p>';
        }
        echo '</div>';
    }
});
