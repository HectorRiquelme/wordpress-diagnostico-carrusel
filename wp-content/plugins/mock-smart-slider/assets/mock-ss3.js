/*!
 * Mock Smart Slider 3 - JS
 * Autor: Hector Riquelme
 *
 * Simula la API window.N2 del plugin real.
 */
(function ($) {
    "use strict";

    window.N2 = window.N2 || {};
    window.N2.r = function (deps, cb) {
        // Mock del require interno de N2.
        if (typeof cb === "function") {
            cb($);
        }
    };

    $(function () {
        $(".n2-ss-slider").each(function () {
            var $slider = $(this);
            var $slides = $slider.find(".n2-ss-slide");
            var i = 0;

            setInterval(function () {
                $slides.removeClass("n2-ss-slide-active");
                i = (i + 1) % $slides.length;
                $slides.eq(i).addClass("n2-ss-slide-active");
            }, 5000);
        });

        console.log("[mock-ss3] inicializado");
    });
})(jQuery);
