/*!
 * Tracker externo simulado (bloqueante)
 * Autor: Hector Riquelme
 *
 * ATENCION: este script contiene un BUG INTENCIONAL.
 * Simula un tag de analitica de terceros que se carga de
 * forma SINCRONICA en el <head>, ejecutando un bucle pesado
 * antes de devolver el control al parser HTML.
 *
 * Efecto real: retrasa el TTI (Time To Interactive) y
 * el evento DOMContentLoaded por ~1.5 a 2 segundos, lo
 * que impide que el carrusel se inicialice a tiempo y
 * puede causar un "flash" donde el primer slide queda
 * visible pero sin autoplay durante varios segundos.
 *
 * Ver DIAGNOSTICO.md paso 3 y FIX.md paso 3.
 */
(function () {
    var start = Date.now();
    var budget = 1500; // 1.5 segundos bloqueando el hilo principal

    // Bucle sincronico que bloquea el parser
    while (Date.now() - start < budget) {
        // Calculos inutiles para quemar CPU
        Math.sqrt(Math.random() * 999999);
    }

    // "Envio" fake de datos de analitica
    window.__fakeTracker = {
        pageview: function (url) {
            console.log("[tracker-externo] pageview:", url || location.href);
        },
        event: function (name, data) {
            console.log("[tracker-externo] event:", name, data);
        }
    };

    window.__fakeTracker.pageview();
})();
