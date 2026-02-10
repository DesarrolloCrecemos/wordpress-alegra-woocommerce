
// functions.php (child theme) o Code Snippets
// Checkout consolidado WooCommerce: campos personalizados, upload de fórmula médica, 
// validaciones, cálculo de tarifa por localidad de Bogotá

// ========================================
// 1) CONFIGURACIÓN DE CAMPOS DE CHECKOUT
// ========================================
add_filter( 'woocommerce_checkout_fields', 'gf_checkout_campos_consolidados', 20 );
function gf_checkout_campos_consolidados( $fields ) {
    // País fijo (Colombia)
    $fields['billing']['billing_country'] = array(
        'type'    => 'hidden',
        'default' => 'CO',
    );

    // Reordenación de campos con prioridades secuenciales
    // Nota: Fórmula médica es priority 1 (se renderiza con hook separado)
    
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
        'class'    => array( 'form-row-wide' ),
        'options'  => array( 'Bogotá' => 'Bogotá' ),
        'priority' => 4,
        'default'  => 'Bogotá',
    );

    $fields['billing']['billing_localidad'] = array(
        'type'     => 'select',
        'label'    => 'Localidad',
        'required' => true,
        'class'    => array('form-row-wide'),
        'options'  => array(
            '' => 'Selecciona tu localidad',
            'Usaquén'   => 'Usaquén',
            'Chapinero' => 'Chapinero',
            'Suba'      => 'Suba',
            'Barrios Unidos' => 'Barrios Unidos',
            'Engativá'       => 'Engativá',
            'Teusaquillo'    => 'Teusaquillo',
            'Santa Fe'       => 'Santa Fe',
            'La Candelaria'  => 'La Candelaria',
            'Los Mártires'   => 'Los Mártires',
            'Antonio Nariño' => 'Antonio Nariño',
            'Puente Aranda'  => 'Puente Aranda',
            'Fontibón'       => 'Fontibón',
            'Kennedy'        => 'Kennedy',
            'Bosa'           => 'Bosa',
            'Rafael Uribe Uribe' => 'Rafael Uribe Uribe',
            'San Cristóbal'  => 'San Cristóbal',
            'Tunjuelito'     => 'Tunjuelito',
            'Ciudad Bolívar' => 'Ciudad Bolívar',
            'Usme'           => 'Usme',
        ),
        'priority' => 5,
        'autocomplete'=> 'off',
    );

    $fields['billing']['confirmar_direccion'] = array(
        'type'        => 'textarea',
        'label'       => 'Dirección de envío del medicamento',
        'required'    => true,
        'class'       => array('form-row-wide'),
        'priority'    => 6,
        'placeholder' => 'Ejemplo: Cll 123 #45-67',
    );

    // Campos estándar de facturación con labels explícitos
    $fields['billing']['billing_first_name']['label'] = 'Nombre';
    $fields['billing']['billing_first_name']['priority'] = 7;
    $fields['billing']['billing_first_name']['class'] = array('form-row-first');
    $fields['billing']['billing_first_name']['placeholder'] = 'Escribe tu nombre';
    $fields['billing']['billing_first_name']['autocomplete'] = 'off';
    $fields['billing']['billing_first_name']['required'] = true;

    $fields['billing']['billing_last_name']['label'] = 'Apellido';
    $fields['billing']['billing_last_name']['priority'] = 8;
    $fields['billing']['billing_last_name']['class'] = array('form-row-last');
    $fields['billing']['billing_last_name']['placeholder'] = 'Escribe tu apellido';
    $fields['billing']['billing_last_name']['autocomplete'] = 'off';
    $fields['billing']['billing_last_name']['required'] = true;

    $fields['billing']['billing_address_1']['label'] = 'Dirección';
    $fields['billing']['billing_address_1']['priority'] = 9;
    $fields['billing']['billing_address_1']['placeholder'] = 'Confirma tu dirección';
    $fields['billing']['billing_address_1']['autocomplete'] = 'off';
    $fields['billing']['billing_address_1']['required'] = true;
	
    $fields['billing']['billing_address_2']['label'] = 'Información adicional (opcional)';
    $fields['billing']['billing_address_2']['priority'] = 10;
    $fields['billing']['billing_address_2']['placeholder'] = '(Edificio, Urbanización, Casa, etc.)';
    $fields['billing']['billing_address_2']['autocomplete'] = 'off';
    $fields['billing']['billing_address_2']['required'] = false;

    $fields['billing']['billing_phone']['label'] = 'Teléfono';
    $fields['billing']['billing_phone']['priority'] = 11;
    $fields['billing']['billing_phone']['class'] = array('form-row-first');
    $fields['billing']['billing_phone']['placeholder'] = 'Ej: 3001234567';
    $fields['billing']['billing_phone']['autocomplete'] = 'off';
    $fields['billing']['billing_phone']['required'] = true;

    $fields['billing']['billing_email']['label'] = 'Correo electrónico';
    $fields['billing']['billing_email']['priority'] = 11;
    $fields['billing']['billing_email']['class'] = array('form-row-last');
    $fields['billing']['billing_email']['placeholder'] = 'Ej: tu@email.com';
    $fields['billing']['billing_email']['autocomplete'] = 'off';
    $fields['billing']['billing_email']['required'] = true;

    // Campos de documento
    $fields['billing']['tipo_documento'] = array(
        'type'     => 'select',
        'label'    => 'Tipo de documento',
        'required' => true,
        'class'    => array('form-row-first'),
        'priority' => 12,
        'options'  => array(
            '' => 'Selecciona el tipo de documento',
            'CC' => 'Cédula de ciudadanía (CC)',
            'CE' => 'Cédula de extranjería (CE)',
            'PP' => 'Pasaporte (PP)',
            'TI' => 'Tarjeta de identidad (TI)',
            'RC' => 'Registro civil (RC)',
            'PEP' => 'Permiso Especial de Permanencia (PEP)',
            'PPT' => 'Permiso por Protección Temporal (PPT)',
            'DIE' => 'Documento de Identidad Extranjero (DIE)',
            'TE' => 'Tarjeta de extranjería (TE)',
            'NUIP' => 'NUIP',
            'NIT' => 'NIT',
            'NIT_OTRO' => 'NIT de otro país',
        ),
        'autocomplete'=> 'off',
    );

    $fields['billing']['numero_documento'] = array(
        'type'        => 'text',
        'label'       => 'Número de documento',
        'required'    => true,
        'class'       => array('form-row-last'),
        'priority'    => 13,
        'placeholder' => 'Escribe el número de documento',
        'autocomplete'=> 'off',
    );

	

    // Forzar autocomplete off para todos los campos
    foreach ( $fields['billing'] as $key => $field ) {
        if ( ! isset( $fields['billing'][$key]['autocomplete'] ) ) {
            $fields['billing'][$key]['autocomplete'] = 'off';
        }
    }

    return $fields;
}

// ========================================
// 2) CAMPO PERSONALIZADO FÓRMULA MÉDICA
// ========================================
add_action( 'init', 'gf_iniciar_sesion' );
function gf_iniciar_sesion() {
    if ( ! session_id() ) {
        session_start();
    }
}

add_action( 'woocommerce_checkout_billing', 'gf_campo_formula_medica_custom', 5 );
function gf_campo_formula_medica_custom() {
    // Inicializar sesión para datos temporales
    if ( ! session_id() ) {
        session_start();
    }
    
    // Verificar si ya hay archivo subido en esta sesión
    $archivo_subido = false;
    $archivo_nombre = '';
    $archivo_id = '';
    
    if ( isset( $_SESSION['formula_medica_temp'] ) ) {
        $archivo_subido = true;
        $archivo_nombre = $_SESSION['formula_medica_temp']['nombre'];
        $archivo_id = $_SESSION['formula_medica_temp']['id'];
    }

    // Renderizar campo con estilos inline
    echo '<div class="form-row form-row-wide" id="formula_medica_field" style="margin-bottom: 25px; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 2px solid #e9ecef;">';
    echo '<label for="formula_medica" style="font-weight: 600; font-size: 16px; color: #333; margin-bottom: 10px; display: block;">';
    echo 'Fórmula médica <span style="color: #666; font-weight: normal; font-size: 14px;">(opcional)</span>';
    echo '</label>';
    echo '<p style="margin: 0 0 15px 0; color: #666; font-size: 14px; line-height: 1.4;"><strong>Nota:</strong> Solo cargar si el médico tratante le suministró una fórmula médica específica.</p>';
    
    if ( $archivo_subido ) {
        echo '<button type="button" id="abrir_upload_popup" style="width: 100%; padding: 18px 24px; background: #009880; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(0, 152, 128, 0.2); text-transform: uppercase; letter-spacing: 0.5px;" onmouseover="this.style.background=\'#007a66\'; this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 6px 20px rgba(0, 152, 128, 0.3)\';" onmouseout="this.style.background=\'#009880\'; this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 4px 12px rgba(0, 152, 128, 0.2)\';">';
        echo '✓ Cambiar fórmula médica';
        echo '</button>';
        echo '<div id="archivo_status" style="margin-top: 12px; padding: 8px 12px; background: #d4edda; color: #155724; border-radius: 6px; font-size: 14px; font-weight: 500;">Archivo subido: ' . esc_html( $archivo_nombre ) . '</div>';
        echo '<input type="hidden" id="formula_medica_id" name="formula_medica_id" value="' . esc_attr( $archivo_id ) . '">';
    } else {
        echo '<button type="button" id="abrir_upload_popup" style="width: 100%; padding: 18px 24px; background: #009880; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(0, 152, 128, 0.2); text-transform: uppercase; letter-spacing: 0.5px;" onmouseover="this.style.background=\'#007a66\'; this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 6px 20px rgba(0, 152, 128, 0.3)\';" onmouseout="this.style.background=\'#009880\'; this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 4px 12px rgba(0, 152, 128, 0.2)\';">Subir fórmula médica</button>';
        echo '<div id="archivo_status" style="margin-top: 12px; padding: 8px 12px; background: #fff3cd; color: #856404; border-radius: 6px; font-size: 14px; font-weight: 500;">';
        echo '⏳ No se ha subido ningún archivo';
        echo '</div>';
    }
    
    echo '<small class="description" style="display: block; margin-top: 8px; color: #666; font-size: 13px; line-height: 1.4;"><strong>Formatos permitidos:</strong> JPG, PNG, PDF (máx. 5MB)</small>';
    echo '</div>';
}

// ========================================
// 3) POPUP DE UPLOAD (VENTANA EMERGENTE)
// ========================================
add_action( 'wp_head', 'gf_crear_popup_upload' );
function gf_crear_popup_upload() {
    if ( ! is_checkout() ) return;
    
    // Solo crear popup si se solicita via GET parameter
    if ( isset( $_GET['formula_popup'] ) ) {
        // Procesar upload si se envió formulario
        if ( $_POST && isset( $_POST['subir_formula'] ) ) {
            $resultado = gf_procesar_upload_popup();
            if ( $resultado['success'] ) {
                // Guardar datos en sesión temporal
                if ( ! session_id() ) {
                    session_start();
                }
                $_SESSION['formula_medica_temp'] = array(
                    'id' => $resultado['attachment_id'],
                    'nombre' => $resultado['filename'],
                    'url' => $resultado['url']
                );
                
                // Cerrar popup y refrescar ventana padre
                echo '<script>if (window.opener) { window.opener.location.reload(); } window.close();</script>';
                exit;
            }
        }
        
        // Mostrar interfaz de upload
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Subir fórmula médica</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; margin: 20px; background: #f1f1f1; }
                .upload-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
                .form-field { margin-bottom: 20px; }
                label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
                input[type="file"] { width: 100%; padding: 12px; border: 2px dashed #ddd; border-radius: 5px; background: #fafafa; cursor: pointer; }
                input[type="file"]:hover { border-color: #009880; background: #f0f8ff; }
                .buttons { text-align: right; margin-top: 25px; }
                .button { padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; margin-left: 10px; text-decoration: none; display: inline-block; }
                .button-primary { background: #009880; color: white; }
                .button-primary:hover { background: #007a66; }
                .button-secondary { background: #f3f4f5; color: #50575e; }
                .button-secondary:hover { background: #e5e5e5; }
                .error { color: #d63384; background: #f8d7da; padding: 12px; border-radius: 5px; margin-bottom: 20px; }
                .info { color: #0c5460; background: #d1ecf1; padding: 12px; border-radius: 5px; margin-bottom: 20px; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class="upload-container">
                <h2 style="margin-top: 0; color: #333;">Subir fórmula médica</h2>
                
                <?php if ( $_POST && isset( $_POST['subir_formula'] ) && isset( $resultado ) && ! $resultado['success'] ) : ?>
                    <div class="error"><?php echo esc_html( $resultado['error'] ); ?></div>
                <?php endif; ?>
                
                <div class="info">Selecciona tu fórmula médica. Formatos permitidos: JPG, PNG, PDF. Tamaño máximo: 5MB.</div>
                
                <form method="post" enctype="multipart/form-data">
                    <div class="form-field">
                        <label for="formula_file">Seleccionar archivo:</label>
                        <input type="file" id="formula_file" name="formula_medica" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    
                    <div class="buttons">
                        <button type="button" class="button button-secondary" onclick="window.close()">Cancelar</button>
                        <button type="submit" name="subir_formula" class="button button-primary">Subir archivo</button>
                    </div>
                </form>
            </div>
            
            <script>
                // Validación de archivo en tiempo real
                document.getElementById('formula_file').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const maxSize = 5 * 1024 * 1024; // 5MB
                        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
                        
                        if (!allowedTypes.includes(file.type)) {
                            alert('Solo se permiten archivos JPG, PNG o PDF');
                            e.target.value = '';
                            return;
                        }
                        if (file.size > maxSize) {
                            alert('El archivo no debe superar los 5MB');
                            e.target.value = '';
                            return;
                        }
                    }
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }
}

function gf_procesar_upload_popup() {
    if ( empty( $_FILES['formula_medica'] ) ) {
        return array( 'success' => false, 'error' => 'No se recibió archivo' );
    }

    $archivo = $_FILES['formula_medica'];
    $tipos_permitidos = array( 'image/jpeg', 'image/jpg', 'image/png', 'application/pdf' );
    $tamano_max = 5 * 1024 * 1024; // 5MB

    // Validaciones del archivo
    if ( $archivo['error'] !== UPLOAD_ERR_OK ) {
        return array( 'success' => false, 'error' => 'Error al subir el archivo' );
    }

    if ( ! in_array( $archivo['type'], $tipos_permitidos ) ) {
        return array( 'success' => false, 'error' => 'El archivo debe ser JPG, PNG o PDF' );
    }

    if ( $archivo['size'] > $tamano_max ) {
        return array( 'success' => false, 'error' => 'El archivo no debe superar los 5MB' );
    }

    // Cargar funciones necesarias de WordPress
    require_once( ABSPATH . 'wp-admin/includes/file.php' );
    require_once( ABSPATH . 'wp-admin/includes/media.php' );
    require_once( ABSPATH . 'wp-admin/includes/image.php' );

    // Subir a la biblioteca de medios
    $archivo_id = media_handle_upload( 'formula_medica', 0 );

    if ( is_wp_error( $archivo_id ) ) {
        return array( 'success' => false, 'error' => $archivo_id->get_error_message() );
    }

    return array(
        'success' => true,
        'attachment_id' => $archivo_id,
        'filename' => basename( get_attached_file( $archivo_id ) ),
        'url' => wp_get_attachment_url( $archivo_id )
    );
}

// ========================================
// 4) JAVASCRIPT Y FUNCIONALIDAD FRONTEND
// ========================================
add_action( 'wp_enqueue_scripts', 'gf_checkout_js_y_enctype' );
function gf_checkout_js_y_enctype() {
    if ( ! is_checkout() ) return;

    wp_register_script( 'gf-checkout-fixer', '' , array('jquery'), false, true );
    wp_enqueue_script( 'gf-checkout-fixer' );

    $js = <<<JS
jQuery(function($){
    // Abrir popup centrado para upload
    $('#abrir_upload_popup').on('click', function() {
        var popup = window.open(
            window.location.href + '?formula_popup=1',
            'upload_formula',
            'width=600,height=500,resizable=yes,scrollbars=yes,status=yes'
        );
        
        if (popup) {
            var left = (screen.width - 600) / 2;
            var top = (screen.height - 500) / 2;
            popup.moveTo(left, top);
            popup.focus();
        }
    });

    // La fórmula médica ahora es opcional - no se requiere validación

    // Actualizar cálculos cuando cambia la localidad
    $('form.checkout').on('change', 'select[name="billing_localidad"], select[name="billing_city"]', function(){
        $('body').trigger('update_checkout');
    });

    // Auto-completar dirección de confirmación
    function copyAddressToConfirm(){
        var addr = $('#billing_address_1').val() || '';
        if ( addr && $('textarea[name="confirmar_direccion"]').length && $('textarea[name="confirmar_direccion"]').val().trim() === '' ) {
            $('textarea[name="confirmar_direccion"]').val(addr);
        }
    }
    copyAddressToConfirm();
    $(document).on('change', '#billing_address_1', copyAddressToConfirm);
    $(document.body).on('updated_checkout', copyAddressToConfirm);
});
JS;
    wp_add_inline_script( 'gf-checkout-fixer', $js );
}

// ========================================
// 5) VALIDACIONES DEL SERVIDOR
// ========================================
add_action( 'woocommerce_checkout_process', 'gf_validaciones_checkout_consolidadas' );
function gf_validaciones_checkout_consolidadas() {
    // Validar campos obligatorios
    if ( empty( $_POST['tipo_documento'] ) ) {
        wc_add_notice( 'Por favor selecciona el tipo de documento.', 'error' );
    }
    if ( empty( $_POST['numero_documento'] ) ) {
        wc_add_notice( 'Por favor ingresa el número de documento.', 'error' );
    }
    if ( empty( $_POST['billing_phone'] ) ) {
        wc_add_notice( 'Por favor ingresa tu teléfono.', 'error' );
    } elseif ( ! preg_match( '/^\d{7,15}$/', $_POST['billing_phone'] ) ) {
        wc_add_notice( 'El teléfono solo debe contener números (7 a 15 dígitos).', 'error' );
    }
    if ( empty( $_POST['billing_email'] ) ) {
        wc_add_notice( 'Por favor ingresa tu correo electrónico.', 'error' );
    } elseif ( ! filter_var( $_POST['billing_email'], FILTER_VALIDATE_EMAIL ) ) {
        wc_add_notice( 'El correo electrónico no es válido.', 'error' );
    }
    if ( empty( $_POST['billing_localidad'] ) ) {
        wc_add_notice( 'Por favor selecciona tu localidad.', 'error' );
    }
    if ( empty( $_POST['medico_tratante'] ) ) {
        wc_add_notice( 'Por favor indica el nombre del médico tratante.', 'error' );
    }
    if ( empty( $_POST['confirmar_direccion'] ) ) {
        wc_add_notice( 'Por favor confirma la dirección de envío del medicamento.', 'error' );
    }
    
    // La fórmula médica ahora es opcional - no se requiere validación
}

// ========================================
// 6) GUARDAR DATOS EN LA ORDEN
// ========================================
add_action( 'woocommerce_checkout_update_order_meta', 'gf_guardar_campos_consolidados' );
function gf_guardar_campos_consolidados( $order_id ) {
    // Guardar campos personalizados como meta de la orden
    if ( ! empty( $_POST['medico_tratante'] ) ) {
        update_post_meta( $order_id, '_medico_tratante', sanitize_text_field( wp_unslash( $_POST['medico_tratante'] ) ) );
    }
    if ( ! empty( $_POST['confirmar_direccion'] ) ) {
        update_post_meta( $order_id, '_confirmar_direccion', sanitize_textarea_field( wp_unslash( $_POST['confirmar_direccion'] ) ) );
    }
    if ( ! empty( $_POST['billing_localidad'] ) ) {
        update_post_meta( $order_id, '_billing_localidad', sanitize_text_field( wp_unslash( $_POST['billing_localidad'] ) ) );
    }
    if ( ! empty( $_POST['numero_documento'] ) ) {
        update_post_meta( $order_id, 'numero_documento', sanitize_text_field( wp_unslash( $_POST['numero_documento'] ) ) );
    }
    if ( ! empty( $_POST['tipo_documento'] ) ) {
        update_post_meta( $order_id, 'tipo_documento', sanitize_text_field( wp_unslash( $_POST['tipo_documento'] ) ) );
    }

    // Asociar fórmula médica a la orden
    if ( ! empty( $_POST['formula_medica_id'] ) ) {
        $archivo_id = intval( $_POST['formula_medica_id'] );
        update_post_meta( $order_id, '_formula_medica_id', $archivo_id );
        update_post_meta( $order_id, '_formula_medica_url', wp_get_attachment_url( $archivo_id ) );
        
        // Limpiar datos temporales de la sesión
        if ( ! session_id() ) {
            session_start();
        }
        unset( $_SESSION['formula_medica_temp'] );
    }
}

// ========================================
// 7) MOSTRAR DATOS EN ADMIN Y EMAILS
// ========================================
add_action( 'woocommerce_admin_order_data_after_billing_address', 'gf_mostrar_campos_admin' );
function gf_mostrar_campos_admin( $order ) {
    $id = $order->get_id();
    $med = get_post_meta( $id, '_medico_tratante', true );
    $dir = get_post_meta( $id, '_confirmar_direccion', true );
    $loc = get_post_meta( $id, '_billing_localidad', true );
    $formula_url = get_post_meta( $id, '_formula_medica_url', true );
    
    echo '<h3>Información adicional del pedido</h3>';
    if ( $med ) {
        echo '<p><strong>Médico tratante:</strong> ' . esc_html( $med ) . '</p>';
    }
    if ( $dir ) {
        echo '<p><strong>Dirección confirmada:</strong> ' . esc_html( $dir ) . '</p>';
    }
    if ( $loc ) {
        echo '<p><strong>Localidad:</strong> ' . esc_html( $loc ) . '</p>';
    }
    if ( $formula_url ) {
        echo '<p><strong>Fórmula médica:</strong> <a href="' . esc_url( $formula_url ) . '" target="_blank">Ver archivo</a></p>';
    }
}

add_action( 'woocommerce_email_after_order_table', 'gf_incluir_formula_email', 20, 4 );
function gf_incluir_formula_email( $order, $sent_to_admin, $plain_text, $email ) {
    $id = $order->get_id();
    $formula_url = get_post_meta( $id, '_formula_medica_url', true );
    
    if ( $formula_url ) {
        if ( $plain_text ) {
            echo "\nFórmula médica: " . $formula_url . "\n";
        } else {
            echo '<div style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #009880;">';
            echo '<p style="margin: 0; font-weight: 600; color: #333;">Fórmula médica:</p>';
            echo '<p style="margin: 5px 0 0 0;"><a href="' . esc_url( $formula_url ) . '" target="_blank" style="color: #009880; text-decoration: none; font-weight: 500;">Ver archivo adjunto →</a></p>';
            echo '</div>';
        }
    }
}

// ========================================
// 8) CÁLCULO DE TARIFAS POR LOCALIDAD
// ========================================
add_action( 'woocommerce_cart_calculate_fees', 'gf_tarifa_por_localidad_consolidada' );
function gf_tarifa_por_localidad_consolidada( $cart ) {
    // Evitar ejecución en admin (excepto AJAX)
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;

    // Obtener localidad desde diferentes fuentes
    $localidad = '';
    if ( ! empty( $_POST['billing_localidad'] ) ) {
        $localidad = sanitize_text_field( wp_unslash( $_POST['billing_localidad'] ) );
    } elseif ( ! empty( $_POST['post_data'] ) ) {
        parse_str( wp_unslash( $_POST['post_data'] ), $pd );
        if ( ! empty( $pd['billing_localidad'] ) ) $localidad = sanitize_text_field( $pd['billing_localidad'] );
    } else {
        $localidad = WC()->customer->get_meta( 'billing_localidad' );
        if ( empty( $localidad ) ) $localidad = WC()->customer->get_billing_city();
    }

    if ( empty( $localidad ) ) return;

    // Definir zonas y tarifas de Bogotá
    $localidad = trim( $localidad );
    $zona1 = array( 'Usaquén', 'Chapinero', 'Suba' );
    $zona2 = array( 'Barrios Unidos', 'Engativá' );
    $zona3 = array( 'Teusaquillo', 'Santa Fe', 'La Candelaria', 'Los Mártires',
                    'Antonio Nariño', 'Puente Aranda', 'Fontibón', 'Kennedy',
                    'Bosa', 'Rafael Uribe Uribe', 'San Cristóbal', 'Tunjuelito',
                    'Ciudad Bolívar', 'Usme' );

    // Aplicar tarifa según zona
    $costo = 0;
    if ( in_array( $localidad, $zona1, true ) ) {
        $costo = 6900;  // Zona 1: $6,900
    } elseif ( in_array( $localidad, $zona2, true ) ) {
        $costo = 10500; // Zona 2: $10,500
    } elseif ( in_array( $localidad, $zona3, true ) ) {
        $costo = 15000; // Zona 3: $15,000
    }

    if ( $costo > 0 ) {
        $cart->add_fee( 'Envío a ' . $localidad, floatval( $costo ), true );
    }
}
    