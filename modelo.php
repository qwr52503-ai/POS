<?php
// Evitar acceso directo por URL a modelo.php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    header('Location: index.html');
    exit;
}
include_once('conexion.php');
$opcion = $_GET['opcion'] ?? '';
switch($opcion){
    case 15: validacionLogin($this);break;
    case 16: crudUsuarios($this); break;
    case 17: crudArticulos($this); break;
    case 18: crudCompras($this); break;
    case 19: crudVentas($this); break;
    case 20: crudReportes($this); break;
    case 21: cerrarSesionServidor(); break;
}

function cerrarSesionServidor(){
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["success" => true]);
}

function validacionLogin($obj){
    $emaillocal = 'Mingo@gmail.com';
    $passwordlocal = 'Mingo21@';
    $email = $_POST['correo'] ?? '';
    $password = $_POST['password'] ?? '';

    // 1. Validar usuario local admin
    if($emaillocal == $email && $passwordlocal == $password){
       session_regenerate_id(true);
       $_SESSION['usuario_autenticado'] = true;
       $_SESSION['usuario_id'] = 1;
       $_SESSION['usuario_rol'] = "Administrador";
       $_SESSION['usuario_nombre'] = "Administrador Local";
       echo json_encode([
           "success" => true,
           "titulo" => "Validacion",
           "mensaje" => "Credenciales correctas",
           "icono" => "success",
           "rol" => "Administrador",
           "nombre" => "Administrador Local",
           "id" => 1
       ]);
       return;
    }

    // 2. Validar usuarios de base de datos según su rol usando consulta preparada
    $filas = $obj->exportardatos(
        "SELECT id, rol, nombre, ap, am, correo FROM usuarios WHERE correo = ? AND password = ? LIMIT 1",
        "ss",
        [$email, $password]
    );

    if(!empty($filas)){
        $usuario = $filas[0];
        $rol = $usuario['rol'];
        session_regenerate_id(true);
        $_SESSION['usuario_autenticado'] = true;
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_rol'] = $rol;
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        echo json_encode([
            "success" => true,
            "titulo" => "Validacion",
            "mensaje" => "Credenciales correctas",
            "icono" => "success",
            "rol" => $rol,
            "nombre" => $usuario['nombre'],
            "id" => $usuario['id']
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "titulo" => "Validacion",
            "mensaje" => "Credenciales incorrectas",
            "icono" => "error"
        ]);
    }
}

function validarFechaVencimientoMesAnio($fecha){
    $fecha = trim((string)$fecha);
    if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $fecha, $m)) {
        return ["valida" => false, "mensaje" => "La fecha de vencimiento debe tener formato válido de mes y año (AAAA-MM)."];
    }
    $anio = intval($m[1]);
    $mes = intval($m[2]);
    $anioActual = intval(date('Y'));
    $mesActual = intval(date('m'));

    if ($anio < $anioActual || ($anio === $anioActual && $mes < $mesActual)) {
        return ["valida" => false, "mensaje" => "La tarjeta está vencida. El mes y año deben ser iguales o posteriores a la fecha actual."];
    }
    if ($anio > $anioActual + 20) {
        return ["valida" => false, "mensaje" => "El año de vencimiento no es válido."];
    }
    return ["valida" => true, "mensaje" => ""];
}

function crudUsuarios($obj){
    $accion = $_GET['accion'] ?? '';
    switch($accion){
        case 1:
            $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
            $rol = trim($_POST['rol'] ?? '');
            $nombre = trim($_POST['nombre'] ?? '');
            $ap = trim($_POST['ap'] ?? '');
            $am = trim($_POST['am'] ?? '');
            $sexo = trim($_POST['sexo'] ?? '');
            $correo = trim($_POST['correo'] ?? '');
            $password = trim($_POST['password'] ?? '');
            if($id > 0){
                $sql = "UPDATE usuarios SET rol=?, nombre=?, ap=?, am=?, sexo=?, correo=?, password=? WHERE id=?";
                $obj->actualizardatos($sql, "sssssssi", [$rol, $nombre, $ap, $am, $sexo, $correo, $password, $id]);
            }else{
                $sql = "INSERT INTO usuarios(rol,nombre,ap,am,sexo,correo,password) VALUES(?,?,?,?,?,?,?)";
                $obj->guardardatos($sql, "sssssss", [$rol, $nombre, $ap, $am, $sexo, $correo, $password]);
            }
            break;
        case 2:
            $id = intval($_GET['id'] ?? 0);
            $sql = "SELECT id, rol, nombre, ap, am, sexo, correo, password FROM usuarios WHERE id = ?";
            $obj->mostrardatos($sql, "i", [$id]);
            break;
        case 3:
            $id = intval($_GET['id'] ?? 0);
            $sql = "DELETE FROM usuarios WHERE id = ?";
            $obj->eliminardatos($sql, "i", [$id]);
            break;
        case 4:
            $sql = "SELECT id, rol, nombre, ap, am, sexo, correo, CONCAT(nombre,' ',ap,' ',am) as nom_completo FROM usuarios";
            $obj->consultardatos($sql);
            break;
        // Consultar tarjeta y clave bancaria del administrador
        case 5:
            header('Content-Type: application/json; charset=utf-8');
            $cuenta = null;
            if (($_SESSION['usuario_rol'] ?? '') === 'Administrador' && !empty($_SESSION['usuario_id'])) {
                $idAdminLog = intval($_SESSION['usuario_id']);
                $resOwn = $obj->exportardatos(
                    "SELECT id, id_usuario, numero_tarjeta, clabe_bancaria, banco, titular, fecha_vencimiento
                     FROM tarjetas_usuario
                     WHERE tipo = 'Cuenta_Admin' AND id_usuario = ? AND numero_tarjeta <> '' AND clabe_bancaria <> ''
                     ORDER BY id DESC LIMIT 1",
                    "i",
                    [$idAdminLog]
                );
                if (!empty($resOwn)) $cuenta = $resOwn[0];
            }
            if ($cuenta === null) {
                $res = $obj->exportardatos(
                    "SELECT id, id_usuario, numero_tarjeta, clabe_bancaria, banco, titular, fecha_vencimiento
                     FROM tarjetas_usuario
                     WHERE tipo = 'Cuenta_Admin' AND numero_tarjeta <> '' AND clabe_bancaria <> ''
                     ORDER BY id DESC LIMIT 1"
                );
                if (!empty($res)) $cuenta = $res[0];
            }
            echo json_encode([
                "success" => true,
                "registrada" => ($cuenta !== null),
                "cuenta" => $cuenta
            ], JSON_UNESCAPED_UNICODE);
            break;
        // Registrar o editar tarjeta y clave bancaria del administrador
        case 6:
            header('Content-Type: application/json; charset=utf-8');
            if (($_SESSION['usuario_rol'] ?? '') !== 'Administrador') {
                echo json_encode(["success" => false, "titulo" => "Acceso denegado", "mensaje" => "Solo el administrador puede gestionar la cuenta bancaria.", "icono" => "error"], JSON_UNESCAPED_UNICODE);
                break;
            }
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            $titular = trim($_POST['titular'] ?? '');
            $numero_tarjeta = preg_replace('/\s+/', '', trim($_POST['numero_tarjeta'] ?? ''));
            $clabe_bancaria = preg_replace('/\s+/', '', trim($_POST['clabe_bancaria'] ?? ''));
            $banco = trim($_POST['banco'] ?? '');
            $fecha_vencimiento = trim($_POST['fecha_vencimiento'] ?? '');
            $id_usuario = intval($_SESSION['usuario_id'] ?? $_POST['id_usuario'] ?? 0);

            if ($id_usuario <= 0) {
                echo json_encode(["success" => false, "titulo" => "Sesión inválida", "mensaje" => "No se pudo identificar el usuario administrador logueado.", "icono" => "error"], JSON_UNESCAPED_UNICODE);
                break;
            }
            if (empty($titular) || empty($banco)) {
                echo json_encode(["success" => false, "titulo" => "Campos incompletos", "mensaje" => "Debes ingresar el titular y el banco.", "icono" => "warning"], JSON_UNESCAPED_UNICODE);
                break;
            }
            if (!ctype_digit($numero_tarjeta) || strlen($numero_tarjeta) !== 16) {
                echo json_encode(["success" => false, "titulo" => "Tarjeta inválida", "mensaje" => "El número de tarjeta debe contener exactamente 16 dígitos numéricos.", "icono" => "warning"], JSON_UNESCAPED_UNICODE);
                break;
            }
            if (!ctype_digit($clabe_bancaria) || strlen($clabe_bancaria) !== 18) {
                echo json_encode(["success" => false, "titulo" => "Clave bancaria inválida", "mensaje" => "La CLABE interbancaria debe contener exactamente 18 dígitos numéricos.", "icono" => "warning"], JSON_UNESCAPED_UNICODE);
                break;
            }
            $revFecha = validarFechaVencimientoMesAnio($fecha_vencimiento);
            if (!$revFecha["valida"]) {
                echo json_encode(["success" => false, "titulo" => "Fecha inválida", "mensaje" => $revFecha["mensaje"], "icono" => "warning"], JSON_UNESCAPED_UNICODE);
                break;
            }

            // Verificar si el administrador logueado ya tiene cuenta registrada
            if ($id <= 0) {
                $resExiste = $obj->exportardatos(
                    "SELECT id FROM tarjetas_usuario WHERE tipo = 'Cuenta_Admin' AND id_usuario = ? ORDER BY id DESC LIMIT 1",
                    "i",
                    [$id_usuario]
                );
                if (!empty($resExiste)) {
                    $id = intval($resExiste[0]['id']);
                }
            }

            if ($id > 0) {
                $sql = "UPDATE tarjetas_usuario
                        SET numero_tarjeta = ?, clabe_bancaria = ?, banco = ?, titular = ?, fecha_vencimiento = ?, id_usuario = ?
                        WHERE id = ? AND tipo = 'Cuenta_Admin'";
                $obj->actualizardatos($sql, "sssssii", [$numero_tarjeta, $clabe_bancaria, $banco, $titular, $fecha_vencimiento, $id_usuario, $id]);
            } else {
                $sql = "INSERT INTO tarjetas_usuario (id_usuario, numero_tarjeta, clabe_bancaria, banco, titular, fecha_vencimiento, tipo)
                        VALUES (?, ?, ?, ?, ?, ?, 'Cuenta_Admin')";
                $obj->guardardatos($sql, "isssss", [$id_usuario, $numero_tarjeta, $clabe_bancaria, $banco, $titular, $fecha_vencimiento]);
            }
            break;
    }
}

function crudArticulos($obj){
    $accion = $_GET['accion'] ?? '';
    switch($accion){
        case 1:
            $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
            $barra = trim($_POST['barra'] ?? '');
            $articulo = trim($_POST['articulo'] ?? '');
            $precio = floatval($_POST['precio'] ?? 0);
            $existencia = isset($_POST['existencia']) ? intval($_POST['existencia']) : 0;
            $precio_compra = isset($_POST['precio_compra']) && $_POST['precio_compra'] !== '' ? floatval($_POST['precio_compra']) : 0;
            $categoria = trim($_POST['categoria'] ?? '');
            $marca = trim($_POST['marca'] ?? '');
            $caducidad = trim($_POST['caducidad'] ?? '');
            if($id > 0){
                $sql = "UPDATE articulos SET barra=?, articulo=?, precio=?, existencia=?, categoria=?, marca=?, caducidad=? WHERE id=?";
                $obj->actualizardatos($sql, "ssdisssi", [$barra, $articulo, $precio, $existencia, $categoria, $marca, $caducidad, $id]);
            }else{
                if($existencia > 0){
                    if($precio_compra <= 0){
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(["success" => false, "titulo" => "Error", "mensaje" => "Debe ingresar un precio de compra mayor a 0 cuando hay existencia inicial", "icono" => "warning"], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $conexion = $obj->conexion();
                    mysqli_begin_transaction($conexion);
                    try {
                        // Se registra con existencia 0 porque el trigger 'llenar_stock' en compras sumará la existencia inicial
                        $stmtArt = mysqli_prepare($conexion, "INSERT INTO articulos(barra, articulo, precio, categoria, marca, existencia, caducidad) VALUES(?, ?, ?, ?, ?, 0, ?)");
                        mysqli_stmt_bind_param($stmtArt, "ssdsss", $barra, $articulo, $precio, $categoria, $marca, $caducidad);
                        if(!mysqli_stmt_execute($stmtArt)){
                            throw new Exception(mysqli_error($conexion));
                        }
                        $id_nuevo = mysqli_insert_id($conexion);
                        mysqli_stmt_close($stmtArt);

                        $fecha = date('Y-m-d');
                        $totalCompra = $existencia * $precio_compra;
                        $stmtComp = mysqli_prepare($conexion, "INSERT INTO compras(cantidad, precio_compra, fecha, total, id_articulo) VALUES(?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($stmtComp, "idsdi", $existencia, $precio_compra, $fecha, $totalCompra, $id_nuevo);
                        if(!mysqli_stmt_execute($stmtComp)){
                            throw new Exception(mysqli_error($conexion));
                        }
                        mysqli_stmt_close($stmtComp);

                        mysqli_commit($conexion);
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(["success" => true, "titulo" => "Guardado", "mensaje" => "Registro guardado correctamente", "icono" => "success"], JSON_UNESCAPED_UNICODE);
                    } catch (Exception $e) {
                        mysqli_rollback($conexion);
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(["success" => false, "titulo" => "Error", "mensaje" => "No se pudo guardar: " . $e->getMessage(), "icono" => "error"], JSON_UNESCAPED_UNICODE);
                    }
                }else{
                    $sql = "INSERT INTO articulos(barra, articulo, precio, categoria, marca, existencia, caducidad) VALUES(?, ?, ?, ?, ?, 0, ?)";
                    $obj->guardardatos($sql, "ssdsss", [$barra, $articulo, $precio, $categoria, $marca, $caducidad]);
                }
            }
            break;
        case 2:
            $id = intval($_GET['id'] ?? 0);
            $sql = "SELECT id, barra, articulo, precio, categoria, marca, existencia, caducidad FROM articulos WHERE id = ?";
            $obj->mostrardatos($sql, "i", [$id]);
            break;
        case 3:
            $id = intval($_GET['id'] ?? 0);
            $sql = "DELETE FROM articulos WHERE id = ?";
            $obj->eliminardatos($sql, "i", [$id]);
            break;
        case 4:
            $sql = "SELECT a.id, a.barra, a.articulo, a.precio, a.categoria, a.marca, a.existencia, a.caducidad,
                           COALESCE(SUM(ad.cantidad), 0) AS defectuosos,
                           (SELECT c.precio_compra
                            FROM compras c
                            WHERE c.id_articulo = a.id
                            ORDER BY c.fecha DESC, c.id DESC
                            LIMIT 1) AS precio_compra
                    FROM articulos a
                    LEFT JOIN articulos_defectuosos ad ON a.id = ad.id_articulo
                    GROUP BY a.id, a.barra, a.articulo, a.precio, a.categoria, a.marca, a.existencia, a.caducidad";
            $obj->consultardatos($sql);
            break;
    }
}

function crudCompras($obj){
    $accion = $_GET['accion'] ?? '';
    switch($accion){
        case 1:
            $id_articulo = intval($_POST['id_articulo'] ?? 0);
            $cantidad = intval($_POST['cantidad'] ?? 0);
            $precio_compra = floatval($_POST['precio_compra'] ?? 0);
            if ($id_articulo <= 0 || $cantidad <= 0 || $precio_compra <= 0) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(["success" => false, "titulo" => "Error", "mensaje" => "Cantidad y precio de compra deben ser mayores a 0", "icono" => "warning"], JSON_UNESCAPED_UNICODE);
                break;
            }
            $fecha = date('Y-m-d');
            $total = $cantidad * $precio_compra;
            $sql = "INSERT INTO compras(cantidad, precio_compra, fecha, total, id_articulo) VALUES(?, ?, ?, ?, ?)";
            $obj->guardardatos($sql, "idsdi", [$cantidad, $precio_compra, $fecha, $total, $id_articulo]);
            break;
        case 4:
            $id = intval($_GET["id"] ?? 0);
            $sql = "SELECT id, articulo FROM articulos WHERE id = ?";
            $obj->mostrardatos($sql, "i", [$id]);
            break;
    }
}
function registrarNotificacionReembolso($conexion, $iddevolucion, $idDetalle, $montoReembolso, $esCambio = false){
    $montoReembolso = round(floatval($montoReembolso), 2);
    if ($montoReembolso <= 0) {
        return ["reembolso" => false, "mensaje" => "", "clabe_cliente" => "", "banco_cliente" => "", "metodopago" => "1"];
    }

    $idDetInt = intval($idDetalle);
    $stmtInfo = mysqli_prepare(
        $conexion,
        "SELECT v.id as folio_venta, v.metodopago, v.clabe_cliente, v.banco_cliente, v.id_usuario as id_cliente,
                a.articulo
         FROM descripcionventa dv
         INNER JOIN venta v ON dv.id_venta = v.id
         INNER JOIN articulos a ON dv.id_articulo = a.id
         WHERE dv.id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtInfo, "i", $idDetInt);
    mysqli_stmt_execute($stmtInfo);
    $resInfo = mysqli_stmt_get_result($stmtInfo);
    $info = ($resInfo && mysqli_num_rows($resInfo) > 0) ? mysqli_fetch_assoc($resInfo) : null;
    mysqli_stmt_close($stmtInfo);

    $folio = $info['folio_venta'] ?? '';
    $articulo = $info['articulo'] ?? 'artículo';
    $metPago = strval($info['metodopago'] ?? '1');
    $clabeCli = trim($info['clabe_cliente'] ?? '');
    $bancoCli = trim($info['banco_cliente'] ?? '');
    $idCliente = intval($info['id_cliente'] ?? 0);
    $concepto = $esCambio ? "saldo a favor por cambio de producto" : "devolución";

    if ($metPago === '4' && !empty($clabeCli)) {
        $mensaje = "Se realizó el regreso de $" . number_format($montoReembolso, 2) . " a tu cuenta $bancoCli (CLABE $clabeCli) por $concepto del pedido #$folio ($articulo).";
    } else {
        $mensaje = "Se realizó el regreso de dinero de $" . number_format($montoReembolso, 2) . " por $concepto del pedido #$folio ($articulo).";
    }

    $idDevInt = intval($iddevolucion);
    if ($idCliente > 0) {
        $stmtUpdNotif = mysqli_prepare(
            $conexion,
            "UPDATE devolucion
             SET monto_reembolso = ?, reembolso_realizado = 1, notificacion_leida = 0, mensaje_notificacion = ?, id_usuario = ?
             WHERE iddevolucion = ?"
        );
        mysqli_stmt_bind_param($stmtUpdNotif, "dsii", $montoReembolso, $mensaje, $idCliente, $idDevInt);
    } else {
        $stmtUpdNotif = mysqli_prepare(
            $conexion,
            "UPDATE devolucion
             SET monto_reembolso = ?, reembolso_realizado = 1, notificacion_leida = 0, mensaje_notificacion = ?
             WHERE iddevolucion = ?"
        );
        mysqli_stmt_bind_param($stmtUpdNotif, "dsi", $montoReembolso, $mensaje, $idDevInt);
    }
    mysqli_stmt_execute($stmtUpdNotif);
    mysqli_stmt_close($stmtUpdNotif);

    return [
        "reembolso" => true,
        "mensaje" => $mensaje,
        "clabe_cliente" => $clabeCli,
        "banco_cliente" => $bancoCli,
        "metodopago" => $metPago
    ];
}

function crudVentas($obj){
    $accion = $_GET["accion"] ?? "";
    $idSesionActual = intval($_SESSION['usuario_id'] ?? 0);
    switch($accion){
        //buscar por código exacto o parcial
        case 1:
            $buscar = trim($_GET["buscar"] ?? "");
            $sql = "SELECT id, articulo, precio, existencia, barra FROM articulos WHERE id = ? OR barra LIKE ?";
            $obj->mostrardatos($sql, "ss", [$buscar, "%$buscar%"]);
            break;
        //insertar detalle venta en POS con validación de stock y savepoint
        case 2:
            header('Content-Type: application/json; charset=utf-8');
            $idarticulo = intval($_POST["id"] ?? 0);
            $cantidad = intval($_POST["cantidad"] ?? 0);

            if ($idarticulo <= 0 || $cantidad <= 0) {
                echo json_encode(["success" => false, "titulo" => "Cantidad inválida", "mensaje" => "La cantidad debe ser un número entero mayor a 0.", "icono" => "warning"], JSON_UNESCAPED_UNICODE);
                break;
            }

            $artRows = $obj->exportardatos("SELECT id, articulo, precio, existencia FROM articulos WHERE id = ? LIMIT 1", "i", [$idarticulo]);
            if (empty($artRows)) {
                echo json_encode(["success" => false, "titulo" => "No encontrado", "mensaje" => "El artículo seleccionado no existe.", "icono" => "error"], JSON_UNESCAPED_UNICODE);
                break;
            }
            $precioReal = floatval($artRows[0]['precio']);
            $existenciaDisp = intval($artRows[0]['existencia']);

            // Considerar cantidad ya agregada en proceso por este cajero
            $enProc = $obj->exportardatos(
                "SELECT COALESCE(SUM(cantidad), 0) AS cant_proc FROM descripcionventa WHERE id_articulo = ? AND estado = 'proceso' AND (id_usuario = ? OR id_usuario IS NULL)",
                "ii",
                [$idarticulo, $idSesionActual]
            );
            $yaEnProceso = intval($enProc[0]['cant_proc'] ?? 0);

            if (($cantidad + $yaEnProceso) > $existenciaDisp) {
                echo json_encode([
                    "success" => false,
                    "titulo" => "Stock insuficiente",
                    "mensaje" => "Existencia insuficiente para '{$artRows[0]['articulo']}'. Disponible: $existenciaDisp, solicitado acumulado: " . ($cantidad + $yaEnProceso) . ".",
                    "icono" => "warning"
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            $subtotal = round($cantidad * $precioReal, 2);
            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);

            $savepointName = "sp_detalle_" . time() . "_" . rand(100, 999);
            mysqli_query($conexion, "SAVEPOINT $savepointName");

            $stmt = mysqli_prepare($conexion, "INSERT INTO descripcionventa(cantidad, subtotal, id_articulo, id_venta, estado, id_usuario) VALUES(?, ?, ?, NULL, 'proceso', ?)");
            mysqli_stmt_bind_param($stmt, "idii", $cantidad, $subtotal, $idarticulo, $idSesionActual);

            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_close($stmt);
                mysqli_commit($conexion);
                echo json_encode(["success" => true, "total" => $subtotal, "savepoint" => $savepointName]);
            } else {
                $err = mysqli_error($conexion);
                mysqli_stmt_close($stmt);
                mysqli_query($conexion, "ROLLBACK TO SAVEPOINT $savepointName");
                mysqli_rollback($conexion);
                echo json_encode(["success" => false, "titulo" => "Error", "mensaje" => "Error al insertar detalle: " . $err, "icono" => "error"], JSON_UNESCAPED_UNICODE);
            }
            break;
        //consultar detalle en proceso del cajero actual
        case 3:
            $sql = "SELECT dv.id as idD, a.articulo, a.precio, dv.cantidad, dv.subtotal
                    FROM articulos a
                    INNER JOIN descripcionventa dv ON a.id = dv.id_articulo
                    WHERE dv.estado = 'proceso' AND (dv.id_usuario = ? OR dv.id_usuario IS NULL)";
            $obj->consultardatos($sql, "i", [$idSesionActual]);
            break;
        //buscar artículos en POS (consulta preparada, hasta 10 resultados)
        case 4:
            $valor = trim($_GET["valor"] ?? "");
            $like = "%$valor%";
            $sql = "SELECT id, articulo, precio, existencia FROM articulos WHERE articulo LIKE ? OR barra LIKE ? LIMIT 10";
            $obj->consultardatos($sql, "ss", [$like, $like]);
            break;
        //aceptar venta POS (commit)
        case 5:
            header('Content-Type: application/json; charset=utf-8');
            $metPago = strval($_POST["mPago"] ?? "0");
            $cliente = isset($_POST["cliente"]) ? trim($_POST["cliente"]) : "";
            $folioTransferencia = isset($_POST["folio_transferencia"]) ? trim($_POST["folio_transferencia"]) : "";
            $confirmarTransferencia = ($_POST["confirmar_transferencia"] ?? "") === "1";

            if (!in_array($metPago, ['1', '2', '3', '4'], true)) {
                echo json_encode(["success" => false, "mensaje" => "Selecciona un método de pago válido."], JSON_UNESCAPED_UNICODE);
                break;
            }
            if ($metPago === '2' || $metPago === '3') {
                $revFecha = validarFechaVencimientoMesAnio($_POST["fecha"] ?? "");
                if (!$revFecha["valida"]) {
                    echo json_encode(["success" => false, "mensaje" => $revFecha["mensaje"]], JSON_UNESCAPED_UNICODE);
                    break;
                }
            } elseif ($metPago === '4') {
                if (!$confirmarTransferencia) {
                    echo json_encode(["success" => false, "mensaje" => "Debes confirmar que se recibió el pago por transferencia."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                if (empty($folioTransferencia)) {
                    echo json_encode(["success" => false, "mensaje" => "Debes ingresar el folio de la transferencia."], JSON_UNESCAPED_UNICODE);
                    break;
                }
            }

            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);

            try {
                // Verificar que existan artículos en proceso y validar existencias reales
                $stmtDet = mysqli_prepare(
                    $conexion,
                    "SELECT dv.id, dv.id_articulo, dv.cantidad, a.articulo, a.precio, a.existencia
                     FROM descripcionventa dv
                     INNER JOIN articulos a ON a.id = dv.id_articulo
                     WHERE dv.estado = 'proceso' AND (dv.id_usuario = ? OR dv.id_usuario IS NULL)"
                );
                mysqli_stmt_bind_param($stmtDet, "i", $idSesionActual);
                mysqli_stmt_execute($stmtDet);
                $resDet = mysqli_stmt_get_result($stmtDet);
                $items = $resDet ? mysqli_fetch_all($resDet, MYSQLI_ASSOC) : [];
                mysqli_stmt_close($stmtDet);

                if (empty($items)) {
                    throw new Exception("No hay artículos en la venta para cobrar.");
                }

                $acumArt = [];
                $totalBase = 0.0;
                foreach ($items as $it) {
                    $aid = intval($it['id_articulo']);
                    $acumArt[$aid] = ($acumArt[$aid] ?? 0) + intval($it['cantidad']);
                    if ($acumArt[$aid] > intval($it['existencia'])) {
                        throw new Exception("Stock insuficiente para '{$it['articulo']}' (disponible: {$it['existencia']}).");
                    }
                    $totalBase += floatval($it['precio']) * intval($it['cantidad']);
                }

                $totalFinal = round($totalBase, 2);
                if ($metPago === '3' && isset($_POST["totalC"]) && floatval($_POST["totalC"]) >= $totalBase) {
                    $totalFinal = round(floatval($_POST["totalC"]), 2);
                }

                $clienteParam = !empty($cliente) ? $cliente : null;
                $folioParam = !empty($folioTransferencia) ? $folioTransferencia : null;

                $stmtIns = mysqli_prepare(
                    $conexion,
                    "INSERT INTO venta(total, metodopago, fecharegistro, cliente, folio_transferencia, estado) VALUES(?, ?, NOW(), ?, ?, 'finalizado')"
                );
                mysqli_stmt_bind_param($stmtIns, "dsss", $totalFinal, $metPago, $clienteParam, $folioParam);
                if (!mysqli_stmt_execute($stmtIns)) {
                    throw new Exception("No se pudo guardar la venta: " . mysqli_error($conexion));
                }
                $idventa = mysqli_insert_id($conexion);
                mysqli_stmt_close($stmtIns);

                $stmtUpd = mysqli_prepare(
                    $conexion,
                    "UPDATE descripcionventa SET id_venta = ?, estado = 'finalizado' WHERE estado = 'proceso' AND (id_usuario = ? OR id_usuario IS NULL)"
                );
                mysqli_stmt_bind_param($stmtUpd, "ii", $idventa, $idSesionActual);
                if (!mysqli_stmt_execute($stmtUpd)) {
                    throw new Exception("No se pudieron actualizar los detalles: " . mysqli_error($conexion));
                }
                mysqli_stmt_close($stmtUpd);

                mysqli_commit($conexion);
                echo json_encode(["success" => true, "idventa" => $idventa, "total" => $totalFinal], JSON_UNESCAPED_UNICODE);
            } catch (Exception $e) {
                mysqli_rollback($conexion);
                echo json_encode(["success" => false, "mensaje" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            }
            break;
        //eliminar detalle de venta con transaccion y savepoint
        case 6:
            header('Content-Type: application/json; charset=utf-8');
            $id = intval($_GET["id"] ?? 0);
            $conexion = $obj->conexion();

            mysqli_begin_transaction($conexion);
            $savepointDelete = "sp_eliminar_" . time() . "_" . rand(100, 999);
            mysqli_query($conexion, "SAVEPOINT $savepointDelete");

            $stmtDel = mysqli_prepare($conexion, "DELETE FROM descripcionventa WHERE id = ? AND estado = 'proceso' AND (id_usuario = ? OR id_usuario IS NULL)");
            mysqli_stmt_bind_param($stmtDel, "ii", $id, $idSesionActual);
            if(mysqli_stmt_execute($stmtDel)){
                mysqli_stmt_close($stmtDel);
                mysqli_commit($conexion);
                echo json_encode(["success" => true, "titulo" => "Eliminado", "mensaje" => "Artículo eliminado del detalle correctamente", "icono" => "success"], JSON_UNESCAPED_UNICODE);
            } else {
                $err = mysqli_error($conexion);
                mysqli_stmt_close($stmtDel);
                mysqli_query($conexion, "ROLLBACK TO SAVEPOINT $savepointDelete");
                mysqli_rollback($conexion);
                echo json_encode(["success" => false, "titulo" => "Error", "mensaje" => "No se pudo eliminar el artículo: " . $err, "icono" => "error"], JSON_UNESCAPED_UNICODE);
            }
            break;
        //cancelar venta (rollback) del cajero actual
        case 7:
            header('Content-Type: application/json; charset=utf-8');
            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);
            $stmtCan = mysqli_prepare($conexion, "DELETE FROM descripcionventa WHERE estado = 'proceso' AND (id_usuario = ? OR id_usuario IS NULL)");
            mysqli_stmt_bind_param($stmtCan, "i", $idSesionActual);
            if (mysqli_stmt_execute($stmtCan)) {
                mysqli_stmt_close($stmtCan);
                mysqli_commit($conexion);
                echo json_encode(["success" => true, "titulo" => "Cancelada", "mensaje" => "Venta cancelada y revertida (Rollback)", "icono" => "info"], JSON_UNESCAPED_UNICODE);
            } else {
                $err = mysqli_error($conexion);
                mysqli_stmt_close($stmtCan);
                mysqli_rollback($conexion);
                echo json_encode(["success" => false, "titulo" => "Error", "mensaje" => "Error al cancelar la venta: " . $err, "icono" => "error"], JSON_UNESCAPED_UNICODE);
            }
            break;
        //datos del ticket
        case 8:
            header('Content-Type: application/json; charset=utf-8');
            $idventa = isset($_GET["idventa"]) ? intval($_GET["idventa"]) : 0;
            $ventasRows = $obj->exportardatos("SELECT * FROM venta WHERE id = ? LIMIT 1", "i", [$idventa]);
            $venta = !empty($ventasRows) ? $ventasRows[0] : null;
            $detalles = $obj->exportardatos(
                "SELECT dv.cantidad, dv.subtotal, a.articulo, a.precio
                 FROM descripcionventa dv
                 INNER JOIN articulos a ON a.id = dv.id_articulo
                 WHERE dv.id_venta = ?",
                "i",
                [$idventa]
            );

            echo json_encode([
                "success" => true,
                "venta" => $venta,
                "detalles" => $detalles
            ], JSON_UNESCAPED_UNICODE);
            break;
        // Buscar detalles de una venta por folio para devolucion
        case 11:
            $folio = isset($_GET['folio']) ? intval($_GET['folio']) : 0;
            $sql = "SELECT dv.id as iddetalle, dv.id_articulo as idarticulos_sucursal, dv.id_venta as idventa_sucursal,
                           dv.cantidad, dv.subtotal as total, dv.estado,
                           a.articulo, a.barra as codigobarra, a.precio as precioventa
                    FROM descripcionventa dv
                    INNER JOIN articulos a ON dv.id_articulo = a.id
                    WHERE dv.id_venta = ? AND dv.estado = 'finalizado'";
            $obj->consultardatos($sql, "i", [$folio]);
            break;
        // Registrar devolución
        case 12:
            header('Content-Type: application/json; charset=utf-8');
            $articulos = json_decode($_POST['articulos'] ?? "[]", true);
            $origen = $_POST['origen'] ?? 'admin';
            // Si el usuario logueado es Cliente, forzar origen = 'cliente' (nunca puede aprobar su propia devolución)
            if (($_SESSION['usuario_rol'] ?? '') === 'Cliente') {
                $origen = 'cliente';
            }

            if (empty($articulos) || !is_array($articulos)) {
                echo json_encode([
                    "success" => false,
                    "titulo" => "Atención",
                    "mensaje" => "Debes seleccionar al menos un producto para devolver",
                    "icono" => "warning"
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);

            try {
                $idusuarios = $idSesionActual > 0 ? $idSesionActual : 1;
                $estadoInicial = ($origen === 'cliente') ? 'Pendiente' : 'Aprobado';

                $stmtChk = mysqli_prepare(
                    $conexion,
                    "SELECT dv.id, dv.id_articulo, dv.cantidad, dv.estado, a.precio
                     FROM descripcionventa dv
                     INNER JOIN articulos a ON a.id = dv.id_articulo
                     WHERE dv.id = ? LIMIT 1"
                );
                $stmtInsDev = mysqli_prepare(
                    $conexion,
                    "INSERT INTO devolucion (cantidad, motivo, estado, fecharegistro, id_articulo, id_usuario, id_detalle) 
                     VALUES (?, ?, ?, NOW(), ?, ?, ?)"
                );

                $ultimoReembolso = ["metodopago" => "1", "clabe_cliente" => "", "banco_cliente" => ""];
                $montoTotalDevuelto = 0.0;

                foreach ($articulos as $art) {
                    $iddet = intval($art['iddetalle'] ?? 0);
                    $motivo = !empty($art['motivo']) ? trim($art['motivo']) : 'Devolución de venta';
                    $usuItem = !empty($art['id_usuario']) ? intval($art['id_usuario']) : $idusuarios;

                    mysqli_stmt_bind_param($stmtChk, "i", $iddet);
                    mysqli_stmt_execute($stmtChk);
                    $resChk = mysqli_stmt_get_result($stmtChk);
                    $detReal = $resChk ? mysqli_fetch_assoc($resChk) : null;

                    if (!$detReal) {
                        throw new Exception("No se encontró el detalle de venta #$iddet.");
                    }
                    $estadosPermitidos = ($origen === 'cliente') ? ['finalizado', 'garantia_validada'] : ['finalizado'];
                    if (!in_array($detReal['estado'], $estadosPermitidos, true)) {
                        throw new Exception("El artículo del detalle #$iddet ya cuenta con un trámite ({$detReal['estado']}).");
                    }

                    $cant = intval($detReal['cantidad']);
                    $idart = intval($detReal['id_articulo']);
                    $precioArt = floatval($detReal['precio']);

                    mysqli_stmt_bind_param($stmtInsDev, "issiii", $cant, $motivo, $estadoInicial, $idart, $usuItem, $iddet);
                    if (!mysqli_stmt_execute($stmtInsDev)) {
                        throw new Exception(mysqli_error($conexion));
                    }
                    $idDevNuevo = mysqli_insert_id($conexion);

                    if ($estadoInicial === 'Aprobado' && $idDevNuevo > 0) {
                        $montoItem = $cant * $precioArt;
                        $montoTotalDevuelto += $montoItem;
                        $ultimoReembolso = registrarNotificacionReembolso($conexion, $idDevNuevo, $iddet, $montoItem, false);
                    }
                }

                mysqli_stmt_close($stmtChk);
                mysqli_stmt_close($stmtInsDev);
                mysqli_commit($conexion);

                $msj = ($origen === 'cliente')
                    ? "Tu solicitud de devolución ha sido enviada y está en estado Pendiente para confirmación del administrador."
                    : "La devolución ha sido procesada correctamente y el inventario ha sido actualizado.";

                echo json_encode([
                    "success" => true,
                    "titulo" => ($origen === 'cliente') ? "Solicitud Registrada" : "Devolución Exitosa",
                    "mensaje" => $msj,
                    "monto_reembolso" => round($montoTotalDevuelto, 2),
                    "metodopago" => $ultimoReembolso['metodopago'] ?? '1',
                    "clabe_cliente" => $ultimoReembolso['clabe_cliente'] ?? '',
                    "banco_cliente" => $ultimoReembolso['banco_cliente'] ?? '',
                    "icono" => "success"
                ], JSON_UNESCAPED_UNICODE);

            } catch (Exception $e) {
                mysqli_rollback($conexion);
                echo json_encode([
                    "success" => false,
                    "titulo" => "Error",
                    "mensaje" => "Ocurrió un error al procesar la devolución: " . $e->getMessage(),
                    "icono" => "error"
                ], JSON_UNESCAPED_UNICODE);
            }
            break;

        // ================= OPERACIONES DE CLIENTE: CARRITO E HISTORIAL =================
        // Agregar al carrito (estado = 'carrito')
        case 20:
            header('Content-Type: application/json; charset=utf-8');
            $idarticulo = intval($_POST["id"] ?? 0);
            $cantidad = intval($_POST["cantidad"] ?? 0);
            $id_usuario = intval($_POST["id_usuario"] ?? $idSesionActual);

            if ($idarticulo <= 0 || $cantidad <= 0) {
                echo json_encode(["success" => false, "mensaje" => "La cantidad debe ser un número entero mayor a 0."], JSON_UNESCAPED_UNICODE);
                break;
            }

            $artRows = $obj->exportardatos("SELECT precio, existencia FROM articulos WHERE id = ? LIMIT 1", "i", [$idarticulo]);
            if (empty($artRows)) {
                echo json_encode(["success" => false, "mensaje" => "El artículo seleccionado no existe."], JSON_UNESCAPED_UNICODE);
                break;
            }

            $precio = floatval($artRows[0]['precio']);
            $existencia = intval($artRows[0]['existencia']);
            $subtotal = round($cantidad * $precio, 2);

            if ($cantidad > $existencia) {
                echo json_encode(["success" => false, "mensaje" => "La cantidad solicitada supera las existencias disponibles."], JSON_UNESCAPED_UNICODE);
                break;
            }

            $existeRows = $obj->exportardatos(
                "SELECT id, cantidad FROM descripcionventa WHERE id_articulo = ? AND id_usuario = ? AND estado = 'carrito' LIMIT 1",
                "ii",
                [$idarticulo, $id_usuario]
            );

            if (!empty($existeRows)) {
                $fila = $existeRows[0];
                $nuevaCantidad = intval($fila['cantidad']) + $cantidad;
                if ($nuevaCantidad > $existencia) {
                    echo json_encode(["success" => false, "mensaje" => "La cantidad acumulada supera el inventario disponible."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                $nuevoSubtotal = round($nuevaCantidad * $precio, 2);
                $conexion = $obj->conexion();
                $stmtUpd = mysqli_prepare($conexion, "UPDATE descripcionventa SET cantidad = ?, subtotal = ? WHERE id = ?");
                $idFila = intval($fila['id']);
                mysqli_stmt_bind_param($stmtUpd, "idi", $nuevaCantidad, $nuevoSubtotal, $idFila);
                if (mysqli_stmt_execute($stmtUpd)) {
                    echo json_encode(["success" => true, "mensaje" => "Cantidad actualizada en el carrito"], JSON_UNESCAPED_UNICODE);
                } else {
                    echo json_encode(["success" => false, "mensaje" => "Error al actualizar carrito: " . mysqli_error($conexion)], JSON_UNESCAPED_UNICODE);
                }
                mysqli_stmt_close($stmtUpd);
            } else {
                $conexion = $obj->conexion();
                $stmtIns = mysqli_prepare($conexion, "INSERT INTO descripcionventa(cantidad, subtotal, id_articulo, id_venta, estado, id_usuario) VALUES(?, ?, ?, NULL, 'carrito', ?)");
                mysqli_stmt_bind_param($stmtIns, "idii", $cantidad, $subtotal, $idarticulo, $id_usuario);
                if (mysqli_stmt_execute($stmtIns)) {
                    echo json_encode(["success" => true, "mensaje" => "Artículo agregado al carrito exitosamente"], JSON_UNESCAPED_UNICODE);
                } else {
                    echo json_encode(["success" => false, "mensaje" => "Error al agregar al carrito: " . mysqli_error($conexion)], JSON_UNESCAPED_UNICODE);
                }
                mysqli_stmt_close($stmtIns);
            }
            break;

        // Consultar productos en el carrito por usuario
        case 21:
            $id_usuario = intval($_GET["id_usuario"] ?? $idSesionActual);
            $sql = "SELECT dv.id as idD, a.articulo, a.precio, dv.cantidad, dv.subtotal, a.existencia, a.barra
                    FROM descripcionventa dv
                    INNER JOIN articulos a ON a.id = dv.id_articulo
                    WHERE dv.estado = 'carrito' AND dv.id_usuario = ?";
            $obj->consultardatos($sql, "i", [$id_usuario]);
            break;

        // Eliminar producto individual del carrito
        case 22:
            $id = intval($_GET["id"] ?? 0);
            $id_usuario = intval($_GET["id_usuario"] ?? $idSesionActual);
            $obj->eliminardatos("DELETE FROM descripcionventa WHERE id = ? AND estado = 'carrito' AND id_usuario = ?", "ii", [$id, $id_usuario]);
            break;

        // Finalizar compra del carrito (transferencia queda pendiente hasta validación del administrador)
        case 23:
            header('Content-Type: application/json; charset=utf-8');
            $id_usuario = intval($_POST["id_usuario"] ?? 0);
            $metPago = $_POST["mPago"] ?? 0;
            $cliente = trim($_POST["cliente"] ?? "");
            $total = floatval($_POST["total"] ?? 0);
            if ($metPago == 3 && isset($_POST["totalC"])) {
                $total = floatval($_POST["totalC"]);
            }

            $comprobanteRuta = null;
            $clabeCliente = "";
            $bancoCliente = "";
            if ($metPago == 2 || $metPago == 3) {
                $revFecha = validarFechaVencimientoMesAnio($_POST["fecha"] ?? "");
                if (!$revFecha["valida"]) {
                    echo json_encode(["success" => false, "mensaje" => $revFecha["mensaje"]], JSON_UNESCAPED_UNICODE);
                    break;
                }
            } elseif ($metPago == 4) {
                // Validar que el administrador tenga registrada tarjeta y clave bancaria antes de permitir transferencia
                $cxValid = $obj->conexion();
                $resCuentaAdmin = mysqli_query($cxValid, "SELECT id FROM tarjetas_usuario WHERE tipo = 'Cuenta_Admin' AND numero_tarjeta <> '' AND clabe_bancaria <> '' LIMIT 1");
                if (!$resCuentaAdmin || mysqli_num_rows($resCuentaAdmin) === 0) {
                    echo json_encode(["success" => false, "mensaje" => "El método de pago por transferencia no está disponible porque el administrador aún no ha registrado su tarjeta y clave bancaria."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                $clabeCliente = preg_replace('/\s+/', '', trim($_POST["clabe_cliente"] ?? ""));
                $bancoCliente = trim($_POST["banco_cliente"] ?? "");
                if (!ctype_digit($clabeCliente) || strlen($clabeCliente) !== 18) {
                    echo json_encode(["success" => false, "mensaje" => "Debes ingresar tu CLABE interbancaria válida de 18 dígitos numéricos."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                if (empty($bancoCliente)) {
                    echo json_encode(["success" => false, "mensaje" => "No se reconoció el banco de tu CLABE interbancaria. Verifica los 3 primeros dígitos."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                if (!isset($_FILES['comprobante']) || $_FILES['comprobante']['error'] !== UPLOAD_ERR_OK) {
                    echo json_encode(["success" => false, "mensaje" => "Debes subir el comprobante de transferencia (JPG, PNG, WEBP o PDF)."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                $extension = strtolower(pathinfo($_FILES['comprobante']['name'], PATHINFO_EXTENSION));
                $permitidas = ['jpg', 'jpeg', 'png', 'pdf', 'webp'];
                if (!in_array($extension, $permitidas)) {
                    echo json_encode(["success" => false, "mensaje" => "Formato de comprobante no válido. Se admiten JPG, PNG, WEBP o PDF."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                if (!is_dir('uploads/comprobantes')) {
                    mkdir('uploads/comprobantes', 0777, true);
                }
                $nombreArchivo = "comp_" . time() . "_" . rand(1000, 9999) . "." . $extension;
                $destino = "uploads/comprobantes/" . $nombreArchivo;
                if (!move_uploaded_file($_FILES['comprobante']['tmp_name'], $destino)) {
                    echo json_encode(["success" => false, "mensaje" => "No se pudo guardar el archivo del comprobante."], JSON_UNESCAPED_UNICODE);
                    break;
                }
                $comprobanteRuta = $destino;
            }

            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);

            try {
                // Verificar que el carrito no esté vacío, recalcular total real y validar existencias actuales
                $stmtItems = mysqli_prepare(
                    $conexion,
                    "SELECT dv.id, dv.cantidad, a.articulo, a.precio, a.existencia
                     FROM descripcionventa dv
                     INNER JOIN articulos a ON a.id = dv.id_articulo
                     WHERE dv.id_usuario = ? AND dv.estado = 'carrito'"
                );
                mysqli_stmt_bind_param($stmtItems, "i", $id_usuario);
                mysqli_stmt_execute($stmtItems);
                $resItems = mysqli_stmt_get_result($stmtItems);
                $itemsCarrito = $resItems ? mysqli_fetch_all($resItems, MYSQLI_ASSOC) : [];
                mysqli_stmt_close($stmtItems);

                if (empty($itemsCarrito)) {
                    throw new Exception("El carrito está vacío. Agrega artículos antes de finalizar la compra.");
                }

                $totalBaseReal = 0.0;
                foreach ($itemsCarrito as $it) {
                    if (intval($it['cantidad']) > intval($it['existencia'])) {
                        throw new Exception("Stock insuficiente para '{$it['articulo']}' (disponible: {$it['existencia']}, en carrito: {$it['cantidad']}).");
                    }
                    $totalBaseReal += floatval($it['precio']) * intval($it['cantidad']);
                }

                $totalFinal = round($totalBaseReal, 2);
                if ($metPago == 3 && isset($_POST["totalC"]) && floatval($_POST["totalC"]) >= $totalBaseReal) {
                    $totalFinal = round(floatval($_POST["totalC"]), 2);
                }

                // Si es efectivo (1) o transferencia (4), queda como pedido pendiente hasta validación del administrador
                $esPendiente = ($metPago == 1 || $metPago == 4);
                $estadoDestino = $esPendiente ? 'pendiente_pago' : 'finalizado';

                $clabeParam = !empty($clabeCliente) ? $clabeCliente : null;
                $bancoParam = !empty($bancoCliente) ? $bancoCliente : null;
                $metPagoStr = strval($metPago);

                $stmtVenta = mysqli_prepare(
                    $conexion,
                    "INSERT INTO venta(total, metodopago, fecharegistro, cliente, comprobante, clabe_cliente, banco_cliente, id_usuario, estado)
                     VALUES(?, ?, NOW(), ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmtVenta, "dsssssis", $totalFinal, $metPagoStr, $cliente, $comprobanteRuta, $clabeParam, $bancoParam, $id_usuario, $estadoDestino);
                if (!mysqli_stmt_execute($stmtVenta)) {
                    throw new Exception("Error al registrar la venta: " . mysqli_error($conexion));
                }
                $idventa = mysqli_insert_id($conexion);
                mysqli_stmt_close($stmtVenta);

                $stmtUpdDet = mysqli_prepare($conexion, "UPDATE descripcionventa SET id_venta = ?, estado = ? WHERE id_usuario = ? AND estado = 'carrito'");
                mysqli_stmt_bind_param($stmtUpdDet, "isi", $idventa, $estadoDestino, $id_usuario);
                if (!mysqli_stmt_execute($stmtUpdDet)) {
                    throw new Exception("Error al procesar los detalles del carrito: " . mysqli_error($conexion));
                }
                mysqli_stmt_close($stmtUpdDet);
                $total = $totalFinal;

                // Guardar/asociar tarjeta al usuario solo para Débito (2) o Crédito (3)
                if (($metPago == 2 || $metPago == 3) && $id_usuario > 0) {
                    $numTarjeta = trim($_POST["tarjeta"] ?? "");
                    $fechaVenc = trim($_POST["fecha"] ?? "");
                    $cvv = trim($_POST["cvc"] ?? "");
                    $banco = trim($_POST["banco_detectado"] ?? "") ?: "Banco";

                    if (!empty($numTarjeta)) {
                        $tipoTarjeta = ($metPago == 3) ? "Crédito" : "Débito";

                        $stmtCheckCard = mysqli_prepare($conexion, "SELECT id FROM tarjetas_usuario WHERE id_usuario = ? AND numero_tarjeta = ?");
                        mysqli_stmt_bind_param($stmtCheckCard, "is", $id_usuario, $numTarjeta);
                        mysqli_stmt_execute($stmtCheckCard);
                        $resCheckCard = mysqli_stmt_get_result($stmtCheckCard);
                        $existeTarjeta = ($resCheckCard && mysqli_num_rows($resCheckCard) > 0);
                        mysqli_stmt_close($stmtCheckCard);

                        if (!$existeTarjeta) {
                            $stmtInsCard = mysqli_prepare($conexion, "INSERT INTO tarjetas_usuario (id_usuario, numero_tarjeta, banco, fecha_vencimiento, cvv, tipo) VALUES (?, ?, ?, ?, ?, ?)");
                            mysqli_stmt_bind_param($stmtInsCard, "isssss", $id_usuario, $numTarjeta, $banco, $fechaVenc, $cvv, $tipoTarjeta);
                            mysqli_stmt_execute($stmtInsCard);
                            mysqli_stmt_close($stmtInsCard);
                        }
                    }
                }

                mysqli_commit($conexion);
                $mensajeRespuesta = "¡Compra finalizada exitosamente! Tu pedido ha sido registrado.";
                if ($metPago == 4) {
                    $mensajeRespuesta = "Comprobante enviado correctamente. Tu pedido #$idventa quedó pendiente hasta que el administrador valide tu transferencia.";
                } elseif ($metPago == 1) {
                    $mensajeRespuesta = "Tu pedido #$idventa en efectivo quedó pendiente. Acude a caja para realizar tu pago y el administrador finalizará la venta.";
                }
                echo json_encode([
                    "success" => true,
                    "pendiente" => $esPendiente,
                    "idventa" => $idventa,
                    "total" => $total,
                    "mensaje" => $mensajeRespuesta
                ], JSON_UNESCAPED_UNICODE);

            } catch (Exception $e) {
                mysqli_rollback($conexion);
                if ($comprobanteRuta && file_exists($comprobanteRuta)) {
                    @unlink($comprobanteRuta);
                }
                echo json_encode(["success" => false, "mensaje" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            }
            break;

        // Historial de compras del cliente
        case 24:
            $rolActual = $_SESSION['usuario_rol'] ?? '';
            $id_usuario = ($rolActual === 'Cliente')
                ? intval($_SESSION['usuario_id'] ?? 0)
                : intval($_GET["id_usuario"] ?? 0);
            $clienteNombre = ($rolActual === 'Cliente')
                ? trim($_SESSION['usuario_nombre'] ?? '')
                : trim($_GET["cliente"] ?? "");

            $condiciones = [];
            $tipos = "";
            $params = [];
            if ($id_usuario > 0) {
                $condiciones[] = "v.id_usuario = ?";
                $condiciones[] = "dv.id_usuario = ?";
                $tipos .= "ii";
                $params[] = $id_usuario;
                $params[] = $id_usuario;
            }
            if (!empty($clienteNombre) && strcasecmp($clienteNombre, "Público general") !== 0) {
                $condiciones[] = "v.cliente = ?";
                $tipos .= "s";
                $params[] = $clienteNombre;
            }

            if (empty($condiciones)) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(["data" => []]);
                break;
            }

            $filtroSql = "(" . implode(" OR ", $condiciones) . ")";

            $sql = "SELECT dv.id as iddetalle, dv.id_venta as folio, v.fecharegistro, 
                           a.id as id_articulo, a.articulo, a.precio, dv.cantidad, dv.subtotal,
                           v.metodopago, dv.estado, v.comprobante
                    FROM descripcionventa dv
                    INNER JOIN venta v ON dv.id_venta = v.id
                    INNER JOIN articulos a ON dv.id_articulo = a.id
                    WHERE $filtroSql
                    ORDER BY v.id DESC, dv.id DESC";
            $obj->consultardatos($sql, $tipos, $params);
            break;

        // Solicitar Garantía para un artículo (devolución directa o cambio por otro producto)
        case 25:
            header('Content-Type: application/json; charset=utf-8');
            $iddetalle = intval($_POST["iddetalle"] ?? 0);
            $tipoGarantia = trim($_POST["tipo_garantia"] ?? "devolucion"); // 'devolucion' o 'cambio'
            $motivo = trim($_POST["motivo"] ?? "");
            $rolActual = $_SESSION['usuario_rol'] ?? '';
            $id_usuario = ($rolActual === 'Cliente')
                ? intval($_SESSION['usuario_id'] ?? 0)
                : intval($_POST["id_usuario"] ?? ($_SESSION['usuario_id'] ?? 0));
            $idArticuloNuevo = isset($_POST["id_articulo_nuevo"]) ? intval($_POST["id_articulo_nuevo"]) : null;
            $diferencia = floatval($_POST["diferencia"] ?? 0);
            $metodoPagoDiff = intval($_POST["metodo_pago_diff"] ?? 1);

            if ($iddetalle <= 0 || empty($motivo)) {
                echo json_encode(["success" => false, "mensaje" => "Debes especificar el motivo de la garantía."]);
                break;
            }

            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);

            try {
                $stmtDet = mysqli_prepare($conexion, "SELECT dv.id, dv.id_articulo, dv.cantidad, dv.subtotal, dv.estado, a.precio, a.articulo
                           FROM descripcionventa dv 
                           INNER JOIN articulos a ON dv.id_articulo = a.id
                           WHERE dv.id = ?");
                mysqli_stmt_bind_param($stmtDet, "i", $iddetalle);
                mysqli_stmt_execute($stmtDet);
                $resDet = mysqli_stmt_get_result($stmtDet);
                $det = $resDet ? mysqli_fetch_assoc($resDet) : null;
                mysqli_stmt_close($stmtDet);

                if (!$det) {
                    throw new Exception("No se encontró el detalle de la compra.");
                }
                if ($det['estado'] === 'garantia_pendiente' || $det['estado'] === 'garantia_cambio' || $det['estado'] === 'devuelto' || $det['estado'] === 'pendiente_devolucion') {
                    throw new Exception("El artículo ya cuenta con un trámite de " . $det['estado'] . ".");
                }

                $cantDet = intval($det['cantidad']);
                $idArtDet = intval($det['id_articulo']);

                if ($tipoGarantia === 'cambio') {
                    if (!$idArticuloNuevo || $idArticuloNuevo <= 0) {
                        throw new Exception("Debes seleccionar el nuevo artículo para realizar el cambio.");
                    }

                    $stmtNuevo = mysqli_prepare($conexion, "SELECT id, articulo, precio, existencia FROM articulos WHERE id = ?");
                    mysqli_stmt_bind_param($stmtNuevo, "i", $idArticuloNuevo);
                    mysqli_stmt_execute($stmtNuevo);
                    $resNuevo = mysqli_stmt_get_result($stmtNuevo);
                    $artNuevo = $resNuevo ? mysqli_fetch_assoc($resNuevo) : null;
                    mysqli_stmt_close($stmtNuevo);

                    if (!$artNuevo) {
                        throw new Exception("El artículo seleccionado para cambio no existe.");
                    }
                    if (intval($artNuevo['existencia']) < $cantDet) {
                        throw new Exception("No hay existencias suficientes para el cambio (Disponibles: {$artNuevo['existencia']}).");
                    }

                    $precioTotalOriginal = floatval($det['precio']) * $cantDet;
                    $precioTotalNuevo = floatval($artNuevo['precio']) * $cantDet;
                    $diffReal = $precioTotalNuevo - $precioTotalOriginal;

                    $metPagoDiffStr = ($diffReal > 0) ? strval($metodoPagoDiff) : null;
                    $stmtDev = mysqli_prepare(
                        $conexion,
                        "INSERT INTO devolucion(cantidad, motivo, estado, fecharegistro, id_articulo, id_usuario, id_detalle, tipo, id_articulo_nuevo, diferencia, metodo_pago_diff)
                         VALUES(?, ?, 'Pendiente', NOW(), ?, ?, ?, 'cambio', ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($stmtDev, "isiiiids", $cantDet, $motivo, $idArtDet, $id_usuario, $iddetalle, $idArticuloNuevo, $diffReal, $metPagoDiffStr);
                    if (!mysqli_stmt_execute($stmtDev)) {
                        throw new Exception("Error al registrar solicitud de cambio: " . mysqli_error($conexion));
                    }
                    mysqli_stmt_close($stmtDev);

                    $stmtUpd = mysqli_prepare($conexion, "UPDATE descripcionventa SET estado = 'garantia_pendiente' WHERE id = ?");
                    mysqli_stmt_bind_param($stmtUpd, "i", $iddetalle);
                    if (!mysqli_stmt_execute($stmtUpd)) {
                        throw new Exception("Error al actualizar estado del detalle: " . mysqli_error($conexion));
                    }
                    mysqli_stmt_close($stmtUpd);

                    mysqli_commit($conexion);

                    $msj = "Solicitud de garantía (Cambio de producto) enviada correctamente. El administrador validará el trámite en tienda.";
                    if ($diffReal > 0) {
                        $msj .= " (Monto adicional a cubrir: $" . number_format($diffReal, 2) . ")";
                    } elseif ($diffReal < 0) {
                        $msj .= " (Saldo a tu favor: $" . number_format(abs($diffReal), 2) . ")";
                    } else {
                        $msj .= " (Mismo valor, sin diferencia de cobro)";
                    }

                    echo json_encode([
                        "success" => true,
                        "titulo" => "Garantía Registrada",
                        "mensaje" => $msj,
                        "icono" => "success"
                    ], JSON_UNESCAPED_UNICODE);

                } else {
                    // Tipo 'devolucion' por garantía: se registra como garantía pendiente para que el admin confirme/valide
                    $stmtDev = mysqli_prepare(
                        $conexion,
                        "INSERT INTO devolucion(cantidad, motivo, estado, fecharegistro, id_articulo, id_usuario, id_detalle, tipo, id_articulo_nuevo, diferencia)
                         VALUES(?, ?, 'Pendiente', NOW(), ?, ?, ?, 'garantia', NULL, 0.00)"
                    );
                    mysqli_stmt_bind_param($stmtDev, "isiii", $cantDet, $motivo, $idArtDet, $id_usuario, $iddetalle);
                    if (!mysqli_stmt_execute($stmtDev)) {
                        throw new Exception("Error al registrar solicitud de garantía: " . mysqli_error($conexion));
                    }
                    mysqli_stmt_close($stmtDev);

                    $stmtUpd = mysqli_prepare($conexion, "UPDATE descripcionventa SET estado = 'garantia_pendiente' WHERE id = ?");
                    mysqli_stmt_bind_param($stmtUpd, "i", $iddetalle);
                    if (!mysqli_stmt_execute($stmtUpd)) {
                        throw new Exception("Error al actualizar estado del detalle: " . mysqli_error($conexion));
                    }
                    mysqli_stmt_close($stmtUpd);

                    mysqli_commit($conexion);

                    echo json_encode([
                        "success" => true,
                        "titulo" => "Garantía Enviada",
                        "mensaje" => "Tu solicitud de garantía ha sido enviada con estado Pendiente. Una vez validada por el administrador, podrás proceder con la devolución.",
                        "icono" => "success"
                    ], JSON_UNESCAPED_UNICODE);
                }

            } catch (Exception $e) {
                mysqli_rollback($conexion);
                echo json_encode(["success" => false, "mensaje" => $e->getMessage()]);
            }
            break;

        // Consultar devoluciones pendientes (para que el admin las revise)
        case 26:
            $filtroTipo = $_GET["tipo_filtro"] ?? "devoluciones"; // 'devoluciones' o 'garantias'
            $tipoCond = ($filtroTipo === "garantias") 
                ? "d.tipo IN ('cambio', 'garantia')" 
                : "(d.tipo = 'devolucion' OR d.tipo IS NULL)";

            $sql = "SELECT d.iddevolucion, d.cantidad, d.motivo, d.estado, d.fecharegistro, d.tipo, d.diferencia,
                           a.articulo, a.precio, (d.cantidad * a.precio) as total_devolucion,
                           an.articulo as articulo_nuevo, an.precio as precio_nuevo,
                           dv.id_venta as folio_venta,
                           CONCAT(u.nombre, ' ', u.ap) as cliente,
                           d.id_detalle,
                           v.metodopago, v.clabe_cliente, v.banco_cliente
                    FROM devolucion d
                    INNER JOIN articulos a ON d.id_articulo = a.id
                    LEFT JOIN articulos an ON d.id_articulo_nuevo = an.id
                    LEFT JOIN usuarios u ON d.id_usuario = u.id
                    INNER JOIN descripcionventa dv ON d.id_detalle = dv.id
                    LEFT JOIN venta v ON dv.id_venta = v.id
                    WHERE d.estado = 'Pendiente' AND $tipoCond
                    ORDER BY d.iddevolucion DESC";
            $obj->consultardatos($sql);
            break;

        // Responder devolución o garantía pendiente (Aprobar o Cancelar/Rechazar)
        case 27:
            header('Content-Type: application/json; charset=utf-8');
            $iddevolucion = intval($_POST["iddevolucion"] ?? 0);
            $decision = trim($_POST["decision"] ?? ""); // 'Aprobado' o 'Cancelado'
            $esGarantiaValidacion = isset($_POST["validar_para_devolucion"]) && $_POST["validar_para_devolucion"] == "1";

            if ($iddevolucion <= 0 || !in_array($decision, ['Aprobado', 'Cancelado'])) {
                echo json_encode(["success" => false, "mensaje" => "Datos de solicitud inválidos"]);
                break;
            }

            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);

            try {
                $stmtDev = mysqli_prepare(
                    $conexion,
                    "SELECT d.iddevolucion, d.estado, d.tipo, d.diferencia, d.id_detalle, d.cantidad, 
                            a.precio, (d.cantidad * a.precio) as total_monto,
                            v.metodopago, v.clabe_cliente, v.banco_cliente
                     FROM devolucion d 
                     INNER JOIN articulos a ON d.id_articulo = a.id
                     LEFT JOIN descripcionventa dv ON d.id_detalle = dv.id
                     LEFT JOIN venta v ON dv.id_venta = v.id
                     WHERE d.iddevolucion = ?"
                );
                mysqli_stmt_bind_param($stmtDev, "i", $iddevolucion);
                mysqli_stmt_execute($stmtDev);
                $resDev = mysqli_stmt_get_result($stmtDev);
                $rDev = $resDev ? mysqli_fetch_assoc($resDev) : null;
                mysqli_stmt_close($stmtDev);

                if (!$rDev) {
                    throw new Exception("No se encontró el registro de devolución o garantía.");
                }
                if ($rDev['estado'] !== 'Pendiente') {
                    throw new Exception("La solicitud ya ha sido atendida previamente (estado: " . $rDev['estado'] . ").");
                }

                // Si es solicitud de garantia tipo 'garantia' y el admin la aprueba para que el cliente haga la devolución
                if ($decision === 'Aprobado' && $rDev['tipo'] === 'garantia') {
                    // Actualizamos tipo a 'garantia_validada' para que el trigger active 'garantia_validada' en descripcionventa
                    $stmtUpd = mysqli_prepare($conexion, "UPDATE devolucion SET estado = 'Aprobado', tipo = 'garantia_validada' WHERE iddevolucion = ?");
                    mysqli_stmt_bind_param($stmtUpd, "i", $iddevolucion);
                } else {
                    $stmtUpd = mysqli_prepare($conexion, "UPDATE devolucion SET estado = ? WHERE iddevolucion = ?");
                    mysqli_stmt_bind_param($stmtUpd, "si", $decision, $iddevolucion);
                }

                if (!mysqli_stmt_execute($stmtUpd)) {
                    throw new Exception("Error al actualizar registro: " . mysqli_error($conexion));
                }
                mysqli_stmt_close($stmtUpd);

                // Calcular y registrar reembolso / notificación al cliente cuando aplica
                $infoReembolso = ["reembolso" => false, "mensaje" => "", "clabe_cliente" => $rDev['clabe_cliente'] ?? "", "banco_cliente" => $rDev['banco_cliente'] ?? ""];
                $montoReembolso = 0.0;
                if ($decision === 'Aprobado') {
                    if ($rDev['tipo'] === 'cambio') {
                        $diff = floatval($rDev['diferencia'] ?? 0);
                        if ($diff < 0) {
                            $montoReembolso = abs($diff);
                            $infoReembolso = registrarNotificacionReembolso($conexion, $iddevolucion, $rDev['id_detalle'], $montoReembolso, true);
                        }
                    } elseif ($rDev['tipo'] !== 'garantia') {
                        $montoReembolso = floatval($rDev['total_monto'] ?? 0);
                        $infoReembolso = registrarNotificacionReembolso($conexion, $iddevolucion, $rDev['id_detalle'], $montoReembolso, false);
                    }
                }

                mysqli_commit($conexion);

                $msjExito = ($decision === 'Aprobado')
                    ? "La solicitud ha sido validada y confirmada exitosamente."
                    : "La solicitud ha sido cancelada/rechazada.";

                echo json_encode([
                    "success" => true,
                    "titulo" => ($decision === 'Aprobado') ? "Confirmación Exitosa" : "Solicitud Cancelada",
                    "mensaje" => $msjExito,
                    "metodopago" => $rDev['metodopago'] ?? '1',
                    "total_monto" => floatval($rDev['total_monto'] ?? 0),
                    "monto_reembolso" => $montoReembolso,
                    "reembolso_realizado" => $infoReembolso['reembolso'],
                    "clabe_cliente" => $infoReembolso['clabe_cliente'] ?? '',
                    "banco_cliente" => $infoReembolso['banco_cliente'] ?? '',
                    "mensaje_reembolso" => $infoReembolso['mensaje'] ?? '',
                    "tipo" => $rDev['tipo'],
                    "icono" => "success"
                ], JSON_UNESCAPED_UNICODE);

            } catch (Exception $e) {
                mysqli_rollback($conexion);
                echo json_encode(["success" => false, "mensaje" => $e->getMessage()]);
            }
            break;

        // Obtener lista rápida de artículos disponibles para el cambio en garantía
        case 28:
            $sql = "SELECT id, articulo, precio, existencia FROM articulos WHERE existencia > 0 ORDER BY articulo ASC";
            $obj->consultardatos($sql);
            break;

        // Consultar tarjetas guardadas asociadas al usuario
        case 29:
            $rolActual = $_SESSION['usuario_rol'] ?? '';
            $id_usuario = ($rolActual === 'Cliente')
                ? intval($_SESSION['usuario_id'] ?? 0)
                : intval($_GET["id_usuario"] ?? 0);
            $sql = "SELECT id, numero_tarjeta, banco, fecha_vencimiento, cvv, tipo 
                    FROM tarjetas_usuario 
                    WHERE id_usuario = ? AND tipo <> 'Cuenta_Admin'
                    ORDER BY id DESC";
            $obj->consultardatos($sql, "i", [$id_usuario]);
            break;

        // Listar pedidos pendientes (efectivo y transferencia)
        case 30:
            $sql = "SELECT v.id, v.total, v.metodopago, v.fecharegistro, v.comprobante,
                           COALESCE(NULLIF(TRIM(CONCAT_WS(' ', u.nombre, u.ap, u.am)), ''), v.cliente, 'Cliente') AS nombre_cliente,
                           COALESCE(u.correo, 'Sin correo registrado') AS correo,
                           COUNT(dv.id) AS total_productos,
                           SUM(dv.cantidad) AS total_unidades
                    FROM venta v
                    INNER JOIN descripcionventa dv ON dv.id_venta = v.id
                    LEFT JOIN usuarios u ON v.id_usuario = u.id
                    WHERE dv.estado = 'pendiente_pago' AND v.metodopago IN ('1', '4')
                    GROUP BY v.id, v.total, v.metodopago, v.fecharegistro, v.comprobante, u.nombre, u.ap, u.am, v.cliente, u.correo
                    ORDER BY v.id DESC";
            $obj->consultardatos($sql);
            break;

        // Confirmar (finalizar) o rechazar pedido pendiente (efectivo o transferencia)
        case 31:
            header('Content-Type: application/json; charset=utf-8');
            $idventa = intval($_POST["idventa"] ?? 0);
            $decision = trim($_POST["decision"] ?? "");
            $confirmado = ($_POST["confirmado"] ?? "") === "1";
            $folioTransf = trim($_POST["folio_transferencia"] ?? "");
            $montoRecibido = floatval($_POST["monto_recibido"] ?? 0);

            if ($idventa <= 0 || !in_array($decision, ['finalizar', 'rechazar'])) {
                echo json_encode(["success" => false, "mensaje" => "Datos de solicitud no válidos."], JSON_UNESCAPED_UNICODE);
                break;
            }

            $conexion = $obj->conexion();
            mysqli_begin_transaction($conexion);

            try {
                if ($decision === 'finalizar') {
                    $stmtVenta = mysqli_prepare($conexion, "SELECT total, metodopago FROM venta WHERE id = ?");
                    mysqli_stmt_bind_param($stmtVenta, "i", $idventa);
                    mysqli_stmt_execute($stmtVenta);
                    $resVenta = mysqli_stmt_get_result($stmtVenta);
                    $ventaRow = $resVenta ? mysqli_fetch_assoc($resVenta) : null;
                    mysqli_stmt_close($stmtVenta);

                    if (!$ventaRow) {
                        throw new Exception("No se encontró el pedido especificado.");
                    }

                    $metPedido = strval($ventaRow['metodopago']);
                    $totalPedido = floatval($ventaRow['total']);
                    $cambio = 0.0;

                    if ($metPedido === '1') {
                        if ($montoRecibido < $totalPedido) {
                            throw new Exception("El monto ingresado ($" . number_format($montoRecibido, 2) . ") es menor al total del pedido ($" . number_format($totalPedido, 2) . ").");
                        }
                        $cambio = $montoRecibido - $totalPedido;
                    } else {
                        if (!$confirmado) {
                            throw new Exception("Debes confirmar que se recibió la transferencia antes de finalizar la venta.");
                        }
                    }

                    // Validar stock disponible de los artículos del pedido
                    $stmtStock = mysqli_prepare(
                        $conexion,
                        "SELECT dv.cantidad, a.articulo, a.existencia
                         FROM descripcionventa dv
                         INNER JOIN articulos a ON a.id = dv.id_articulo
                         WHERE dv.id_venta = ? AND dv.estado = 'pendiente_pago'"
                    );
                    mysqli_stmt_bind_param($stmtStock, "i", $idventa);
                    mysqli_stmt_execute($stmtStock);
                    $resStock = mysqli_stmt_get_result($stmtStock);
                    if (!$resStock || mysqli_num_rows($resStock) === 0) {
                        mysqli_stmt_close($stmtStock);
                        throw new Exception("El pedido ya fue procesado o no se encontró.");
                    }
                    while ($row = mysqli_fetch_assoc($resStock)) {
                        if (intval($row['cantidad']) > intval($row['existencia'])) {
                            mysqli_stmt_close($stmtStock);
                            throw new Exception("Stock insuficiente para '{$row['articulo']}' (disponible: {$row['existencia']}, solicitado: {$row['cantidad']}).");
                        }
                    }
                    mysqli_stmt_close($stmtStock);

                    if ($metPedido === '4' && !empty($folioTransf)) {
                        $stmtUpdV = mysqli_prepare($conexion, "UPDATE venta SET folio_transferencia = ?, estado = 'finalizado' WHERE id = ?");
                        mysqli_stmt_bind_param($stmtUpdV, "si", $folioTransf, $idventa);
                    } else {
                        $stmtUpdV = mysqli_prepare($conexion, "UPDATE venta SET estado = 'finalizado' WHERE id = ?");
                        mysqli_stmt_bind_param($stmtUpdV, "i", $idventa);
                    }
                    mysqli_stmt_execute($stmtUpdV);
                    mysqli_stmt_close($stmtUpdV);

                    // Al pasar de 'pendiente_pago' a 'finalizado', el trigger quitar_stock descuenta existencias
                    $stmtFin = mysqli_prepare($conexion, "UPDATE descripcionventa SET estado = 'finalizado' WHERE id_venta = ? AND estado = 'pendiente_pago'");
                    mysqli_stmt_bind_param($stmtFin, "i", $idventa);
                    if (!mysqli_stmt_execute($stmtFin)) {
                        throw new Exception("No se pudo finalizar el pedido: " . mysqli_error($conexion));
                    }
                    mysqli_stmt_close($stmtFin);

                    mysqli_commit($conexion);
                    $msjExito = ($metPedido === '1')
                        ? "Pago en efectivo registrado. Monto recibido: $" . number_format($montoRecibido, 2) . " | Cambio a entregar: $" . number_format($cambio, 2) . ". El cliente ya puede descargar su ticket."
                        : "Transferencia confirmada. El pedido #$idventa se finalizó y el cliente ya puede descargar su ticket.";

                    echo json_encode([
                        "success" => true,
                        "titulo" => "Venta Finalizada",
                        "mensaje" => $msjExito,
                        "cambio" => number_format($cambio, 2, '.', ''),
                        "icono" => "success"
                    ], JSON_UNESCAPED_UNICODE);
                } else {
                    $stmtRechV = mysqli_prepare($conexion, "UPDATE venta SET estado = 'cancelado' WHERE id = ?");
                    mysqli_stmt_bind_param($stmtRechV, "i", $idventa);
                    mysqli_stmt_execute($stmtRechV);
                    mysqli_stmt_close($stmtRechV);

                    $stmtRech = mysqli_prepare($conexion, "UPDATE descripcionventa SET estado = 'cancelado' WHERE id_venta = ? AND estado = 'pendiente_pago'");
                    mysqli_stmt_bind_param($stmtRech, "i", $idventa);
                    if (!mysqli_stmt_execute($stmtRech)) {
                        throw new Exception("No se pudo rechazar el pedido: " . mysqli_error($conexion));
                    }
                    mysqli_stmt_close($stmtRech);

                    mysqli_commit($conexion);
                    echo json_encode([
                        "success" => true,
                        "titulo" => "Pedido Rechazado",
                        "mensaje" => "El pedido #$idventa ha sido cancelado.",
                        "icono" => "info"
                    ], JSON_UNESCAPED_UNICODE);
                }
            } catch (Exception $e) {
                mysqli_rollback($conexion);
                echo json_encode(["success" => false, "titulo" => "Error", "mensaje" => $e->getMessage(), "icono" => "error"], JSON_UNESCAPED_UNICODE);
            }
            break;

        // Consultar notificaciones de reembolso para el menú del cliente
        case 32:
            header('Content-Type: application/json; charset=utf-8');
            $rolActual = $_SESSION['usuario_rol'] ?? '';
            $id_usuario = ($rolActual === 'Cliente')
                ? intval($_SESSION['usuario_id'] ?? 0)
                : intval($_GET['id_usuario'] ?? $_SESSION['usuario_id'] ?? 0);
            if ($id_usuario <= 0) {
                echo json_encode(["success" => true, "no_leidas" => 0, "data" => []]);
                break;
            }
            $sql = "SELECT DISTINCT d.iddevolucion, d.monto_reembolso, d.mensaje_notificacion, d.fecharegistro, d.notificacion_leida
                    FROM devolucion d
                    LEFT JOIN descripcionventa dv ON d.id_detalle = dv.id
                    LEFT JOIN venta v ON dv.id_venta = v.id
                    WHERE (d.id_usuario = ? OR v.id_usuario = ?)
                      AND d.reembolso_realizado = 1
                      AND d.mensaje_notificacion IS NOT NULL
                    ORDER BY d.iddevolucion DESC
                    LIMIT 15";
            $lista = $obj->exportardatos($sql, "ii", [$id_usuario, $id_usuario]);
            $noLeidas = 0;
            foreach ($lista as $n) {
                if (intval($n['notificacion_leida']) === 0) $noLeidas++;
            }
            echo json_encode([
                "success" => true,
                "no_leidas" => $noLeidas,
                "data" => $lista
            ], JSON_UNESCAPED_UNICODE);
            break;

        // Marcar notificaciones de reembolso del cliente como leídas
        case 33:
            header('Content-Type: application/json; charset=utf-8');
            $rolActual = $_SESSION['usuario_rol'] ?? '';
            $id_usuario = ($rolActual === 'Cliente')
                ? intval($_SESSION['usuario_id'] ?? 0)
                : intval($_POST['id_usuario'] ?? $_SESSION['usuario_id'] ?? 0);
            if ($id_usuario > 0) {
                $conexion = $obj->conexion();
                $stmtLeida = mysqli_prepare(
                    $conexion,
                    "UPDATE devolucion d
                     LEFT JOIN descripcionventa dv ON d.id_detalle = dv.id
                     LEFT JOIN venta v ON dv.id_venta = v.id
                     SET d.notificacion_leida = 1
                     WHERE (d.id_usuario = ? OR v.id_usuario = ?)
                       AND d.reembolso_realizado = 1"
                );
                mysqli_stmt_bind_param($stmtLeida, "ii", $id_usuario, $id_usuario);
                mysqli_stmt_execute($stmtLeida);
                mysqli_stmt_close($stmtLeida);
            }
            echo json_encode(["success" => true]);
            break;
    }
}

function crudReportes($obj){
    $tipo = $_GET['tipo'] ?? 'usuarios';
    $fechaInicio = $_GET['fechaInicio'] ?? '';
    $fechaFin = $_GET['fechaFin'] ?? '';

    switch($tipo){
        case 'usuarios':
            $sql = "SELECT id, rol, CONCAT(nombre, ' ', ap, ' ', am) as nom_completo, sexo, correo FROM usuarios";
            $obj->consultardatos($sql);
            break;

        case 'productos':
            $filtro = $obj->construirFiltroFechas("caducidad", $fechaInicio, $fechaFin, "WHERE");
            $sql = "SELECT id, categoria, barra, articulo, precio, marca, existencia, caducidad FROM articulos" . $filtro["sql"];
            $obj->consultardatos($sql, $filtro["tipos"], $filtro["parametros"]);
            break;

        case 'ventas':
            $qVentas = $obj->consultaVentasFinalizadas($fechaInicio, $fechaFin);
            $obj->consultardatos($qVentas["sql"], $qVentas["tipos"], $qVentas["parametros"]);
            break;

        case 'ganancias_mes':
            header('Content-Type: application/json; charset=utf-8');
            $datos = $obj->obtenerGananciasPorMes($fechaInicio, $fechaFin);
            echo json_encode(["data" => $datos], JSON_UNESCAPED_UNICODE);
            break;

        case 'devoluciones':
            $filtro = $obj->construirFiltroFechas("DATE(d.fecharegistro)", $fechaInicio, $fechaFin, "AND");
            $sql = "SELECT d.iddevolucion, d.cantidad, d.motivo, 
                           CASE 
                               WHEN d.estado = 'Aprobado' THEN 'Finalizado' 
                               ELSE d.estado 
                           END as estado, 
                           d.fecharegistro, 
                           a.articulo, a.barra, 
                           CONCAT(u.nombre, ' ', u.ap) as usuario,
                           dv.id_venta as folio_venta
                    FROM devolucion d
                    LEFT JOIN articulos a ON d.id_articulo = a.id
                    LEFT JOIN usuarios u ON d.id_usuario = u.id
                    LEFT JOIN descripcionventa dv ON d.id_detalle = dv.id
                    WHERE (d.estado = 'Aprobado' OR d.estado = 'Finalizado')
                      AND (d.tipo = 'devolucion' OR d.tipo IS NULL)" . $filtro["sql"] . " ORDER BY d.iddevolucion DESC";
            $obj->consultardatos($sql, $filtro["tipos"], $filtro["parametros"]);
            break;

        case 'garantias':
            $filtro = $obj->construirFiltroFechas("DATE(d.fecharegistro)", $fechaInicio, $fechaFin, "AND");
            $sql = "SELECT d.iddevolucion, d.cantidad, d.motivo, 
                           CASE 
                               WHEN d.tipo = 'cambio' THEN 'Cambio de Producto'
                               ELSE 'Devolución por Garantía'
                           END as tipo,
                           IFNULL(d.diferencia, 0.00) as diferencia,
                           CASE 
                               WHEN d.estado = 'Aprobado' THEN 'Finalizado' 
                               ELSE d.estado 
                           END as estado, 
                           d.fecharegistro, 
                           a.articulo, 
                           IFNULL(an.articulo, 'Reembolso/Devolución') as articulo_nuevo,
                           CONCAT(u.nombre, ' ', u.ap) as usuario,
                           dv.id_venta as folio_venta
                    FROM devolucion d
                    LEFT JOIN articulos a ON d.id_articulo = a.id
                    LEFT JOIN articulos an ON d.id_articulo_nuevo = an.id
                    LEFT JOIN usuarios u ON d.id_usuario = u.id
                    LEFT JOIN descripcionventa dv ON d.id_detalle = dv.id
                    WHERE (d.estado = 'Aprobado' OR d.estado = 'Finalizado')
                      AND d.tipo IN ('cambio', 'garantia', 'garantia_validada')" . $filtro["sql"] . " ORDER BY d.iddevolucion DESC";
            $obj->consultardatos($sql, $filtro["tipos"], $filtro["parametros"]);
            break;
    }
}

?>
