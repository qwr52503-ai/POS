function divS(iDiv) {
    switch (iDiv) {
        case 1: contenedor = document.getElementById("principal"); break;
        case 2: contenedor = document.getElementById("menu"); break;
        case 3: contenedor = document.getElementById("submenu"); break;
        case 4: contenedor = document.getElementById("contenido"); break;
    }
    return contenedor;
}
function limpiarContendor(iDiv) {
    contenedor = divS(iDiv);
    contenedor.innerHTML = '';
}
function mostrarVistas(controla, opcion, accion, iDiv, tipo) {
    const contenedor = divS(iDiv);
    return fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion)
        .then((response) => {
            if (response.status === 401) {
                cerrarSesion();
                return null;
            }
            if (response.status === 403) {
                Swal.fire("Acceso denegado", "No tienes permisos para acceder a esta sección.", "error");
                return null;
            }
            return response.text();
        })
        .then((data) => {
            if (data === null) return;
            contenedor.innerHTML = data;
            if (opcion === 3) mostrarVistas(controla, 11, 4, 4, 1); // mostrar tabla usuarios al inicio
            if (opcion === 7) mostrarVistas(controla, 11, 4, 4, 2); // mostrar tabla productos al inicio
            if (opcion === 11 && tipo === 1)
                cargarTabla(2, 16, accion, 1); // cargar datos de usuarios
            if (opcion === 11 && tipo === 2)
                cargarTabla(2, 17, accion, 2); // cargar datos de articulos}
            if (opcion == 10) {
                cargarCatalogoCliente(controla = 2, opcion = 17, accion = 4);//cargar articulos como tarjetas en catalogo
                cargarNotificacionesCliente();
            }
            if (opcion == 4 || opcion == 8 || opcion == 9)
                idDato = 0; // al abrir formulario nuevo, reiniciar id}
            if (opcion == 12) {
                consultarDetalle(controla = 2, opcion = 19, 3);
            }
            if (opcion == 18) {
                mostrarVistas(controla, 12, 0, 4, 0); // mostrar POS por defecto en submenu de ventas
            }
            if (opcion == 19) {
                cargarPedidosTransferencia();
            }
            if (opcion == 20) {
                cargarCuentaAdmin();
            }
            if (opcion == 15) {
                limpiarContendor(3);
                cargarReporteDataTable();
            }
            if (opcion == 16) {
                limpiarContendor(3);
                cargarCarritoCliente();
                cargarNotificacionesCliente();
            }
            if (opcion == 6) {
                iniciarNotificacionesCliente();
            }
            if (opcion == 17) {
                limpiarContendor(3);
                cargarHistorialComprasCliente();
                cargarNotificacionesCliente();
            }
        });
}
mostrarVistas(1, 1, 0, 1, 0);
function validarPassword(campo) {
    conteValidez = document.getElementById("validez");
    conteValidez.hidden = false;
    valor = campo.value;
    if (valor.length >= 8) $('#digitos').removeClass('invalido').addClass('valido');
    else $('#digitos').removeClass('valido').addClass('invalido');
    if (/[A-Z]/.test(valor)) $('#mayuscula').removeClass('invalido').addClass('valido');
    else $('#mayuscula').removeClass('valido').addClass('invalido');
    if (/[a-z]/.test(valor)) $('#minuscula').removeClass('invalido').addClass('valido');
    else $('#minuscula').removeClass('valido').addClass('invalido');
    if (/[0-9]/.test(valor)) $('#numero').removeClass('invalido').addClass('valido');
    else $('#numero').removeClass('valido').addClass('invalido');
    if (/[$@$!%*?&_#]/.test(valor)) $('#caracterespecial').removeClass('invalido').addClass('valido');
    else $('#caracterespecial').removeClass('valido').addClass('invalido');

}

function validarLogin(controla, opcion, iDiv) {
    $("#frmlogin").validate({
        rules: { correo: { required: true, email: true }, password: { required: true } },
        messages: {
            correo: { required: "Llenar el campo de correo", email: "Debe ser un correo valido" },
            password: { required: "Llenar el campo de contrasena" }
        },
        submitHandler: function (form) {
            enviarcredenciales(controla, opcion, iDiv);
        }
    });
}

let rolUsuario = "";
let nombreUsuario = "";
let idUsuarioActivo = 0;
function enviarcredenciales(controla, opcion, iDiv) {
    contenedor = divS(iDiv);
    form = document.getElementById("frmlogin");
    formData = new FormData(form);
    fetch("controlador.php?controla=" + controla + "&opcion=" + opcion,
        {
            method: "POST",
            body: formData,
        },)
        .then((response) => response.json())
        .then((data) => {
            Swal.fire({
                title: data.titulo,
                text: data.mensaje,
                icon: data.icono,
                confirmButtonText: "Aceptar"
            });
            if (data.success == true) {
                rolUsuario = data.rol;
                nombreUsuario = data.nombre || "";
                idUsuarioActivo = data.id || 0;
                limpiarContendor(1);
                limpiarContendor(3);
                limpiarContendor(4);

                switch (data.rol) {
                    case "Administrador":
                        mostrarVistas(1, 2, 0, 2, 0); // menuAdministrador
                        break;
                    case "Empleado":
                        mostrarVistas(1, 5, 0, 2, 0); // menuEmpleado
                        break;
                    case "Cliente":
                        mostrarVistas(1, 6, 0, 2, 0).then(() => {
                            mostrarVistas(1, 10, 0, 4, 0); // catalogoCliente (tarjetas y categorias)
                        });
                        break;
                }
            }
        });
}

function detectarBancoPorClabe(clabe) {
    const clean = String(clabe || "").replace(/[\s-]+/g, "");
    if (clean.length < 3 || !/^\d+$/.test(clean)) return "";

    const bancosClabe = {
        "002": "Banamex",
        "006": "Bancomext",
        "009": "Banobras",
        "012": "BBVA",
        "014": "Santander",
        "019": "Banjercito",
        "021": "HSBC",
        "030": "BanBajío",
        "032": "IXE",
        "036": "Inbursa",
        "037": "Interacciones",
        "042": "Mifel",
        "044": "Scotiabank",
        "058": "Banregio",
        "059": "Invex",
        "060": "Bansi",
        "062": "Afirme",
        "072": "Banorte",
        "102": "The Royal Bank",
        "103": "American Express",
        "106": "Bank of America",
        "108": "MUFG",
        "110": "JP Morgan",
        "112": "BMONEX",
        "113": "Ve por Más",
        "124": "Deutsche Bank",
        "126": "Credit Suisse",
        "127": "Banco Azteca",
        "128": "Autofin",
        "129": "Barclays",
        "130": "Compartamos",
        "131": "Banco Famsa",
        "132": "Multiva",
        "133": "Actinver",
        "134": "Wal-Mart",
        "135": "NAFIN",
        "136": "Intercam",
        "137": "Bancoppel",
        "138": "ABC Capital",
        "140": "Consubanco",
        "141": "Volkswagen Bank",
        "143": "CIBanco",
        "145": "BBase",
        "147": "Bankaool",
        "148": "Pagatodo",
        "150": "Banco Inmobiliario Mexicano",
        "151": "Dondé Banco",
        "152": "Bancrea",
        "155": "ICBC",
        "156": "Sabadell",
        "157": "Shinhan",
        "158": "Mizuho",
        "159": "Bank of China",
        "160": "Banco S3",
        "166": "Banco del Bienestar",
        "168": "Hipotecaria Federal",
        "600": "MonexCB",
        "601": "GBM",
        "602": "Masari",
        "605": "Value",
        "608": "Vector",
        "616": "Finamex",
        "617": "Valmex",
        "630": "CB Intercam",
        "631": "CI Bolsa",
        "634": "Fincomún",
        "638": "Nu México",
        "646": "STP",
        "647": "Telecomm",
        "653": "Kuspit",
        "655": "Sofiexpress",
        "656": "Unagra",
        "659": "Spin by OXXO",
        "670": "Libertad",
        "677": "Caja Popular Mexicana",
        "680": "Cristóbal Colón",
        "684": "Transfer",
        "685": "Fondo FIRA",
        "699": "Klar",
        "703": "Tesored",
        "706": "Arcus",
        "710": "NVIO",
        "722": "Mercado Pago W",
        "723": "Cuenca",
        "728": "Spin"
    };

    const codigo = clean.substring(0, 3);
    if (bancosClabe[codigo]) return bancosClabe[codigo];

    // Prefijos de prueba del sistema (compatibles con tarjetas del proyecto)
    if (clean.startsWith("1000")) return "Banorte";
    if (clean.startsWith("1100")) return "BBVA";
    if (clean.startsWith("1110")) return "Banamex";
    if (clean.startsWith("1111")) return "Banco Azteca";
    if (clean.startsWith("1112")) return "Santander";
    if (clean.startsWith("1122")) return "American Express";

    return clean.length >= 4 ? "Otro Banco Reconocido" : "";
}

let notificacionesClienteCache = [];
let intervaloNotifCliente = null;

function iniciarNotificacionesCliente() {
    cargarNotificacionesCliente();
    if (intervaloNotifCliente) {
        clearInterval(intervaloNotifCliente);
    }
    intervaloNotifCliente = setInterval(() => {
        if (rolUsuario === "Cliente" && idUsuarioActivo) {
            cargarNotificacionesCliente();
        }
    }, 10000);
}

function cargarNotificacionesCliente() {
    if (rolUsuario !== "Cliente" || !idUsuarioActivo) return;
    fetch(`controlador.php?controla=2&opcion=19&accion=32&id_usuario=${idUsuarioActivo}&_=${Date.now()}`)
        .then(res => res.json())
        .then(res => {
            if (!res.success) return;
            notificacionesClienteCache = res.data || [];
            const noLeidas = Number(res.no_leidas) || 0;
            const badge = document.getElementById("badgeNotifCliente");
            const alerta = document.getElementById("alertaNotifMenuCliente");
            const texto = document.getElementById("textoNotifMenuCliente");

            if (badge) {
                badge.textContent = noLeidas;
                badge.hidden = (noLeidas === 0);
            }

            if (alerta && texto) {
                const primeraNoLeida = notificacionesClienteCache.find(n => Number(n.notificacion_leida) === 0);
                if (primeraNoLeida) {
                    texto.textContent = primeraNoLeida.mensaje_notificacion;
                    alerta.hidden = false;
                } else {
                    alerta.hidden = true;
                }
            }
        })
        .catch(() => {});
}

function verNotificacionesCliente() {
    fetch(`controlador.php?controla=2&opcion=19&accion=32&id_usuario=${idUsuarioActivo}`)
        .then(res => res.json())
        .then(res => {
            const lista = (res && res.data) ? res.data : [];
            if (lista.length === 0) {
                Swal.fire("Notificaciones", "No tienes notificaciones de reembolso por el momento.", "info");
                return;
            }
            let html = '<div class="text-start" style="max-height: 360px; overflow-y: auto;">';
            lista.forEach(n => {
                const esNueva = Number(n.notificacion_leida) === 0;
                const clase = esNueva ? "alert-success border-success" : "alert-light border";
                const etiqueta = esNueva ? '<span class="badge bg-success ms-1">Nueva</span>' : '';
                html += `
                    <div class="alert ${clase} py-2 px-3 mb-2 small">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong>Reembolso: $${parseFloat(n.monto_reembolso || 0).toFixed(2)} ${etiqueta}</strong>
                            <span class="text-muted">${n.fecharegistro || ''}</span>
                        </div>
                        <div>${n.mensaje_notificacion}</div>
                    </div>`;
            });
            html += '</div>';

            Swal.fire({
                title: "Notificaciones de Reembolso",
                html: html,
                width: "520px",
                confirmButtonText: "Entendido"
            }).then(() => {
                const fd = new FormData();
                fd.append("id_usuario", idUsuarioActivo);
                fetch("controlador.php?controla=2&opcion=19&accion=33", { method: "POST", body: fd })
                    .finally(() => cargarNotificacionesCliente());
            });
        })
        .catch(() => {
            Swal.fire("Error", "No se pudieron cargar las notificaciones.", "error");
        });
}

function normalizarMesAnio(fecha) {
    if (!fecha) return "";
    const str = String(fecha).trim();
    if (/^\d{4}-(0[1-9]|1[0-2])/.test(str)) {
        return str.slice(0, 7);
    }
    return "";
}

function validarFechaVencimientoTarjeta(valor) {
    const str = String(valor || "").trim();
    const match = /^(\d{4})-(0[1-9]|1[0-2])$/.exec(str);
    if (!match) {
        return { valida: false, mensaje: "Ingresa una fecha de vencimiento válida (Mes y Año)." };
    }
    const anio = parseInt(match[1], 10);
    const mes = parseInt(match[2], 10);
    const hoy = new Date();
    const anioActual = hoy.getFullYear();
    const mesActual = hoy.getMonth() + 1;

    if (anio < anioActual || (anio === anioActual && mes < mesActual)) {
        return { valida: false, mensaje: "La tarjeta está vencida. El mes y año deben ser iguales o posteriores a la fecha actual." };
    }
    if (anio > anioActual + 20) {
        return { valida: false, mensaje: "El año de vencimiento no es válido." };
    }
    return { valida: true, mensaje: "" };
}

function cerrarSesion() {
    if (intervaloNotifCliente) {
        clearInterval(intervaloNotifCliente);
        intervaloNotifCliente = null;
    }
    rolUsuario = "";
    nombreUsuario = "";
    idUsuarioActivo = 0;
    limpiarContendor(2);
    limpiarContendor(3);
    limpiarContendor(4);
    fetch("controlador.php?controla=2&opcion=21")
        .catch(() => {})
        .finally(() => {
            mostrarVistas(1, 1, 0, 1, 0);
        });
}


function tipoTabla(tipo) {
    let datos = [];
    if (tipo == 1) {
        datos = [
            { data: "id", title: "#" },
            { data: "rol", title: "Rol" },
            { data: "nom_completo", title: "Nombre completo" },
            { data: "sexo", title: "Sexo" },
            { data: "correo", title: "Correo" },
            {
                title: "Editar",
                render: function (data, type, row) {
                    return `<button type='button' onclick="editarDatos(${row.id},2,16,2,4)" class='btn btn-primary'>Editar</button>`;
                },
            },
            {
                title: "Eliminar",
                render: function (data, type, row) {
                    return `<button type='button' onclick="eliminarDatos(${row.id},2,16,3,4,1)" 
          class='btn btn-danger'>Eliminar</button>`;
                },
            },
        ];
    } else if (tipo == 2) {
        datos = [
            { data: "id", title: "#" },
            { data: "categoria", title: "Categoria" },
            { data: "barra", title: "Codigo de barra" },
            { data: "articulo", title: "Articulo" },
            { data: "precio", title: "Precio venta" },
            {
                data: "precio_compra",
                title: "Precio compra",
                render: function (data, type, row) {
                    if (type !== "display") return Number(data) || 0;
                    if (data !== null && data !== undefined && data !== "") {
                        return `$${parseFloat(data).toFixed(2)}`;
                    }
                    return `<span class="text-muted">N/A</span>`;
                }
            },
            { data: "marca", title: "Marca" },
            {
                data: "existencia",
                title: "Stock disponible",
                render: function (data, type, row) {
                    const stock = Number(data) || 0;
                    if (type !== "display") return stock;
                    if (stock < 5) {
                        return `<span class="badge bg-danger fs-6" title="Advertencia: existencia menor a 5">${stock} ⚠</span>`;
                    }
                    return `<span class="badge bg-success">${stock}</span>`;
                }
            },
            {
                data: "defectuosos",
                title: "Defectuosos",
                render: function (data, type, row) {
                    const cant = Number(data) || 0;
                    if (cant > 0) {
                        return `<span class="badge bg-danger fs-6">${cant}</span>`;
                    }
                    return `<span class="badge bg-secondary">0</span>`;
                }
            },
            { data: "caducidad", title: "Fecha de caducidad" },
            {
                title: "Editar",
                render: function (data, type, row) {
                    return `<button type='button' onclick="editarDatos(${row.id},2,17,2,4)"
         class='btn btn-primary'>Editar</button>`;
                },
            },
            {
                title: "Eliminar",
                render: function (data, type, row) {
                    return `<button type='button' onclick="eliminarDatos(${row.id},2,17,3,4,2)" 
          class='btn btn-danger'>Eliminar</button>`;
                },
            },
            {
                title: "Compras",
                render: function (data, type, row) {
                    return `<button type='button' onclick="editarDatos(${row.id},2,18,4,4,2)" 
          class='btn btn-warning'>Compras</button>`;
                },
            },
        ];
    }
    return datos;
}
function cargarTabla(controla, opcion, accion, tipo) {
    columna = tipoTabla(tipo);
    $("#tblDatos").DataTable({
        destroy: true,
        ajax: "controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion,

        language: {
            url: "https://cdn.datatables.net/plug-ins/3.1.1/i18n/es-ES.json",
            paginate: { next: "Siguiente", previous: "Anterior" },
        },
        columns: columna,
        createdRow: function (row, data) {
            if (tipo == 2 && (Number(data.existencia) || 0) < 5) {
                $(row).addClass("table-danger");
            }
        }
    });
}


function escaparTextoJS(texto) {
    return String(texto ?? "")
        .replace(/\\/g, "\\\\")
        .replace(/'/g, "\\'")
        .replace(/"/g, "&quot;")
        .replace(/\r?\n/g, " ");
}

let idDato = 0;
function guardarDatos(controla, opcion, accion, iDiv, tipo) {
    let form = "";
    switch (tipo) {
        case 1: form = document.getElementById("frmUsuarios"); break;
        case 2: form = document.getElementById("frmArticulos"); break;
        case 3: form = document.getElementById("frmCompras"); break;
    }
    const formData = new FormData(form);
    fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion + "&id=" + idDato,
        {
            method: "POST",
            body: formData,
        }
    ).then((response) => response.json())
        .then((data) => {
            Swal.fire({
                title: data.titulo || (data.success ? "Éxito" : "Error"),
                text: data.mensaje,
                icon: data.icono || (data.success ? "success" : "error"),
                confirmButtonText: "Aceptar"
            });
            if (data.success) {
                form.reset();
                idDato = 0;
                if (document.getElementById("id")) document.getElementById("id").value = "";
                if (opcion == 16)
                    mostrarVistas(1, 11, 4, iDiv, 1);//cargar datos usuarios
                else if (opcion == 17 || opcion == 18)
                    mostrarVistas(1, 11, 4, iDiv, 2);//cargar datos articulos
            }
        });
}

function editarDatos(id, controla, opcion, accion, iDiv) {
    let vistaPromesa = Promise.resolve();
    switch (opcion) {
        case 16: vistaPromesa = mostrarVistas(1, 4, 0, iDiv, 0); break; // frmUsuarios
        case 17: vistaPromesa = mostrarVistas(1, 8, 0, iDiv, 0); break; // frmArticulos
        case 18: vistaPromesa = mostrarVistas(1, 9, 0, iDiv, 0); break; // frmcompras
    }
    Promise.all([
        vistaPromesa,
        fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion + "&id=" + id)
            .then((response) => response.json())
    ]).then(([, data]) => {
        if (!data) return;
        idDato = data.id;
        if (opcion == 16) {
            document.getElementById("id").value = data.id;
            document.getElementById("rol").value = data.rol;
            document.getElementById("nombre").value = data.nombre;
            document.getElementById("ap").value = data.ap;
            document.getElementById("am").value = data.am;
            document.getElementById("sexo").value = data.sexo;
            document.getElementById("correo").value = data.correo;
            document.getElementById("password").value = data.password;
        } else if (opcion == 17) {
            document.getElementById("id").value = data.id;
            document.getElementById("barra").value = data.barra;
            document.getElementById("articulo").value = data.articulo;
            document.getElementById("precio").value = data.precio;
            document.getElementById("existencia").value = data.existencia;
            document.getElementById("categoria").value = data.categoria;
            document.getElementById("marca").value = data.marca;
            document.getElementById("caducidad").value = data.caducidad;
            const divPC = document.getElementById("divPrecioCompra");
            const inputPC = document.getElementById("precio_compra");
            if (divPC) divPC.hidden = true;
            if (inputPC) { inputPC.value = ""; inputPC.disabled = true; inputPC.required = false; }
        } else if (opcion == 18) {
            document.getElementById("id_articulo").value = data.id;
            document.getElementById("articulo").value = data.articulo;
        }
    });
}

function eliminarDatos(id, controla, opcion, accion, iDiv, tipo) {
    Swal.fire({
        title: "¿Estás seguro de eliminar el registro?",
        text: "¡Esta acción no se puede deshacer!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "Cancelar"
    }).then((result) => {
        if (!result.isConfirmed) return;

        fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion + "&id=" + id)
            .then((response) => response.json())
            .then((data) => {
                Swal.fire({
                    title: data.titulo,
                    text: data.mensaje,
                    icon: data.icono,
                    confirmButtonText: "Aceptar"
                });
                if (opcion == 16)
                    mostrarVistas(controla = 1, opcion = 11, accion = 4, iDiv, 1); // recargar tabla usuarios
                else if (opcion == 17)
                    mostrarVistas(controla = 1, opcion = 11, accion = 4, iDiv, 2); // recargar tabla articulos
            });
    });
}

// =========================================================

function cargarHistorialComprasCliente() {
    const tbody = document.getElementById("tblHistorialCompras");
    if (!tbody) return;

    fetch(`controlador.php?controla=2&opcion=19&accion=24&id_usuario=${idUsuarioActivo}&cliente=${encodeURIComponent(nombreUsuario)}`)
        .then(response => response.json())
        .then(res => {
            tbody.innerHTML = "";
            if (res.data && res.data.length > 0) {
                res.data.forEach(item => {
                    let badgeEstado = '<span class="badge bg-success">Completado</span>';
                    if (item.estado === 'pendiente_pago') {
                        badgeEstado = item.metodopago == '1'
                            ? '<span class="badge bg-warning text-dark">Pendiente de Pago (Efectivo)</span>'
                            : '<span class="badge bg-warning text-dark">Validando Transferencia</span>';
                    } else if (item.estado === 'cancelado') {
                        badgeEstado = '<span class="badge bg-secondary">Cancelado</span>';
                    } else if (item.estado === 'devuelto') {
                        badgeEstado = '<span class="badge bg-danger">Devuelto</span>';
                    } else if (item.estado === 'pendiente_devolucion') {
                        badgeEstado = '<span class="badge bg-info text-dark">Devolución Pendiente</span>';
                    } else if (item.estado === 'garantia_pendiente' || item.estado === 'garantia') {
                        badgeEstado = '<span class="badge bg-warning text-dark">Garantía Pendiente</span>';
                    } else if (item.estado === 'garantia_validada') {
                        badgeEstado = '<span class="badge bg-primary text-white">Garantía Validada</span>';
                    } else if (item.estado === 'garantia_cambio') {
                        badgeEstado = '<span class="badge bg-success">Cambio Entregado</span>';
                    }

                    let metNombre = "Efectivo";
                    if (item.metodopago == '2') metNombre = "Tarjeta Débito";
                    else if (item.metodopago == '3') metNombre = "Tarjeta Crédito";
                    else if (item.metodopago == '4') metNombre = "Transferencia";

                    let botonComprobante = "";
                    if (item.comprobante) {
                        botonComprobante = `<br><a href="${item.comprobante}" target="_blank" class="small text-decoration-none"><i class="bi bi-paperclip"></i> Ver comprobante</a>`;
                    }

                    let botonesAccion = "";
                    const articuloEsc = escaparTextoJS(item.articulo);
                    if (item.estado === 'finalizado') {
                        botonesAccion = `
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-success" onclick="mostrarTicketEnModal(${item.folio}, false)">
                                Ticket
                            </button>
                            <button type="button" class="btn btn-outline-danger" onclick="solicitarDevolucionCliente(${item.iddetalle}, '${articuloEsc}', ${item.cantidad}, ${item.id_articulo})">
                                Devolver
                            </button>
                            <button type="button" class="btn btn-outline-warning text-dark" onclick="solicitarGarantiaCliente(${item.iddetalle}, '${articuloEsc}', ${item.cantidad}, ${item.precio}, ${item.id_articulo})">
                                Garantía
                            </button>
                        </div>
                    `;
                    } else if (item.estado === 'pendiente_pago') {
                        botonesAccion = item.metodopago == '1'
                            ? `<span class="text-muted small">Pendiente de pago en caja</span>`
                            : `<span class="text-muted small">Esperando confirmación de transferencia</span>`;
                    } else if (item.estado === 'cancelado') {
                        botonesAccion = `<span class="text-muted small">Pedido rechazado</span>`;
                    } else if (item.estado === 'garantia_validada') {
                        botonesAccion = `
                        <button type="button" class="btn btn-sm btn-danger" onclick="solicitarDevolucionCliente(${item.iddetalle}, '${articuloEsc}', ${item.cantidad}, ${item.id_articulo})">
                            <i class="bi bi-arrow-return-left"></i> Devolver
                        </button>
                    `;
                    } else {
                        botonesAccion = `<span class="text-muted small">Trámite procesado</span>`;
                    }

                    const tr = document.createElement("tr");
                    tr.innerHTML = `
                    <td><strong>#${item.folio}</strong></td>
                    <td>${item.fecharegistro}</td>
                    <td><strong>${item.articulo}</strong></td>
                    <td class="text-center">${item.cantidad}</td>
                    <td class="text-end fw-bold">$${parseFloat(item.subtotal).toFixed(2)}</td>
                    <td>${metNombre}${botonComprobante}</td>
                    <td class="text-center">${badgeEstado}</td>
                    <td class="text-center">${botonesAccion}</td>
                `;
                    tbody.appendChild(tr);
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center text-muted py-4">No tienes compras registradas aún.</td></tr>`;
            }
        })
        .catch(err => {
            console.error("Error cargando historial de compras:", err);
            if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center text-danger">Error al cargar historial</td></tr>`;
        });
}
