/* ============================================================
   HEALTHWARE - CATÁLOGOS SIN AJAX DE ESCRITURA (consulta, edición, eliminación)
   Archivo: public/js/hw/hw-catalogo.js
   Se usa en: tipos de sala, salas y camillas (resources/views/tipos_sala,
   salas y camillas).

   Todo se configura con atributos, igual que hw-accion-motivo.js:

   Editar    <div class="modal" id="modalEditar" data-buscar-url=".../__ID__/buscar">
               <form data-url=".../__ID__"> con el campo oculto name="_id".
             El botón que lo abre lleva data-id. Al abrirse, el registro se pide
             por GET (JSON) y cada campo con name igual a su clave se rellena
             (las casillas con true/false). Un campo con data-bloquear-valor="x"
             queda deshabilitado si el registro trae ese valor.
             Si el servidor devuelve errores el modal se reabre (reabrir_modal)
             con lo que el usuario escribió: no se vuelve a pedir el registro y
             la ruta se recupera del campo _id.
   Consultar <div class="modal" id="modalVer" data-buscar-url=".../__ID__/buscar">
               con celdas [data-ver="ruta.punto"] y, opcionalmente,
               data-formato="dinero|bool|fecha|fechahora".
   Eliminar  <div class="modal" id="modalEliminar"><form data-url=".../__ID__">.
             El botón lleva data-id, data-nombre y data-sub; el modal tiene
             #eliminar_nombre, #eliminar_sub y #eliminar_id.
   ============================================================ */
(() => {
    'use strict';

    const reemplazar = (base, id) => base.replace('__ID__', encodeURIComponent(id));
    const resolver = (objeto, ruta) =>
        String(ruta).split('.').reduce((o, k) => (o === null || o === undefined ? undefined : o[k]), objeto);

    async function pedir(urlBase, id) {
        const respuesta = await fetch(reemplazar(urlBase, id), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!respuesta.ok) throw new Error('no disponible');
        return respuesta.json();
    }

    function formatear(valor, formato) {
        if (valor === null || valor === undefined || valor === '') return '—';
        if (formato === 'dinero') return `$${Number(valor).toFixed(2)}`;
        if (formato === 'bool') return Number(valor) === 1 || valor === true ? 'Sí' : 'No';
        if (formato === 'fecha') return new Date(valor).toLocaleDateString('es-SV');
        if (formato === 'fechahora') return new Date(valor).toLocaleString('es-SV');
        return String(valor);
    }

    /* ----- Editar ----- */
    function iniciarEditar(modal) {
        const formulario = modal.querySelector('form[data-url]');
        const campoId = formulario && formulario.querySelector('[name="_id"]');
        if (!formulario || !campoId) return;

        const aviso = formulario.querySelector('[data-catalogo-error]');
        const mostrarError = (texto) => {
            if (!aviso) return;
            aviso.textContent = texto || '';
            aviso.classList.toggle('d-none', !texto);
        };

        // Reapertura tras un error de validación: solo se recupera la ruta.
        if (campoId.value) formulario.action = reemplazar(formulario.dataset.url, campoId.value);

        modal.addEventListener('show.bs.modal', async (evento) => {
            const id = evento.relatedTarget && evento.relatedTarget.dataset.id;
            if (!id) return;

            mostrarError('');
            formulario.reset();
            formulario.querySelectorAll('.is-invalid').forEach((c) => c.classList.remove('is-invalid'));
            campoId.value = id;
            formulario.action = reemplazar(formulario.dataset.url, id);

            const titulo = modal.querySelector('[data-editar-id]');
            if (titulo) titulo.textContent = id;

            try {
                const registro = await pedir(modal.dataset.buscarUrl, id);

                formulario.querySelectorAll('[name]').forEach((campo) => {
                    const nombre = campo.getAttribute('name');
                    if (campo.type === 'hidden') return;

                    const valor = registro[nombre];
                    if (valor === undefined) return;

                    if (campo.type === 'checkbox') {
                        campo.checked = Number(valor) === 1 || valor === true;
                    } else {
                        campo.value = valor === null ? '' : valor;
                    }

                    if (campo.dataset.bloquearValor !== undefined) {
                        const bloquear = String(valor) === campo.dataset.bloquearValor;
                        campo.disabled = bloquear;
                        const nota = formulario.querySelector(`[data-bloqueado-nota="${nombre}"]`);
                        if (nota) nota.hidden = !bloquear;
                    }
                });
            } catch (error) {
                mostrarError('No fue posible cargar el registro. Cierre la ventana e inténtelo de nuevo.');
            }
        });
    }

    /* ----- Consultar ----- */
    function iniciarVer(modal) {
        modal.addEventListener('show.bs.modal', async (evento) => {
            const id = evento.relatedTarget && evento.relatedTarget.dataset.id;
            if (!id) return;

            const aviso = modal.querySelector('[data-catalogo-error]');
            if (aviso) aviso.classList.add('d-none');
            modal.querySelectorAll('[data-ver]').forEach((celda) => { celda.textContent = '…'; });

            try {
                const registro = await pedir(modal.dataset.buscarUrl, id);
                modal.querySelectorAll('[data-ver]').forEach((celda) => {
                    celda.textContent = formatear(resolver(registro, celda.dataset.ver), celda.dataset.formato);
                });
            } catch (error) {
                modal.querySelectorAll('[data-ver]').forEach((celda) => { celda.textContent = '—'; });
                if (aviso) {
                    aviso.textContent = 'No fue posible cargar el registro.';
                    aviso.classList.remove('d-none');
                }
            }
        });
    }

    /* ----- Eliminar ----- */
    function iniciarEliminar(modal) {
        const formulario = modal.querySelector('form[data-url]');
        if (!formulario) return;

        modal.addEventListener('show.bs.modal', (evento) => {
            const boton = evento.relatedTarget;
            if (!boton || !boton.dataset.id) return;

            formulario.action = reemplazar(formulario.dataset.url, boton.dataset.id);
            const poner = (selector, texto) => {
                const nodo = modal.querySelector(selector);
                if (nodo) nodo.textContent = texto || '—';
            };
            poner('#eliminar_id', boton.dataset.id);
            poner('#eliminar_nombre', boton.dataset.nombre);
            poner('#eliminar_sub', boton.dataset.sub);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-catalogo="editar"]').forEach(iniciarEditar);
        document.querySelectorAll('[data-catalogo="ver"]').forEach(iniciarVer);
        document.querySelectorAll('[data-catalogo="eliminar"]').forEach(iniciarEliminar);
    });
})();
