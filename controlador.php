<?php
require_once('conexion.php');
$obj = new OperacionesBd;

$controla = $_GET['controla'] ?? '';
$opcion = $_GET['opcion'] ?? '';
$accion = $_GET['accion'] ?? '';

// Bloquear navegación directa en la barra de direcciones del navegador
$esNavegacionDirecta = (($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'navigate')
    || (($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'document');
if ($esNavegacionDirecta) {
    header('Location: index.html');
    exit;
}

// Solo el formulario de login (1,1), validación de credenciales (2,15) y cierre de sesión (2,21) son públicos
$esRutaPublica = ($controla == 1 && $opcion == 1)
    || ($controla == 2 && ($opcion == 15 || $opcion == 21));

if ($controla == 1 && $opcion == 1) {
    // Al mostrar la pantalla de login, asegurar que no quede una sesión previa activa
    $_SESSION = [];
}

$esPeticionAjax = in_array($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '', ['cors', 'same-origin'], true)
    || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

if (!$esRutaPublica) {
    $obj->exigirSesion($esPeticionAjax);

    // Control de acceso por rol (RBAC) sin alterar el flujo de cada perfil
    if ($controla == 1) {
        $rolesVistas = [
            2  => ['Administrador'],
            3  => ['Administrador'],
            4  => ['Administrador'],
            5  => ['Empleado'],
            6  => ['Cliente'],
            7  => ['Administrador', 'Empleado'],
            8  => ['Administrador', 'Empleado'],
            9  => ['Administrador', 'Empleado'],
            10 => ['Cliente'],
            11 => ['Administrador', 'Empleado'],
            12 => ['Administrador', 'Empleado'],
            13 => ['Administrador', 'Empleado', 'Cliente'],
            14 => ['Administrador', 'Empleado'],
            15 => ['Administrador'],
            16 => ['Cliente'],
            17 => ['Cliente'],
            18 => ['Administrador'],
            19 => ['Administrador'],
            20 => ['Administrador']
        ];
        if (isset($rolesVistas[intval($opcion)])) {
            $obj->exigirRol($rolesVistas[intval($opcion)], $esPeticionAjax);
        }
    } elseif ($controla == 2) {
        $opInt = intval($opcion);
        $accInt = intval($accion);
        if ($opInt === 16) {
            // accion=5 (consulta pública de cuenta bancaria admin para QR) es accesible a todos los logueados; el resto solo Admin
            if ($accInt !== 5) {
                $obj->exigirRol(['Administrador'], $esPeticionAjax);
            }
        } elseif ($opInt === 17) {
            // accion=4 lista artículos (catálogo cliente y tabla admin/empleado); CRUD solo Admin/Empleado
            if ($accInt !== 4) {
                $obj->exigirRol(['Administrador', 'Empleado'], $esPeticionAjax);
            }
        } elseif ($opInt === 18) {
            $obj->exigirRol(['Administrador', 'Empleado'], $esPeticionAjax);
        } elseif ($opInt === 19) {
            if (in_array($accInt, [30, 31], true)) {
                $obj->exigirRol(['Administrador'], $esPeticionAjax);
            } elseif (in_array($accInt, [1, 2, 3, 4, 5, 6, 7, 11, 26, 27], true)) {
                $obj->exigirRol(['Administrador', 'Empleado'], $esPeticionAjax);
            }
        } elseif ($opInt === 20) {
            $obj->exigirRol(['Administrador'], $esPeticionAjax);
        }
    }

    // Liberar el bloqueo de sesión en rutas de solo lectura para no bloquear peticiones AJAX concurrentes
    session_write_close();
}

switch($controla){
    case 1: $obj -> vistas(); break;
    case 2: $obj -> modelo(); break;
    default:
        header('Location: index.html');
        exit;
}
?>
