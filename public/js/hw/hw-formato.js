/* ============================================================
   HEALTHWARE - FORMATO Y VALIDACIÓN DE CAMPOS (global)
   Archivo: public/js/hw/hw-formato.js
   Se carga una sola vez desde layouts/app_layout.blade.php.

   Reconoce cada campo por su atributo name (o por data-hw-formato) y,
   mientras la persona escribe:
     - da formato y no deja escribir de más (teléfono, DUI, licencia, tarjeta…);
     - descarta emojis, alfabetos distintos al latino y caracteres invisibles
       (el servidor aplica el mismo filtro: app/Http/Middleware/SanearEntrada.php);
     - impide números imposibles (0, negativos, valores fuera de rango).
   Al salir del campo (blur) marca en rojo lo que está mal con un mensaje claro
   y un ejemplo; el error desaparece en cuanto el valor queda bien. Al enviar el
   formulario no deja pasar campos inválidos y lleva el cursor al primero.

   Los errores usan el mismo marcado que los módulos:
   .is-invalid + <div class="invalid-feedback d-block" data-field-error>.

   Atributos opcionales:
     data-hw-formato="regla"          fuerza una regla (ver REGLAS)
     data-hw-unico="recurso"          verifica en vivo que el valor no exista
     data-hw-sin-formato (en el campo o un contenedor)   lo excluye
     data-documento-alterno           casilla «el paciente no tiene DUI»

   Reglas de servidor equivalentes: app/Models/Concerns/ValidaFormatos.php.
   ============================================================ */
(() => {
    'use strict';

    if (window.HWFormato) return;

    /* ------------------------------------------------------------------
       1. UTILIDADES
    ------------------------------------------------------------------ */

    // Mismo conjunto que SanearEntrada.php: ASCII, Latin-1 (sin guion blando),
    // Latin extendido A, guiones, comillas tipográficas, viñeta, … y €.
    const NO_PERMITIDOS = /[^\t\n\r -~¡-¬®-ÿĀ-ſ–—‘-”•…€]/g;

    const soloDigitos = (valor) => String(valor ?? '').replace(/\D/g, '');

    const limpiarTexto = (valor) => String(valor ?? '')
        .normalize('NFC')
        .replace(/ /g, ' ')
        .replace(NO_PERMITIDOS, '');

    const formatoNumero = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
    const numeroLegible = (n) => formatoNumero.format(n);

    const dosDigitos = (n) => String(n).padStart(2, '0');

    function aISO(fecha) {
        return `${fecha.getFullYear()}-${dosDigitos(fecha.getMonth() + 1)}-${dosDigitos(fecha.getDate())}`;
    }

    function hace(anios) {
        const hoy = new Date();
        return aISO(new Date(hoy.getFullYear() - anios, hoy.getMonth(), hoy.getDate()));
    }

    /* ------------------------------------------------------------------
       2. FORMATOS Y VALIDACIONES DE TEXTO
    ------------------------------------------------------------------ */

    /* Teléfono: +503 2222-2222 */
    function formatearTelefono(valor) {
        const crudo = String(valor ?? '');
        let digitos = soloDigitos(crudo);

        if (digitos === '') return '';

        // El prefijo del país se ignora cuando ya viene escrito (+503, 503…).
        if (digitos.startsWith('503') && (crudo.trim().startsWith('+') || digitos.length > 8)) {
            digitos = digitos.slice(3);
        }

        digitos = digitos.slice(0, 8);

        if (digitos === '') return '';

        return `+503 ${digitos.length > 4 ? `${digitos.slice(0, 4)}-${digitos.slice(4)}` : digitos}`;
    }

    function validarTelefono(valor) {
        if (!/^\+503 \d{4}-\d{4}$/.test(valor)) {
            return 'Escriba el teléfono completo (8 números), por ejemplo +503 2222-2222.';
        }

        if (!/^\+503 [267]/.test(valor)) {
            return 'El teléfono debe empezar con 2 (fijo) o con 6 o 7 (celular).';
        }

        return '';
    }

    /* DUI: 01234567-8 con dígito verificador */
    function formatearDui(valor) {
        const digitos = soloDigitos(valor).slice(0, 9);
        return digitos.length > 8 ? `${digitos.slice(0, 8)}-${digitos.slice(8)}` : digitos;
    }

    function duiValido(dui) {
        const partes = /^(\d{8})-(\d)$/.exec(dui);
        if (!partes) return false;

        const suma = partes[1].split('').reduce((total, digito, posicion) => total + Number(digito) * (9 - posicion), 0);

        return (10 - (suma % 10)) % 10 === Number(partes[2]);
    }

    function validarDui(valor) {
        if (!/^\d{8}-\d$/.test(valor)) {
            return 'El DUI debe tener 9 números, por ejemplo 01234567-8.';
        }

        return duiValido(valor) ? '' : 'El DUI no es válido. Revise que los números estén bien escritos.';
    }

    /* Documento distinto al DUI (carné de minoridad, pasaporte…): cualquier código razonable */
    function formatearDocumento(valor) {
        return limpiarTexto(valor).toUpperCase().replace(/[^A-Z0-9\-\/.]/g, '').slice(0, 20);
    }

    function validarDocumento(valor) {
        if (!/^[A-Z0-9][A-Z0-9\-\/.]{2,19}$/.test(valor)) {
            return 'Escriba el número o código del documento (entre 3 y 20 caracteres, sin espacios).';
        }

        if (valor.startsWith('EMG-')) {
            return 'El prefijo EMG- está reservado para pacientes sin identificar. Escriba el documento real.';
        }

        return '';
    }

    /* Licencia médica: JVPM-00001 */
    function formatearLicencia(valor) {
        const texto = String(valor ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '');

        if (texto === '') return '';
        if (texto === 'JVPM') return /-/.test(String(valor)) ? 'JVPM-' : 'JVPM';
        if ('JVPM'.startsWith(texto)) return texto;

        const digitos = texto.replace(/^JVPM/, '').replace(/\D/g, '').slice(0, 5);

        return digitos ? `JVPM-${digitos}` : (texto.startsWith('JVPM') ? 'JVPM-' : '');
    }

    function validarLicencia(valor) {
        return /^JVPM-\d{5}$/.test(valor)
            ? ''
            : 'Escriba el número de licencia completo, por ejemplo JVPM-00001.';
    }

    /* Nombres de persona: letras, espacios, guion, apóstrofo y punto */
    function formatearNombre(valor) {
        return limpiarTexto(valor)
            .replace(/[‘’]/g, "'")
            .replace(/[^\p{L} '.\-]/gu, '')
            .replace(/ {2,}/g, ' ')
            .replace(/^ /, '');
    }

    const PARTICULAS = new Set(['de', 'del', 'la', 'las', 'los', 'y', 'e', 'van', 'von']);

    /* Cada palabra escrita toda en minúsculas o toda en mayúsculas pasa a nombre propio;
       las que ya mezclan (Pérez, McDonald) no se tocan. «de», «la», «y»… quedan en minúsculas. */
    function capitalizarNombre(valor) {
        return valor.trim().replace(/\s+/g, ' ').split(' ').map((palabra, posicion) => {
            const letras = palabra.replace(/[^\p{L}]/gu, '');

            if (letras === '' || (letras !== letras.toLowerCase() && letras !== letras.toUpperCase())) return palabra;
            if (posicion > 0 && PARTICULAS.has(palabra.toLowerCase())) return palabra.toLowerCase();

            return palabra.toLowerCase().replace(/(^|[-'.])(\p{L})/gu, (_, antes, letra) => antes + letra.toUpperCase());
        }).join(' ');
    }

    function validarNombre(valor) {
        return (valor.match(/\p{L}/gu) || []).length >= 2 ? '' : 'Escriba al menos 2 letras.';
    }

    /* Correo: minúsculas, sin espacios ni caracteres especiales */
    function formatearCorreo(valor) {
        return limpiarTexto(valor).replace(/[^\x21-\x7E]/g, '').toLowerCase();
    }

    function validarCorreo(valor) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(valor)
            ? ''
            : 'Escriba un correo válido, por ejemplo nombre@dominio.com.';
    }

    /* Tarjeta de prueba, vencimiento y código de seguridad */
    function formatearTarjeta(valor) {
        return soloDigitos(valor).slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
    }

    function validarTarjeta(valor) {
        const digitos = soloDigitos(valor).length;
        return digitos >= 13 && digitos <= 19
            ? ''
            : 'Escriba el número completo de la tarjeta (entre 13 y 19 números).';
    }

    const formatearCvv = (valor) => soloDigitos(valor).slice(0, 4);

    function validarCvv(valor) {
        return /^\d{3,4}$/.test(valor) ? '' : 'El código de seguridad tiene 3 o 4 números.';
    }

    /* ------------------------------------------------------------------
       3. REGLAS NUMÉRICAS Y DE FECHA
    ------------------------------------------------------------------ */

    /**
     * Número realista. cfg: etiqueta, min, max, decimales, unidad, moneda.
     * Un valor igual o menor que cero se rechaza siempre que el mínimo sea mayor que cero.
     */
    function regla_numero(cfg) {
        const { etiqueta, min, max, decimales = 0, unidad = '', moneda = false } = cfg;
        const mostrar = (n) => `${moneda ? '$' : ''}${numeroLegible(n)}`;
        const rango = `entre ${mostrar(min)} y ${mostrar(max)}${unidad ? ` ${unidad}` : ''}`;

        return {
            tipo: 'numero',
            decimales,
            atributos: () => ({
                min: String(min),
                max: String(max),
                step: decimales > 0 ? String(1 / (10 ** decimales)) : '1',
                inputmode: decimales > 0 ? 'decimal' : 'numeric',
            }),
            validar(valor, campo) {
                if (campo && campo.validity && campo.validity.badInput) return `${etiqueta}: escriba solo números.`;

                const n = Number(valor);

                if (!Number.isFinite(n)) return `${etiqueta}: escriba solo números.`;
                if (decimales === 0 && !Number.isInteger(n)) return `${etiqueta}: use solo números enteros, sin decimales.`;
                if (n <= 0 && min > 0) return `${etiqueta} debe ser mayor que cero (${rango}).`;
                if (n < min || n > max) return `${etiqueta} no es realista: debe estar ${rango}.`;

                return '';
            },
        };
    }

    /** Fecha de nacimiento realista: edad entre edadMin y edadMax años. */
    function regla_nacimiento(edadMin, edadMax, quien) {
        return {
            tipo: 'fecha',
            atributos: () => ({ min: hace(edadMax), max: hace(edadMin) }),
            validar(valor) {
                if (valor > aISO(new Date())) return 'La fecha de nacimiento no puede ser futura.';
                if (valor > hace(edadMin)) return `${quien} debe tener al menos ${edadMin} años.`;
                if (valor < hace(edadMax)) return `La fecha de nacimiento no es realista: ${quien.toLowerCase()} no puede tener más de ${edadMax} años.`;

                return '';
            },
        };
    }

    /** Presión arterial: la diastólica es menor que la sistólica y se piden ambas. */
    const SISTOLICA = 'signos_vitales[presion_sistolica]';
    const DIASTOLICA = 'signos_vitales[presion_diastolica]';

    const hermano = (campo, nombre) => (campo.form ? campo.form.querySelector(`[name="${nombre}"]`) : null);

    /* ------------------------------------------------------------------
       4. TABLA DE REGLAS
    ------------------------------------------------------------------ */

    const esAlterno = (campo) => {
        const casilla = casillaAlterno(campo);
        return !!(casilla && casilla.checked);
    };

    const REGLAS = {
        telefono: {
            atributos: () => ({ maxlength: '14', inputmode: 'tel', autocomplete: 'tel', placeholder: '+503 2222-2222' }),
            formatear: formatearTelefono,
            validar: validarTelefono,
        },
        dui: {
            atributos: () => ({ maxlength: '10', inputmode: 'numeric', autocomplete: 'off', placeholder: '01234567-8' }),
            formatear: formatearDui,
            validar: validarDui,
        },
        // DUI del paciente: acepta otro documento si se marca la casilla «no tiene DUI».
        documento: {
            atributos: (campo) => (esAlterno(campo)
                ? { maxlength: '20', inputmode: 'text', autocomplete: 'off', placeholder: 'Número o código del documento' }
                : { maxlength: '10', inputmode: 'numeric', autocomplete: 'off', placeholder: '01234567-8' }),
            formatear: (valor, campo) => (esAlterno(campo) ? formatearDocumento(valor) : formatearDui(valor)),
            validar: (valor, campo) => (esAlterno(campo) ? validarDocumento(valor) : validarDui(valor)),
        },
        // Filtros que buscan por cualquier documento (sin forzar el formato del DUI).
        'documento-libre': {
            atributos: () => ({ maxlength: '20', autocomplete: 'off' }),
            formatear: formatearDocumento,
        },
        licencia: {
            atributos: () => ({ maxlength: '10', autocomplete: 'off', placeholder: 'JVPM-00001' }),
            formatear: formatearLicencia,
            validar: validarLicencia,
        },
        nombre: {
            atributos: () => ({ autocomplete: 'off' }),
            formatear: formatearNombre,
            alSalir: capitalizarNombre,
            validar: validarNombre,
        },
        correo: {
            atributos: () => ({ autocomplete: 'email', inputmode: 'email', maxlength: '150' }),
            formatear: formatearCorreo,
            validar: validarCorreo,
        },
        tarjeta: {
            atributos: () => ({ maxlength: '23', inputmode: 'numeric', autocomplete: 'off', placeholder: '0000 0000 0000 0000' }),
            formatear: formatearTarjeta,
            validar: validarTarjeta,
        },
        cvv: {
            atributos: () => ({ maxlength: '4', inputmode: 'numeric', autocomplete: 'off' }),
            formatear: formatearCvv,
            validar: validarCvv,
        },
        mes: regla_numero({ etiqueta: 'El mes', min: 1, max: 12 }),
        anio: regla_numero({ etiqueta: 'El año', min: 2000, max: 2100 }),

        // Signos vitales
        peso: regla_numero({ etiqueta: 'El peso', min: 0.5, max: 400, decimales: 2, unidad: 'kg' }),
        altura: regla_numero({ etiqueta: 'La altura', min: 20, max: 250, decimales: 2, unidad: 'cm' }),
        temperatura: regla_numero({ etiqueta: 'La temperatura', min: 30, max: 45, decimales: 1, unidad: '°C' }),
        saturacion: regla_numero({ etiqueta: 'La saturación de oxígeno', min: 50, max: 100, decimales: 2, unidad: '%' }),
        frecuenciaCardiaca: regla_numero({ etiqueta: 'La frecuencia cardíaca', min: 20, max: 300, unidad: 'lpm' }),
        frecuenciaRespiratoria: regla_numero({ etiqueta: 'La frecuencia respiratoria', min: 4, max: 80, unidad: 'rpm' }),
        sistolica: Object.assign(regla_numero({ etiqueta: 'La presión sistólica', min: 40, max: 300, unidad: 'mmHg' }), {
            dependientes: [DIASTOLICA],
            vacio: (campo) => {
                const otra = hermano(campo, DIASTOLICA);
                return otra && otra.value !== '' ? 'Complete también la presión sistólica (el número alto).' : '';
            },
        }),
        diastolica: (() => {
            const base = regla_numero({ etiqueta: 'La presión diastólica', min: 20, max: 200, unidad: 'mmHg' });
            const validarRango = base.validar;

            return Object.assign(base, {
                validar(valor, campo) {
                    const error = validarRango(valor, campo);
                    if (error) return error;

                    const otra = hermano(campo, SISTOLICA);
                    if (otra && otra.value !== '' && Number(valor) >= Number(otra.value)) {
                        return 'La presión diastólica (el número bajo) debe ser menor que la sistólica.';
                    }

                    return '';
                },
                vacio: (campo) => {
                    const otra = hermano(campo, SISTOLICA);
                    return otra && otra.value !== '' ? 'Complete también la presión diastólica (el número bajo).' : '';
                },
            });
        })(),

        // Importes y cantidades
        precio: regla_numero({ etiqueta: 'El precio', min: 0.01, max: 99999.99, decimales: 2, moneda: true }),
        salario: regla_numero({ etiqueta: 'El salario', min: 0.01, max: 99999.99, decimales: 2, moneda: true }),
        descuento: regla_numero({ etiqueta: 'El descuento', min: 0, max: 9999999.99, decimales: 2, moneda: true }),
        montoRecibido: regla_numero({ etiqueta: 'El monto recibido', min: 0.01, max: 9999999.99, decimales: 2, moneda: true }),
        cantidad: regla_numero({ etiqueta: 'La cantidad', min: 1, max: 999 }),
        edad: regla_numero({ etiqueta: 'La edad', min: 0, max: 120, unidad: 'años' }),

        // Fechas de nacimiento
        nacimiento: regla_nacimiento(0, 120, 'El paciente'),
        nacimientoMedico: regla_nacimiento(21, 90, 'El médico'),
    };

    const POR_NOMBRE = {
        telefono: 'telefono',
        telefono_contacto_emergencia: 'telefono',
        nombres: 'nombre',
        apellidos: 'nombre',
        nombre_contacto_emergencia: 'nombre',
        parentesco_contacto_emergencia: 'nombre',
        correo: 'correo',
        numero_identificacion: 'documento',
        dui_paciente: 'documento',
        dui: 'dui',
        'doctor[dui]': 'dui',
        numero_licencia: 'licencia',
        'doctor[numero_licencia]': 'licencia',
        numero_tarjeta: 'tarjeta',
        mes_vencimiento: 'mes',
        anio_vencimiento: 'anio',
        cvv: 'cvv',
        'signos_vitales[peso]': 'peso',
        'signos_vitales[altura]': 'altura',
        'signos_vitales[temperatura]': 'temperatura',
        'signos_vitales[saturacion_oxigeno]': 'saturacion',
        'signos_vitales[frecuencia_cardiaca]': 'frecuenciaCardiaca',
        'signos_vitales[frecuencia_respiratoria]': 'frecuenciaRespiratoria',
        [SISTOLICA]: 'sistolica',
        [DIASTOLICA]: 'diastolica',
        precio: 'precio',
        salario: 'salario',
        descuento: 'descuento',
        monto_recibido: 'montoRecibido',
        cantidad: 'cantidad',
        edad_aproximada: 'edad',
        fecha_nacimiento: 'nacimiento',
        'doctor[fecha_nacimiento]': 'nacimientoMedico',
    };

    // Valores únicos que se verifican en vivo (ver ValidacionController).
    const UNICOS = {
        numero_identificacion: 'paciente_identificacion',
        dui: 'doctor_dui',
        'doctor[dui]': 'doctor_dui',
        numero_licencia: 'doctor_licencia',
        'doctor[numero_licencia]': 'doctor_licencia',
    };

    const MENSAJE_OCUPADO = {
        paciente_identificacion: 'Este documento ya está registrado en el sistema.',
        doctor_dui: 'Este DUI ya está registrado en el sistema.',
        doctor_licencia: 'Este número de licencia ya está registrado.',
        usuario_correo: 'Este correo ya está registrado.',
    };

    /* ------------------------------------------------------------------
       5. LOCALIZAR CAMPOS Y REGLAS
    ------------------------------------------------------------------ */

    const TIPOS_IGNORADOS = ['hidden', 'checkbox', 'radio', 'file', 'submit', 'button', 'reset', 'image', 'search', 'color', 'range'];

    function esGestionable(campo) {
        if (!(campo instanceof HTMLInputElement || campo instanceof HTMLTextAreaElement)) return false;
        if (campo.readOnly || campo.disabled) return false;
        if (TIPOS_IGNORADOS.includes(campo.type)) return false;
        if (!campo.name && !campo.dataset.hwFormato) return false;

        return !campo.closest('[data-hw-sin-formato]');
    }

    function claveRegla(campo) {
        if (campo.dataset.hwFormato) return campo.dataset.hwFormato;

        const nombre = campo.name || '';
        const linea = /^(?:detalles|medicamentos)\[[^\]]+\]\[([^\]]+)\]$/.exec(nombre);
        let clave = POR_NOMBRE[linea ? linea[1] : nombre] || null;

        // La misma fecha de nacimiento se usa en el formulario del médico y en el del paciente.
        if (clave === 'nacimiento' && campo.form && campo.form.querySelector('[name="numero_licencia"], [name="doctor[numero_licencia]"]')) {
            clave = 'nacimientoMedico';
        }

        return clave;
    }

    function obtenerRegla(campo) {
        const clave = claveRegla(campo);
        return clave ? (REGLAS[clave] || null) : null;
    }

    const esNumero = (campo) => campo.type === 'number';
    const esTexto = (campo) => campo instanceof HTMLTextAreaElement || ['text', 'tel', 'email'].includes(campo.type);

    function casillaAlterno(campo) {
        let nodo = campo.parentElement;

        while (nodo && nodo !== document.body) {
            const casilla = nodo.querySelector('input[data-documento-alterno]');
            if (casilla) return casilla;
            nodo = nodo.parentElement;
        }

        return null;
    }

    function campoDeCasilla(casilla) {
        let nodo = casilla.parentElement;

        while (nodo && nodo !== document.body) {
            const campo = nodo.querySelector('input[name="numero_identificacion"], input[name="dui_paciente"]');
            if (campo) return campo;
            nodo = nodo.parentElement;
        }

        return null;
    }

    /** Aplica a un campo los atributos de su regla (longitud, teclado, rango, ejemplo). */
    function preparar(campo) {
        const regla = obtenerRegla(campo);
        if (!regla || !regla.atributos) return;

        Object.entries(regla.atributos(campo)).forEach(([nombre, valor]) => {
            if (campo.getAttribute(nombre) !== valor) campo.setAttribute(nombre, valor);
        });

        if (campo.hasAttribute('pattern')) campo.removeAttribute('pattern');
        campo.dataset.hwListo = '1';
    }

    /* ------------------------------------------------------------------
       6. ERRORES EN PANTALLA
    ------------------------------------------------------------------ */

    let contadorErrores = 0;

    const contenedorDe = (campo) => campo.closest('.input-group') || campo;

    function vecinosDeError(campo) {
        const grupo = contenedorDe(campo);
        const flotante = campo.closest('.form-floating');

        return [campo.nextElementSibling, grupo.nextElementSibling, flotante ? flotante.nextElementSibling : null]
            .filter((nodo) => nodo && nodo.matches('.invalid-feedback, [data-field-error]'));
    }

    function limpiarError(campo) {
        vecinosDeError(campo).forEach((nodo) => nodo.remove());

        campo.classList.remove('is-invalid', 'is-valid');
        campo.removeAttribute('aria-invalid');
        campo.removeAttribute('aria-describedby');

        const formulario = campo.form;
        if (formulario && formulario.dataset.hwResumen === '1' && !formulario.querySelector('.is-invalid')) {
            const resumen = formulario.querySelector('[data-form-errors]');
            if (resumen) {
                resumen.classList.add('d-none');
                resumen.textContent = '';
            }
            delete formulario.dataset.hwResumen;
        }
    }

    function mostrarError(campo, mensaje) {
        limpiarError(campo);

        const aviso = document.createElement('div');
        aviso.className = 'invalid-feedback d-block';
        aviso.setAttribute('data-field-error', '');
        aviso.setAttribute('data-hw-error', '');
        aviso.id = `hw-error-${++contadorErrores}`;
        aviso.textContent = mensaje;

        contenedorDe(campo).insertAdjacentElement('afterend', aviso);

        campo.classList.add('is-invalid');
        campo.setAttribute('aria-invalid', 'true');
        campo.setAttribute('aria-describedby', aviso.id);
    }

    const tieneError = (campo) => campo.classList.contains('is-invalid');

    function avisarFormulario(formulario) {
        const mensaje = 'Revise los campos marcados en rojo: hay datos incompletos o con un formato incorrecto.';
        const resumen = formulario.querySelector('[data-form-errors]');

        if (resumen) {
            resumen.textContent = mensaje;
            resumen.classList.remove('d-none');
            formulario.dataset.hwResumen = '1';
            return;
        }

        window.dispatchEvent(new CustomEvent('healthware:toast', { detail: { message: mensaje, type: 'warning' } }));
    }

    function limpiarFormulario(formulario) {
        formulario.querySelectorAll('[data-hw-error]').forEach((nodo) => nodo.remove());
        formulario.querySelectorAll('.is-valid').forEach((campo) => campo.classList.remove('is-valid'));
        formulario.querySelectorAll('[data-hw-unico-clave]').forEach((campo) => { delete campo.dataset.hwUnicoClave; });
        formulario.querySelectorAll('[data-hw-inicial]').forEach((campo) => { delete campo.dataset.hwInicial; });
        delete formulario.dataset.hwResumen;
    }

    /* ------------------------------------------------------------------
       7. FORMATO MIENTRAS SE ESCRIBE
    ------------------------------------------------------------------ */

    /** Reemplaza el valor conservando la posición del cursor. */
    function aplicarFormato(campo, formatear) {
        const valor = campo.value;
        const nuevo = formatear(valor);

        if (nuevo === valor) return false;

        const posicion = campo.selectionStart;
        const activo = document.activeElement === campo;

        campo.value = nuevo;

        if (activo && posicion !== null) {
            try {
                const destino = formatear(valor.slice(0, posicion)).length;
                campo.setSelectionRange(destino, destino);
            } catch (error) { /* tipos sin selección (email): el cursor queda al final */ }
        }

        return true;
    }

    function limitarDecimales(campo, regla) {
        const decimales = regla && regla.decimales !== undefined ? regla.decimales : null;
        if (decimales === null) return;

        const valor = campo.value;
        const punto = valor.indexOf('.');

        if (punto !== -1 && valor.length - punto - 1 > decimales) {
            campo.value = decimales === 0 ? valor.slice(0, punto) : valor.slice(0, punto + 1 + decimales);
        }
    }

    function alEscribir(campo) {
        const regla = obtenerRegla(campo);

        if (esNumero(campo)) {
            limitarDecimales(campo, regla);
        } else if (regla && regla.formatear) {
            aplicarFormato(campo, (valor) => regla.formatear(valor, campo));
        } else if (esTexto(campo)) {
            aplicarFormato(campo, limpiarTexto);
        }

        // Un valor nuevo invalida la verificación de duplicados anterior.
        if (campo.dataset.hwUnicoClave) {
            delete campo.dataset.hwUnicoClave;
            campo.classList.remove('is-valid');
        }

        // El error se quita en cuanto el valor queda bien, sin esperar otro blur.
        if (tieneError(campo)) {
            const mensaje = (campo.value !== '' && regla && regla.validar) ? regla.validar(campo.value, campo) : '';
            if (mensaje === '' || campo.value === '') limpiarError(campo);
        }
    }

    /* ------------------------------------------------------------------
       8. VERIFICACIÓN EN VIVO DE VALORES ÚNICOS
    ------------------------------------------------------------------ */

    const controladores = new WeakMap();

    function recursoUnico(campo) {
        if (campo.dataset.hwUnico) return campo.dataset.hwUnico;
        if (campo.dataset.hwFormato) return null;

        return UNICOS[campo.name] || null;
    }

    function idDelRegistro(formulario) {
        if (!formulario) return '';
        if (formulario.dataset.id) return formulario.dataset.id;

        const coincidencia = /\/(\d+)\/?$/.exec((formulario.getAttribute('action') || '').split('?')[0]);
        return coincidencia ? coincidencia[1] : '';
    }

    async function verificarUnico(campo) {
        const recurso = recursoUnico(campo);
        const valor = campo.value.trim();
        const meta = document.querySelector('meta[name="hw-validar-url"]');

        if (!recurso || !valor || !meta || !meta.content) return;

        const formulario = campo.form;
        const id = idDelRegistro(formulario);
        const parametros = new URLSearchParams({ campo: recurso, valor });

        if (id) parametros.set(campo.name.startsWith('doctor[') ? 'ignorar_usuario' : 'ignorar', id);

        const clave = `${recurso}|${valor}|${id}`;
        if (campo.dataset.hwUnicoClave === clave) return;

        const anterior = controladores.get(campo);
        if (anterior) anterior.abort();

        const control = new AbortController();
        controladores.set(campo, control);

        try {
            const respuesta = await fetch(`${meta.content}?${parametros}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: control.signal,
            });

            if (!respuesta.ok) return;

            const datos = await respuesta.json();

            // Si mientras tanto cambió el valor, la respuesta ya no aplica.
            if (campo.value.trim() !== valor) return;

            campo.dataset.hwUnicoClave = clave;

            if (datos.disponible) {
                campo.dataset.hwUnico = recurso;
                campo.classList.add('is-valid');
                delete campo.dataset.hwOcupado;
            } else {
                campo.dataset.hwOcupado = clave;
                mostrarError(campo, MENSAJE_OCUPADO[recurso] || 'Este valor ya está registrado.');
            }
        } catch (error) {
            /* sin conexión o cancelada: el servidor igual valida al guardar */
        }
    }

    /* ------------------------------------------------------------------
       9. AL SALIR DEL CAMPO
    ------------------------------------------------------------------ */

    function validarCampo(campo) {
        const regla = obtenerRegla(campo);
        if (campo.value === '') return '';
        if (regla && regla.validar) return regla.validar(campo.value, campo) || '';

        return '';
    }

    function alSalir(campo, destino) {
        const regla = obtenerRegla(campo);

        // Solo se reformatea lo que la persona cambió: un dato guardado antes se muestra tal cual.
        if (campo.value !== (campo.dataset.hwInicial ?? campo.value)) {
            if (esNumero(campo)) {
                limitarDecimales(campo, regla);
            } else if (regla && regla.alSalir) {
                campo.value = regla.alSalir(campo.value, campo);
            } else if (esTexto(campo)) {
                campo.value = campo instanceof HTMLTextAreaElement
                    ? campo.value.replace(/ {2,}/g, ' ').trim()
                    : campo.value.replace(/\s{2,}/g, ' ').trim();
            }
        }

        if (campo.value === '') {
            limpiarError(campo);
            return;
        }

        // Si la persona pasa directo a un botón (Guardar, Cancelar), un aviso nuevo movería el botón y
        // se perdería el clic: al enviar se revisa todo igual y los errores se muestran entonces.
        if (destino && destino.closest && destino.closest('button, [type="submit"], [type="button"], a[href]')) return;

        const mensaje = validarCampo(campo);

        if (mensaje) {
            mostrarError(campo, mensaje);
        } else {
            if (tieneError(campo) && !campo.dataset.hwOcupado) limpiarError(campo);
            verificarUnico(campo);
        }

        // La presión sistólica cambia lo que es válido para la diastólica.
        (regla && regla.dependientes ? regla.dependientes : []).forEach((nombre) => {
            const otro = hermano(campo, nombre);
            if (otro && otro.value !== '') {
                const texto = validarCampo(otro);
                if (texto) mostrarError(otro, texto); else if (tieneError(otro)) limpiarError(otro);
            }
        });
    }

    /* ------------------------------------------------------------------
       10. AL ENVIAR EL FORMULARIO
    ------------------------------------------------------------------ */

    const estaOculto = (campo) => !!campo.closest('[hidden], .d-none');

    function validarFormulario(formulario) {
        let primero = null;

        Array.from(formulario.elements).forEach((campo) => {
            if (!esGestionable(campo) || estaOculto(campo)) return;

            const regla = obtenerRegla(campo);
            let mensaje = '';

            if (campo.value === '') {
                mensaje = regla && regla.vacio ? regla.vacio(campo) : '';
            } else {
                mensaje = validarCampo(campo);

                if (!mensaje && campo.dataset.hwOcupado && campo.dataset.hwOcupado === campo.dataset.hwUnicoClave) {
                    mensaje = MENSAJE_OCUPADO[recursoUnico(campo)] || 'Este valor ya está registrado.';
                }
            }

            if (mensaje) {
                mostrarError(campo, mensaje);
                if (!primero) primero = campo;
            }
        });

        return primero;
    }

    /* ------------------------------------------------------------------
       11. «EL PACIENTE NO TIENE DUI»
    ------------------------------------------------------------------ */

    /** Ajusta longitud, teclado y ejemplo del campo según la casilla (sin tocar el valor guardado). */
    function sincronizarDocumento(casilla, reformatear) {
        const campo = campoDeCasilla(casilla);
        if (!campo) return;

        preparar(campo);

        if (reformatear && campo.value !== '') {
            const regla = obtenerRegla(campo);
            if (regla && regla.formatear) campo.value = regla.formatear(campo.value, campo);
        }

        limpiarError(campo);
        delete campo.dataset.hwUnicoClave;
        delete campo.dataset.hwOcupado;
    }

    function sincronizarTodos() {
        document.querySelectorAll('input[data-documento-alterno]').forEach((casilla) => sincronizarDocumento(casilla, false));
    }

    /* ------------------------------------------------------------------
       12. EVENTOS (delegados: cubren campos creados después, como las líneas dinámicas)
    ------------------------------------------------------------------ */

    document.addEventListener('focusin', (evento) => {
        const campo = evento.target;
        if (!esGestionable(campo)) return;

        preparar(campo);
        campo.dataset.hwInicial = campo.value;
    }, true);

    document.addEventListener('input', (evento) => {
        const campo = evento.target;
        if (!esGestionable(campo) || evento.isComposing) return;

        alEscribir(campo);
    }, true);

    // Las teclas muertas (´ ¨) se componen primero: se limpia al terminar.
    document.addEventListener('compositionend', (evento) => {
        const campo = evento.target;
        if (esGestionable(campo)) alEscribir(campo);
    }, true);

    document.addEventListener('focusout', (evento) => {
        const campo = evento.target;
        if (esGestionable(campo)) alSalir(campo, evento.relatedTarget);
    }, true);

    // Pegar un número «+503 2222 2222» o un DUI sin guion no se corta por la longitud máxima.
    document.addEventListener('paste', (evento) => {
        const campo = evento.target;
        if (!esGestionable(campo) || esNumero(campo) || campo.selectionStart === null) return;

        const regla = obtenerRegla(campo);
        if (!regla || !regla.formatear) return;

        const portapapeles = evento.clipboardData || window.clipboardData;
        const texto = portapapeles ? portapapeles.getData('text') : null;
        if (texto === null) return;

        evento.preventDefault();

        const compuesto = campo.value.slice(0, campo.selectionStart) + texto + campo.value.slice(campo.selectionEnd);
        campo.value = regla.formatear(compuesto, campo);
        campo.dispatchEvent(new Event('input', { bubbles: true }));
    }, true);

    // Números: sin e, +, - ni decimales cuando el campo es entero; la rueda del ratón no cambia el valor.
    document.addEventListener('keydown', (evento) => {
        const campo = evento.target;
        if (!esGestionable(campo) || !esNumero(campo) || evento.ctrlKey || evento.metaKey || evento.altKey) return;

        const regla = obtenerRegla(campo);
        const entero = regla && regla.decimales === 0;

        if (['e', 'E', '+', '-'].includes(evento.key) || (entero && ['.', ','].includes(evento.key))) {
            evento.preventDefault();
        }
    }, true);

    document.addEventListener('wheel', (evento) => {
        const campo = evento.target;
        if (campo instanceof HTMLInputElement && campo.type === 'number' && document.activeElement === campo) campo.blur();
    }, { passive: true });

    document.addEventListener('change', (evento) => {
        const campo = evento.target;

        if (campo instanceof HTMLInputElement && campo.hasAttribute('data-documento-alterno')) {
            sincronizarDocumento(campo, true);
        }
    });

    // Las fechas no emiten input mientras se escribe: se validan al elegir.
    document.addEventListener('change', (evento) => {
        const campo = evento.target;
        if (campo instanceof HTMLInputElement && campo.type === 'date' && esGestionable(campo)) alSalir(campo);
    });

    // El envío con datos inválidos se detiene antes de que lo atiendan los módulos.
    document.addEventListener('submit', (evento) => {
        const formulario = evento.target;
        if (!(formulario instanceof HTMLFormElement) || formulario.hasAttribute('data-hw-sin-formato')) return;

        const primero = validarFormulario(formulario);
        if (!primero) return;

        evento.preventDefault();
        evento.stopImmediatePropagation();
        avisarFormulario(formulario);
        primero.focus();
    }, true);

    document.addEventListener('reset', (evento) => {
        if (evento.target instanceof HTMLFormElement) {
            limpiarFormulario(evento.target);
            window.setTimeout(sincronizarTodos, 0);
        }
    }, true);

    // Al cerrar un modal no se arrastran errores ni verificaciones al siguiente registro.
    document.addEventListener('hidden.bs.modal', (evento) => {
        evento.target.querySelectorAll('form').forEach(limpiarFormulario);
    });

    // Los formularios de edición se llenan por script: la casilla se ajusta cuando el modal ya está abierto.
    document.addEventListener('shown.bs.modal', () => window.setTimeout(sincronizarTodos, 50));
    document.addEventListener('DOMContentLoaded', sincronizarTodos);

    if (window.jQuery) {
        window.jQuery(document).ajaxComplete(() => window.setTimeout(sincronizarTodos, 50));
    }

    /* ------------------------------------------------------------------
       13. API PARA LOS MÓDULOS
    ------------------------------------------------------------------ */

    window.HWFormato = {
        telefono: formatearTelefono,
        dui: formatearDui,
        duiValido,
        licencia: formatearLicencia,
        limpiarTexto,
        validarCampo,
    };
})();
