<?php
/**
 * Configuración de Facturación Alegra
 * 
 * @package Alegra_Facturas
 * @subpackage Config
 * @since 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// ==========================
// CREDENCIALES ALEGRA
// ==========================
define('ALEGRA_FACTURAS_EMAIL', getenv('ALEGRA_FACTURAS_EMAIL') ?: 'TU_EMAIL@tu-empresa.com');
define('ALEGRA_FACTURAS_TOKEN', getenv('ALEGRA_FACTURAS_TOKEN') ?: 'TU_TOKEN_API');
define('ALEGRA_AUTH_HEADER', 'Authorization: Basic ');
define('ALEGRA_CONTENT_TYPE', "Content-Type: application/json\r\n");

// ==========================
// CONFIGURACIÓN ESPECÍFICA PARA COLOMBIA
// ==========================
define('ALEGRA_NUMBER_TEMPLATE_ID', 1);    // ID de template de numeración
define('ALEGRA_WAREHOUSE_ID', 1);          // ID de bodega principal
define('ALEGRA_COST_CENTER_ID', 1);        // ID de centro de costos
define('ALEGRA_IMPUESTO_IVA_ID', 3);       // ID del impuesto IVA 19%

// ==========================
// MODO DE OPERACIÓN
// ==========================
define('ALEGRA_GENERAR_FACTURA_ELECTRONICA', false); // PRODUCCIÓN: cambiar a true
define('ALEGRA_MODO_TESTING', false);                 // PRODUCCIÓN: cambiar a false
define('ALEGRA_DRY_RUN', false);                       // false = crear facturas REALES

// ==========================
// DIRECTORIO DE LOGS
// ==========================
define('ALEGRA_FACTURAS_LOG_DIR', WP_CONTENT_DIR . '/logs/alegra-facturas/');

// Crear directorio de logs si no existe
if (!file_exists(ALEGRA_FACTURAS_LOG_DIR)) {
    mkdir(ALEGRA_FACTURAS_LOG_DIR, 0755, true);
}

/**
 * Registra mensajes de facturación
 * 
 * @param string $mensaje El mensaje a registrar
 * @param string $nivel El nivel de log: 'info', 'error', 'warning', 'debug'
 */
function alegra_log_factura($mensaje, $nivel = 'info') {
    $archivo = ALEGRA_FACTURAS_LOG_DIR . 'facturas-' . date('Y-m-d') . '.log';
    $fecha = date('Y-m-d H:i:s');
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'CLI';
    $usuario = is_user_logged_in() ? wp_get_current_user()->user_login : 'guest';
    $nivel = strtoupper($nivel);
    
    $linea = "[$fecha] [$ip] [$usuario] [$nivel] $mensaje\n";
    file_put_contents($archivo, $linea, FILE_APPEND);
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("ALEGRA FACTURAS: $mensaje");
    }
}

/**
 * Obtiene la autenticación Base64 para Alegra
 * 
 * @return string Credenciales Base64 codificadas
 */
function alegra_get_auth() {
    return base64_encode(ALEGRA_FACTURAS_EMAIL . ':' . ALEGRA_FACTURAS_TOKEN);
}
