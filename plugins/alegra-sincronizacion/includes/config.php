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
define('ALEGRA_SYNC_EMAIL', 'contafarmaciase@gmail.com');
define('ALEGRA_SYNC_TOKEN', '6ea32961cece85506de1');

// Credenciales WooCommerce (CAMBIAR POR LAS TUYAS)
define('WOOCOMMERCE_API_URL', 'https://gastrofarma.co/'); // Cambiar por tu dominio
define('WOOCOMMERCE_CONSUMER_KEY', 'ck_ab530bd53043d873452e602ac3198d0043fbe085'); // Tu Consumer Key
define('WOOCOMMERCE_CONSUMER_SECRET', 'cs_7be7cc0326cf1df1ee1193087455fd5b08136d1b'); // Tu Consumer Secret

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
