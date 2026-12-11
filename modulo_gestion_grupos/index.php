<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SCE · Gestión de cargas</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<style>
  body { background:#f5f6f8; }
  .navbar-brand { cursor:pointer; }
  .menu-card { transition:border-color .15s; }
  .menu-card:hover { border-color:#007bff; }
  select[size] { font-size:.9rem; }
</style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark mb-4">
  <span class="navbar-brand" id="irMenu">SCE · Gestión de cargas</span>
</nav>

<div class="container pb-5">
  <div id="alertas"></div>

  <!-- MENÚ -->
  <section id="vMenu" class="vista">
    <div class="row">
      <div class="col-md-6 mb-3">
        <div class="card menu-card h-100"><div class="card-body d-flex flex-column">
          <h5 class="card-title">Gestionar carga de un alumno</h5>
          <p class="card-text text-muted">Consulte, agregue, cambie o elimine las materias asignadas a un alumno.</p>
          <button class="btn btn-primary mt-auto" data-vista="#vAlumno">Abrir</button>
        </div></div>
      </div>
      <div class="col-md-6 mb-3">
        <div class="card menu-card h-100"><div class="card-body d-flex flex-column">
          <h5 class="card-title">Gestionar asignaciones de docente</h5>
          <p class="card-text text-muted">Administre las cargas: docente, materia y grupo.</p>
          <button class="btn btn-primary mt-auto" data-vista="#vCargas">Abrir</button>
        </div></div>
      </div>
    </div>
  </section>

  <!-- CARGA DE UN ALUMNO -->
  <section id="vAlumno" class="vista d-none">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0">Carga de un alumno</h4>
      <button class="btn btn-outline-secondary btn-sm" data-vista="#vMenu">Volver al menú</button>
    </div>
    <form id="formAlumno" class="form-inline mb-3" autocomplete="off">
      <label class="mr-2" for="no_control">Número de control</label>
      <input type="text" class="form-control mr-2" id="no_control" maxlength="10" required>
      <button class="btn btn-primary" type="submit">Buscar alumno</button>
    </form>

    <div id="panelAlumno" class="d-none">
      <div class="card mb-3"><div class="card-body py-2">
        <strong id="alNombre"></strong> <span class="text-muted">(<span id="alNc"></span>)</span>
      </div></div>
      <div class="mb-2">
        <button class="btn btn-success" id="btnAddLista">Agregar asignación</button>
      </div>
      <div class="table-responsive bg-white border rounded">
        <table class="table table-sm table-hover mb-0">
          <thead class="thead-light"><tr>
            <th>ID lista</th><th>ID carga</th><th>Materia</th><th>Docente</th><th>Carrera</th><th>Semestre</th><th>Grupo</th><th></th>
          </tr></thead>
          <tbody id="tbLista"></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ASIGNACIONES DE DOCENTE -->
  <section id="vCargas" class="vista d-none">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0">Asignaciones de docente</h4>
      <button class="btn btn-outline-secondary btn-sm" data-vista="#vMenu">Volver al menú</button>
    </div>
    <div class="form-inline mb-2">
      <button class="btn btn-success mr-3" id="btnAddCarga">Agregar carga</button>
      <input type="search" class="form-control" id="filtroTabla" placeholder="Filtrar la lista…" style="min-width:260px">
    </div>
    <div class="table-responsive bg-white border rounded">
      <table class="table table-sm table-hover mb-0">
        <thead class="thead-light"><tr>
          <th>ID carga</th><th>Materia</th><th>Docente</th><th>Carrera</th><th>Semestre</th><th>Grupo</th><th></th>
        </tr></thead>
        <tbody id="tbCargas"></tbody>
      </table>
    </div>
  </section>
</div>

<!-- Modal: elegir carga (alumno) -->
<div class="modal fade" id="modalLista" tabindex="-1">
  <div class="modal-dialog modal-lg"><form class="modal-content" id="formLista">
    <div class="modal-header"><h5 class="modal-title" id="tituloLista"></h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
      <div class="form-group">
        <label for="filtroCarga">Buscar carga</label>
        <input type="search" class="form-control" id="filtroCarga" placeholder="Materia, docente, carrera, grupo…">
      </div>
      <div class="form-group mb-0">
        <label for="selCarga">Carga disponible <small class="text-muted">(ID | materia | docente | carrera | semestre | grupo)</small></label>
        <select class="form-control" id="selCarga" size="10"></select>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
      <button type="submit" class="btn btn-primary">Guardar</button>
    </div>
  </form></div>
</div>

<!-- Modal: agregar / modificar carga -->
<div class="modal fade" id="modalCarga" tabindex="-1">
  <div class="modal-dialog"><form class="modal-content" id="formCarga">
    <div class="modal-header"><h5 class="modal-title" id="tituloCarga"></h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
      <p class="text-muted" id="infoPeriodo">Periodo: <strong id="periodoActual"></strong></p>
      <div class="form-group"><label for="selMateria">Materia</label>
        <select class="form-control" id="selMateria" required></select></div>
      <div class="form-group"><label for="selGrupo">Grupo</label>
        <select class="form-control" id="selGrupo" required></select></div>
      <div class="form-group mb-0"><label for="selDocente">Docente</label>
        <select class="form-control" id="selDocente" required></select></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
      <button type="submit" class="btn btn-primary">Guardar</button>
    </div>
  </form></div>
</div>

<!-- Modal: confirmar eliminación -->
<div class="modal fade" id="modalConfirm" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-danger text-white"><h5 class="modal-title">Confirmar eliminación</h5>
      <button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
      <p><strong>Esta es una operación delicada.</strong> Asegúrese de que desea continuar; no se puede deshacer.</p>
      <p class="mb-0" id="confMsg"></p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
      <button type="button" class="btn btn-danger" id="btnConfirmar">Sí, eliminar</button>
    </div>
  </div></div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="app.js"></script>
</body>
</html>
