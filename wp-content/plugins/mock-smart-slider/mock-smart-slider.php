<?php
/**
 * Plugin Name: Mock Smart Slider 3
 * Plugin URI:  https://github.com/HectorRiquelme/
 * Description: Plugin de simulacion que imita la estructura y los hooks de Smart Slider 3 (producto de pago) para un caso de estudio de diagnostico de carrusel. NO es Smart Slider 3 real.
 * Version:     1.0.0
 * Author:      Hector Riquelme
 * Author URI:  https://github.com/HectorRiquelme
 * License:     GPL-2.0+
 * Text Domain: mock-smart-slider
 *
 * Este plugin simula la API minima de Smart Slider 3:
 *  - shortcode [smartslider3 slider="1"]
 *  - encola sus propios assets (CSS + JS que depende de jQuery)
 *  - expone window.N2 como hace el plugin real
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MOCK_SS3_VERSION', '1.0.0' );
define( 'MOCK_SS3_URL', plugin_dir_url( __FILE__ ) );
define( 'MOCK_SS3_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Encola los assets del "plugin" cuando hace falta.
 */
function mock_ss3_enqueue_assets() {
    wp_enqueue_style(
        'mock-ss3',
        MOCK_SS3_URL . 'assets/mock-ss3.css',
        array(),
        MOCK_SS3_VERSION
    );

    wp_enqueue_script(
        'mock-ss3',
        MOCK_SS3_URL . 'assets/mock-ss3.js',
        array( 'jquery' ),
        MOCK_SS3_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'mock_ss3_enqueue_assets' );

/**
 * Shortcode [smartslider3 slider="1"]
 * Imita la firma del shortcode real.
 */
function mock_ss3_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'slider' => '1',
        ),
        $atts,
        'smartslider3'
    );

    ob_start();
    ?>
    <div class="n2-ss-slider" data-slider="<?php echo esc_attr( $atts['slider'] ); ?>">
        <div class="n2-ss-slider-wrapper-inside">
            <div class="n2-ss-slide n2-ss-slide-active">
                <h3>Mock Smart Slider #<?php echo esc_html( $atts['slider'] ); ?> - Slide 1</h3>
                <p>Este es un slider simulado con la misma estructura del plugin real.</p>
            </div>
            <div class="n2-ss-slide">
                <h3>Slide 2</h3>
                <p>Segundo slide de la simulacion.</p>
            </div>
            <div class="n2-ss-slide">
                <h3>Slide 3</h3>
                <p>Tercer slide de la simulacion.</p>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'smartslider3', 'mock_ss3_shortcode' );
