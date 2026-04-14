#!/usr/bin/env bash
#
# apply-fixes.sh
# Aplica automaticamente los 3 fixes descritos en FIX.md sobre
# el tema hijo de Astra del caso de estudio.
#
# Autor: Hector Riquelme
#
# Uso:
#   chmod +x apply-fixes.sh
#   ./apply-fixes.sh
#
# El script es idempotente: si ya se aplicaron los fixes, no hace nada.
# Siempre genera un backup .bak antes de modificar.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
THEME_DIR="${ROOT_DIR}/wp-content/themes/astra-child"
FUNCTIONS_FILE="${THEME_DIR}/functions.php"
STYLE_FILE="${THEME_DIR}/style.css"

log()    { printf "\033[1;34m[apply-fixes]\033[0m %s\n" "$*"; }
ok()     { printf "\033[1;32m[ok]\033[0m %s\n" "$*"; }
warn()   { printf "\033[1;33m[warn]\033[0m %s\n" "$*"; }
fail()   { printf "\033[1;31m[error]\033[0m %s\n" "$*" >&2; exit 1; }

[[ -d "${THEME_DIR}" ]]       || fail "No existe el tema hijo en ${THEME_DIR}"
[[ -f "${FUNCTIONS_FILE}" ]]  || fail "No existe ${FUNCTIONS_FILE}"
[[ -f "${STYLE_FILE}" ]]      || fail "No existe ${STYLE_FILE}"

TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
log "Creando backups con sufijo .bak_${TIMESTAMP}"
cp "${FUNCTIONS_FILE}" "${FUNCTIONS_FILE}.bak_${TIMESTAMP}"
cp "${STYLE_FILE}"     "${STYLE_FILE}.bak_${TIMESTAMP}"

# ---------------------------------------------------------------
# FIX #1: eliminar la doble carga de jQuery
# ---------------------------------------------------------------
log "Fix #1: eliminando doble carga de jQuery en functions.php"

if grep -q "jquery-cdn-duplicado" "${FUNCTIONS_FILE}"; then
    python3 - "$FUNCTIONS_FILE" <<'PY'
import re, sys
p = sys.argv[1]
src = open(p, encoding="utf-8").read()

pattern = re.compile(
    r"[ \t]*//[^\n]*BUG:[^\n]*jQuery[^\n]*\n"
    r"[ \t]*wp_enqueue_script\(\s*\n"
    r"[ \t]*'jquery-cdn-duplicado',[\s\S]*?\);\s*\n",
    re.MULTILINE,
)
new = pattern.sub("", src, count=1)

if new == src:
    # fallback mas agresivo: borrar solo el wp_enqueue_script del handle
    pattern2 = re.compile(
        r"[ \t]*wp_enqueue_script\(\s*\n"
        r"[ \t]*'jquery-cdn-duplicado',[\s\S]*?\);\s*\n",
        re.MULTILINE,
    )
    new = pattern2.sub("", src, count=1)

open(p, "w", encoding="utf-8").write(new)
PY
    ok "Fix #1 aplicado"
else
    warn "Fix #1 ya estaba aplicado (no se encontro 'jquery-cdn-duplicado')"
fi

# ---------------------------------------------------------------
# FIX #3: defer del tracker + moverlo al footer
# ---------------------------------------------------------------
log "Fix #3: aplicando defer al tracker-externo y moviendolo al footer"

if ! grep -q "astra_child_defer_tracker" "${FUNCTIONS_FILE}"; then
    python3 - "$FUNCTIONS_FILE" <<'PY'
import re, sys
p = sys.argv[1]
src = open(p, encoding="utf-8").read()

# 1) Reemplazar el "false // en el <head>, sin defer, bloqueante" por "true"
src = re.sub(
    r"('tracker-externo',[\s\S]*?'1\.0\.0',\s*)false(\s*//[^\n]*\n)",
    r"\1true\2",
    src,
    count=1,
)

# 2) Agregar filtro script_loader_tag al final del archivo si no existe
addition = """

// FIX #3: defer del tracker de terceros para que no bloquee el parser.
add_filter( 'script_loader_tag', 'astra_child_defer_tracker', 10, 3 );
function astra_child_defer_tracker( $tag, $handle, $src ) {
    if ( 'tracker-externo' === $handle ) {
        return str_replace( ' src', ' defer src', $tag );
    }
    return $tag;
}
"""
if "astra_child_defer_tracker" not in src:
    src = src.rstrip() + "\n" + addition

open(p, "w", encoding="utf-8").write(src)
PY
    ok "Fix #3 aplicado"
else
    warn "Fix #3 ya estaba aplicado"
fi

# ---------------------------------------------------------------
# FIX #2: CSS responsive correcto
# ---------------------------------------------------------------
log "Fix #2: corrigiendo CSS responsive en style.css"

if grep -q "width: 1920px !important" "${STYLE_FILE}"; then
    python3 - "$STYLE_FILE" <<'PY'
import re, sys
p = sys.argv[1]
src = open(p, encoding="utf-8").read()

# Borrar el bloque BUG #2 completo
pattern = re.compile(
    r"/\* =+\s*\n[\s\S]*?BUG #2[\s\S]*?--- FIN BUG #2 ---\s*\*/\s*",
    re.MULTILINE,
)
src = pattern.sub("", src)

# Agregar CSS responsive correcto al final
fix_css = """
/* ============================================================
   FIX #2: Responsive correcto del hero carrusel
   ============================================================ */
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
"""
src = src.rstrip() + "\n" + fix_css

open(p, "w", encoding="utf-8").write(src)
PY
    ok "Fix #2 aplicado"
else
    warn "Fix #2 ya estaba aplicado"
fi

# ---------------------------------------------------------------
# Recarga del contenedor para aplicar cambios de PHP/CSS
# ---------------------------------------------------------------
if command -v docker >/dev/null 2>&1; then
    if docker ps --format '{{.Names}}' | grep -q '^carrusel_wp$'; then
        log "Reiniciando contenedor carrusel_wp para asegurar recarga de assets"
        docker restart carrusel_wp >/dev/null
        ok "Contenedor reiniciado"
    else
        warn "Contenedor carrusel_wp no esta corriendo; no se reinicia"
    fi
else
    warn "Docker no disponible en PATH; no se reinicia el contenedor"
fi

log "Listo. Revisa http://localhost:8080 con DevTools (F12) para validar."
log "Pasos de validacion en DIAGNOSTICO.md -> seccion 'Validacion post-fix' de FIX.md"
