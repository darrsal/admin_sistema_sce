$(function () {
  'use strict';

  var alumno = null, cargas = [], confirmCb = null, listaEdit = 0, cargaEdit = 0;

  // ---------- utilidades ----------
  function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }

  function api(action, data) {
    return $.ajax({ url: 'api.php', method: 'POST', dataType: 'json', data: $.extend({ action: action }, data || {}) })
      .then(function (r) {
        return r.ok ? r.data : $.Deferred().reject(r.msg || 'Error desconocido.').promise();
      }, function () {
        return $.Deferred().reject('No se pudo comunicar con el servidor.').promise();
      });
  }

  function notify(msg, type) {
    var $a = $('<div class="alert alert-' + (type || 'success') + ' alert-dismissible fade show"></div>')
      .text(msg).append('<button type="button" class="close" data-dismiss="alert">&times;</button>');
    $('#alertas').empty().append($a);
    setTimeout(function () { $a.alert('close'); }, 6000);
  }
  function fail(m) { notify(m, 'danger'); }

  function vista(sel) {
    $('.vista').addClass('d-none');
    $(sel).removeClass('d-none');
    $('#alertas').empty();
    if (sel === '#vCargas') { $('#filtroTabla').val(''); cargarCargas(); }
  }

  function cargaTxt(c) {
    return c.idCarga + ' | ' + c.materia + ' | ' + c.docente + ' | ' + c.carrera + ' | Sem ' + c.semestre + ' | Grupo ' + c.grupo;
  }

  function confirmar(msg, cb) {
    $('#confMsg').text(msg);
    confirmCb = cb;
    $('#modalConfirm').modal('show');
  }
  $('#btnConfirmar').on('click', function () {
    $('#modalConfirm').modal('hide');
    var cb = confirmCb; confirmCb = null;
    if (cb) cb();
  });

  // ---------- navegación ----------
  $('#irMenu').on('click', function () { vista('#vMenu'); });
  $(document).on('click', '[data-vista]', function () { vista($(this).data('vista')); });

  // ---------- carga de un alumno ----------
  $('#formAlumno').on('submit', function (e) {
    e.preventDefault();
    api('alumno', { no_control: $.trim($('#no_control').val()) })
      .done(function (a) {
        alumno = a;
        $('#alNombre').text(a.nombre_completo);
        $('#alNc').text(a.no_control);
        $('#panelAlumno').removeClass('d-none');
        cargarLista();
      })
      .fail(function (m) { alumno = null; $('#panelAlumno').addClass('d-none'); fail(m); });
  });

  function cargarLista() {
    api('lista', { idAlumno: alumno.idAlumno }).done(function (rows) {
      var $b = $('#tbLista').empty();
      if (!rows.length) {
        $b.append('<tr><td colspan="8" class="text-center text-muted py-3">Este alumno no tiene asignaciones. Use “Agregar asignación”.</td></tr>');
        return;
      }
      $.each(rows, function (i, r) {
        $b.append('<tr data-id="' + esc(r.idLista_alumno) + '" data-carga="' + esc(r.idCarga) + '">' +
          '<td>' + esc(r.idLista_alumno) + '</td><td>' + esc(r.idCarga) + '</td>' +
          '<td>' + esc(r.materia) + '</td><td>' + esc(r.docente) + '</td>' +
          '<td>' + esc(r.carrera) + '</td><td>' + esc(r.semestre) + '</td><td>' + esc(r.grupo) + '</td>' +
          '<td class="text-nowrap text-right">' +
          '<button class="btn btn-sm btn-primary btn-mod-lista">Modificar</button> ' +
          '<button class="btn btn-sm btn-danger btn-del-lista">Eliminar</button></td></tr>');
      });
    }).fail(fail);
  }

  function fillCargaSelect(sel) {
    var t = $.trim($('#filtroCarga').val()).toLowerCase(), $s = $('#selCarga').empty();
    $.each(cargas, function (i, c) {
      var txt = cargaTxt(c);
      if (t && txt.toLowerCase().indexOf(t) < 0 && String(c.idCarga) !== String(sel)) return;
      $s.append($('<option>').val(c.idCarga).text(txt));
    });
    if (sel) $s.val(String(sel));
  }
  $('#filtroCarga').on('input', function () { fillCargaSelect($('#selCarga').val()); });

  function abrirSelector(titulo, sel) {
    api('cargas').done(function (rows) {
      cargas = rows;
      $('#tituloLista').text(titulo);
      $('#filtroCarga').val('');
      fillCargaSelect(sel);
      $('#modalLista').modal('show');
    }).fail(fail);
  }

  $('#btnAddLista').on('click', function () { listaEdit = 0; abrirSelector('Agregar asignación', null); });

  $('#tbLista').on('click', '.btn-mod-lista', function () {
    var $tr = $(this).closest('tr');
    listaEdit = +$tr.data('id');
    abrirSelector('Modificar asignación ' + listaEdit, $tr.data('carga'));
  });

  $('#tbLista').on('click', '.btn-del-lista', function () {
    var $tr = $(this).closest('tr'), id = +$tr.data('id');
    confirmar('Se eliminará la asignación ' + id + ' (' + $tr.children().eq(2).text() + ') del alumno ' + alumno.nombre_completo + '.', function () {
      api('lista_del', { idLista: id }).done(function () {
        notify('Asignación eliminada.'); cargarLista();
      }).fail(fail);
    });
  });

  $('#formLista').on('submit', function (e) {
    e.preventDefault();
    var c = $('#selCarga').val();
    if (!c) { fail('Seleccione una carga de la lista.'); return; }
    var req = listaEdit
      ? api('lista_mod', { idLista: listaEdit, idCarga: c })
      : api('lista_add', { idAlumno: alumno.idAlumno, idCarga: c });
    req.done(function () {
      $('#modalLista').modal('hide');
      notify(listaEdit ? 'Asignación modificada.' : 'Asignación agregada.');
      cargarLista();
    }).fail(function (m) { $('#modalLista').modal('hide'); fail(m); });
  });

  // ---------- asignaciones de docente ----------
  function cargarCargas() {
    api('cargas').done(function (rows) { cargas = rows; pintarCargas(); }).fail(fail);
  }

  function pintarCargas() {
    var t = $.trim($('#filtroTabla').val()).toLowerCase(), $b = $('#tbCargas').empty();
    $.each(cargas, function (i, c) {
      if (t && cargaTxt(c).toLowerCase().indexOf(t) < 0) return;
      $b.append('<tr data-id="' + esc(c.idCarga) + '">' +
        '<td>' + esc(c.idCarga) + '</td><td>' + esc(c.materia) + '</td><td>' + esc(c.docente) + '</td>' +
        '<td>' + esc(c.carrera) + '</td><td>' + esc(c.semestre) + '</td><td>' + esc(c.grupo) + '</td>' +
        '<td class="text-nowrap text-right">' +
        '<button class="btn btn-sm btn-primary btn-mod-carga">Modificar</button> ' +
        '<button class="btn btn-sm btn-danger btn-del-carga">Eliminar</button></td></tr>');
    });
    if (!$b.children().length) {
      $b.append('<tr><td colspan="7" class="text-center text-muted py-3">No hay cargas que mostrar.</td></tr>');
    }
  }
  $('#filtroTabla').on('input', pintarCargas);

  function abrirModalCarga(id) {
    api('catalogos').done(function (cat) {
      var $m = $('#selMateria').empty().append('<option value="">Seleccione…</option>'),
          $g = $('#selGrupo').empty().append('<option value="">Seleccione…</option>'),
          $d = $('#selDocente').empty().append('<option value="">Seleccione…</option>');
      $.each(cat.materias, function (i, x) { $m.append($('<option>').val(x.idMateria).text(x.idMateria + ' - ' + x.nombre + ' - ' + (x.clave || '') + ' - ' + (x.ret_cvo || ''))); });
      $.each(cat.grupos, function (i, x) {
        $g.append($('<option>').val(x.idGrupo).text(x.idGrupo + ' - ' + x.semestre + x.grupo + ' - ' + x.carrera));
      });
      $.each(cat.docentes, function (i, x) { $d.append($('<option>').val(x.idDocente).text(x.idDocente + ' - ' + x.nombre)); });

      cargaEdit = id || 0;
      if (id) {
        var c = $.grep(cargas, function (x) { return +x.idCarga === +id; })[0];
        $m.val(String(c.Materia_idMateria)); $g.val(String(c.Grupo_idGrupo)); $d.val(String(c.Docente_idDocente));
        $('#tituloCarga').text('Modificar carga ' + id);
        $('#infoPeriodo').addClass('d-none');
      } else {
        $('#tituloCarga').text('Agregar carga');
        $('#periodoActual').text(cat.periodo ? cat.periodo.nombre : '(ninguno marcado como actual)');
        $('#infoPeriodo').removeClass('d-none');
      }
      $('#modalCarga').modal('show');
    }).fail(fail);
  }

  $('#btnAddCarga').on('click', function () { abrirModalCarga(0); });
  $('#tbCargas').on('click', '.btn-mod-carga', function () { abrirModalCarga($(this).closest('tr').data('id')); });

  $('#tbCargas').on('click', '.btn-del-carga', function () {
    var $tr = $(this).closest('tr'), id = +$tr.data('id');
    confirmar('Se eliminará la carga ' + id + ' (' + $tr.children().eq(1).text() + ' - ' + $tr.children().eq(2).text() + ').', function () {
      api('carga_del', { idCarga: id }).done(function () {
        notify('Carga eliminada.'); cargarCargas();
      }).fail(fail);
    });
  });

  $('#formCarga').on('submit', function (e) {
    e.preventDefault();
    var d = { idMateria: $('#selMateria').val(), idGrupo: $('#selGrupo').val(), idDocente: $('#selDocente').val() };
    if (!d.idMateria || !d.idGrupo || !d.idDocente) { fail('Seleccione materia, grupo y docente.'); return; }
    if (cargaEdit) d.idCarga = cargaEdit;
    api(cargaEdit ? 'carga_mod' : 'carga_add', d).done(function () {
      $('#modalCarga').modal('hide');
      notify(cargaEdit ? 'Carga modificada.' : 'Carga agregada.');
      cargarCargas();
    }).fail(function (m) { $('#modalCarga').modal('hide'); fail(m); });
  });
});
