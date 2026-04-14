# Diagnostico del carrusel del hero

**Caso de estudio:** Carrusel de hero de Astra no funciona correctamente en la home de un cliente.
**Autor:** Hector Riquelme
**Fecha:** 2026

---

## Contexto

Un cliente reporta tres sintomas en su sitio WordPress (Astra + Smart Slider 3):

1. El carrusel del hero "a veces no avanza" y queda pegado en el primer slide.
2. En el celular aparece scroll horizontal en toda la pagina y el slider se desborda.
3. La pagina "tarda mucho en aparecer" aunque la conexion es buena.

Este documento describe, paso a paso, como identificar cada bug usando las **Chrome DevTools**
(Console, Network y Elements/Inspector). La intencion es dejar un procedimiento repetible
para auditorias futuras.

### Como levantar el entorno para reproducir

```bash
docker compose up -d
# Esperar ~30 segundos la primera vez
# Abrir http://localhost:8080
# Instalar WordPress (admin/admin123) y activar el tema "Astra Child - Carrusel Demo"
```

Una vez activado el tema, ir a la home y abrir DevTools (F12).

---

## Bug #1 - Conflicto de jQuery (doble carga)

### Sintoma observable

- El carrusel carga visualmente pero **no avanza automaticamente**.
- A veces los bullets no responden al click.
- Refrescar varias veces: a veces funciona, a veces no (sintoma clasico de race condition).

### Como diagnosticarlo

1. **Abrir DevTools -> pestana Console.**
   Buscar warnings tipo:
   ```
   Uncaught TypeError: $(...).slick is not a function
   jQuery.Deferred exception: ... is not a function
   ```
   o bien:
   ```
   [carrusel] inicializado con 3 slides     <- NO aparece
   ```
   Si el log `[carrusel] inicializado` **no sale**, el script nunca llego a ejecutarse.

2. **Pestana Network -> filtrar por `jquery`.**
   Se ven DOS requests distintos:
   - `https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js` (CDN)
   - `http://localhost:8080/wp-includes/js/jquery/jquery.min.js` (WP core)

   **Eso es la pista clave:** WordPress ya trae jQuery, cargarlo de nuevo machaca
   el objeto global y rompe plugins que capturaron la referencia previa.

3. **Verificar en Console:**
   ```js
   jQuery.fn.jquery    // version actualmente asignada
   $ === jQuery         // deberia ser true
   ```
   Si al refrescar la version cambia entre cargas, hay doble carga.

4. **Inspeccionar el `<head>`** (pestana Elements):
   se ven dos `<script src="...jquery...">`, uno del CDN y otro de `wp-includes`.

### Causa raiz

En `wp-content/themes/astra-child/functions.php` se hace:

```php
wp_enqueue_script(
    'jquery-cdn-duplicado',
    'https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js',
    array(),
    '3.6.0',
    false
);
```

Este handle se registra sin tener en cuenta que WordPress ya gestiona `jquery` con su propio
handle. El resultado es que se cargan dos instancias, y la segunda sobrescribe a la primera
justo despues de que el JS del carrusel haya capturado la referencia.

**Solucion:** ver `FIX.md` paso 1.

---

## Bug #2 - CSS que rompe el responsive del slider

### Sintoma observable

- En desktop todo se ve bien.
- En movil (o al achicar la ventana) aparece **scroll horizontal en toda la pagina**.
- El slider se desborda por la derecha.

### Como diagnosticarlo

1. **Abrir DevTools -> modo responsive** (`Ctrl+Shift+M`).
   Seleccionar "iPhone SE" (375px) o similar.
   Se ve claramente que la pagina tiene scroll horizontal y el hero es mas ancho que el viewport.

2. **Pestana Elements -> seleccionar `.hero-carrusel`.**
   En el panel **Computed** filtrar por `width`:
   ```
   width: 1920px
   min-width: 1920px
   ```
   Eso es rarisimo en un layout moderno. Debiera ser `100%` o `auto`.

3. **Panel Styles -> buscar el origen de esas reglas.**
   Aparece `style.css:81` con:
   ```css
   .hero-carrusel {
       width: 1920px !important;
       min-width: 1920px !important;
   }
   ```
   El `!important` impide que cualquier media query la sobrescriba. Mala practica clasica.

4. **Extra:** activar la opcion **"Show rulers"** en DevTools y comparar el ancho
   del viewport vs el ancho del `.hero-carrusel`. Queda en evidencia el desborde.

### Causa raiz

Durante una migracion alguien necesito "centrar" el hero en desktop y en vez de usar
`max-width` con `margin: auto`, fijo `width: 1920px !important`. Eso rompe el responsive
porque:

- No hay media query que lo reemplace.
- El `!important` gana contra las reglas del tema padre Astra.
- `min-width` fuerza el ancho incluso en viewports de 375px.

**Solucion:** ver `FIX.md` paso 2.

---

## Bug #3 - Script de terceros bloqueando la carga

### Sintoma observable

- La pagina aparece "en blanco" durante 1-2 segundos aunque la conexion sea rapida.
- El carrusel a veces aparece pero **no se inicializa** durante los primeros segundos.
- Lighthouse da un **Total Blocking Time (TBT)** muy alto.

### Como diagnosticarlo

1. **Pestana Network -> recargar con cache deshabilitada** (`Ctrl+Shift+R`).
   - Habilitar la opcion **Disable cache**.
   - Cambiar el throttling a "Fast 3G" para exagerar el efecto.
   - Observar la waterfall: ver que `tracker-bloqueante.js` esta en el `<head>`,
     **sin** `defer` ni `async`, y bloquea el parser.

2. **Pestana Performance -> record** (clickear el circulo rojo) y recargar.
   Detener la grabacion tras ~3 segundos. En el timeline buscar:
   - Una **barra roja larga** en "Main Thread" llamada `Evaluate Script`
     con el archivo `tracker-bloqueante.js`.
   - El evento `DOMContentLoaded` **se retrasa** hasta despues de esa barra roja.

3. **Console:**
   ```
   [tracker-externo] pageview: http://localhost:8080/
   [carrusel] inicializado con 3 slides
   ```
   Notar que el `[carrusel] inicializado` aparece **despues** del tracker,
   con ~1.5 a 2 segundos de retraso.

4. **Lighthouse** (pestana Lighthouse -> Generate report, mode: Navigation):
   - Ver el audit **"Eliminate render-blocking resources"**.
   - Aparece `tracker-bloqueante.js` como recurso bloqueante.
   - TBT y LCP degradados.

### Causa raiz

El archivo `wp-content/themes/astra-child/assets/js/tracker-bloqueante.js` tiene:

```js
var start = Date.now();
while (Date.now() - start < 1500) {
    Math.sqrt(Math.random() * 999999);
}
```

Ese bucle `while` sincronico bloquea el hilo principal durante 1.5s. Como ademas el
script esta encolado `in_footer = false` (o sea, en el `<head>`) y sin `defer`,
el parser HTML se detiene hasta que termina.

Ademas, al ser un "tag de terceros" tipico de analitica, nadie lo revisa nunca
y se asume que "es externo, no es mi problema".

**Solucion:** ver `FIX.md` paso 3.

---

## Resumen de herramientas DevTools usadas

| Bug | Pestana DevTools clave              | Que se observa                        |
| --- | ----------------------------------- | ------------------------------------- |
| #1  | **Network** + **Console**           | Doble request de jquery, errores JS   |
| #2  | **Elements** (Computed + Styles)    | `width: 1920px !important`            |
| #3  | **Performance** + **Lighthouse**    | Main thread bloqueado por script sync |

---

## Siguientes pasos

1. Leer `FIX.md` con la solucion paso a paso.
2. Ejecutar `./apply-fixes.sh` para aplicar todos los fixes automaticamente.
3. Volver a validar con DevTools que los 3 sintomas desaparecen.
