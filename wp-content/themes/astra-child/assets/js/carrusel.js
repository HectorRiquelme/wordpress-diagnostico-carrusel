/*!
 * Carrusel del hero - Astra Child Demo
 * Autor: Hector Riquelme
 *
 * Simula la estructura de Smart Slider 3:
 *  - Auto-play cada 4s
 *  - Navegacion con bullets
 *  - Transicion por opacidad
 *
 * Nota: Este script depende de jQuery. Si hay doble carga
 * de jQuery (BUG #1), la ultima version sobreescribe la
 * referencia y $(document).ready puede no dispararse
 * correctamente, lo que deja el carrusel estatico en el
 * primer slide.
 */
(function ($) {
    "use strict";

    $(function () {
        var $carrusel = $("#hero-carrusel");
        if (!$carrusel.length) {
            return;
        }

        var $slides = $carrusel.find(".slide");
        var $bullets = $carrusel.find(".nav button");
        var total = $slides.length;
        var current = 0;
        var timer = null;
        var INTERVAL = 4000;

        function go(index) {
            current = (index + total) % total;
            $slides.removeClass("is-active");
            $bullets.removeClass("is-active");
            $slides.eq(current).addClass("is-active");
            $bullets.eq(current).addClass("is-active");
        }

        function next() {
            go(current + 1);
        }

        function start() {
            stop();
            timer = setInterval(next, INTERVAL);
        }

        function stop() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        $bullets.on("click", function () {
            var idx = parseInt($(this).attr("data-goto"), 10) || 0;
            go(idx);
            start();
        });

        $carrusel.on("mouseenter", stop).on("mouseleave", start);

        console.log("[carrusel] inicializado con", total, "slides");
        start();
    });
})(jQuery);
