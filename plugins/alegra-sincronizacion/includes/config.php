<?php
/**
 * Configuración de APIs
 * 
 * Archivo de configuración centralizada para las credenciales y parámetros
 * de sincronización entre Alegra y WooCommerce
 * 
 * @package Alegra_Sync
 * @subpackage Config
 * @since 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// ==========================
// CONFIGURACIÓN DE APIS
// ==========================

// Credenciales Alegra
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
// SISTEMA DE LOGS - SINCRONIZACIÓN
// ==========================
define('ALEGRA_SYNC_LOG_DIR', WP_CONTENT_DIR . '/logs/alegra-sync/');

/**
 * Crea el directorio de logs si no existe
 */
if (!file_exists(ALEGRA_SYNC_LOG_DIR)) {
    mkdir(ALEGRA_SYNC_LOG_DIR, 0755, true);
}
