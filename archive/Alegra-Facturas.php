<?php
/**
 * INTEGRACIÓN WOOCOMMERCE ↔ ALEGRA COLOMBIA
 * 
 * Integración completa entre WooCommerce y Alegra para Colombia que:
 * - Crea clientes reales en Alegra (elimina "Consumidor Final")
 * - Genera facturas automáticamente después de cada compra
 * - Usa datos de documento de localidades.php
 * - Soporte completo para facturación electrónica DIAN
 * 
 * PARA ACTIVAR EN PRODUCCIÓN:
 * 1. Cambiar ALEGRA_MODO_TESTING a false
 * 2. Cambiar ALEGRA_GENERAR_FACTURA_ELECTRONICA a true (si necesitas DIAN)
 * 3. Verificar IDs de template, bodega y centro de costos
 * 
 * @author Tu Nombre
 * @version 1.0
 */

// ==========================
// CONFIGURACIÓN PRINCIPAL
// ==========================
define('ALEGRA_FACTURAS_EMAIL', getenv('ALEGRA_FACTURAS_EMAIL') ?: 'TU_EMAIL@tu-empresa.com');
define('ALEGRA_FACTURAS_TOKEN', getenv('ALEGRA_FACTURAS_TOKEN') ?: 'TU_TOKEN_API');
define('ALEGRA_AUTH_HEADER', 'Authorization: Basic ');
define('ALEGRA_CONTENT_TYPE', "Content-Type: application/json\r\n");

// Configuración específica para Colombia
define('ALEGRA_NUMBER_TEMPLATE_ID', 1);
define('ALEGRA_WAREHOUSE_ID', 1);
define('ALEGRA_COST_CENTER_ID', 1);
define('ALEGRA_IMPUESTO_IVA_ID', 3);

// ==========================
// MODO DE OPERACIÓN
// ==========================
// TESTING: Facturas en borrador (seguro para pruebas)
define('ALEGRA_GENERAR_FACTURA_ELECTRONICA', false);
define('ALEGRA_MODO_TESTING', true);
define('ALEGRA_DRY_RUN', false);

/* PARA PRODUCCIÓN CAMBIAR A:
define('ALEGRA_GENERAR_FACTURA_ELECTRONICA', true);  // Activar timbre DIAN
define('ALEGRA_MODO_TESTING', false);                // Facturas "Por cobrar"
define('ALEGRA_DRY_RUN', false);                     // Crear facturas reales
*/

// ==========================
// SISTEMA DE LOGS
// ==========================
function alegraLogFacturas($mensaje) {
    $archivo = WP_CONTENT_DIR . '/alegra-facturas.log';
    $fecha = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $usuario = is_user_logged_in() ? wp_get_current_user()->user_login : 'guest';
    
    $log_completo = "[$fecha] [$ip] [$usuario] $mensaje\n";
    file_put_contents($archivo, $log_completo, FILE_APPEND);
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("ALEGRA FACTURAS: $mensaje");
    }
}

// ==========================
// OBTENER INFORMACIÓN DE ENVÍO Y ZONA
// ==========================
function obtenerInfoEnvioLocalidad($order) {
    alegraLogFacturas("🏢 DEBUG obtenerInfoEnvioLocalidad: Función iniciada para orden #" . $order->get_id());
    
    // Obtener localidad de la orden
    $localidad = $order->get_meta('_billing_localidad');
    alegraLogFacturas("🏢 DEBUG: Localidad desde meta: '$localidad'");
    if (empty($localidad)) {
        $localidad = $order->get_billing_city();
        alegraLogFacturas("🏢 DEBUG: Localidad desde billing_city: '$localidad'");
    }
    
    // Si aún no hay localidad, usar valor por defecto
    if (empty($localidad)) {
        $localidad = 'Bogotá';
    }
    
    // Determinar zona según localidades.php
    $zona1 = array('Usaquén', 'Chapinero', 'Suba');
    $zona2 = array('Barrios Unidos', 'Engativá');
    $zona3 = array('Teusaquillo', 'Santa Fe', 'La Candelaria', 'Los Mártires',
                   'Antonio Nariño', 'Puente Aranda', 'Fontibón', 'Kennedy',
                   'Bosa', 'Rafael Uribe Uribe', 'San Cristóbal', 'Tunjuelito',
                   'Ciudad Bolívar', 'Usme');
    
    $zona = '';
    if (in_array($localidad, $zona1, true)) {
        $zona = 'Zona 1';
    } elseif (in_array($localidad, $zona2, true)) {
        $zona = 'Zona 2';
    } elseif (in_array($localidad, $zona3, true)) {
        $zona = 'Zona 3';
    }
    
    $resultado = array(
        'localidad' => $localidad,
        'zona' => $zona,
        'descripcion' => 'Domicilio a ' . $localidad
    );
    
    alegraLogFacturas("🏢 DEBUG: Función obtenerInfoEnvioLocalidad completada. Resultado: " . json_encode($resultado));
    return $resultado;
}

// ==========================
// OBTENER SKU ESTÁNDAR DE ENVÍO POR LOCALIDAD
// ==========================
function obtenerSkuEnvioPorLocalidad($localidad) {
    // Mapeo estándar de localidades a SKUs de envío
    $mapeo_skus = array(
        // ZONA 1 ($6,900)
        'Usaquén' => 'ENV-USAQUEN',
        'Chapinero' => 'ENV-CHAPINERO', 
        'Suba' => 'ENV-SUBA',
        
        // ZONA 2 ($10,500)
        'Barrios Unidos' => 'ENV-BARRIOS-UNIDOS',
        'Engativá' => 'ENV-ENGATIVA',
        
        // ZONA 3 ($15,000)
        'Teusaquillo' => 'ENV-TEUSAQUILLO',
        'Santa Fe' => 'ENV-SANTA-FE',
        'La Candelaria' => 'ENV-CANDELARIA',
        'Los Mártires' => 'ENV-MARTIRES',
        'Antonio Nariño' => 'ENV-ANTONIO-NARINO',
        'Puente Aranda' => 'ENV-PUENTE-ARANDA',
        'Fontibón' => 'ENV-FONTIBON',
        'Kennedy' => 'ENV-KENNEDY',
        'Bosa' => 'ENV-BOSA',
        'Rafael Uribe Uribe' => 'ENV-RAFAEL-URIBE',
        'San Cristóbal' => 'ENV-SAN-CRISTOBAL',
        'Tunjuelito' => 'ENV-TUNJUELITO',
        'Ciudad Bolívar' => 'ENV-CIUDAD-BOLIVAR',
        'Usme' => 'ENV-USME'
    );
    
    // Retornar SKU específico o genérico
    if (isset($mapeo_skus[$localidad])) {
        return $mapeo_skus[$localidad];
    }
    
    // Fallback para localidades no mapeadas
    return 'ENV-' . strtoupper(str_replace(' ', '-', $localidad));
}

// ==========================
// BUSCAR O CREAR CLIENTE EN ALEGRA
// ==========================
function buscarOCrearClienteAlegra($order, $auth) {
    $email = $order->get_billing_email();
    $nombre = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
    
    alegraLogFacturas("Iniciando búsqueda/creación cliente: $email - $nombre");
    
    // Buscar cliente existente por email
    $url = 'https://api.alegra.com/api/v1/contacts?email=' . urlencode($email);
    $options = array(
        'http' => array(
            'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n",
            'method'  => 'GET',
        ),
    );
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    $clientes = json_decode($result, true);
    
    if (!empty($clientes) && isset($clientes[0]['id'])) {
        alegraLogFacturas('Cliente encontrado: ID ' . $clientes[0]['id']);
        return $clientes[0]['id'];
    }
    
    // Crear nuevo cliente con datos reales
    $url = 'https://api.alegra.com/api/v1/contacts';
    $identificacion = obtenerIdentificacionCliente($order);
    
    $data = array(
        'name' => $nombre,
        'email' => $email,
        'type' => array('client'),
        'kindOfPerson' => 'PERSON_ENTITY',
        'nameObject' => array(
            'firstName' => $order->get_billing_first_name(),
            'lastName' => $order->get_billing_last_name()
        ),
        'identificationObject' => array(
            'type' => $identificacion['type'],
            'number' => $identificacion['number']
        ),
        'identification' => $identificacion['number'],
        'identificationType' => $identificacion['type']
    );
    
    if ($order->get_billing_phone()) {
        $data['mobile'] = $order->get_billing_phone();
    }
    
    // Crear cliente usando cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        ALEGRA_AUTH_HEADER . $auth,
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $cliente = json_decode($result, true);
    
    if (isset($cliente['id'])) {
        alegraLogFacturas('Cliente creado exitosamente: ID ' . $cliente['id']);
        return $cliente['id'];
    }
    
    alegraLogFacturas('Error creando cliente: HTTP ' . $http_code);
    return null;
}

// ==========================
// OBTENER IDENTIFICACIÓN DEL CLIENTE
// ==========================
function obtenerIdentificacionCliente($order) {
    // Campos de localidades.php
    $documento_numero = $order->get_meta('numero_documento');
    $documento_tipo = $order->get_meta('tipo_documento');
    
    // Fallback: buscar en campos alternativos
    if (empty($documento_numero)) {
        $campos_documento = array(
            '_billing_document', '_billing_cedula', '_billing_identification',
            '_billing_documento', '_billing_nit', 'billing_document',
            'billing_cedula', 'billing_identification', 'billing_documento'
        );
        
        foreach ($campos_documento as $campo) {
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
        alegraLogFacturas("Documento generado automáticamente: $documento_numero");
    }
    
    // Procesar tipo de documento
    if (empty($documento_tipo)) {
        $campos_tipo = array(
            '_billing_document_type', '_billing_tipo_documento', 
            'billing_document_type', 'billing_tipo_documento'
        );
        
        foreach ($campos_tipo as $campo) {
            $tipo = $order->get_meta($campo);
            if (!empty($tipo)) {
                $documento_tipo = strtoupper(sanitize_text_field($tipo));
                break;
            }
        }
        
        // Deducir tipo por longitud
        if (empty($documento_tipo)) {
            $documento_tipo = (strlen($documento_numero) > 10) ? 'NIT' : 'CC';
        }
    }
    
    // Mapear tipos de documento válidos para Alegra Colombia
    $tipos_validos = array(
        'CC' => 'CC', 'CE' => 'CE', 'PP' => 'PP', 'TI' => 'TI',
        'RC' => 'CC', 'PEP' => 'CE', 'PPT' => 'CE', 'DIE' => 'CE',
        'TE' => 'CE', 'NUIP' => 'CC', 'NIT' => 'NIT', 'NIT_OTRO' => 'NIT',
        'CEDULA' => 'CC', 'CEDULA_CIUDADANIA' => 'CC', 
        'CEDULA_EXTRANJERIA' => 'CE', 'PASAPORTE' => 'PP'
    );
    
    $documento_tipo_final = isset($tipos_validos[$documento_tipo]) ? $tipos_validos[$documento_tipo] : 'CC';
    
    return array(
        'type' => $documento_tipo_final,
        'number' => sanitize_text_field($documento_numero)
    );
}

// ==========================
// OBTENER IMPUESTOS DE ITEM (IVA COLOMBIA)
// ==========================
function obtenerImpuestosItem() {
    // Por defecto sin impuestos - configurar según necesidades
    return array();
    
    // Para activar IVA 19%:
    // return array(array('id' => ALEGRA_IMPUESTO_IVA_ID, 'value' => round($precio_base * $cantidad * 0.19, 2)));
}

// ==========================
// CREAR CLIENTE BÁSICO COMO FALLBACK (CON DATOS REALES)
// ==========================
function crearClienteBasicoFallback($order, $auth) {
    $email = $order->get_billing_email();
    $nombre = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
    
    alegraLogFacturas("FALLBACK: Creando cliente básico - Nombre: $nombre, Email: $email");
    
    // Crear cliente con datos mínimos pero reales
    $url = 'https://api.alegra.com/api/v1/contacts';
    
    // Obtener identificación real del cliente
    $identificacion = obtenerIdentificacionCliente($order);
    
    $data = array(
        'name' => $nombre,
        'email' => $email,
        'type' => array('client'),
        'kindOfPerson' => 'PERSON_ENTITY',
        
        // CAMPO OBLIGATORIO: nameObject (requerido por API de Alegra)
        'nameObject' => array(
            'firstName' => $order->get_billing_first_name(),
            'lastName' => $order->get_billing_last_name()
        ),
        
        // FORMATO ALEGRA COLOMBIA FALLBACK: Probar con identificationObject
        'identificationObject' => array(
            'type' => $identificacion['type'],
            'number' => $identificacion['number']
        ),
        // También mantener los campos separados por compatibilidad
        'identification' => $identificacion['number'],
        'identificationType' => $identificacion['type']
    );
    
    // Solo agregar teléfono si existe
    if ($order->get_billing_phone()) {
        $data['mobile'] = $order->get_billing_phone();
    }
    
    alegraLogFacturas("FALLBACK: Datos cliente básico: " . json_encode($data));
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        ALEGRA_AUTH_HEADER . $auth,
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    alegraLogFacturas("FALLBACK: Código HTTP cliente básico: $http_code");
    alegraLogFacturas("FALLBACK: Respuesta cliente básico: " . ($result ? $result : 'VACIA'));
    
    if ($result) {
        $cliente = json_decode($result, true);
        if (isset($cliente['id'])) {
            alegraLogFacturas("✅ FALLBACK: Cliente básico creado exitosamente con ID: " . $cliente['id']);
            return $cliente['id'];
        }
    }
    
    alegraLogFacturas("❌ FALLBACK: No se pudo crear cliente básico");
    return null;
}

// ==========================
// CREAR CLIENTE ULTRA SIMPLE (ÚLTIMO INTENTO)
// ==========================
function crearClienteUltraSimple($order, $auth) {
    $email = $order->get_billing_email();
    $nombre = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
    
    alegraLogFacturas("ULTRA SIMPLE: Creando cliente solo con nombre y email - $nombre, $email");
    
    $url = 'https://api.alegra.com/api/v1/contacts';
    
    // CLIENTE MÍNIMO: Con identificación básica porque es obligatoria
    $identificacion = obtenerIdentificacionCliente($order);
    
    $data = array(
        'name' => $nombre,
        'email' => $email,
        'type' => array('client'),
        'kindOfPerson' => 'PERSON_ENTITY',
        
        // CAMPO OBLIGATORIO: nameObject (requerido por API de Alegra)
        'nameObject' => array(
            'firstName' => $order->get_billing_first_name(),
            'lastName' => $order->get_billing_last_name()
        ),
        
        'identificationObject' => array(
            'type' => $identificacion['type'],
            'number' => $identificacion['number']
        ),
        'identification' => $identificacion['number'],
        'identificationType' => $identificacion['type']
    );
    
    alegraLogFacturas("ULTRA SIMPLE: Datos mínimos: " . json_encode($data));
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        ALEGRA_AUTH_HEADER . $auth,
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    alegraLogFacturas("ULTRA SIMPLE: Código HTTP: $http_code");
    alegraLogFacturas("ULTRA SIMPLE: Respuesta: " . ($result ? $result : 'VACIA'));
    
    if ($result) {
        $cliente = json_decode($result, true);
        if (isset($cliente['id'])) {
            alegraLogFacturas("✅ ULTRA SIMPLE EXITOSO: Cliente creado con ID: " . $cliente['id']);
            return $cliente['id'];
        }
    }
    
    alegraLogFacturas("❌ ULTRA SIMPLE FALLÓ: No se pudo crear cliente mínimo");
    return null;
}

// ==========================
// DETERMINAR FORMA DE PAGO SEGÚN WOOCOMMERCE
// ==========================
function determinarFormaPago($order) {
    $payment_method = $order->get_payment_method();
    
    // Métodos que se consideran al contado
    $metodos_contado = array('cod', 'bacs', 'cheque', 'paypal', 'stripe');
    
    if (in_array($payment_method, $metodos_contado)) {
        return 'CASH';
    }
    
    // Por defecto crédito para otros métodos
    return 'CREDIT';
}

// ==========================
// DETERMINAR MÉTODO DE PAGO ESPECÍFICO PARA COLOMBIA
// ==========================
function determinarMetodoPago($order) {
    $payment_method = $order->get_payment_method();
    
    // Mapear métodos de WooCommerce a códigos de Alegra para Colombia
    $mapeo_metodos = array(
        'cod' => 'CASH', // Contra entrega
        'bacs' => 'TRANSFER', // Transferencia bancaria
        'cheque' => 'CHECK', // Cheque
        'paypal' => 'TRANSFER', // PayPal como transferencia
        'stripe' => 'CREDIT_CARD', // Tarjeta de crédito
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
// CREAR PRODUCTO EN ALEGRA
// ==========================
function crearProductoEnAlegra($item, $sku, $auth) {
    alegraLogFacturas("🔧 CREANDO PRODUCTO EN ALEGRA: " . $item->get_name());
    
    $url = 'https://api.alegra.com/api/v1/items';
    
    $data = array(
        'name' => sanitize_text_field($item->get_name()),
        'reference' => sanitize_text_field($sku),
        'type' => 'product',
        'price' => array(
            array(
                'name' => 'Precio General',
                'price' => doubleval($item->get_total() / $item->get_quantity())
            )
        ),
        'category' => array('id' => 1), // Categoría por defecto
        'inventory' => array(
            'unit' => 'unit',
            'availableQuantity' => 999, // Stock alto para evitar problemas
            'minQuantity' => 0
        )
    );
    
    alegraLogFacturas("🔧 DATOS PRODUCTO: " . json_encode($data));
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        ALEGRA_AUTH_HEADER . $auth,
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    alegraLogFacturas("🔧 HTTP CODE: $http_code");
    alegraLogFacturas("🔧 RESPUESTA: " . ($result ? $result : 'VACIA'));
    
    if ($result) {
        $producto = json_decode($result, true);
        if (isset($producto['id'])) {
            alegraLogFacturas("✅ PRODUCTO CREADO CON ID: " . $producto['id']);
            return $producto['id'];
        }
    }
    
    alegraLogFacturas("❌ ERROR CREANDO PRODUCTO");
    return null;
}

// ==========================
// FUNCIONES DE ENVÍO DESHABILITADAS TEMPORALMENTE
// ==========================
// TODO: Rehabilitar cuando se configuren servicios de envío en Alegra

// ==========================
// CREAR FACTURA EN ALEGRA
// ==========================
function crearFacturaAlegra($order_id) {
    alegraLogFacturas("DEBUG: Iniciando creación de factura para orden #$order_id");
    
    if (!$order_id) {
        alegraLogFacturas('ERROR: No se proporcionó order_id');
        return false;
    }
    
    $order = wc_get_order($order_id);
    if (!$order) {
        alegraLogFacturas("ERROR: No se pudo obtener la orden #$order_id");
        return false;
    }
    
    alegraLogFacturas("DEBUG: Orden obtenida - Cliente: " . $order->get_billing_email() . " - Total: " . $order->get_total());
    
    $auth = base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
    alegraLogFacturas("DEBUG: Token de autenticación generado para " . ALEGRA_FACTURAS_EMAIL);
    
    // 1. Buscar o crear cliente
    alegraLogFacturas("DEBUG: Buscando/creando cliente para email: " . $order->get_billing_email());
    $cliente_id = buscarOCrearClienteAlegra($order, $auth);
    
    // FALLBACK MEJORADO: Si no se puede crear cliente, probar múltiples opciones
    if (!$cliente_id) {
        alegraLogFacturas("ADVERTENCIA: No se pudo crear cliente específico, intentando cliente básico...");
        $cliente_id = crearClienteBasicoFallback($order, $auth);
        
        // FALLBACK ULTRA SIMPLE: Cliente solo con nombre y email
        if (!$cliente_id) {
            alegraLogFacturas("ADVERTENCIA: Fallback básico falló, intentando cliente ultra simple...");
            $cliente_id = crearClienteUltraSimple($order, $auth);
        }
        
        // ÚLTIMO RECURSO: Cliente genérico solo si TODO falla
        if (!$cliente_id) {
            alegraLogFacturas("🚨 ALERTA CRÍTICA: Todas las opciones de cliente fallaron para {$order->get_billing_email()}");
            alegraLogFacturas("📧 ACCIÓN REQUERIDA: Crear manualmente el cliente en Alegra para orden #{$order_id}");
            alegraLogFacturas("👤 DATOS CLIENTE: {$order->get_billing_first_name()} {$order->get_billing_last_name()} - Email: {$order->get_billing_email()}");
            
            // Agregar nota crítica a la orden para revisión manual
            $order->add_order_note('⚠️ ALERTA: Factura creada con "Consumidor Final" - Crear cliente manualmente en Alegra', true);
            
            $cliente_id = '1'; // Cliente genérico/por defecto en Alegra
        }
    }
    alegraLogFacturas("DEBUG: Cliente final a usar: $cliente_id");
    
    // 2. Preparar items de la factura
    $items = array();
    alegraLogFacturas("DEBUG: Procesando " . count($order->get_items()) . " items de la orden");
    
    foreach ($order->get_items() as $item_id => $item) {
        $product = $item->get_product();
        $sku = $product ? $product->get_sku() : '';
        $quantity = $item->get_quantity();
        $price = $item->get_total() / $quantity; // Precio unitario
        
        alegraLogFacturas("DEBUG: Item #$item_id - SKU: $sku - Qty: $quantity - Precio: $price");
        
        // NUEVA ESTRATEGIA: CREAR PRODUCTO EN ALEGRA SI NO EXISTE
        alegraLogFacturas("DEBUG: Buscando/creando producto en Alegra para SKU: $sku");
        
        $alegra_producto = buscarProductoAlegraPorSkuFactura($sku, $auth);
        
        if (!$alegra_producto || !isset($alegra_producto['id'])) {
            alegraLogFacturas("DEBUG: Producto NO existe, creando en Alegra...");
            $producto_id = crearProductoEnAlegra($item, $sku, $auth);
        } else {
            alegraLogFacturas("DEBUG: Producto encontrado con ID: " . $alegra_producto['id']);
            $producto_id = $alegra_producto['id'];
        }
        
        if ($producto_id) {
            alegraLogFacturas("DEBUG: Usando producto con ID: $producto_id");
            $items[] = array(
                'id' => intval($producto_id),
                'quantity' => intval($quantity),
                'price' => doubleval($price),
                'tax' => obtenerImpuestosItem()
            );
        } else {
            alegraLogFacturas("ERROR: No se pudo obtener/crear producto para SKU: $sku");
            // Fallback: item básico con ID genérico
            $items[] = array(
                'id' => 1, // ID genérico
                'quantity' => intval($quantity),
                'price' => doubleval($price),
                'tax' => obtenerImpuestosItem()
            );
        }
    }
    
    // 3. FUNCIONALIDAD DE ENVÍO DESHABILITADA TEMPORALMENTE
    // TODO: Habilitar cuando se creen los servicios de envío en Alegra
    alegraLogFacturas("� DEBUG: Facturación solo de productos (envío pendiente de configurar)");
    
    // 4. Preparar datos de la factura según documentación de Alegra para Colombia
    alegraLogFacturas("📋 DEBUG: Array completo de ITEMS antes de enviar a Alegra: " . json_encode($items, JSON_PRETTY_PRINT));
    alegraLogFacturas("📋 DEBUG: Cantidad total de items: " . count($items));
    
    $factura_data = array(
        'date' => date('Y-m-d'),
        'dueDate' => date('Y-m-d', strtotime('+30 days')), // Vencimiento 30 días (obligatorio)
        'client' => array('id' => $cliente_id), // Objeto con id según documentación oficial
        'items' => $items, // Array de items (obligatorio)
        'observations' => 'Factura WooCommerce #' . $order->get_order_number() . ' - Cliente: ' . $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() . ' (' . $order->get_billing_email() . ')',
        'status' => ALEGRA_MODO_TESTING ? 'draft' : 'open', // draft para testing, open para producción
        'numberTemplate' => intval(ALEGRA_NUMBER_TEMPLATE_ID), // INTEGER directo
        'warehouse' => intval(ALEGRA_WAREHOUSE_ID), // INTEGER directo
        'costCenter' => intval(ALEGRA_COST_CENTER_ID), // INTEGER directo
        
        // Campos específicos para Colombia (facturación electrónica)
        'type' => 'NATIONAL', // Tipo de factura (NATIONAL por defecto)
        'operationType' => 'STANDARD', // STANDARD, AIU_SERVICE, THIRD_PARTY_INCOME
        'paymentForm' => determinarFormaPago($order), // CASH o CREDIT (obligatorio con FE 2.1)
        'paymentMethod' => determinarMetodoPago($order), // Método específico (obligatorio con CASH + FE 2.1)
        
        // Configuración para facturación electrónica DIAN Colombia
        'stamp' => array(
            'generateStamp' => ALEGRA_GENERAR_FACTURA_ELECTRONICA
        )
    );
    
    // 5. Crear la factura usando cURL para mejor manejo de errores
    $url = 'https://api.alegra.com/api/v1/invoices';
    
    alegraLogFacturas('DEBUG FACTURA - URL utilizada: ' . $url);
    alegraLogFacturas('DEBUG FACTURA - Estado configurado: ' . (ALEGRA_MODO_TESTING ? 'BORRADOR (draft)' : 'POR COBRAR (open)'));
    alegraLogFacturas('DEBUG FACTURA - Datos enviados: ' . json_encode($factura_data));
    
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($factura_data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            ALEGRA_AUTH_HEADER . $auth,
            'Content-Type: application/json'
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error_msg = curl_error($ch);
        curl_close($ch);
        
        alegraLogFacturas("DEBUG FACTURA - Codigo HTTP: $http_code");
        alegraLogFacturas('DEBUG FACTURA - Respuesta: ' . ($result ? $result : 'VACIA'));
        if ($error_msg) {
            alegraLogFacturas("DEBUG FACTURA - Error cURL: $error_msg");
        }
    } else {
        // Fallback a file_get_contents
        $options = array(
            'http' => array(
                'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n" . ALEGRA_CONTENT_TYPE,
                'method'  => 'POST',
                'content' => json_encode($factura_data),
            ),
        );
        
        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);
        alegraLogFacturas('DEBUG FACTURA - Respuesta file_get_contents: ' . ($result ? $result : 'VACIA/FALSE'));
    }
    
    if ($result === false) {
        alegraLogFacturas('Error de conexión al crear factura para orden ' . $order_id);
        return false;
    }
    
    $factura = json_decode($result, true);
    alegraLogFacturas('DEBUG FACTURA - JSON decodificado: ' . print_r($factura, true));
    
    // Verificar si hay errores en la respuesta de Alegra
    if (isset($factura['error']) || isset($factura['errors']) || isset($factura['code'])) {
        $error_msg = '';
        if (isset($factura['error'])) {
            $error_msg = $factura['error'];
        } else if (isset($factura['message'])) {
            $error_msg = $factura['message'];
        } else if (isset($factura['errors'])) {
            $error_msg = is_array($factura['errors']) ? json_encode($factura['errors']) : $factura['errors'];
        }
        
        if (isset($factura['code'])) {
            $error_msg = "Código {$factura['code']}: " . $error_msg;
        }
        
        // FALLBACK INTELIGENTE: Si es un error de stock, reintentar con items dinámicos
        if (strpos($error_msg, 'no tiene stock') !== false || strpos($error_msg, 'sin stock') !== false) {
            alegraLogFacturas("⚠️ Detectado error de stock. Reintentando con items dinámicos...");
            return crearFacturaConItemsDinamicos($order_id, $order, $auth);
        }
        
        alegraLogFacturas('❌ Error de API Alegra para orden ' . $order_id . ': ' . $error_msg);
        return false;
    }
    
    if (isset($factura['id']) && !empty($factura['id'])) {
        // Guardar el ID de la factura en los metadatos de la orden
        $order->update_meta_data('_alegra_factura_id', $factura['id']);
        
        // Obtener número de factura con diferentes formatos posibles
        $factura_number = '';
        $factura_number_full = '';
        
        // Priorizar el número completo con prefijo (FARE32)
        if (isset($factura['numberTemplate']['fullNumber'])) {
            $factura_number_full = $factura['numberTemplate']['fullNumber'];
            $factura_number = $factura_number_full; // Usar el número completo
        } else if (isset($factura['numberTemplate']['number'])) {
            $factura_number = $factura['numberTemplate']['number'];
            // Si hay prefix, construir número completo
            if (isset($factura['numberTemplate']['prefix'])) {
                $factura_number_full = $factura['numberTemplate']['prefix'] . $factura_number;
            }
        } else if (isset($factura['number'])) {
            $factura_number = $factura['number'];
        }
        
        $order->update_meta_data('_alegra_factura_number', $factura_number);
        $order->update_meta_data('_alegra_factura_url', $factura['permalink'] ?? '');
        $order->update_meta_data('_alegra_factura_created_date', current_time('mysql'));
        $order->save();
        
        alegraLogFacturas('✅ Factura creada exitosamente: ID ' . $factura['id'] . ' Número completo: ' . ($factura_number_full ?: $factura_number ?: 'N/A') . ' (Solo número: ' . ($factura_number ?: 'N/A') . ') para orden ' . $order_id);
        
        // Agregar nota a la orden con número completo
        $order->add_order_note(sprintf(
            'Factura de Alegra creada: #%s (ID: %d) - Estado: %s',
            $factura_number_full ?: $factura_number ?: 'N/A',
            $factura['id'],
            ALEGRA_MODO_TESTING ? 'BORRADOR' : 'POR COBRAR'
        ));
        
        return $factura['id'];
    } else {
        alegraLogFacturas('❌ Respuesta inesperada de Alegra para orden ' . $order_id . ': ' . $result);
        return false;
    }
}

// ==========================
// FUNCIÓN FALLBACK: CREAR FACTURA CON ITEMS DINÁMICOS (SIN STOCK)
// ==========================
function crearFacturaConItemsDinamicos($order_id, $order, $auth) {
    alegraLogFacturas("🔄 FALLBACK: Creando factura con items dinámicos para orden #$order_id");
    
    // Buscar o crear cliente (reutilizar la función existente)
    $cliente_id = buscarOCrearClienteAlegra($order, $auth);
    if (!$cliente_id) {
        $cliente_id = '1'; // Cliente genérico
    }
    
    // Preparar items FORZANDO modo dinámico
    $items = array();
    foreach ($order->get_items() as $item_id => $item) {
        $product = $item->get_product();
        $sku = $product ? $product->get_sku() : '';
        $quantity = $item->get_quantity();
        $price = $item->get_total() / $quantity;
        
        alegraLogFacturas("FALLBACK: Item dinámico - SKU: $sku - Qty: $quantity - Precio: $price");
        
        // SIEMPRE crear como item dinámico (no buscar en Alegra)
        $items[] = array(
            'name' => sanitize_text_field($item->get_name()),
            'quantity' => intval($quantity),
            'price' => doubleval($price),
            'reference' => sanitize_text_field($sku),
            'description' => 'WooCommerce Fallback - ' . sanitize_text_field($item->get_name()),
            'tax' => obtenerImpuestosItem()
        );
    }
    
    // Esta sección parece ser código duplicado - se eliminará
    
    // Preparar datos de factura (mismo formato que la función original)
    $factura_data = array(
        'date' => date('Y-m-d'),
        'dueDate' => date('Y-m-d', strtotime('+30 days')),
        'client' => array('id' => $cliente_id),
        'items' => $items,
        'observations' => 'Factura WooCommerce #' . $order->get_order_number() . ' (Items Dinámicos) - Cliente: ' . $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
        'status' => ALEGRA_MODO_TESTING ? 'draft' : 'open',
        'numberTemplate' => intval(ALEGRA_NUMBER_TEMPLATE_ID),
        'warehouse' => intval(ALEGRA_WAREHOUSE_ID),
        'costCenter' => intval(ALEGRA_COST_CENTER_ID),
        'type' => 'NATIONAL',
        'operationType' => 'STANDARD',
        'paymentForm' => determinarFormaPago($order),
        'paymentMethod' => determinarMetodoPago($order),
        'stamp' => array('generateStamp' => ALEGRA_GENERAR_FACTURA_ELECTRONICA)
    );
    
    // Crear factura con cURL
    $url = 'https://api.alegra.com/api/v1/invoices';
    alegraLogFacturas('FALLBACK: Estado configurado: ' . (ALEGRA_MODO_TESTING ? 'BORRADOR (draft)' : 'POR COBRAR (open)'));
    alegraLogFacturas('FALLBACK: Creando factura con items dinámicos: ' . json_encode($factura_data));
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($factura_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        ALEGRA_AUTH_HEADER . $auth,
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    alegraLogFacturas("FALLBACK: Código HTTP: $http_code");
    alegraLogFacturas("FALLBACK: Respuesta: " . ($result ? $result : 'VACIA'));
    
    if ($result) {
        $factura = json_decode($result, true);
        if (isset($factura['id'])) {
            alegraLogFacturas("✅ FALLBACK EXITOSO: Factura creada con ID: " . $factura['id']);
            
            // Guardar metadatos igual que la función original
            $factura_number = $factura['numberTemplate']['number'] ?? $factura['number'] ?? 'N/A';
            $order->update_meta_data('_alegra_factura_id', $factura['id']);
            $order->update_meta_data('_alegra_factura_number', $factura_number);
            $order->update_meta_data('_alegra_factura_url', $factura['permalink'] ?? '');
            $order->update_meta_data('_alegra_factura_created_date', current_time('mysql'));
            $order->save();
            
            $order->add_order_note(sprintf(
                'Factura de Alegra creada (Fallback Items Dinámicos): #%s (ID: %d)',
                $factura_number,
                $factura['id']
            ));
            
            return $factura['id'];
        }
    }
    
    alegraLogFacturas("❌ FALLBACK FALLÓ: No se pudo crear factura con items dinámicos");
    return false;
}

// ==========================
// FUNCIÓN DE VALIDACIÓN PREVIA (TESTING)
// ==========================
function validarEstructuraFacturaAlegra($order_id) {
    if (!$order_id) {
        return array('valida' => false, 'error' => 'No se proporcionó order_id');
    }
    
    $order = wc_get_order($order_id);
    if (!$order) {
        return array('valida' => false, 'error' => 'No se pudo obtener la orden');
    }
    
    // Validaciones específicas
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
            $validaciones[] = 'Producto no válido encontrado';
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
        'client' => array('id' => 'PENDIENTE_BUSQUEDA'), // Objeto con id según documentación
        'items' => 'PENDIENTE_MAPEO',
        'paymentForm' => determinarFormaPago($order),
        'paymentMethod' => determinarMetodoPago($order),
        'status' => 'draft'
    );
    
    alegraLogFacturas('VALIDACIÓN - Orden ' . $order_id . ' - Errores: ' . json_encode($validaciones) . ' - Estructura: ' . json_encode($estructura_simulada));
    
    return array(
        'valida' => empty($validaciones),
        'errores' => $validaciones,
        'estructura_simulada' => $estructura_simulada,
        'metodo_pago_detectado' => determinarMetodoPago($order),
        'forma_pago_detectada' => determinarFormaPago($order)
    );
}

// ==========================
// FUNCIÓN PRINCIPAL QUE SE EJECUTA DESPUÉS DE LA COMPRA
// ==========================
function procesarFacturaAlegraDespuesDeCompra($order_id) {
    // Si está en modo DRY RUN, solo validar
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
// FUNCIÓN PARA OBTENER INFORMACIÓN DE FACTURA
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
// FUNCIÓN DE TESTING SIMPLIFICADA PARA SNIPPETS
// ==========================
function alegraTestearUltimaOrden() {
    if (!current_user_can('administrator')) {
        return;
    }
    
    $orders = wc_get_orders(array('limit' => 1, 'orderby' => 'date', 'order' => 'DESC'));
    if (empty($orders)) {
        alegraLogFacturas('TEST: No hay órdenes para testear');
        return;
    }
    
    $order_id = $orders[0]->get_id();
    alegraLogFacturas('TEST: Iniciando validación de orden #' . $order_id);
    
    $validacion = validarEstructuraFacturaAlegra($order_id);
    alegraLogFacturas('TEST: Resultado validación: ' . json_encode($validacion));
    
    return $validacion;
}

// ==========================
// FUNCIÓN PARA PROBAR CREACION DE CLIENTE BASICO
// ==========================
function probarCrearClienteBasico() {
    $auth = base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
    $url = 'https://api.alegra.com/api/v1/contacts';
    
    // Cliente super basico para probar (con timestamp para evitar duplicados)
    $timestamp = time();
    $data = array(
        'name' => 'Cliente Test WooCommerce ' . $timestamp,
        'email' => "test{$timestamp}@woocommerce.local",
        'type' => array('client'),
        'kindOfPerson' => 'PERSON_ENTITY',
        
        // CAMPO OBLIGATORIO: nameObject (requerido por API de Alegra)
        'nameObject' => array(
            'firstName' => 'Cliente Test',
            'lastName' => 'WooCommerce ' . $timestamp
        ),
        
        // FORMATO ALEGRA COLOMBIA PARA TEST: Probar con identificationObject
        'identificationObject' => array(
            'type' => 'CC',
            'number' => '1000' . $timestamp
        ),
        // También mantener los campos separados por compatibilidad
        'identification' => '1000' . $timestamp,
        'identificationType' => 'CC'
    );
    
    alegraLogFacturas("TEST CREAR CLIENTE: Datos minimos: " . json_encode($data));
    
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            ALEGRA_AUTH_HEADER . $auth,
            'Content-Type: application/json'
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        alegraLogFacturas("TEST CREAR CLIENTE: Codigo HTTP: $http_code");
        alegraLogFacturas("TEST CREAR CLIENTE: Respuesta: " . ($result ? $result : 'VACIA'));
        
        return ($http_code == 200 || $http_code == 201);
    }
    
    return false;
}

// ==========================
// FUNCIÓN PARA PROBAR PERMISOS DE CONTACTOS
// ==========================
function probarPermisosContactos() {
    $auth = base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
    $url = 'https://api.alegra.com/api/v1/contacts?start=0&limit=1';
    
    $options = array(
        'http' => array(
            'header'  => ALEGRA_AUTH_HEADER . $auth . "\r\n",
            'method'  => 'GET',
        ),
    );
    
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    alegraLogFacturas("TEST PERMISOS - URL: $url");
    alegraLogFacturas("TEST PERMISOS - Respuesta: " . ($result ? substr($result, 0, 200) : 'VACIA/ERROR'));
    
    if (isset($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (strpos($header, 'HTTP/') === 0) {
                alegraLogFacturas("TEST PERMISOS - Codigo HTTP: $header");
            }
        }
    }
    
    return $result;
}

// ==========================
// FUNCIÓN PARA PROBAR DIFERENTES FORMATOS DE IDENTIFICACIÓN
// ==========================
function probarFormatosIdentificacion() {
    $auth = base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
    $url = 'https://api.alegra.com/api/v1/contacts';
    $timestamp = time();
    
    // Formato 1: Solo campos separados (formato actual)
    $formato1 = array(
        'name' => 'Test Formato 1 - ' . $timestamp,
        'email' => "test1_{$timestamp}@test.com",
        'type' => array('client'),
        'kindOfPerson' => 'PERSON_ENTITY',
        'nameObject' => array(
            'firstName' => 'Test Formato 1',
            'lastName' => $timestamp
        ),
        'identification' => '1001' . $timestamp,
        'identificationType' => 'CC'
    );
    
    // Formato 2: Solo identificationObject 
    $formato2 = array(
        'name' => 'Test Formato 2 - ' . $timestamp,
        'email' => "test2_{$timestamp}@test.com",
        'type' => array('client'),
        'kindOfPerson' => 'PERSON_ENTITY',
        'nameObject' => array(
            'firstName' => 'Test Formato 2',
            'lastName' => $timestamp
        ),
        'identificationObject' => array(
            'type' => 'CC',
            'number' => '1002' . $timestamp
        )
    );
    
    // Formato 3: Ambos formatos de identificación
    $formato3 = array(
        'name' => 'Test Formato 3 - ' . $timestamp,
        'email' => "test3_{$timestamp}@test.com",
        'type' => array('client'),
        'kindOfPerson' => 'PERSON_ENTITY',
        'nameObject' => array(
            'firstName' => 'Test Formato 3',
            'lastName' => $timestamp
        ),
        'identificationObject' => array(
            'type' => 'CC',
            'number' => '1003' . $timestamp
        ),
        'identification' => '1003' . $timestamp,
        'identificationType' => 'CC'
    );
    
    $formatos = array(
        'Formato 1 (campos separados)' => $formato1,
        'Formato 2 (identificationObject)' => $formato2,
        'Formato 3 (ambos formatos)' => $formato3
    );
    
    foreach ($formatos as $nombre_formato => $data) {
        alegraLogFacturas("PRUEBA FORMATO: Probando $nombre_formato - " . json_encode($data));
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            ALEGRA_AUTH_HEADER . $auth,
            'Content-Type: application/json'
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        alegraLogFacturas("PRUEBA FORMATO: $nombre_formato - HTTP: $http_code - Respuesta: " . ($result ? $result : 'VACIA'));
        
        if ($http_code == 200 || $http_code == 201) {
            alegraLogFacturas("✅ FORMATO EXITOSO: $nombre_formato funciona correctamente!");
            return $nombre_formato;
        }
    }
    
    return false;
}

// ==========================
// FUNCIÓN PARA PROBAR CONEXIÓN CON ALEGRA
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
// SHORTCODE PARA VER LOGS (SOLO ADMIN)
// ==========================
add_shortcode('alegra_logs', 'alegra_logs_shortcode');
function alegra_logs_shortcode($atts) {
    if (!current_user_can('manage_options')) {
        return 'Acceso denegado';
    }
    
    $archivo_log = WP_CONTENT_DIR . '/alegra-facturas.log';
    $output = '<div style="background: #f1f1f1; padding: 20px; border-radius: 5px; font-family: monospace; max-height: 500px; overflow-y: auto;">';
    
    if (file_exists($archivo_log)) {
        $logs = file_get_contents($archivo_log);
        // Mostrar solo las últimas 50 líneas
        $lines = array_slice(explode("\n", $logs), -50);
        $output .= '<h3>📋 Últimas 50 líneas del log de Alegra:</h3>';
        $output .= '<pre style="white-space: pre-wrap; font-size: 12px; line-height: 1.4;">' . esc_html(implode("\n", $lines)) . '</pre>';
        $output .= '<p><strong>Archivo:</strong> ' . $archivo_log . '</p>';
        $output .= '<p><em>Actualiza la página después de hacer una compra para ver nuevos logs.</em></p>';
    } else {
        $output .= '<p style="color: red;">❌ Archivo de log no encontrado: ' . $archivo_log . '</p>';
        $output .= '<p>El archivo se creará automáticamente cuando hagas la primera compra.</p>';
    }
    
    $output .= '</div>';
    return $output;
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
    
    // TEST DE CONEXIÓN
    echo '<h3>Test de Conexion</h3>';
    $conexion = probarConexionAlegra();
    echo '<p>Estado: ' . ($conexion ? 'Conectado' : 'Error de conexion') . '</p>';
    
    // TEST DE PERMISOS DE CONTACTOS
    echo '<h3>Test de Permisos Contactos</h3>';
    $permisos = probarPermisosContactos();
    echo '<p>Permisos: ' . ($permisos ? 'OK' : 'Sin permisos') . '</p>';
    
    // TEST DE CREACION DE CLIENTE BASICO
    echo '<h3>Test Crear Cliente Basico</h3>';
    $crear_cliente = probarCrearClienteBasico();
    echo '<p>Crear Cliente: ' . ($crear_cliente ? 'OK' : 'Error') . '</p>';
    
    // PRUEBA DE DIFERENTES FORMATOS DE IDENTIFICACIÓN
    echo '<h3>Prueba Formatos de Identificación</h3>';
    $formato_exitoso = probarFormatosIdentificacion();
    echo '<p>Formato que funciona: ' . ($formato_exitoso ? $formato_exitoso : 'Ninguno') . '</p>';
    
    echo '<p><strong>Configuración:</strong></p>';
    echo '<ul>';
    echo '<li>DRY_RUN: ' . (ALEGRA_DRY_RUN ? 'SÍ' : 'NO') . '</li>';
    echo '<li>TESTING: ' . (ALEGRA_MODO_TESTING ? 'SÍ' : 'NO') . '</li>';
    echo '<li>FACTURA_ELECTRÓNICA: ' . (ALEGRA_GENERAR_FACTURA_ELECTRONICA ? 'SÍ' : 'NO') . '</li>';
    echo '</ul>';
    
    echo '<p><strong>Ver logs:</strong> /wp-content/alegra-facturas.log</p>';
    
    return ob_get_clean();
}
add_shortcode('alegra_test', 'alegra_testing_shortcode');

// ==========================
// CAMPOS DE DOCUMENTO YA CONFIGURADOS EN localidades.php
// ==========================
// Los campos 'tipo_documento' y 'numero_documento' ya están disponibles
// en el checkout gracias a localidades.php, por lo que no es necesario
// duplicar los campos aquí.
//
// Los datos se obtienen automáticamente usando:
// - $order->get_meta('tipo_documento')
// - $order->get_meta('numero_documento')
//
// Tipos soportados por localidades.php:
// CC, CE, PP, TI, RC, PEP, PPT, DIE, TE, NUIP, NIT, NIT_OTRO

// ==========================
// HOOKS DE WORDPRESS
// ==========================
// Se ejecuta cuando se completa una compra (prioridad 25 para que vaya después del inventario)
add_action('woocommerce_thankyou', 'procesarFacturaAlegraDespuesDeCompra', 25, 1);

// También se puede ejecutar cuando cambia el estado a "processing" o "completed"
add_action('woocommerce_order_status_processing', 'procesarFacturaAlegraDespuesDeCompra', 10, 1);

// Hook para mostrar info de factura en admin de pedidos (opcional)
add_action('woocommerce_admin_order_data_after_billing_address', function($order) {
    $factura_info = obtenerInfoFacturaAlegra($order->get_id());
    if ($factura_info['factura_id']) {
        echo '<div class="alegra-factura-info">';
        echo '<h3>Factura Alegra</h3>';
        echo '<p><strong>ID:</strong> ' . esc_html($factura_info['factura_id']) . '</p>';
        if ($factura_info['factura_number']) {
            echo '<p><strong>Número:</strong> ' . esc_html($factura_info['factura_number']) . '</p>';
        }
        if ($factura_info['factura_url']) {
            echo '<p><a href="' . esc_url($factura_info['factura_url']) . '" target="_blank">Ver factura en Alegra</a></p>';
        }
        echo '</div>';
    }
});
