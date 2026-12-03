<?php
// Evitar acceso directo por URL a vista.php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    header('Location: index.html');
    exit;
}
$opcion = $_GET['opcion'] ?? '';
switch($opcion){
    case 1: login();break;
    case 2: menuAdministrador();break;
    case 3: subUsuarios(); break;
    case 4: frmUsuarios();break;
    case 5: menuEmpleado(); break;
    case 6: menuCliente(); break;
    case 7: subProductos(); break;
    case 8: frmArticulos(); break;
    case 9: frmCompras(); break;
    case 10: catalogoCliente(); break;
    case 11: tabla(); break;
    case 12: ventas(); break;
    case 13: ticketVenta(); break;
    case 14: frmdevolucion(); break;
    case 15: reportes(); break;
    case 16: carritoCliente(); break;
    case 17: historialComprasCliente(); break;
    case 18: subVentas(); break;
    case 19: pedidosTransferencia(); break;
    case 20: frmCuentaAdmin(); break;
}

function login(){
    echo '
    <form class="row g-3 justify-content-center mt-4 login" id="frmlogin">
    <div class="col-12"><h2 class="titulo">Bienvenidos al SISTEMA POS</h2></div>
  <div class="col-md-8">
    <label for="correo" class="form-label subtitulos">Correo</label>
    <input type="email" class="form-control" id="correo" name="correo">
  </div>
<div class="col-md-8">
    <label for="password" class="form-label subtitulos">Contrasena</label>
    <input type="password" class="form-control" id="password" name="password" oninput="validarPassword(this)">
  </div>
  <div class="col-md-8">
    <div class="row" id="validez" hidden>
    <div class="col-12 invalido" id="digitos">Al menos 8 digitos</div>
    <div class="col-12 invalido" id="mayuscula">Al menos una mayuscula</div>
    <div class="col-12 invalido" id="minuscula">Al menos una minuscula</div>
    <div class="col-12 invalido" id="numero">Al menos un numero</div>
    <div class="col-12 invalido" id="caracterespecial">Al menos un caracter especial</div>
    </div>
  </div>
  
  <div class="col-12 text-center mb-4">
    <button type="submit" class="btn btn-primary" onclick="validarLogin(2,15,3)">Entrar</button>
  </div>
</form>
    ';
}

function menuAdministrador(){
  ?>
  <nav class="sidebar-responsive navbar navbar-expand-lg navbar-light bg-light flex-column">
  <div class="container-fluid flex-column align-items-stretch h-100">
    
    <div class="d-flex justify-content-between align-items-center w-100">
      <a class="navbar-brand" href="#">POS (Admin)</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuAdmin" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse flex-column justify-content-between w-100 mt-2" id="menuAdmin">
      <ul class="navbar-nav flex-column me-auto mb-2 mb-lg-0 w-100">
        <li class="nav-item">
          <a class="nav-link" href="#" onclick="mostrarVistas(1,3,4,3,1);">Usuarios</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="mostrarVistas(1,7,4,3,2);">Productos</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="mostrarVistas(1,18,0,3,0);">Ventas</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="limpiarContendor(3); mostrarVistas(1,14,0,4,0);">Devoluciones</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="mostrarVistas(1,15,0,4,0);">Reportes</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="cerrarSesion();">Cerrar sesión</a>
        </li>
      </ul>
    </div>
    
  </div>
</nav>
  <?php
}

function menuEmpleado(){
  ?>
  <nav class="sidebar-responsive navbar navbar-expand-lg navbar-light bg-light flex-column">
  <div class="container-fluid flex-column align-items-stretch h-100">
    
    <div class="d-flex justify-content-between align-items-center w-100">
      <a class="navbar-brand" href="#">POS (Empleado)</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuEmp" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse flex-column justify-content-between w-100 mt-2" id="menuEmp">
      <ul class="navbar-nav flex-column me-auto mb-2 mb-lg-0 w-100">
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="mostrarVistas(1,7,0,3,2);">Productos</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="limpiarContendor(3); mostrarVistas(1,12,0,4,0);">Ventas</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="limpiarContendor(3); mostrarVistas(1,14,0,4,0);">Devoluciones</a>
        </li>
         <li class="nav-item">
          <a class="nav-link" href="#" onclick="cerrarSesion();">Cerrar sesión</a>
        </li>
      </ul>
    </div>
    
  </div>
</nav>
  <?php
}

function menuCliente(){
  ?>
  <nav class="sidebar-responsive navbar navbar-expand-lg navbar-light bg-light flex-column">
  <div class="container-fluid flex-column align-items-stretch h-100">
    
    <div class="d-flex justify-content-between align-items-center w-100">
      <a class="navbar-brand" href="#">POS (Tienda)</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuCli" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse flex-column justify-content-between w-100 mt-2" id="menuCli">
      <ul class="navbar-nav flex-column me-auto mb-2 mb-lg-0 w-100">
        <li class="nav-item">
          <a class="nav-link" href="#" onclick="limpiarContendor(3); mostrarVistas(1,10,0,4,0);">Catálogo</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#" onclick="mostrarVistas(1,16,0,4,0);">
            <i class="bi bi-cart3"></i> Carrito
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#" onclick="mostrarVistas(1,17,0,4,0);">
            <i class="bi bi-clock-history"></i> Historial de compras
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link d-flex justify-content-between align-items-center" href="#" onclick="verNotificacionesCliente();">
            <span><i class="bi bi-bell"></i> Notificaciones</span>
            <span id="badgeNotifCliente" class="badge bg-danger rounded-pill" hidden>0</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#" onclick="cerrarSesion();">Cerrar sesión</a>
        </li>
      </ul>
      <div id="alertaNotifMenuCliente" class="alert alert-success p-2 mt-2 mb-0 small" hidden>
        <div class="fw-bold mb-1">Reembolso realizado</div>
        <div id="textoNotifMenuCliente" class="mb-2"></div>
        <button type="button" class="btn btn-sm btn-outline-success w-100 py-0" onclick="verNotificacionesCliente();">Ver / Entendido</button>
      </div>
    </div>
    
  </div>
</nav>
  <?php
}

function subUsuarios(){
  echo '<div class="m-3">
  <button type="button" class="btn btn-primary" onclick="mostrarVistas(1,11,4,4,1);">Ver usuarios</button>
  <button type="button" class="btn btn-success" onclick="mostrarVistas(1,4,0,4,0);">Registrar</button>
  </div>';
}

function subProductos(){
  echo '<div class="m-3">
  <button type="button" class="btn btn-primary" onclick="mostrarVistas(1,11,4,4,2);">Ver productos</button>
  <button type="button" class="btn btn-success" onclick="mostrarVistas(1,8,0,4,0);">Registrar</button>
  </div>';
}

function subVentas(){
  $esAdmin = (($_SESSION['usuario_rol'] ?? '') === 'Administrador');
  $btnTarjeta = $esAdmin
    ? '<button type="button" class="btn btn-info text-white" onclick="mostrarVistas(1,20,0,4,0);">Tarjeta / Clave Bancaria</button>'
    : '';
  echo '<div class="m-3">
  <button type="button" class="btn btn-primary" onclick="mostrarVistas(1,12,0,4,0);">Nueva Venta (POS)</button>
  <button type="button" class="btn btn-warning" onclick="mostrarVistas(1,19,0,4,0);">Pedidos Pendientes</button>
  ' . $btnTarjeta . '
  </div>';
}

function frmUsuarios(){
  echo '
  <form class="row g-3 m-3" id="frmUsuarios">
  <input type="hidden" id="id" name="id">
  <div class="col-12"><h2>Registro de usuarios</h2></div>
  <div class="col-md-3">
    <label for="rol" class="form-label">Rol</label>
    <select class="form-select" id="rol" name="rol" required>
      <option selected disabled value="">Elige una opcion...</option>
      <option>Administrador</option>
      <option>Empleado</option>
      <option>Cliente</option>
    </select>
  </div>
  <div class="col-md-4">
    <label for="nombre" class="form-label">Nombre</label>
    <input type="text" class="form-control" id="nombre" name="nombre" required>
  </div>
  <div class="col-md-4">
    <label for="ap" class="form-label">Apellido Paterno</label>
    <input type="text" class="form-control" id="ap" name="ap" required>
  </div>
  <div class="col-md-4">
    <label for="am" class="form-label">Apellido Materno</label>
    <input type="text" class="form-control" id="am" name="am" required>
  </div>
   <div class="col-md-3">
    <label for="sexo" class="form-label">Sexo</label>
    <select class="form-select" id="sexo" name="sexo" required>
      <option selected disabled value="">Elige una opcion...</option>
      <option>Hombre</option>
      <option>Mujer</option>
    </select>
  </div>
  <div class="col-md-4">
    <label for="correo" class="form-label">Correo</label>
    <input type="text" class="form-control" id="correo" name="correo" required>
  </div>
  <div class="col-md-4">
    <label for="password" class="form-label">Contrasena predeterminada</label>
    <input type="text" class="form-control" id="password" name="password" required>
  </div>
  <div class="col-12">
    <button class="btn btn-primary" type="submit" onclick="validarFrmUsuarios(2,16,1,4,1);">Enviar</button>
  </div>
</form>
  ';
}

function frmArticulos(){
  echo '
  <form class="row g-3 m-3" id="frmArticulos">
  <input type="hidden" id="id" name="id">
  <div class="col-12"><h2>Registro de Artículos / Productos</h2></div>
  <div class="col-md-4">
    <label for="barra" class="form-label">Código de Barra</label>
    <input type="text" class="form-control" id="barra" name="barra" required>
  </div>
  <div class="col-md-4">
    <label for="articulo" class="form-label">Nombre del Artículo</label>
    <input type="text" class="form-control" id="articulo" name="articulo" required>
  </div>
  <div class="col-md-4">
    <label for="precio" class="form-label">Precio de Venta</label>
    <input type="number" step="0.01" min="0" class="form-control" id="precio" name="precio" required>
  </div>
  <div class="col-md-4">
    <label for="existencia" class="form-label">Existencia inicial</label>
    <input type="number" min="0" class="form-control" id="existencia" name="existencia" value="0" required oninput="togglePrecioCompra(this.value)">
  </div>
  <div class="col-md-4" id="divPrecioCompra">
    <label for="precio_compra" class="form-label">Precio de Compra</label>
    <input type="number" step="0.01" min="0.01" class="form-control" id="precio_compra" name="precio_compra" placeholder="Solo si hay existencia inicial" disabled>
  </div>
  <div class="col-md-4">
    <label for="categoria" class="form-label">Categoría</label>
    <select class="form-select" id="categoria" name="categoria" required>
      <option selected disabled value="">Elige una categoría...</option>
      <option value="Bebidas">Bebidas</option>
      <option value="Alimentos">Alimentos</option>
      <option value="Limpieza">Limpieza</option>
      <option value="Farmacia">Farmacia</option>
      <option value="Electrónica">Electrónica</option>
      <option value="Abarrotes">Abarrotes</option>
      <option value="Lácteos">Lácteos</option>
      <option value="General">General</option>
    </select>
  </div>
  <div class="col-md-4">
    <label for="marca" class="form-label">Marca</label>
    <input type="text" class="form-control" id="marca" name="marca" required>
  </div>
  <div class="col-md-4">
    <label for="caducidad" class="form-label">Fecha de Caducidad</label>
    <input type="date" class="form-control" id="caducidad" name="caducidad" required>
  </div>
  <div class="col-12">
    <button class="btn btn-primary" type="submit" onclick="validarFrmArticulos(2,17,1,4,2);">Enviar</button>
    <button class="btn btn-secondary" type="button" onclick="mostrarVistas(1,11,4,4,2);">Cancelar</button>
  </div>
</form>
  ';
}

function frmCompras(){
  echo '
  <form class="row g-3 m-3" id="frmCompras">
  <input type="hidden" id="id_articulo" name="id_articulo">
  <div class="col-12"><h2>Registro de Compras (Aumentar Stock)</h2></div>
  <div class="col-md-6">
    <label for="articulo" class="form-label">Articulo Seleccionado</label>
    <input type="text"  class="form-control" id="articulo" name="articulo" disabled>
  </div>
  <div class="col-md-3">
    <label for="cantidad" class="form-label">Cantidad</label>
    <input type="number" min="1" class="form-control" id="cantidad" name="cantidad" required>
  </div>
  <div class="col-md-3">
    <label for="precio_compra" class="form-label">Precio Unitario de Compra</label>
    <input type="number" step="0.01" min="0.01" class="form-control" id="precio_compra" name="precio_compra" required>
  </div>
  <div class="col-12">
    <button class="btn btn-primary" type="submit" onclick="validarFrmCompras(2,18,1,4,3);">Registrar Compra</button>
    <button class="btn btn-secondary" type="button" onclick="mostrarVistas(1,11,4,4,2);">Cancelar</button>
  </div>
</form>
  ';
}

function catalogoCliente(){
  echo '
  <div class="container-fluid p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2>Catálogo de Productos</h2>
    </div>

    <!-- Filtro por categoría y búsqueda -->
    <div class="row g-3 mb-4 p-3 bg-light rounded shadow-sm">
      <div class="col-md-6">
        <label for="filtroCategoria" class="form-label fw-bold">Filtrar por Categoría:</label>
        <select class="form-select" id="filtroCategoria" onchange="filtrarTarjetas(this.value);">
          <option value="todos" selected>Todas las categorías</option>
        </select>
      </div>
      <div class="col-md-6">
        <label for="buscarTexto" class="form-label fw-bold">Buscar por nombre o marca:</label>
        <input type="text" class="form-control" id="buscarTexto" placeholder="Escribe para buscar..." onkeyup="filtrarTarjetasTexto(this.value);">
      </div>
    </div>

    <!-- Contenedor dinámico de Artículos en Tarjetas -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4" id="contenedorTarjetas">
    </div>
  </div>
  ';
}

function tabla(){
  echo '
  <div class="table-responsive m-3">
  <table class="table table-striped" id="tblDatos">
    <thead><tr></tr></thead>
    <tbody></tbody>
  </table>
  </div>
  ';
}
function ventas(){
  ?>
  <div class="container mt-3">
    <h3>Gestion de ventas</h3>
  <div class="row">
    <div class="col-3">
      <form class="row g-3 needs-validation" id="frmBuscar">
        <div class="col-md-12">
            <input type="text" class="form-control" id="buscar" name="buscar" 
            placeholder="Buscar por nombre o codigo barra" oninput="buscarArticulo(2,19,4,this.value)">
       </div>
         <div class="table-responsive" hidden id="tbl">
        <table class="table table-borderless">
          <thead>
            <tr>
              <th scope="col"></th>
              <th scope="col"></th>
              <th scope="col"></th>
    </tr>
    <tbody id="tblbuscar"></tbody>
         </thead>
        </table>
      </div>
      </form>
      <form class="row g-3" id="frmDetalleVenta">
     <div class="col-md-12">
      <input type="text" class="form-control" id="id" name="id" hidden>
    <label for="barra" class="form-label">Codigo de Barra</label>
    <input type="text" class="form-control" id="barra" name="barra" oninput="buscarArticuloCodigo(2,19,1,this.value)">
  </div>
  <div class="col-md-12">
    <label class="form-label">Articulo: <Strong id="articulo"></Strong></label>
  </div>
  <div class="col-md-12">
    <label class="form-label" for="precio">Precio 
      <input type="text" class="form-control" id="precio" name="precio" readonly></label>
  </div>
  <div class="col-md-12">
    <label for="cantidad" class="form-label">Cantidad</label>
    <input type="number" class="form-control" id="cantidad" name="cantidad" value="1" min="1">
  </div>
  <div class="col-12">
    <button class="btn btn-primary" type="submit" onclick="validarDetalleVenta(2,19,2)">Agregar</button>
  </div>
</form>
    </div>
    <div class="col-8">
      <div class="table-responsive">
        <table class="table table-borderless">
          <thead>
            <tr>
      <th scope="col">Descripcion</th>
      <th scope="col">Precio</th>
      <th scope="col">Cantidad</th>
      <th scope="col">Subtotal</th>
      <th scope="col"></th>
    </tr>
    <tbody id="tblVenta"></tbody>
         </thead>
        </table>
      </div>
    </div>
    <div class="col-12 mt-2 bg-white-50">
      <form class="row g-3 needs-validation" id="frmPago" onsubmit="return false;">
  <div class="col-md-5">
    <label for="mPago" class="form-label">Metodo de pago</label>
    <select class="form-select" id="mPago" name="mPago" onchange="seleccionarMetodoPago(this.value)">
      <option selected disabled value="">Selecciona una opcion</option>
      <option value="1">Efectivo</option>
      <option value="2">Tarjeta de debito</option>
      <option value="3">Tarjeta de credito</option>
      <option value="4">Transferencia</option>
    </select>
  </div>
  <div class="col-md-3" id="DivCambio" hidden>
    <label for="cambio" class="form-label">Cambio</label>
    <input type="text" class="form-control" id="cambio" disabled>
  </div>
  <div class="col-md-3">
    <label for="total" class="form-label">Total</label>
    <input type="text" class="form-control" id="total" name="total" value="0.00" readonly>
  </div>
  <div class="col-md-3" id="DivTotalCo" hidden>
    <label for="totalC" class="form-label">Total + comision</label>
    <input type="text" class="form-control" id="totalC" name="totalC" readonly>
  </div>
  <div class="col-md-6" id="DivMonto" hidden>
    <label for="monto" class="form-label">Monto recibido</label>
    <input type="text" class="form-control" id="monto">
  </div>
  <div class="col-md-6" id="DivTarjeta" hidden>
    <label for="tarjeta" class="form-label">Numero de tarjeta</label>
    <input type="text" class="form-control" id="tarjeta" name="tarjeta">
  </div>
  <div class="col-md-5" id="DivTarjetaRe" hidden>
    <label for="tarjetaRe" class="form-label">Tarjeta reconocida</label>
    <input type="text" class="form-control" id="tarjetaRe" disabled>
  </div>
  <div class="col-md-4" id="DivFecha" hidden>
    <label for="fecha" class="form-label">Fecha de vencimiento (Mes y Año)</label>
    <input type="month" class="form-control" id="fecha" name="fecha" min="<?= date('Y-m') ?>">
  </div>
   <div class="col-md-4" id="Divcvc" hidden>
    <label for="cvc" class="form-label">CVC</label>
    <input type="text" class="form-control" id="cvc" name="cvc">
  </div>
  <div class="col-12" id="DivTransferenciaPOS" hidden>
    <div class="row g-3 p-3 border rounded bg-light">
      <div class="col-md-6">
        <label for="folioTransferenciaPOS" class="form-label fw-bold">Folio de transferencia</label>
        <input type="text" class="form-control" id="folioTransferenciaPOS" name="folio_transferencia" placeholder="Ingresa el folio / clave de rastreo">
      </div>
      <div class="col-md-6 d-flex align-items-end">
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" id="confirmarTransferenciaPOS" name="confirmar_transferencia" value="1">
          <label class="form-check-label fw-bold text-success" for="confirmarTransferenciaPOS">
            Confirmo que se recibió el pago por transferencia
          </label>
        </div>
      </div>
    </div>
  </div>
   <div class="col-12 text-center">
    <button class="btn btn-success" type="button" onclick="validarPago(2,19,5)">Cobrar</button>
    <button class="btn btn-danger" type="button" onclick="cancelarVenta(2,19,7)">Cancelar</button>
  </div>
</form>
    </div>
  </div>
</div>
  <?php
}

function ticketVenta(){
  ?>
  <div class="ticket-container">
    <div class="ticket-header">
      <h4 class="m-0 fw-bold">TIENDA TEC</h4>
      <p class="m-0 small">COMPROBANTE DE VENTA</p>
      <hr class="ticket-linea">
      <p class="m-0 text-start small"><strong>Folio:</strong> #<span id="ticketFolio"></span></p>
      <p class="m-0 text-start small"><strong>Fecha:</strong> <span id="ticketFecha"></span></p>
      <p class="m-0 text-start small"><strong>Operación:</strong> <span id="ticketAccion" class="fw-bold">Venta en Tienda</span></p>
      <p class="m-0 text-start small"><strong>Método de pago:</strong> <span id="ticketMetodoPago" class="fw-bold">Efectivo</span></p>
      <p class="m-0 text-start small elemento-oculto" id="ticketFolioTransfContenedor"><strong>Folio transferencia:</strong> <span id="ticketFolioTransf"></span></p>
      <p class="m-0 text-start small elemento-oculto" id="ticketClienteContenedor"><strong>Cliente:
      </strong> <span id="ticketCliente"></span></p>
      <hr class="ticket-linea">
    </div>

    <table class="ticket-tabla">
      <thead>
        <tr>
          <th style="text-align: left;">Cant</th>
          <th style="text-align: left;">Desc</th>
          <th class="ticket-precio">P.U.</th>
          <th class="ticket-subtotal">Subt</th>
        </tr>
      </thead>
      <tbody id="ticketDetalleCuerpo"></tbody>
    </table>

    <hr class="ticket-linea">
    <div class="ticket-total-seccion">
      <strong>TOTAL:</strong>
      <strong>$<span id="ticketTotal">0.00</span></strong>
    </div>

    <div class="ticket-pie">
      <p class="m-0 mt-1 fw-bold small elemento-oculto" id="ticketLeyendaRecoger">Presenta este ticket en tienda para recoger tus productos</p>
      <p class="m-0 fst-italic">revisa su cambio antes de salir, porque no hay devoluciones</p>
      <p class="m-0 mt-2">¡Gracias por su compra!</p>
    </div>
  </div>
  <?php
}
function frmdevolucion(){
  ?>
  <div class="row mt-3">
    <div class="col-12 d-flex justify-content-between align-items-center mb-2">
      <h3>Módulo de Devoluciones</h3>
    </div>

    <!-- Pestañas para Registro Manual, Devoluciones Pendientes y Garantías Pendientes -->
    <div class="col-12">
      <ul class="nav nav-tabs mb-3" id="tabDevoluciones" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" id="tab-manual-btn" data-bs-toggle="tab" data-bs-target="#tab-manual" type="button" role="tab" aria-controls="tab-manual" aria-selected="true">
            <i class="bi bi-pencil-square"></i> Registro Manual
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-pendientes-btn" data-bs-toggle="tab" data-bs-target="#tab-pendientes" type="button" role="tab" aria-controls="tab-pendientes" aria-selected="false" onclick="cargarDevolucionesPendientes();">
            <i class="bi bi-clock-history"></i> Devoluciones Pendientes
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-garantias-btn" data-bs-toggle="tab" data-bs-target="#tab-garantias" type="button" role="tab" aria-controls="tab-garantias" aria-selected="false" onclick="cargarGarantiasPendientesAdmin();">
            <i class="bi bi-shield-check"></i> Garantías Pendientes
          </button>
        </li>
      </ul>
    </div>

    <div class="tab-content w-100" id="tabDevolucionesContent">
      <!-- Pestaña 1: Registro Manual -->
      <div class="tab-pane fade show active" id="tab-manual" role="tabpanel" aria-labelledby="tab-manual-btn">
        <div class="row">
          <div class="col-4 col-md-3">
              <form class="row g-3" id="frmbuscar" onsubmit="return false;">
                  <div class="col-12">
                      <input type="text" class="form-control" id="buscar" name="buscar" placeholder="Buscar folio..." oninput="buscardetalledevolucion(this.value)">
                  </div>
              </form>
          </div>
          <div class="col-8 col-md-9">
              <div class="table-responsive border rounded-3 mt-2">
                  <table class="table table-striped mb-0">
                      <thead>
                          <tr>
                              <th scope="col">#</th>
                              <th scope="col">Descripción</th>
                              <th scope="col">Cantidad</th>
                              <th scope="col">Precio unitario</th>
                              <th scope="col">Subtotal</th>
                              <th scope="col">Motivo de devolución</th>
                              <th scope="col">Acciones</th>
                          </tr>
                      </thead>
                      <tbody id="tbldevolucion">
                          <tr><td colspan="7" class="text-center text-muted">Ingresa un folio de venta para ver los artículos</td></tr>
                      </tbody>
                  </table>
              </div>
          </div>
        </div>
        <div class="row mt-2 text-center">
            <div class="col-12">
                <h4>Monto: <strong id="lbl_monto_devolucion">$0.00</strong></h4>
            </div>
            <div class="col-12 textcenter mt-2">
                <button class="btn btn-primary" type="button" onclick="procesardevolucion(12,2)">Aceptar</button>
                <button class="btn btn-danger" type="button" onclick="cancelardevolucion()">Cancelar</button>
            </div>
        </div>
      </div>

      <!-- Pestaña 2: Devoluciones Pendientes -->
      <div class="tab-pane fade" id="tab-pendientes" role="tabpanel" aria-labelledby="tab-pendientes-btn">
        <div class="table-responsive border rounded-3 p-3 bg-white shadow-sm">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 text-primary"><i class="bi bi-hourglass-split"></i> Solicitudes de Devolución por Confirmar</h5>
            <button class="btn btn-sm btn-outline-primary" type="button" onclick="cargarDevolucionesPendientes();">
              <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
          </div>
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th># Solicitud</th>
                <th>Folio Venta</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Artículo</th>
                <th class="text-center">Cantidad</th>
                <th class="text-end">Monto Total</th>
                <th>Motivo</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Acciones</th>
              </tr>
            </thead>
            <tbody id="tblDevolucionesPendientes">
              <tr><td colspan="10" class="text-center text-muted py-3">Cargando devoluciones pendientes...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Pestaña 3: Garantías Pendientes -->
      <div class="tab-pane fade" id="tab-garantias" role="tabpanel" aria-labelledby="tab-garantias-btn">
        <div class="table-responsive border rounded-3 p-3 bg-white shadow-sm">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 text-primary"><i class="bi bi-shield-exclamation"></i> Solicitudes de Garantía por Validar</h5>
            <button class="btn btn-sm btn-outline-primary" type="button" onclick="cargarGarantiasPendientesAdmin();">
              <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
          </div>
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th># Solicitud</th>
                <th>Folio Venta</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Tipo Trámite</th>
                <th>Artículo Original</th>
                <th>Cambio / Solicitud</th>
                <th class="text-end">Diferencia</th>
                <th>Motivo Falla</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Acciones</th>
              </tr>
            </thead>
            <tbody id="tblGarantiasPendientes">
              <tr><td colspan="11" class="text-center text-muted py-3">Cargando garantías pendientes...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
  <?php
}

function reportes(){
  ?>
  <div class="container-fluid p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2>Módulo de Reportes</h2>
      <button class="btn btn-success" type="button" onclick="descargarReporteExcel();">
        <i class="bi bi-file-earmark-excel"></i> Descargar Excel
      </button>
    </div>

    <!-- Filtros de Reporte -->
    <div class="row g-3 mb-4 p-3 bg-light rounded shadow-sm align-items-end">
      <div class="col-md-4">
        <label for="selectTipoReporte" class="form-label fw-bold">Tipo de Reporte:</label>
        <select class="form-select" id="selectTipoReporte" onchange="cambiarTipoReporte(this.value);">
          <option value="usuarios" selected>Historial de Usuarios</option>
          <option value="productos">Historial de Productos</option>
          <option value="ventas">Historial de Ventas (Finalizadas)</option>
          <option value="devoluciones">Historial de Devoluciones (Finalizadas)</option>
          <option value="garantias">Historial de Garantías (Finalizadas)</option>
        </select>
      </div>
      <div class="col-md-3">
        <label for="fechaInicioReporte" class="form-label fw-bold">Fecha Inicio:</label>
        <input type="date" class="form-control" id="fechaInicioReporte" onchange="filtrarReporte();">
      </div>
      <div class="col-md-3">
        <label for="fechaFinReporte" class="form-label fw-bold">Fecha Fin:</label>
        <input type="date" class="form-control" id="fechaFinReporte" onchange="filtrarReporte();">
      </div>
      <div class="col-md-2">
        <button class="btn btn-secondary w-100" type="button" onclick="limpiarFiltrosReporte();">Limpiar Filtros</button>
      </div>
    </div>

    <!-- Resumen de Ganancia por Mes (solo visible en Reporte de Ventas) -->
    <div id="contenedorGananciasMes" class="card shadow-sm mb-4" hidden>
      <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Ganancia por Mes (Ventas vs Compras)</h5>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0 align-middle">
            <thead class="table-secondary">
              <tr>
                <th>Mes</th>
                <th class="text-end">Total Ventas ($)</th>
                <th class="text-end">Total Compras ($)</th>
                <th class="text-end">Ganancia ($)</th>
              </tr>
            </thead>
            <tbody id="tblGananciasMes">
              <tr><td colspan="4" class="text-center text-muted py-3">Cargando resumen mensual...</td></tr>
            </tbody>
            <tfoot id="tfootGananciasMes" class="table-light fw-bold"></tfoot>
          </table>
        </div>
      </div>
    </div>

    <!-- Tabla con DataTable -->
    <div class="table-responsive bg-white p-3 rounded shadow-sm">
      <table class="table table-striped table-hover w-100" id="tblReportes">
        <thead><tr></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
  <?php
}

function carritoCliente(){
  ?>
  <div class="container-fluid p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2><i class="bi bi-cart3"></i> Mi Carrito de Compras</h2>
      <button class="btn btn-primary" type="button" onclick="mostrarVistas(1,10,0,4,0);">
        <i class="bi bi-shop"></i> Seguir comprando
      </button>
    </div>

    <div class="row">
      <!-- Tabla de artículos del carrito -->
      <div class="col-lg-8">
        <div class="table-responsive bg-white p-3 rounded shadow-sm mb-3">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th scope="col">Artículo</th>
                <th scope="col" class="text-center">Precio</th>
                <th scope="col" class="text-center">Cantidad</th>
                <th scope="col" class="text-end">Subtotal</th>
                <th scope="col" class="text-center">Eliminar</th>
              </tr>
            </thead>
            <tbody id="tblCarritoCliente">
              <tr>
                <td colspan="5" class="text-center text-muted">Cargando carrito...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Resumen y formulario de finalizar compra -->
      <div class="col-lg-4">
        <div class="card p-3 shadow-sm border-0 bg-white">
          <h4 class="card-title text-primary border-bottom pb-2">Resumen del Pedido</h4>
          <div class="d-flex justify-content-between my-2 fs-5">
            <strong>Total a pagar:</strong>
            <strong class="text-success">$<span id="lblTotalCarrito">0.00</span></strong>
          </div>

          <form id="frmPagoCarrito" class="mt-3" enctype="multipart/form-data">
            <input type="hidden" id="totalCarritoInput" name="total" value="0.00">
            <input type="hidden" id="idUsuarioCarrito" name="id_usuario" value="0">
            <input type="hidden" id="clienteCarrito" name="cliente" value="">

            <div class="mb-3">
              <label for="mPagoCarrito" class="form-label fw-bold">Método de pago</label>
              <select class="form-select" id="mPagoCarrito" name="mPago" onchange="seleccionarMetodoPagoCarrito(this.value)">
                <option selected disabled value="">Selecciona una opción</option>
                <option value="1">Efectivo</option>
                <option value="2">Tarjeta de débito</option>
                <option value="3">Tarjeta de crédito</option>
                <option value="4">Transferencia</option>
              </select>
            </div>

            <!-- Efectivo -->
            <div id="divMontoCarrito" class="mb-3" hidden>
              <div class="alert alert-info py-2 px-3 small mb-0">
                <strong>Pago en efectivo:</strong> tu pedido quedará <strong>pendiente</strong> hasta que realices el pago en caja y el administrador finalice la venta. Una vez finalizado podrás descargar tu ticket.
              </div>
            </div>

            <!-- Tarjeta crédito/débito -->
            <div id="divTarjetaCarrito" class="mb-3" hidden>
              <!-- Selector de tarjetas guardadas previamente por el usuario -->
              <div id="divTarjetasGuardadas" class="mb-3" style="display: none;">
                <label for="selectTarjetasGuardadas" class="form-label fw-bold text-success">
                  <i class="bi bi-wallet2"></i> Tarjetas guardadas
                </label>
                <select class="form-select form-select-sm" id="selectTarjetasGuardadas" onchange="seleccionarTarjetaGuardada(this.value)">
                  <option value="">-- Ingresar nueva tarjeta --</option>
                </select>
              </div>

              <div id="divTotalCoCarrito" class="mb-2" hidden>
                <label class="form-label text-primary">Total + Comisión</label>
                <input type="text" class="form-control fw-bold" id="totalCCarrito" name="totalC" readonly>
              </div>
              <div class="mb-2">
                <label for="tarjetaCarrito" id="lblNumeroTarjeta" class="form-label">Número de tarjeta (16 dígitos)</label>
                <input type="text" class="form-control" id="tarjetaCarrito" name="tarjeta" maxlength="16" placeholder="16 dígitos de tarjeta">
              </div>
              <div class="mb-2">
                <label for="tarjetaReCarrito" class="form-label">Banco reconocido</label>
                <input type="text" class="form-control fw-bold" id="tarjetaReCarrito" name="banco_detectado" readonly>
              </div>
              <div class="row g-2">
                <div class="col-7">
                  <label for="fechaCarrito" class="form-label">Vencimiento (Mes/Año)</label>
                  <input type="month" class="form-control" id="fechaCarrito" name="fecha" min="<?= date('Y-m') ?>">
                </div>
                <div class="col-5">
                  <label for="cvcCarrito" class="form-label">CVC</label>
                  <input type="password" class="form-control" id="cvcCarrito" name="cvc" maxlength="4" placeholder="3 o 4 dígitos">
                </div>
              </div>
            </div>

            <!-- Transferencia bancaria: QR y CLABE dinámicos del administrador + Comprobante -->
            <div id="divTransferenciaCarrito" class="mb-3" hidden>
              <div id="divTransferenciaNoDisponible" class="alert alert-danger py-2 px-3 small mb-0" hidden>
                El método de pago por transferencia no está disponible porque el administrador aún no ha registrado su tarjeta y clave bancaria. Selecciona otro método de pago.
              </div>
              <div id="divTransferenciaDisponible" hidden>
                <div class="border rounded p-3 bg-light text-center mb-3">
                  <h6 class="fw-bold text-primary mb-2">Escanea el QR o realiza tu transferencia</h6>
                  <img id="imgQrTransferenciaAdmin" src="" alt="Código QR para transferencia" class="img-thumbnail mb-2" width="160" height="160">
                  <div class="text-start small bg-white p-2 rounded border">
                    <p class="mb-1"><strong>Banco:</strong> <span id="lblBancoAdmin"></span></p>
                    <p class="mb-1"><strong>Beneficiario:</strong> <span id="lblTitularAdmin"></span></p>
                    <p class="mb-1"><strong>Tarjeta:</strong> <span id="lblTarjetaAdmin"></span></p>
                    <p class="mb-1"><strong>CLABE Interbancaria:</strong></p>
                    <div class="input-group input-group-sm">
                      <input type="text" class="form-control fw-bold" id="clabeAdminTexto" value="" readonly>
                      <button class="btn btn-outline-primary" type="button" onclick="copiarClabeAdmin();">Copiar</button>
                    </div>
                  </div>
                </div>
                <div class="mb-2">
                  <label for="clabeClienteCarrito" class="form-label fw-bold">Tu CLABE Interbancaria (18 dígitos)</label>
                  <input type="text" class="form-control" id="clabeClienteCarrito" name="clabe_cliente" maxlength="18" placeholder="Para reembolsos en devoluciones o cambios" oninput="reconocerBancoClabeCliente(this.value)">
                </div>
                <div class="mb-2">
                  <label for="bancoClienteCarrito" class="form-label">Banco reconocido</label>
                  <input type="text" class="form-control fw-bold" id="bancoClienteCarrito" name="banco_cliente" readonly placeholder="Se detecta automáticamente">
                </div>
                <div class="mb-2">
                  <label for="comprobanteCarrito" class="form-label fw-bold">Subir comprobante de transferencia</label>
                  <input type="file" class="form-control" id="comprobanteCarrito" name="comprobante" accept=".jpg,.jpeg,.png,.webp,.pdf">
                  <small class="text-muted">Formatos permitidos: JPG, PNG, WEBP o PDF.</small>
                </div>
                <div class="alert alert-warning py-2 px-3 small mb-0">
                  Tu pedido quedará <strong>pendiente</strong> hasta que el administrador valide la recepción de tu transferencia. Una vez validado podrás descargar tu ticket.
                </div>
              </div>
            </div>

            <button class="btn btn-success w-100 py-2 fs-5 mt-3" type="button" onclick="finalizarCompraCarrito();">
              <i class="bi bi-check-circle"></i> Finalizar Compra
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
  <?php
}

function historialComprasCliente(){
  ?>
  <div class="container-fluid p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2><i class="bi bi-clock-history"></i> Mis Compras Realizadas</h2>
      <button class="btn btn-primary" type="button" onclick="mostrarVistas(1,10,0,4,0);">
        <i class="bi bi-shop"></i> Ir al Catálogo
      </button>
    </div>

    <div class="table-responsive bg-white p-3 rounded shadow-sm">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th scope="col">Folio Venta</th>
            <th scope="col">Fecha</th>
            <th scope="col">Artículo</th>
            <th scope="col" class="text-center">Cantidad</th>
            <th scope="col" class="text-end">Subtotal</th>
            <th scope="col">Método Pago</th>
            <th scope="col" class="text-center">Estado</th>
            <th scope="col" class="text-center">Acciones</th>
          </tr>
        </thead>
        <tbody id="tblHistorialCompras">
          <tr>
            <td colspan="8" class="text-center text-muted">Cargando historial de compras...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
  <?php
}

function pedidosTransferencia(){
  ?>
  <div class="container-fluid p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Pedidos Pendientes (Efectivo y Transferencia)</h3>
      <button class="btn btn-outline-primary btn-sm" type="button" onclick="cargarPedidosTransferencia();">
        Actualizar
      </button>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="contenedorPedidosTransferencia">
      <div class="col-12 text-center text-muted py-4">Cargando pedidos pendientes...</div>
    </div>
  </div>

  <!-- Modal reutilizable para ver artículos o comprobante del pedido -->
  <div class="modal fade" id="modalPedidoTransferencia" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title" id="modalPedidoTitulo">Detalle del Pedido</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body" id="modalPedidoCuerpo"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
        </div>
      </div>
    </div>
  </div>
  <?php
}

function frmCuentaAdmin(){
  if (($_SESSION['usuario_rol'] ?? '') !== 'Administrador') {
    echo '<div class="container-fluid p-3"><div class="alert alert-danger">Acceso restringido: solo el administrador puede registrar o editar la tarjeta bancaria.</div></div>';
    return;
  }
  ?>
  <div class="container-fluid p-3">
    <h2 class="mb-3">Tarjeta y Clave Bancaria del Administrador</h2>

    <!-- Tarjeta registrada actual (visible si ya existe registro) -->
    <div id="cardCuentaAdminRegistrada" class="card shadow-sm border-primary mb-4" hidden>
      <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Cuenta Bancaria Activa para Transferencias</h5>
        <button type="button" class="btn btn-light btn-sm fw-bold" onclick="habilitarEdicionCuentaAdmin();">
          Editar Tarjeta / Clave
        </button>
      </div>
      <div class="card-body">
        <div class="row align-items-center g-3">
          <div class="col-md-8">
            <p class="mb-1"><strong>Titular / Beneficiario:</strong> <span id="verTitularAdmin"></span></p>
            <p class="mb-1"><strong>Banco:</strong> <span id="verBancoAdmin"></span></p>
            <p class="mb-1"><strong>Número de Tarjeta:</strong> <span id="verTarjetaAdmin" class="fw-bold text-primary"></span></p>
            <p class="mb-1"><strong>CLABE Interbancaria:</strong> <span id="verClabeAdmin" class="fw-bold text-success"></span></p>
            <p class="mb-0"><strong>Fecha de Vencimiento:</strong> <span id="verFechaAdmin"></span></p>
          </div>
          <div class="col-md-4 text-center">
            <p class="small text-muted mb-1">QR generado para clientes</p>
            <img id="verQrAdmin" src="" alt="QR Cuenta Administrador" class="img-thumbnail" width="160" height="160">
          </div>
        </div>
      </div>
    </div>

    <!-- Formulario de registro / edición -->
    <div id="contenedorFrmCuentaAdmin" class="card shadow-sm">
      <div class="card-header bg-light">
        <h5 class="mb-0" id="tituloFrmCuentaAdmin">Registrar Tarjeta y Clave Bancaria</h5>
      </div>
      <div class="card-body">
        <form class="row g-3" id="frmCuentaAdmin">
          <input type="hidden" id="idCuentaAdmin" name="id" value="0">
          <div class="col-md-6">
            <label for="titularAdmin" class="form-label">Titular / Beneficiario</label>
            <input type="text" class="form-control" id="titularAdmin" name="titular" placeholder="Nombre del titular o negocio" required>
          </div>
          <div class="col-md-6">
            <label for="bancoAdmin" class="form-label">Banco</label>
            <input type="text" class="form-control" id="bancoAdmin" name="banco" placeholder="Se detecta automáticamente o escríbelo" required>
          </div>
          <div class="col-md-5">
            <label for="tarjetaAdmin" class="form-label">Número de Tarjeta (16 dígitos)</label>
            <input type="text" class="form-control" id="tarjetaAdmin" name="numero_tarjeta" maxlength="16" placeholder="16 dígitos numéricos" oninput="detectarBancoCuentaAdmin(this.value)" required>
          </div>
          <div class="col-md-5">
            <label for="clabeAdmin" class="form-label">Clave Bancaria / CLABE (18 dígitos)</label>
            <input type="text" class="form-control" id="clabeAdmin" name="clabe_bancaria" maxlength="18" placeholder="18 dígitos numéricos" oninput="detectarBancoCuentaAdmin(this.value)" required>
          </div>
          <div class="col-md-2">
            <label for="fechaAdmin" class="form-label">Vencimiento (Mes/Año)</label>
            <input type="month" class="form-control" id="fechaAdmin" name="fecha_vencimiento" min="<?= date('Y-m') ?>" required>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-primary" onclick="validarFrmCuentaAdmin();">Guardar Datos</button>
            <button type="button" class="btn btn-secondary" id="btnCancelarEdicionCuenta" onclick="cancelarEdicionCuentaAdmin();" hidden>Cancelar</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php
}
?>

