<?php
// MVC_Estancia/config/index.php

/* ===== Carga de dependencias ===== */
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/db_connection.php';
// config/index.php
// config/index.php
// ... otros require de controladores ...
$ctlFile = __DIR__ . '/../app/controllers/RespaldoController.php';
if (!file_exists($ctlFile)) {
    die('No encuentro RespaldoController en: ' . $ctlFile);
}
require_once $ctlFile;


require_once dirname(__DIR__) . '/app/controllers/AuthController.php';
require_once dirname(__DIR__) . '/app/controllers/UserController.php';
require_once dirname(__DIR__) . '/app/controllers/AlumnoController.php';
require_once dirname(__DIR__) . '/app/controllers/ProfesorController.php';
require_once dirname(__DIR__) . '/app/controllers/AdminController.php';


if (session_status() === PHP_SESSION_NONE) session_start();

/* ===== Instancias ===== */
$auth     = new AuthController($connection);
$users    = new UserController($connection);
$alumno   = new AlumnoController($connection);
$profesor = new ProfesorController($connection);
$admin    = new AdminController($connection);

/* ===== Routing ===== */
$action = $_GET['action'] ?? null;

/* Rutas públicas (sin sesión) */
$publicRoutes = ['login','doLogin','logout','register','doRegister'];

/* Guard de sesión */
if (empty($_SESSION['user']) && !in_array($action, $publicRoutes, true)) {
  header('Location: ?action=login'); exit;
}

/* Si ya hay sesión y no pasaron action → manda a su home */
if (!empty($_SESSION['user']) && $action === null) {
  $rol = $_SESSION['user']['rol'] ?? '';
  if ($rol === 'ADMIN')    { header('Location: ?action=admin.home'); exit; }
  if ($rol === 'PROFESOR') { header('Location: ?action=prof.home');  exit; }
  if ($rol === 'ALUMNO')   { header('Location: ?action=alu.home');   exit; }
  header('Location: ?action=login'); exit;
}

/* Valor por defecto */
if ($action === null) $action = 'login';

/* ===== Router principal ===== */
switch ($action) {
  /* ---------- Auth ---------- */
  case 'login':      $auth->showLogin();  break;
  case 'doLogin':    $auth->login();      break;
  case 'logout':     $auth->logout();     break;

  case 'register':   $auth->showRegister(); break;  // opcional
  case 'doRegister': $auth->doRegister();   break;  // opcional

  /* ---------- Dashboards ---------- */
  case 'admin.home':
  case 'admin.dashboard':  $admin->dashboard();   break;

  case 'prof.home':
  case 'prof.dashboard':   $profesor->dashboard(); break;

  case 'alu.home':
  case 'alumno.home':
  case 'alumno.dashboard': $alumno->dashboard();  break;
      case 'backup':
        if (session_status() === PHP_SESSION_NONE) session_start();
        // opcional: solo ADMIN
        if (empty($_SESSION['user']) || ($_SESSION['user']['rol'] ?? '') !== 'ADMIN') {
            header('Location:?action=login'); exit;
        }
        $ctrl = new RespaldoController($connection);
        $ctrl->realizarRespaldoBD();
        break;

 // ... instancias arriba ...
case 'usuarios':          $users->consultarUsuarios();           break; // listado
case 'usuario.nuevo':     $users->formNuevo();                   break; // GET alta
case 'usuario.guardar':   $users->insertUsuario();               break; // POST alta

case 'usuario.editar':    $users->formEditar((int)($_GET['id'] ?? 0)); break; // GET edición
case 'usuario.update':    $users->actualizarUsuario();           break; // POST edición

case 'usuario.desactivar':$users->toggleActivo((int)($_GET['id'] ?? 0), 0); break;
case 'usuario.activar':   $users->toggleActivo((int)($_GET['id'] ?? 0), 1); break;
case 'usuario.eliminar':  $users->eliminarUsuario((int)($_GET['id'] ?? 0)); break;
  /* ---------- Reportes (stubs) ---------- */
// --- REPORTES ADMIN ---
/* ---------- Reportes (Admin) ---------- */
case 'rep_profes':        $admin->repProfes();         break;
case 'rep_profes.xlsx':   $admin->repProfesXlsx();     break;

case 'rep_asig':          $admin->repAsignaturas();    break;
case 'rep_asig.xlsx':     $admin->repAsignaturasXlsx();break;

case 'rep_alumnos':       $admin->repAlumnos();        break;
case 'rep_alumnos.xlsx':  $admin->repAlumnosXlsx();    break;

case 'rep_alumnos.pdf':     (new AdminController($connection))->repAlumnosPdf();     break;
case 'rep_profes.pdf':      (new AdminController($connection))->repProfesPdf();      break;
case 'rep_asig.pdf':        (new AdminController($connection))->repAsignaturasPdf(); break;

case 'admin.asigs':      (new AdminController($connection))->asigs();     break;
case 'admin.asigs.add':  (new AdminController($connection))->asigsAdd();  break;
case 'admin.asigs.del':  (new AdminController($connection))->asigsDel();  break;

  /* ---------- Profesor ---------- */
  case 'prof.solicitudes': $profesor->solicitudes();   break;
  case 'prof.perfil':       $profesor->perfil();      break;
  case 'prof.perfil.save':  $profesor->perfilSave();  break;

  case 'prof.aceptar':     $profesor->aceptar();       break; // ?id=ID_SOL
  case 'prof.rechazar':    $profesor->rechazar();      break; // ?id=ID_SOL
  case 'prof.asigs':        $profesor->misAsignaturas();      break;
  case 'prof.asigs.add':    $profesor->agregarAsignatura();   break;
  case 'prof.asigs.del':    $profesor->eliminarAsignatura();  break;
  case 'prof.asigs.newcat': $profesor->crearAsignaturaCatalogo(); break;
  /* ---------- Profesor: horario PDF ---------- */
case 'prof.horario':        $profesor->horario();        break; // página para subir/ver
case 'prof.horario.save':   $profesor->horarioSave();    break; // POST file
case 'prof.horario.del': $profesor->horarioDelete();  break; // eliminar/reemplazar
/* ---------- Profesor: Seguimiento ---------- */

case 'prof.seguimiento':          $profesor->seguimiento();      break; // listado + filtros
case 'prof.seguimiento.edit':     $profesor->segEditar();        break; // form de captura
case 'prof.seguimiento.save':     $profesor->seguimientoSave();       break; // POST guardar detalle
case 'prof.seguimiento.estado':   $profesor->segEstado();        break; // cambio rápido de estatus
// ---------- Seguimiento: exportar a Excel ----------
case 'prof.seg.export':
    $profesor->exportSeguimientoExcel((int)($_GET['id'] ?? 0));
    break;



/* ---------- Ver horario (alumno/profe/admin) ---------- */
case 'horario.ver':         $profesor->verHorario();     break; // ?id=ID_PROF

/* ---------- Alumno: listado de horarios ---------- */
case 'alu.horarios':        $alumno->horariosProfesores(); break;
case 'alu.horario.ver':   $alumno->verHorarioProfesor(); break;   // detalle (embed pdf)




  /* ---------- Alumno ---------- */
  case 'alu.profesores':  $alumno->profesoresPorAsignatura();  break; // AJAX: ?id_asignatura=#
  case 'alu.asignaturas':  $alumno->asignaturasPorProfesor(); break; // AJAX: ?id_profesor=#
  case 'alu.guardar':      $alumno->guardar();               break; // POST form
  case 'alu.perfil':       $alumno->perfil();                break;
  case 'alu.historial':    $alumno->historial();             break;
  // ...
case 'alu.home':
case 'alumno.home':
case 'alumno.dashboard': $alumno->dashboard();  break;

case 'alu.nueva':        $alumno->nueva();               break; // GET form
case 'api.profesores':   $alumno->apiProfesoresPorAsignatura(); break; // JSON para combo
case 'alu.nueva.save':   $alumno->nuevaSave();           break; // POST guardar
case 'alu.cancelar':
    require_once '../app/controllers/AlumnoController.php';
    $ctl = new AlumnoController($connection);
    $id = (int)($_GET['id'] ?? 0);
    $f  = $_GET['f'] ?? 'ALL';              // para regresar con el mismo filtro
    $ctl->cancelarSolicitud($id, $f);
    break;
/* ---------- Alumno: solicitudes y perfil ---------- */
case 'alu.solicitudes':       $alumno->solicitudes();        break; // listado
case 'alu.solicitud.cancel':  $alumno->cancelarSolicitud();   break; // cancelar PENDIENTE

case 'alu.perfil':            $alumno->perfil();              break; // ver/editar
case 'alu.perfil.save':       $alumno->perfilSave();          break; // POST guardar

// ...

  /* Alumno: nueva solicitud */
              break; // muestra form
    case 'api.profesores':   $alumno->apiProfesoresPorAsignatura(); break; // JSON para el combo de profe
    case 'alu.nueva.save':   $alumno->nuevaSave();               break; // guarda en DB


  /* ---------- Default ---------- */
  default:
    if (!empty($_SESSION['user']['rol'])) {
      $r = $_SESSION['user']['rol'];
      header('Location: ?action=' . ($r==='ADMIN' ? 'admin.home' : ($r==='PROFESOR' ? 'prof.home' : 'alu.home')));
      exit;
    }
    header('Location: ?action=login'); exit;
}
