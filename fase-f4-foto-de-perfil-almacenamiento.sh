#!/usr/bin/env bash
# ============================================================================
# HEALTHWARE · FASE F4 — FOTO DE PERFIL EN EL ALMACENAMIENTO DEL SISTEMA
# (fase-f4-foto-de-perfil-almacenamiento.sh)
#
# Va DESPUÉS de fase-f3-correos-verificacion-medicamentos-en-ordenes.sh. Aplica parches verificados e
# idempotentes (si una línea esperada no existe, se detiene sin tocar nada); respalda cada archivo
# parchado en .backup-fase-f4/<fecha-hora>/. No ejecuta php, composer ni artisan.
#
# PROBLEMA: la foto de perfil se guardaba en el disco «public» y se mostraba con la dirección
# /storage/..., que solo existe si se creó el enlace simbólico (php artisan storage:link). Sin ese
# enlace la imagen se subía bien pero no cargaba al recargar la página.
#
# SOLUCIÓN: la foto usa AlmacenArchivos, igual que los adjuntos de anuncios y tickets:
#   - Disco privado (storage/app/private/perfiles/AAAA-MM/USR-000005-7F3A9C1B.jpg): sin enlaces
#     públicos y sin necesitar storage:link.
#   - Se entrega por una ruta del sistema (perfil.foto.ver) solo a usuarios con sesión activa; el
#     navegador la guarda 24 horas y la dirección cambia al subir una foto nueva.
#   - Aparece en la barra de navegación (en todas las pantallas), en Mi perfil y junto al nombre en
#     las listas de usuarios, doctores y horarios.
#   - Al cambiar o eliminar la foto se borra el archivo anterior.
#
# Uso:   bash fase-f4-foto-de-perfil-almacenamiento.sh [ruta-del-proyecto]
# ============================================================================
set -euo pipefail

PROYECTO="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)}"
PROYECTO="$(cd "$PROYECTO" && pwd)"
RESPALDO_DIR=".backup-fase-f4/$(date +%Y%m%d-%H%M%S)"

NUEVOS=0
ACTUALIZADOS=0
SIN_CAMBIOS=0

error() { echo "ERROR: $*" >&2; exit 1; }

# ------------------------------------------------------------------ utilidades
# Respalda un archivo una sola vez por ejecución (conserva siempre el original).
respaldar() {
    local relativa="$1"
    local copia="$PROYECTO/$RESPALDO_DIR/$relativa"
    [[ -f "$copia" ]] && return 0
    mkdir -p "$(dirname "$copia")"
    cp -p "$PROYECTO/$relativa" "$copia"
}

# escribir <ruta-relativa>   (el contenido llega por la entrada estándar)
escribir() {
    local relativa="$1"
    local destino="$PROYECTO/$relativa"
    local temporal
    temporal="$(mktemp)"
    cat > "$temporal"

    if [[ ! -f "$destino" ]]; then
        mkdir -p "$(dirname "$destino")"
        cat "$temporal" > "$destino"
        NUEVOS=$((NUEVOS + 1))
        echo "  + $relativa (nuevo)"
    elif cmp -s "$temporal" "$destino"; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (sin cambios)"
    else
        respaldar "$relativa"
        cat "$temporal" > "$destino"
        ACTUALIZADOS=$((ACTUALIZADOS + 1))
        echo "  ~ $relativa (actualizado, respaldo en $RESPALDO_DIR)"
    fi
    rm -f "$temporal"
}

# Cantidad de líneas que contienen el texto literal $2 en el archivo $1.
contar_lineas() { grep -cF -- "$2" "$1" || true; }

# reemplazar_en_linea <ruta> <texto-viejo> <texto-nuevo> <marca-de-ya-aplicado>
reemplazar_en_linea() {
    local relativa="$1" viejo="$2" nuevo="$3" marca="$4"
    local archivo="$PROYECTO/$relativa" temporal coincidencias

    if grep -qF -- "$marca" "$archivo"; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (ya incluye: $marca)"
        return 0
    fi

    coincidencias="$(contar_lineas "$archivo" "$viejo")"
    [[ "$coincidencias" == "1" ]] \
        || error "En $relativa esperaba 1 línea con «$viejo» y hay $coincidencias. No se modificó; avise para ajustarlo."

    respaldar "$relativa"
    temporal="$(mktemp)"
    OLD="$viejo" NEW="$nuevo" awk '
        {
            if (!hecho) {
                i = index($0, ENVIRON["OLD"])
                if (i > 0) {
                    $0 = substr($0, 1, i - 1) ENVIRON["NEW"] substr($0, i + length(ENVIRON["OLD"]))
                    hecho = 1
                }
            }
            print
        }
    ' "$archivo" > "$temporal"
    cat "$temporal" > "$archivo"
    rm -f "$temporal"
    ACTUALIZADOS=$((ACTUALIZADOS + 1))
    echo "  ~ $relativa (ajustado: $marca)"
}

# insertar_junto_a_linea <antes|despues> <ruta> <ancla> <bloque> <marca-de-ya-aplicado>
insertar_junto_a_linea() {
    local lado="$1" relativa="$2" ancla="$3" bloque="$4" marca="$5"
    local archivo="$PROYECTO/$relativa" temporal coincidencias

    if grep -qF -- "$marca" "$archivo"; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (ya incluye: $marca)"
        return 0
    fi

    coincidencias="$(contar_lineas "$archivo" "$ancla")"
    [[ "$coincidencias" == "1" ]] \
        || error "En $relativa esperaba 1 línea con «$ancla» y hay $coincidencias. No se modificó; avise para ajustarlo."

    respaldar "$relativa"
    temporal="$(mktemp)"
    LADO="$lado" ANCLA="$ancla" BLOQUE="$bloque" awk '
        {
            if (!hecho && index($0, ENVIRON["ANCLA"]) > 0) {
                hecho = 1
                if (ENVIRON["LADO"] == "antes") { print ENVIRON["BLOQUE"]; print; next }
                print; print ENVIRON["BLOQUE"]; next
            }
            print
        }
    ' "$archivo" > "$temporal"
    cat "$temporal" > "$archivo"
    rm -f "$temporal"
    ACTUALIZADOS=$((ACTUALIZADOS + 1))
    echo "  ~ $relativa (agregado: $marca)"
}

# quitar_lineas <ruta> <texto-literal>...   (quita toda línea que contenga alguno)
quitar_lineas() {
    local relativa="$1"; shift
    local archivo="$PROYECTO/$relativa" patron hay=0 temporal quitadas
    local patrones=""

    for patron in "$@"; do
        patrones+="$patron"$'\n'
        [[ "$(contar_lineas "$archivo" "$patron")" != "0" ]] && hay=1
    done

    if [[ "$hay" == "0" ]]; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (nada que quitar)"
        return 0
    fi

    respaldar "$relativa"
    temporal="$(mktemp)"
    PATRONES="$patrones" awk '
        BEGIN { n = split(ENVIRON["PATRONES"], lista, "\n") }
        {
            quitar = 0
            for (k = 1; k <= n; k++) {
                if (lista[k] != "" && index($0, lista[k]) > 0) { quitar = 1; break }
            }
            if (!quitar) print
        }
    ' "$archivo" > "$temporal"
    cat "$temporal" > "$archivo"
    rm -f "$temporal"
    ACTUALIZADOS=$((ACTUALIZADOS + 1))
    echo "  ~ $relativa (líneas retiradas)"
}

# insertar_tras_linea_desplazada <ruta> <ancla> <desplazamiento> <linea-esperada> <bloque> <marca>
# Busca la única línea con el ancla, avanza <desplazamiento> líneas y, SOLO si esa
# línea (sin sangría) es exactamente <linea-esperada>, agrega el bloque debajo.
insertar_tras_linea_desplazada() {
    local relativa="$1" ancla="$2" desplazamiento="$3" esperada="$4" bloque="$5" marca="$6"
    local archivo="$PROYECTO/$relativa" temporal coincidencias

    if grep -qF -- "$marca" "$archivo"; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (ya incluye: $marca)"
        return 0
    fi

    coincidencias="$(contar_lineas "$archivo" "$ancla")"
    [[ "$coincidencias" == "1" ]] \
        || error "En $relativa esperaba 1 línea con «$ancla» y hay $coincidencias. No se modificó; avise para ajustarlo."

    temporal="$(mktemp)"
    if ! ANCLA="$ancla" DESP="$desplazamiento" ESPERADA="$esperada" BLOQUE="$bloque" awk '
        { lineas[NR] = $0 }
        END {
            for (i = 1; i <= NR; i++) if (index(lineas[i], ENVIRON["ANCLA"]) > 0) { pos = i; break }
            destino = pos + ENVIRON["DESP"]
            linea = lineas[destino]
            gsub(/^[ \t]+|[ \t]+$/, "", linea)
            if (destino > NR || linea != ENVIRON["ESPERADA"]) exit 3
            for (i = 1; i <= NR; i++) {
                print lineas[i]
                if (i == destino) print ENVIRON["BLOQUE"]
            }
        }
    ' "$archivo" > "$temporal"; then
        rm -f "$temporal"
        error "En $relativa la línea esperada («$esperada») no está a $desplazamiento líneas de «$ancla». No se modificó; avise para ajustarlo."
    fi

    respaldar "$relativa"
    cat "$temporal" > "$archivo"
    rm -f "$temporal"
    ACTUALIZADOS=$((ACTUALIZADOS + 1))
    echo "  ~ $relativa (agregado: $marca)"
}

# eliminar_archivo <ruta>   (con respaldo; si ya no existe, no hace nada)
ELIMINADOS=0
eliminar_archivo() {
    local relativa="$1"
    if [[ ! -f "$PROYECTO/$relativa" ]]; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (ya no existe)"
        return 0
    fi
    respaldar "$relativa"
    rm -f "$PROYECTO/$relativa"
    ELIMINADOS=$((ELIMINADOS + 1))
    echo "  - $relativa (eliminado, respaldo en $RESPALDO_DIR)"
}

# reemplazar_bloque <ruta> <inicio> <fin> <bloque-nuevo> <marca-de-ya-aplicado>
# Reemplaza, de la ÚNICA línea que contiene <inicio> hasta la primera línea posterior cuyo texto
# (sin sangría) es exactamente <fin>, todo ese tramo (ambas líneas incluidas) por <bloque-nuevo>.
reemplazar_bloque() {
    local relativa="$1" inicio="$2" fin="$3" nuevo="$4" marca="$5"
    local archivo="$PROYECTO/$relativa" temporal coincidencias

    if grep -qF -- "$marca" "$archivo"; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (ya incluye: $marca)"
        return 0
    fi

    coincidencias="$(contar_lineas "$archivo" "$inicio")"
    [[ "$coincidencias" == "1" ]] \
        || error "En $relativa esperaba 1 línea con «$inicio» y hay $coincidencias. No se modificó; avise para ajustarlo."

    temporal="$(mktemp)"
    if ! INICIO="$inicio" FIN="$fin" NUEVO="$nuevo" awk '
        { lineas[NR] = $0 }
        END {
            for (i = 1; i <= NR; i++) if (index(lineas[i], ENVIRON["INICIO"]) > 0) { ini = i; break }
            fin = 0
            for (i = ini; i <= NR; i++) {
                texto = lineas[i]; gsub(/^[ \t]+|[ \t]+$/, "", texto)
                if (texto == ENVIRON["FIN"]) { fin = i; break }
            }
            if (!fin) exit 3
            for (i = 1; i < ini; i++) print lineas[i]
            print ENVIRON["NUEVO"]
            for (i = fin + 1; i <= NR; i++) print lineas[i]
        }
    ' "$archivo" > "$temporal"; then
        rm -f "$temporal"
        error "En $relativa no encontré el final («$fin») del bloque que empieza en «$inicio». No se modificó; avise para ajustarlo."
    fi

    respaldar "$relativa"
    cat "$temporal" > "$archivo"
    rm -f "$temporal"
    ACTUALIZADOS=$((ACTUALIZADOS + 1))
    echo "  ~ $relativa (bloque reemplazado: $marca)"
}

# anexar_al_final <ruta> <bloque> <marca-de-ya-aplicado>
anexar_al_final() {
    local relativa="$1" bloque="$2" marca="$3"
    local archivo="$PROYECTO/$relativa"

    if grep -qF -- "$marca" "$archivo"; then
        SIN_CAMBIOS=$((SIN_CAMBIOS + 1))
        echo "  = $relativa (ya incluye: $marca)"
        return 0
    fi

    respaldar "$relativa"
    [[ -n "$(tail -c1 "$archivo")" ]] && printf '\n' >> "$archivo"
    printf '\n%s\n' "$bloque" >> "$archivo"
    ACTUALIZADOS=$((ACTUALIZADOS + 1))
    echo "  ~ $relativa (agregado al final: $marca)"
}

error() { echo "ERROR: $*" >&2; exit 1; }
_P="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)}"
[[ -f "$_P/artisan" ]] || error "No parece un proyecto Laravel (falta artisan) en: $_P"
for _f in routes/web.php app/Services/AlmacenArchivos.php app/Http/Controllers/PerfilController.php \
          app/Models/Usuario.php public/css/hw-components.css \
          resources/views/usuarios/index.blade.php resources/views/doctores/index.blade.php \
          resources/views/horarios/index.blade.php; do
    [[ -f "$_P/$_f" ]] || error "Falta $_f. Este script va después de fase-f3-correos-verificacion-medicamentos-en-ordenes.sh."
done
unset _f _P

echo "Proyecto: $PROYECTO"
echo
echo "Escribiendo archivos..."

echo
echo "1) Almacén de archivos: categoría «perfiles» y entrega en el navegador..."

insertar_junto_a_linea despues "app/Services/AlmacenArchivos.php" \
    $'        \'tickets\' => \'TCK\',' \
    $'        \'perfiles\' => \'USR\',' \
    $'\'perfiles\' => \'USR\','

insertar_junto_a_linea antes "app/Services/AlmacenArchivos.php" \
    $'/** Borra el archivo; si ya no estaba, no pasa nada. */' \
    $'    /**\n     * Respuesta que muestra un archivo dentro del navegador (la foto de perfil, por\n     * ejemplo), o null si no está disponible. El navegador puede guardarlo 24 horas.\n     */\n    public static function mostrar(?string $ruta): ?StreamedResponse\n    {\n        if (!self::existe($ruta)) {\n            return null;\n        }\n\n        try {\n            return Storage::disk(self::DISCO)->response($ruta, null, [\n                \'Cache-Control\' => \'private, max-age=86400\',\n                \'X-Content-Type-Options\' => \'nosniff\',\n            ]);\n        } catch (\\Throwable $error) {\n            report($error);\n\n            return null;\n        }\n    }\n' \
    $'function mostrar(?string $ruta)'

echo
echo "2) Perfil: guardar, mostrar y eliminar la foto con el almacén..."

insertar_junto_a_linea despues "app/Http/Controllers/PerfilController.php" \
    $'use App\\Models\\Bitacora;' \
    $'use App\\Models\\Usuario;\nuse App\\Services\\AlmacenArchivos;' \
    $'use App\\Services\\AlmacenArchivos;'

insertar_junto_a_linea despues "app/Http/Controllers/PerfilController.php" \
    $'use Illuminate\\Http\\RedirectResponse;' \
    $'use Symfony\\Component\\HttpFoundation\\StreamedResponse;\nuse Throwable;' \
    $'use Throwable;'

reemplazar_en_linea "app/Http/Controllers/PerfilController.php" \
    $'en storage/app/public/media/usuarios. El' \
    $'en el almacenamiento privado del sistema (carpeta perfiles). El' \
    $'almacenamiento privado del sistema (carpeta perfiles)'

reemplazar_bloque "app/Http/Controllers/PerfilController.php" \
    $'$ruta = $request->file(\'foto\')->store(\'media/usuarios\', \'public\');' \
    $'}' \
    $'        // Mismo almacenamiento que el resto del sistema: disco privado, código propio y carpeta por mes.\n        try {\n            $ruta = AlmacenArchivos::guardar(\'perfiles\', (int) $usuario->getKey(), $request->file(\'foto\'))[\'ruta\'];\n        } catch (Throwable $error) {\n            report($error);\n\n            return redirect()\n                ->route(\'perfil\')\n                ->with(\'error\', \'No fue posible guardar la foto.\');\n        }' \
    $'AlmacenArchivos::guardar(\'perfiles\''

reemplazar_en_linea "app/Http/Controllers/PerfilController.php" \
    $'Storage::disk(\'public\')->delete($anterior);' \
    $'AlmacenArchivos::eliminar($anterior);' \
    $'AlmacenArchivos::eliminar($anterior);'

reemplazar_en_linea "app/Http/Controllers/PerfilController.php" \
    $'Storage::disk(\'public\')->delete($usuario->foto_perfil);' \
    $'AlmacenArchivos::eliminar($usuario->foto_perfil);' \
    $'AlmacenArchivos::eliminar($usuario->foto_perfil);'

quitar_lineas "app/Http/Controllers/PerfilController.php" $'use Illuminate\\Support\\Facades\\Storage;'

insertar_tras_linea_desplazada "app/Http/Controllers/PerfilController.php" \
    $'->with(\'success\', \'Contraseña actualizada correctamente.\');' 1 $'}' \
    $'\n    /**\n     * Entrega la foto de perfil de un usuario. La imagen está en almacenamiento privado (no hay\n     * enlace público) y la ve cualquier usuario con sesión activa: es la que acompaña su nombre.\n     */\n    public function foto(Usuario $usuario): StreamedResponse\n    {\n        $respuesta = AlmacenArchivos::mostrar($usuario->foto_perfil);\n\n        abort_if($respuesta === null, 404);\n\n        return $respuesta;\n    }' \
    $'public function foto(Usuario $usuario)'

echo
echo "3) Dirección de la foto y ruta..."

reemplazar_en_linea "app/Models/Usuario.php" \
    $'URL pública de la foto de perfil, o null si no tiene.' \
    $'Dirección de la foto de perfil (la entrega el sistema, no hay enlace público), o null si no tiene.' \
    $'la entrega el sistema, no hay enlace público'

reemplazar_bloque "app/Models/Usuario.php" \
    $'public function fotoUrl(): ?string' \
    $'}' \
    $'    public function fotoUrl(): ?string\n    {\n        // El parámetro v cambia al subir otra foto, así el navegador no muestra la anterior guardada.\n        return $this->foto_perfil\n            ? route(\'perfil.foto.ver\', [\'usuario\' => $this->getKey(), \'v\' => substr(md5($this->foto_perfil), 0, 8)], false)\n            : null;\n    }' \
    $'route(\'perfil.foto.ver\''

insertar_junto_a_linea antes "routes/web.php" \
    $'// RUTAS PROTEGIDAS' \
    $'// FOTO DE PERFIL: imagen privada que entrega el sistema a usuarios con sesión activa.\n// Va fuera del grupo «no-cache» para que el navegador pueda guardarla y no la pida en cada pantalla.\nRoute::get(\'perfil/foto/{usuario}\', [PerfilController::class, \'foto\'])->whereNumber(\'usuario\')->middleware([\'auth\', \'rol\'])->name(\'perfil.foto.ver\');\n' \
    $'->name(\'perfil.foto.ver\')'

echo
echo "4) Listas con la foto del usuario..."

reemplazar_bloque "resources/views/usuarios/index.blade.php" \
    $'<div class="hw-avatar">' \
    $'</div>' \
    $'                                    <div class="hw-avatar">\n                                        @if($usuario->fotoUrl())\n                                            <img src="{{ $usuario->fotoUrl() }}" alt="">\n                                        @else\n                                            <span class="material-symbols-outlined">\n                                                person\n                                            </span>\n                                        @endif\n                                    </div>' \
    $'@if($usuario->fotoUrl())'

reemplazar_en_linea "resources/views/doctores/index.blade.php" \
    $'<div class="hw-avatar"><span class="material-symbols-outlined">person</span></div>' \
    $'<div class="hw-avatar">@if($item->usuario?->fotoUrl())<img src="{{ $item->usuario->fotoUrl() }}" alt="">@else<span class="material-symbols-outlined">person</span>@endif</div>' \
    $'@if($item->usuario?->fotoUrl())'

reemplazar_en_linea "resources/views/horarios/index.blade.php" \
    $'<div class="hw-avatar"><span class="material-symbols-outlined">person</span></div>' \
    $'<div class="hw-avatar">@if($item->doctor?->usuario?->fotoUrl())<img src="{{ $item->doctor->usuario->fotoUrl() }}" alt="">@else<span class="material-symbols-outlined">person</span>@endif</div>' \
    $'@if($item->doctor?->usuario?->fotoUrl())'

anexar_al_final "public/css/hw-components.css" \
    $'\n/* Foto de perfil dentro del avatar de las listas */\n.hw-avatar { overflow: hidden; }\n.hw-avatar img { width: 100%; height: 100%; object-fit: cover; }' \
    $'Foto de perfil dentro del avatar de las listas'


if [[ -f "$PROYECTO/.gitignore" ]] && ! grep -qxF ".backup-fase-f4/" "$PROYECTO/.gitignore"; then
    printf '\n.backup-fase-f4/\n' >> "$PROYECTO/.gitignore"
fi

echo
echo "============================================================"
echo " Listo: $NUEVOS nuevos · $ACTUALIZADOS actualizados · $SIN_CAMBIOS sin cambios"
echo "============================================================"
echo
echo "Desde la carpeta del proyecto, donde tiene PHP (Windows):"
echo
echo "   php artisan optimize:clear"
echo
echo "No hace falta storage:link ni recrear la base: no hay migraciones en esta fase."
echo
echo "Qué probar:"
echo "  - Mi perfil: elija una foto y pulse «Guardar foto». Al recargar sigue ahí, y también en la barra de"
echo "    navegación (arriba a la derecha y en el menú de usuario) en cualquier pantalla."
echo "  - Cambie la foto por otra: se muestra la nueva y el archivo anterior se borra."
echo "  - «Eliminar foto»: vuelve a mostrar las iniciales."
echo "  - Las listas de usuarios, doctores y horarios muestran la foto junto al nombre."
echo "  - Los archivos quedan en storage/app/private/perfiles/AAAA-MM/ (nombre USR-000005-XXXXXXXX)."
echo
echo "Nota: las fotos que se hayan subido antes de esta fase estaban en storage/app/public/media/usuarios y"
echo "dejan de mostrarse; como va a purgar la base de datos, basta con volver a subirlas. Si quiere limpiar,"
echo "esa carpeta ya no se usa y puede borrarse."
echo
echo "Para volver atrás: restaure los archivos desde $RESPALDO_DIR."
