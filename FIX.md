# Solucion de los 3 bugs del carrusel

**Caso de estudio:** Correcciones aplicadas al tema hijo de Astra para restaurar el carrusel del hero.
**Autor:** Hector Riquelme

Este documento describe, para cada bug identificado en `DIAGNOSTICO.md`, **cual es
el fix correcto**, por que funciona y que archivo se modifica.

Si prefieres aplicar todo de una, ejecuta:

```bash
./apply-fixes.sh
```

---

## Fix #1 - Eliminar la doble carga de jQuery (enqueue correcto)

### Archivo afectado

`wp-content/themes/astra-child/functions.php`

### Cambio

**Antes** (buggy):

```php
function astra_child_enqueue_scripts() {
    // BUG: cargamos jQuery duplicado desde CDN externo
    wp_enqueue_script(
        'jquery-cdn-duplicado',
        'https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js',
        array(),
        '3.6.0',
        false
    );

    wp_enqueue_script(
        'carrusel-hero',
        get_stylesheet_directory_uri() . '/assets/js/carrusel.js',
        array( 'jquery' ),
        '1.0.0',
        true
    );
    // ...
}
```

**Despues** (fix):

```php
function astra_child_enqueue_scripts() {
    // FIX #1: usamos el jquery que WP ya trae, sin duplicar.
    // Declaramos 'jquery' como dependencia y listo.
    wp_enqueue_script(
        'carrusel-hero',
        get_stylesheet_directory_uri() . '/assets/js/carrusel.js',
        array( 'jquery' ),
        '1.0.0',
        true
    );
    // ...
}
```

### Por que funciona

- WordPress ya registra `jquery` como dependencia interna. Declararla en el
  array de dependencias de `wp_enqueue_script` es suficiente.
- Al no cargar otra version desde CDN, el objeto global `window.jQuery` y `window.$`
  nunca son sobrescritos, por lo que los plugins (Smart Slider 3, Mock SS3,
  el propio `carrusel.js`) mantienen su referencia.
- Si alguna vez se necesita una version mas moderna de jQuery, hay que usar
  `wp_deregister_script('jquery')` + `wp_register_script('jquery', ...)`
  **una sola vez**, nunca encolar una segunda en paralelo.

---

## Fix #2 - CSS responsive correcto del slider

### Archivo afectado

`wp-content/themes/astra-child/style.css`

### Cambio

**Antes** (buggy):

```css
.hero-carrusel {
    width: 1920px !important;
    min-width: 1920px !important;
}

.hero-carrusel .slide h2 {
    font-size: 3rem !important;
    white-space: nowrap !important;
}
```

**Despues** (fix):

```css
.hero-carrusel {
    width: 100%;
    max-width: 1920px;
    margin: 0 auto;
}

.hero-carrusel .slide h2 {
    font-size: clamp(1.5rem, 4vw, 3rem);
    white-space: normal;
}

@media (max-width: 768px) {
    .hero-carrusel .slides {
        height: 360px;
    }
    .hero-carrusel .slide p {
        font-size: 1rem;
    }
}
```

### Por que funciona

- `width: 100%` + `max-width: 1920px` + `margin: 0 auto` es el patron clasico
  para centrar un contenedor sin romper el responsive: ocupa lo disponible
  hasta un tope.
- `clamp(1.5rem, 4vw, 3rem)` escala la tipografia del titulo segun el viewport,
  evitando titulos gigantes en mobile.
- `white-space: normal` permite que el titulo rompa linea en pantallas chicas
  (antes con `nowrap` desbordaba).
- Se elimina todo `!important`, que es una mala practica salvo casos muy
  puntuales.
- El media query agrega ajustes finos para < 768px.

---

## Fix #3 - Defer del script de terceros

### Archivo afectado

`wp-content/themes/astra-child/functions.php`

### Cambio

**Antes** (buggy):

```php
wp_enqueue_script(
    'tracker-externo',
    get_stylesheet_directory_uri() . '/assets/js/tracker-bloqueante.js',
    array(),
    '1.0.0',
    false // en el <head>, sin defer, bloqueante
);
```

**Despues** (fix):

```php
wp_enqueue_script(
    'tracker-externo',
    get_stylesheet_directory_uri() . '/assets/js/tracker-bloqueante.js',
    array(),
    '1.0.0',
    true // en el footer
);

// FIX #3: agregamos defer al tag <script> de este handle.
add_filter( 'script_loader_tag', 'astra_child_defer_tracker', 10, 3 );
function astra_child_defer_tracker( $tag, $handle, $src ) {
    if ( 'tracker-externo' === $handle ) {
        return str_replace( ' src', ' defer src', $tag );
    }
    return $tag;
}
```

### Por que funciona

- Mover el script al footer (`$in_footer = true`) ya evita el bloqueo del parser
  del `<head>`.
- Agregar `defer` garantiza que el navegador:
  1. Descargue el script en paralelo con el HTML, sin bloquearlo.
  2. Lo ejecute **despues** de parsear el DOM, justo antes del `DOMContentLoaded`.
- Asi el carrusel se inicializa normalmente y el tracker corre en segundo plano
  sin afectar LCP ni TBT.
- **Nota:** lo ideal seria refactorizar el propio `tracker-bloqueante.js` para
  eliminar el `while` sincronico, pero en el mundo real el script suele ser
  de un proveedor externo que no podemos modificar. Por eso el fix minimo
  viable es `defer`.

---

## Validacion post-fix

Despues de aplicar los 3 fixes, repetir los pasos de `DIAGNOSTICO.md`:

- Network: solo **un** `jquery.min.js`, el de `/wp-includes/`.
- Console: `[carrusel] inicializado con 3 slides` sale inmediatamente.
- Modo responsive (375px): el hero se ve al ancho del viewport, sin scroll horizontal.
- Performance tab: ya no hay barra roja larga bloqueando el main thread.
- Lighthouse: LCP y TBT mejoran notablemente.

---

## Lecciones aprendidas

1. **Nunca cargar jQuery por tu cuenta en WP.** Usar siempre el handle `jquery`
   y declararlo como dependencia.
2. **No usar `!important` para resolver especificidad.** Lo correcto es subir la
   especificidad del selector o ordenar mejor el CSS.
3. **Los tags de terceros merecen la misma auditoria que el codigo propio.**
   Si bloquean el main thread, `defer`/`async` son tu primer recurso.
