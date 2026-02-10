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

// Incluir archivos necesarios
require_once plugin_dir_path(__FILE__) . 'includes/config.php';
require_once plugin_dir_path(__FILE__) . 'includes/sync-functions.php';
require_once plugin_dir_path(__FILE__) . 'includes/hooks.php';
