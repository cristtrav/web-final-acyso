/*
 * Completa la página de inicio con los datos que devuelve alumno.php.
 *
 * index.html es HTML puro: se ve siempre, aunque PHP o MySQL no funcionen.
 * Este script consulta alumno.php y muestra qué es lo que está fallando:
 *   - Si la respuesta no es JSON válido  -> PHP no está funcionando.
 *   - Si el JSON trae un error           -> falla de la Base de Datos.
 *   - Si faltan datos del alumno         -> información incompleta.
 */
(function () {
    'use strict';

    var MENSAJE_PHP = 'PHP no está funcionando en el servidor.';

    function $(id) {
        return document.getElementById(id);
    }

    function mostrarEstado(tipo, texto) {
        var estado = $('estado');
        estado.className = 'estado estado--' + tipo;
        estado.textContent = texto;
    }

    function mostrarAviso(tipo, texto) {
        var aviso = $('aviso-alumno');
        aviso.className = 'aviso aviso--' + tipo;
        aviso.textContent = texto;
        aviso.hidden = false;
    }

    function mostrarDato(id, valor) {
        var dd = $(id);
        dd.textContent = '';
        if (valor) {
            dd.textContent = valor;
        } else {
            var span = document.createElement('span');
            span.className = 'vacio';
            span.textContent = 'Sin completar';
            dd.appendChild(span);
        }
    }

    function iniciales(nombre) {
        var letras = nombre.split(/\s+/).filter(Boolean).slice(0, 2).map(function (parte) {
            return parte.charAt(0);
        });
        return letras.length ? letras.join('').toUpperCase() : '?';
    }

    function falloPhp() {
        mostrarEstado('error', 'PHP no funciona');
        mostrarAviso('error', MENSAJE_PHP);
        mostrarDato('nombre', '');
        mostrarDato('acerca', '');
        $('srv-php').textContent = 'No funciona';
        $('srv-bd').textContent = 'Sin verificar';

        // Sin PHP el formulario tampoco puede funcionar.
        var boton = $('boton-actualizar');
        boton.removeAttribute('href');
        boton.setAttribute('aria-disabled', 'true');
        boton.classList.add('boton--desactivado');
    }

    function mostrarDatos(datos) {
        var srv = datos.servidor || {};
        $('srv-hostname').textContent = srv.hostname || '—';
        $('srv-so').textContent = srv.so || '—';
        $('srv-web').textContent = srv.servidor_web || '—';
        $('srv-php').textContent = srv.php || '—';

        if (datos.error) {
            mostrarEstado('error', 'Base de datos no disponible');
            mostrarAviso('error', datos.error);
            mostrarDato('nombre', '');
            mostrarDato('acerca', '');
            $('srv-bd').textContent = 'No disponible';
            return;
        }

        $('srv-bd').textContent = 'MySQL conectado';

        var alumno = datos.alumno || {};
        var nombre = (alumno.nombre_apellido || '').trim();
        var acerca = (alumno.acerca_de_mi || '').trim();

        mostrarDato('nombre', nombre);
        mostrarDato('acerca', acerca);
        $('avatar').textContent = iniciales(nombre);

        var faltantes = [];
        if (!nombre) faltantes.push('Nombres y apellidos');
        if (!acerca) faltantes.push('Acerca de mí');

        if (faltantes.length) {
            mostrarEstado('pendiente', 'Información incompleta');
            mostrarAviso('pendiente',
                'La información del estudiante aún no fue completada. Falta: ' + faltantes.join(', ') + '.');
        } else {
            mostrarEstado('ok', 'Información completa');
        }
    }

    function cargar() {
        var controlador = 'AbortController' in window ? new AbortController() : null;
        var espera = controlador ? setTimeout(function () { controlador.abort(); }, 10000) : null;

        fetch('alumno.php', {
            cache: 'no-store',
            signal: controlador ? controlador.signal : undefined
        })
            .then(function (respuesta) {
                var tipo = respuesta.headers.get('Content-Type') || '';
                if (!respuesta.ok || tipo.indexOf('application/json') === -1) {
                    throw new Error('respuesta no válida');
                }
                return respuesta.json();
            })
            .then(function (datos) {
                if (!datos || datos.php !== true) {
                    throw new Error('respuesta no válida');
                }
                mostrarDatos(datos);
            })
            .catch(falloPhp)
            .then(function () {
                if (espera) clearTimeout(espera);
            });
    }

    // Mensaje de confirmación al volver del formulario (index.html?actualizado=1)
    if (/[?&]actualizado=1\b/.test(window.location.search)) {
        $('aviso-guardado').hidden = false;
        if (window.history.replaceState) {
            window.history.replaceState(null, '', window.location.pathname);
        }
    }

    cargar();
})();
