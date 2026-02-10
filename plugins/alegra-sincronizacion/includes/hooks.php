<?php
/**
 * Hooks y acciones de WordPress
 * 
 * Define los hooks y acciones que integran la sincronización con WooCommerce
 * 
 * @package Alegra_Sync
 * @subpackage Hooks
 * @since 2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// ==========================
// HOOKS DE WOOCOMMERCE
// ==========================

/**
 * Hook al completar un pedido en WooCommerce
 * Descuenta automáticamente el inventario en Alegra
 */
add_action('woocommerce_thankyou', 'descontarInventarioAlegraDesdePedido', 20, 1);
