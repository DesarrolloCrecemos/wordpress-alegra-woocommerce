<?php
/**
 * Plugin Name: Integración Alegra - Facturación y WooCommerce
 * Plugin URI: https://gastrofarma.co
 * Description: Genera facturas automáticamente en Alegra desde pedidos de WooCommerce
 * Version: 2.0
 * Author: GastroFarma
 * Requires at least: 5.0
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * Text Domain: alegra-facturas
 * Domain Path: /languages
 * 
 * Funcionalidades:
 * ✅ Creación automática de clientes en Alegra
 * ✅ Generación de facturas automáticas por pedido
 * ✅ Soporte para facturación electrónica DIAN (opcional)
 * ✅ Manejo robusto de errores y logs
 * ✅ Modo testing seguro
 * 
 * @version 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Incluir archivos necesarios
require_once plugin_dir_path(__FILE__) . 'includes/config.php';
require_once plugin_dir_path(__FILE__) . 'includes/client-functions.php';
require_once plugin_dir_path(__FILE__) . 'includes/invoice-functions.php';
require_once plugin_dir_path(__FILE__) . 'includes/hooks.php';
