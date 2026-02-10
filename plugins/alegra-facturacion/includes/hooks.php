<?php
/**
 * Hooks de WooCommerce
 * 
 * Define los hooks que integran la facturación automática
 * 
 * @package Alegra_Facturas
 * @subpackage Hooks
 * @since 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Hook al completar un pedido
 * Genera automáticamente la factura en Alegra
 */
add_action('woocommerce_thankyou', 'alegra_procesar_pedido', 20, 1);
