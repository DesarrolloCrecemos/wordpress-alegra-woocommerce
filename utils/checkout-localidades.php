<?php
/**
 * Código Snippet: Personalización de Checkout para WooCommerce
 * 
 * Agrega campos personalizados al checkout incluyendo:
 * - Médico tratante
 * - Localidad de Bogotá
 * - Upload de fórmula médica
 * - Cálculo de tarifa por localidad
 * 
 * Ubicación: Code Snippets plugin o functions.php del child theme
 * 
 * @package WooCommerce_Checkout
 * @since 1.0
 */

// ========================================
// 1) CONFIGURACIÓN DE CAMPOS DE CHECKOUT
// ========================================

add_filter('woocommerce_checkout_fields', 'gf_checkout_campos_consolidados', 20);

/**
 * Personaliza todos los campos del checkout
 */
function gf_checkout_campos_consolidados($fields) {
    // País fijo (Colombia)
    $fields['billing']['billing_country'] = array(
        'type'    => 'hidden',
        'default' => 'CO',
    );

    // Reordenación de campos con prioridades secuenciales
    $fields['billing']['medico_tratante'] = array(
        'type'        => 'text',
        'label'       => 'Nombre del médico tratante',
        'required'    => true,
        'class'       => array('form-row-wide'),
        'priority'    => 3,
        'placeholder' => '',
        'autocomplete'=> 'off',
    );

    $fields['billing']['billing_city'] = array(
        'type'     => 'select',
        'label'    => 'Ciudad',
        'required' => true,
        'class'    => array('form-row-wide'),
        'options'  => array('Bogotá' => 'Bogotá'),
        'priority' => 4,
        'default'  => 'Bogotá',
    );

    $fields['billing']['billing_localidad'] = array(
        'type'     => 'select',
        'label'    => 'Localidad',
        'required' => true,
        'class'    => array('form-row-wide'),
        'options'  => gf_get_localidades_bogota(),
        'priority' => 5,
    );

    // Otros campos estándar de WooCommerce...
    if (isset($fields['billing']['billing_phone'])) {
        $fields['billing']['billing_phone']['priority'] = 7;
    }

    if (isset($fields['billing']['billing_email'])) {
        $fields['billing']['billing_email']['priority'] = 8;
    }

    return $fields;
}

// ========================================
// 2) LOCALIDADES DE BOGOTÁ
// ========================================

/**
 * Retorna array con las localidades de Bogotá D.C.
 */
function gf_get_localidades_bogota() {
    return array(
        ''                    => 'Selecciona tu localidad',
        'Usaquén'             => 'Usaquén',
        'Chapinero'           => 'Chapinero',
        'Suba'                => 'Suba',
        'Barrios Unidos'      => 'Barrios Unidos',
        'Teusaquillo'         => 'Teusaquillo',
        'Los Mártires'        => 'Los Mártires',
        'Antonio Nariño'      => 'Antonio Nariño',
        'Puente Aranda'       => 'Puente Aranda',
        'Candelaria'          => 'Candelaria',
        'Rafael Uribe'        => 'Rafael Uribe',
        'San Cristóbal'       => 'San Cristóbal',
        'Usme'                => 'Usme',
        'Tunjuelito'          => 'Tunjuelito',
        'Bosa'                => 'Bosa',
        'Kennedy'             => 'Kennedy',
        'Fontibón'            => 'Fontibón',
        'Engativá'            => 'Engativá',
        'Sumapaz'             => 'Sumapaz',
    );
}

// ========================================
// 3) CÁLCULO DE TARIFA POR LOCALIDAD
// ========================================

/**
 * Define tarifas de envío por localidad
 */
function gf_get_tarifa_localidad($localidad) {
    $tarifas = array(
        'Usaquén'        => 8000,
        'Chapinero'      => 8500,
        'Suba'           => 9000,
        'Barrios Unidos' => 8000,
        'Teusaquillo'    => 9000,
        'Los Mártires'   => 6000,
        'Antonio Nariño' => 7000,
        'Puente Aranda'  => 7500,
        'Candelaria'     => 6500,
        'Rafael Uribe'   => 8000,
        'San Cristóbal'  => 9500,
        'Usme'           => 10000,
        'Tunjuelito'     => 9500,
        'Bosa'           => 10000,
        'Kennedy'        => 9500,
        'Fontibón'       => 9000,
        'Engativá'       => 9500,
        'Sumapaz'        => 12000,
    );
    
    return isset($tarifas[$localidad]) ? $tarifas[$localidad] : 9000; // Tarifa por defecto
}

// ========================================
// 4) GUARDAR DATOS PERSONALIZADOS
// ========================================

add_action('woocommerce_checkout_process', 'gf_validar_checkout_personalizado');

/**
 * Valida los campos personalizados al procesar el checkout
 */
function gf_validar_checkout_personalizado() {
    if (isset($_POST['post_data'])) {
        parse_str($_POST['post_data'], $post_data);
    } else {
        $post_data = $_POST;
    }

    if (empty($post_data['post_data']['billing_localidad'])) {
        wc_add_notice('Por favor, selecciona tu localidad.', 'error');
    }
}

add_action('woocommerce_checkout_update_order_meta', 'gf_guardar_checkout_personalizado');

/**
 * Guarda los datos personalizados del checkout en la orden
 */
function gf_guardar_checkout_personalizado($order_id) {
    if (!empty($_POST['post_data'])) {
        parse_str($_POST['post_data'], $post_data);
    } else {
        $post_data = $_POST;
    }

    $order = wc_get_order($order_id);

    if (!empty($post_data['billing_medico_tratante'])) {
        $order->update_meta_data('medico_tratante', sanitize_text_field($post_data['billing_medico_tratante']));
    }

    if (!empty($post_data['billing_localidad'])) {
        $localidad = sanitize_text_field($post_data['billing_localidad']);
        $order->update_meta_data('billing_localidad', $localidad);
        
        // Guardar tarifa de envío basada en localidad
        $tarifa = gf_get_tarifa_localidad($localidad);
        $order->update_meta_data('tarifa_localidad', $tarifa);
    }

    $order->save();
}

// ========================================
// 5) APLICAR ENVÍO SEGÚN LOCALIDAD
// ========================================

add_filter('woocommerce_package_rates', 'gf_aplicar_tarifa_localidad', 10, 2);

/**
 * Aplica tarifa de envío según la localidad seleccionada
 */
function gf_aplicar_tarifa_localidad($rates, $package) {
    if (is_admin() && !defined('DOING_AJAX')) {
        return $rates;
    }

    // Obtenemos la localidad del POST
    $localidad = isset($_POST['post_data']) ? 
        wp_parse_post_data($_POST['post_data'])['billing_localidad'] ?? '' : '';

    if (empty($localidad)) {
        return $rates;
    }

    $tarifa = gf_get_tarifa_localidad($localidad);

    // Crear nueva opción de envío
    $custom_rate = new stdClass();
    $custom_rate->id = 'localidad_envio';
    $custom_rate->label = 'Envío a ' . esc_html($localidad);
    $custom_rate->cost = $tarifa;
    $custom_rate->taxes = array();

    return array('localidad_envio' => $custom_rate);
}

/**
 * Helper para parsear POST data
 */
function wp_parse_post_data($data_string) {
    parse_str($data_string, $output);
    return $output;
}
