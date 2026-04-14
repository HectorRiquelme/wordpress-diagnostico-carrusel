# Caso de estudio: Diagnostico de carrusel en hero de Astra

**Autor:** Hector Riquelme (GitHub: [HectorRiquelme](https://github.com/HectorRiquelme))
**Stack:** WordPress 6.4 + Astra (tema hijo) + Smart Slider 3 (simulado) + Docker
**Objetivo:** Reproducir 3 bugs comunes en un carrusel de WordPress, diagnosticarlos con
DevTools y aplicar los fixes correctos. Pieza de portafolio orientada a auditorias de
sitios WordPress en Chile.

---

## Que contiene este proyecto

- Un **entorno WordPress local** con Docker (WordPress + MySQL + phpMyAdmin).
- Un **tema hijo de Astra** (`wp-content/themes/astra-child`) con un carrusel
  en el hero que reproduce la estructura de Smart Slider 3.
- Un **plugin mock de Smart Slider 3** (`wp-content/plugins/mock-smart-slider`)
  ya que el plugin real es de pago.
- **3 bugs intencionales**:
  1. Conflicto de jQuery (doble carga).
  2. CSS que rompe el responsive del slider.
  3. Script de terceros bloqueando la carga.
- `DIAGNOSTICO.md` con el procedimiento paso a paso para identificar cada bug
  usando Chrome DevTools (Console, Network, Elements, Performance, Lighthouse).
- `FIX.md` con la solucion correcta de cada bug.
- `apply-fixes.sh`, script bash idempotente que aplica automaticamente los 3 fixes.

---

## Requisitos

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows, Mac o Linux)
- Docker Compose v2 (`docker compose`, no `docker-compose`)
- Puerto **8080** y **8081** libres
- Navegador Chromium (para usar DevTools)

---

## Como levantar el entorno

Desde la raiz de este caso de estudio:

```bash
docker compose up -d
```

Esperar ~30 segundos la primera vez mientras se descargan las imagenes e
inicializa MySQL. Luego:

1. Abrir [http://localhost:8080](http://localhost:8080).
2. Completar el instalador de WordPress (cualquier usuario/clave sirve, por
   ejemplo `admin` / `admin123` y tu correo).
3. Desde el panel: **Apariencia -> Temas -> Activar "Astra Child - Carrusel Demo"**.
4. Desde el panel: **Plugins -> Activar "Mock Smart Slider 3"**.
5. Volver a [http://localhost:8080](http://localhost:8080) y ver el hero con el carrusel.

**phpMyAdmin** disponible en [http://localhost:8081](http://localhost:8081)
(usuario `wpuser`, clave `wppass`).

> Nota sobre Astra: para simplificar, el carrusel tambien se inyecta en
> `wp_body_open`, por lo que funciona incluso si el tema padre Astra no esta
> instalado. Si quieres instalarlo, hazlo desde **Apariencia -> Temas -> Anadir nuevo**
> y busca "Astra".

---

## Como reproducir los bugs

Con el entorno corriendo y el tema hijo activo, abre DevTools (F12) en la home
y sigue `DIAGNOSTICO.md`:

1. **Bug #1** - Console + Network: doble carga de jQuery.
2. **Bug #2** - Elements + modo responsive: `width: 1920px !important`.
3. **Bug #3** - Performance + Lighthouse: main thread bloqueado 1.5s.

---

## Como aplicar los fixes

Opcion automatica (recomendado para demos):

```bash
chmod +x apply-fixes.sh
./apply-fixes.sh
```

El script:
- Crea backups `.bak_YYYYMMDD_HHMMSS` de `functions.php` y `style.css`.
- Aplica los 3 fixes descritos en `FIX.md`.
- Reinicia el contenedor `carrusel_wp` para forzar recarga de assets.
- Es idempotente: se puede ejecutar varias veces sin romper nada.

Opcion manual: seguir `FIX.md` paso a paso.

---

## Como apagar y limpiar

```bash
# Detener manteniendo datos
docker compose down

# Detener y borrar TODO (incluye base de datos)
docker compose down -v
```

---

## Estructura del proyecto

```
01_diagnostico_carrusel/
|-- docker-compose.yml
|-- README.md
|-- DIAGNOSTICO.md
|-- FIX.md
|-- apply-fixes.sh
`-- wp-content/
    |-- themes/
    |   `-- astra-child/
    |       |-- style.css
    |       |-- functions.php
    |       `-- assets/
    |           `-- js/
    |               |-- carrusel.js
    |               `-- tracker-bloqueante.js
    `-- plugins/
        `-- mock-smart-slider/
            |-- mock-smart-slider.php
            `-- assets/
                |-- mock-ss3.css
                `-- mock-ss3.js
```

---

## Licencia

MIT. Uso libre con fines educativos y de portafolio.
