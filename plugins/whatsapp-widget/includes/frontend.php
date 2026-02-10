<?php
/**
 * Frontend del Widget WhatsApp
 * 
 * Renderiza el botón flotante en el frontend
 * 
 * @package WhatsApp_Widget
 * @subpackage Frontend
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Agregar el botón flotante al frontend
add_action('wp_footer', 'whatsapp_agregar_boton_flotante');

/**
 * Renderiza el botón flotante de WhatsApp
 */
function whatsapp_agregar_boton_flotante() {
    // Solo mostrar en el frontend (no en admin)
    if (is_admin()) {
        return;
    }
    
    $whatsapp_link = WHATSAPP_LINK;
    $tooltip_text = WHATSAPP_TOOLTIP;
    ?>
    <!-- Botón WhatsApp Flotante -->
    <div id="whatsapp-flotante">
        <a href="<?php echo esc_url($whatsapp_link); ?>" target="_blank" rel="noopener noreferrer" id="whatsapp-btn">
            <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M25.873 6.069c-2.619-2.623-6.103-4.067-9.814-4.067C8.411 2.002 2.186 8.227 2.186 15.875c0 2.4.624 4.746 1.814 6.844L2 30l7.381-1.937c2.023 1.105 4.317 1.691 6.678 1.691 7.647 0 13.873-6.225 13.873-13.873 0-3.708-1.444-7.195-4.067-9.812h.008zM16.059 26.609c-2.045 0-4.049-.55-5.794-1.597l-.416-.247-4.32 1.133 1.153-4.212-.27-.432c-1.148-1.826-1.753-3.931-1.753-6.109 0-6.305 5.13-11.435 11.443-11.435 3.056 0 5.928 1.191 8.090 3.357 2.162 2.162 3.349 5.038 3.349 8.090-.008 6.313-5.138 11.443-11.451 11.443l-.031.009z" fill="white"/>
                <path d="M23.394 19.002c-.347-.174-2.053-1.013-2.372-1.129-.319-.116-.551-.174-.783.174-.231.347-.899 1.129-1.102 1.360-.203.232-.406.261-.753.087-.347-.174-1.464-.54-2.788-1.721-1.031-.92-1.728-2.057-1.931-2.404-.203-.347-.022-.535.152-.708.156-.156.347-.406.521-.609.174-.203.231-.347.347-.578.116-.232.058-.435-.029-.609-.087-.174-.783-1.888-1.073-2.586-.283-.679-.572-.587-.783-.598-.203-.01-.435-.012-.667-.012s-.609.087-.928.435c-.319.347-1.218 1.191-1.218 2.904s1.247 3.371 1.421 3.603c.174.231 2.4 3.765 5.816 5.283.813.362 1.448.578 1.943.739.816.259 1.557.222 2.145.135.655-.098 2.053-.839 2.342-1.649.289-.81.289-1.504.203-1.649-.087-.146-.319-.232-.667-.406l.028.001z" fill="white"/>
            </svg>
            <span class="whatsapp-tooltip"><?php echo esc_html($tooltip_text); ?></span>
        </a>
    </div>

    <style>
        /* Estilos del botón WhatsApp flotante */
        #whatsapp-flotante {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            animation: whatsapp-pulse 2s infinite;
        }

        #whatsapp-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
            box-shadow: 0 4px 12px rgba(37, 211, 102, 0.4);
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            position: relative;
        }

        #whatsapp-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(37, 211, 102, 0.6);
        }

        .whatsapp-tooltip {
            position: absolute;
            right: 70px;
            background-color: #333;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        #whatsapp-btn:hover .whatsapp-tooltip {
            opacity: 1;
        }

        @keyframes whatsapp-pulse {
            0%, 100% {
                box-shadow: 0 4px 12px rgba(37, 211, 102, 0.4);
            }
            50% {
                box-shadow: 0 4px 20px rgba(37, 211, 102, 0.7);
            }
        }

        @media (max-width: 768px) {
            #whatsapp-flotante {
                bottom: 15px;
                right: 15px;
            }

            #whatsapp-btn {
                width: 50px;
                height: 50px;
            }

            #whatsapp-btn svg {
                width: 28px;
                height: 28px;
            }
        }
    </style>
    <?php
}
