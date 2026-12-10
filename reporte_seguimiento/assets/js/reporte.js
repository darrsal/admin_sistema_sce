(function () {
    'use strict';

    var busqueda = document.getElementById('filtroBusqueda');
    var carrera = document.getElementById('filtroCarrera');
    var docente = document.getElementById('filtroDocente');
    var btnLimpiar = document.getElementById('btnLimpiar');
    var btnImprimir = document.getElementById('btnImprimir');
    var contador = document.getElementById('contadorResultados');
    var filas = Array.prototype.slice.call(document.querySelectorAll('.tabla-reporte tbody tr'));
    var total = filas.length;
    var totalEtiqueta = document.getElementById('totalEtiqueta');
    var celdasTotales = {};
    var opcionesDocente = [];

    function normalizar(texto) {
        return (texto || '').toString().toLowerCase();
    }

    function leerOpciones(select) {
        return Array.prototype.slice.call(select.options).map(function (option) {
            return {
                value: option.value,
                text: option.textContent
            };
        });
    }

    function existeOpcion(select, valor) {
        return Array.prototype.slice.call(select.options).some(function (option) {
            return option.value === valor;
        });
    }

    function renderizarOpciones(select, opciones, valoresPermitidos, textoTodos) {
        var valorActual = select.value;
        var opcionTodos = document.createElement('option');

        select.innerHTML = '';
        opcionTodos.value = '';
        opcionTodos.textContent = textoTodos;
        select.appendChild(opcionTodos);

        opciones.forEach(function (opcion) {
            if (opcion.value !== '' && valoresPermitidos[opcion.value]) {
                var option = document.createElement('option');
                option.value = opcion.value;
                option.textContent = opcion.text;
                select.appendChild(option);
            }
        });

        if (valorActual !== '' && existeOpcion(select, valorActual)) {
            select.value = valorActual;
        } else {
            select.value = '';
        }
    }

    function actualizarOpcionesDependientes() {
        var carreraSeleccionada = carrera.value;
        var docentesPermitidos = {};

        filas.forEach(function (fila) {
            if (carreraSeleccionada === '' || fila.getAttribute('data-carrera') === carreraSeleccionada) {
                docentesPermitidos[fila.getAttribute('data-docente')] = true;
            }
        });

        renderizarOpciones(docente, opcionesDocente, docentesPermitidos, 'Todos');
    }

    function numero(fila, campo) {
        return Number(fila.getAttribute('data-' + campo) || 0) || 0;
    }

    function porcentaje(parte, totalBase) {
        if (totalBase <= 0) {
            return 0;
        }

        return Math.round((parte / totalBase) * 100);
    }

    function actualizarCelda(campo, valor) {
        if (celdasTotales[campo]) {
            celdasTotales[campo].textContent = valor;
        }
    }

    function hayFiltrosActivos() {
        return normalizar(busqueda.value) !== ''
            || carrera.value !== ''
            || docente.value !== '';
    }

    function actualizarTotales(filasVisibles) {
        var totales = {
            totalH: 0,
            totalM: 0,
            poH: 0,
            poM: 0,
            soH: 0,
            soM: 0,
            noH: 0,
            noM: 0
        };

        filasVisibles.forEach(function (fila) {
            totales.totalH += numero(fila, 'total-h');
            totales.totalM += numero(fila, 'total-m');
            totales.poH += numero(fila, 'po-h');
            totales.poM += numero(fila, 'po-m');
            totales.soH += numero(fila, 'so-h');
            totales.soM += numero(fila, 'so-m');
            totales.noH += numero(fila, 'no-h');
            totales.noM += numero(fila, 'no-m');
        });

        actualizarCelda('totalH', totales.totalH);
        actualizarCelda('totalM', totales.totalM);
        actualizarCelda('poH', totales.poH);
        actualizarCelda('poM', totales.poM);
        actualizarCelda('soH', totales.soH);
        actualizarCelda('soM', totales.soM);
        actualizarCelda('noH', totales.noH);
        actualizarCelda('noM', totales.noM);
        actualizarCelda('porAcredH', porcentaje(totales.poH + totales.soH, totales.totalH) + '%');
        actualizarCelda('porAcredM', porcentaje(totales.poM + totales.soM, totales.totalM) + '%');
        actualizarCelda('porNoH', porcentaje(totales.noH, totales.totalH) + '%');
        actualizarCelda('porNoM', porcentaje(totales.noM, totales.totalM) + '%');

        if (totalEtiqueta) {
            totalEtiqueta.textContent = hayFiltrosActivos() ? 'TOTAL FILTRADO' : 'TOTAL';
        }
    }

    function aplicarFiltros() {
        var texto = normalizar(busqueda.value);
        var carreraSeleccionada = carrera.value;
        var docenteSeleccionado = docente.value;
        var visibles = 0;
        var filasVisibles = [];

        filas.forEach(function (fila) {
            var coincideTexto = normalizar(fila.getAttribute('data-texto')).indexOf(texto) !== -1;
            var coincideCarrera = carreraSeleccionada === '' || fila.getAttribute('data-carrera') === carreraSeleccionada;
            var coincideDocente = docenteSeleccionado === '' || fila.getAttribute('data-docente') === docenteSeleccionado;
            var visible = coincideTexto && coincideCarrera && coincideDocente;

            fila.style.display = visible ? '' : 'none';
            if (visible) {
                visibles++;
                filasVisibles.push(fila);
            }
        });

        if (contador) {
            contador.textContent = 'Mostrando ' + visibles + ' de ' + total + ' registros';
        }

        actualizarTotales(filasVisibles);
    }

    function limpiarFiltros() {
        busqueda.value = '';
        carrera.value = '';
        docente.value = '';

        actualizarOpcionesDependientes();
        aplicarFiltros();
        busqueda.focus();
    }

    if (!busqueda || !carrera || !docente) {
        return;
    }

    opcionesDocente = leerOpciones(docente);

    Array.prototype.slice.call(document.querySelectorAll('[data-total-campo]')).forEach(function (celda) {
        celdasTotales[celda.getAttribute('data-total-campo')] = celda;
    });

    busqueda.addEventListener('input', aplicarFiltros);
    carrera.addEventListener('change', function () {
        actualizarOpcionesDependientes();
        aplicarFiltros();
    });
    docente.addEventListener('change', aplicarFiltros);

    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', limpiarFiltros);
    }

    if (btnImprimir) {
        btnImprimir.addEventListener('click', function () {
            window.print();
        });
    }

    actualizarOpcionesDependientes();
    aplicarFiltros();
}());
