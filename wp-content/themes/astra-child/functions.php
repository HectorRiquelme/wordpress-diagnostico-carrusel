<?php
/**
 * Astra Child - Carrusel Demo
 * Funciones del tema hijo.
 *
 * Autor: Hector Riquelme
 *
 * ATENCION: Este archivo contiene BUGS INTENCIONALES con fines
 * didacticos. Revisar DIAGNOSTICO.md y FIX.md.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Enqueue de estilos del padre y del hijo.
 */
function astra_child_enqueue_styles() {
    wp_enqueue_style(
        'astra-parent-style',
        get_template_directory_uri() . '/style.css',
        array(),
        wp_get_theme()->parent()->get( 'Version' )
    );

    wp_enqueue_style(
        'astra-child-style',
        get_stylesheet_directory_uri() . '/style.css',
        array( 'astra-parent-style' ),
        wp_get_theme()->get( 'Version' )
    );
}
add_action( 'wp_enqueue_scripts', 'astra_child_enqueue_styles' );

/**
 * Enqueue del JS del carrusel.
 *
 * ============================================================
 * BUG #1: Conflicto de jQuery (doble carga)
 * ------------------------------------------------------------
 * Aqui cargamos manualmente jQuery desde el CDN de Google,
 * ADEMAS del jQuery que WordPress ya carga por defecto.
 * Resultado: el evento $(document).ready se dispara en una
 * instancia distinta, hay "jQuery is not a function" de forma
 * intermitente y los plugins que dependen de jQuery (como
 * Smart Slider 3) fallan silenciosamente.
 * Ver DIAGNOSTICO.md paso 1.
 * ============================================================
 */
function astra_child_enqueue_scripts() {
    // BUG: cargamos jQuery duplicado desde CDN externo
    wp_enqueue_script(
        'jquery-cdn-duplicado',
        'https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js',
        array(),
        '3.6.0',
        false // en el <head>, antes del jQuery core de WP
    );

    // Script del carrusel (depende de jquery-core)
    wp_enqueue_script(
        'carrusel-hero',
        get_stylesheet_directory_uri() . '/assets/js/carrusel.js',
        array( 'jquery' ),
        '1.0.0',
        true
    );

    /*
     * ============================================================
     * BUG #3: Script de terceros que bloquea la carga
     * ------------------------------------------------------------
     * Cargamos un "tag de analitica simulado" de forma sincronica
     * en el <head>. El script tiene un bucle pesado y ademas se
     * carga SIN defer/async, por lo que bloquea el parser HTML y
     * retrasa la inicializacion del carrusel por ~2 segundos.
     * Ver DIAGNOSTICO.md paso 3.
     * ============================================================
     */
    wp_enqueue_script(
        'tracker-externo',
        get_stylesheet_directory_uri() . '/assets/js/tracker-bloqueante.js',
        array(),
        '1.0.0',
        false // en el <head>, sin defer, bloqueante
    );
}
add_action( 'wp_enqueue_scripts', 'astra_child_enqueue_scripts' );

/**
 * Shortcode [hero_carrusel] que imprime el markup del carrusel.
 * Se puede usar en paginas o en un template para el hero.
 */
function astra_child_hero_carrusel_shortcode() {
    ob_start();
    ?>
    <section class="hero-carrusel" id="hero-carrusel">
        <div class="slides">
            <div class="slide slide--1 is-active" data-slide="0">
                <div>
                    <h2>Bienvenidos a nuestro servicio</h2>
                    <p>Soluciones digitales hechas en Chile, pensadas para PyMEs.</p>
                </div>
            </div>
            <div class="slide slide--2" data-slide="1">
                <div>
                    <h2>Desarrollo web profesional</h2>
                    <p>WordPress, WooCommerce y sitios a medida con soporte local.</p>
                </div>
            </div>
            <div class="slide slide--3" data-slide="2">
                <div>
                    <h2>Optimizacion y mantencion</h2>
                    <p>Auditorias de rendimiento, seguridad y diagnostico de bugs.</p>
                </div>
            </div>
        </div>
        <div class="nav" role="tablist" aria-label="Navegacion del carrusel">
            <button type="button" class="is-active" data-goto="0" aria-label="Slide 1"></button>
            <button type="button" data-goto="1" aria-label="Slide 2"></button>
            <button type="button" data-goto="2" aria-label="Slide 3"></button>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
add_shortcode( 'hero_carrusel', 'astra_child_hero_carrusel_shortcode' );

/**
 * Inyecta automaticamente el carrusel en el hero de la home
 * cuando el tema padre Astra no esta disponible (para que el
 * caso de estudio funcione aunque no se instale Astra).
 */
function astra_child_auto_hero() {
    if ( is_front_page() || is_home() ) {
        echo do_shortcode( '[hero_carrusel]' );
    }
}
add_action( 'astra_header_after', 'astra_child_auto_hero' );
add_action( 'wp_body_open', 'astra_child_auto_hero' );
