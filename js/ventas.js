// =========================================================
//  MÓDULO DE VENTAS (TIENDA Y CARRITO DE CLIENTE)
// =========================================================

function seleccionarMetodoPago(valor) {
    //contenedores
    const divTotalCo = document.getElementById("DivTotalCo");
    const divMonto = document.getElementById("DivMonto");
    const divCambio = document.getElementById("DivCambio");
    const divTarjeta = document.getElementById("DivTarjeta");
    const divTarjetaRe = document.getElementById("DivTarjetaRe");
    const divFecha = document.getElementById("DivFecha");
    const divcvc = document.getElementById("Divcvc");
    const divTransferencia = document.getElementById("DivTransferenciaPOS");
    //campos
    const totalC = document.getElementById("totalC");
    const cambio = document.getElementById("cambio");
    const tarjetaRe = document.getElementById("tarjetaRe");
    const tarjetaInput = document.getElementById("tarjeta");
    divTotalCo.hidden = true;
    divMonto.hidden = true;
    divCambio.hidden = true;
    divTarjeta.hidden = true;
    divTarjetaRe.hidden = true;
    divFecha.hidden = true;
    divcvc.hidden = true;
    if (divTransferencia) divTransferencia.hidden = true;

    switch (valor) {
        case "1":
            divMonto.hidden = false;
            divCambio.hidden = false;
            $("#monto").off("input").on("input", function () {
                const totalActual = Number(document.getElementById("total").value) || 0;
                const monto = Number(this.value) || 0;
                cambio.value = (monto - totalActual).toFixed(2);
            });
            break;
        case "3":
            divTotalCo.hidden = false;
            divTarjeta.hidden = false;
            divTarjetaRe.hidden = false;
            divFecha.hidden = false;
            divcvc.hidden = false;
            $("#tarjeta").off("input").on("input", function () {
                const texto = (tarjetaInput ? tarjetaInput.value : this.value).trim();
                const banco = detectarBanco(texto);
                tarjetaRe.value = banco || "Otro";
                const totalActual = Number(document.getElementById("total").value) || 0;
                const porcent = obtenerPorcentajeComisionCredito(banco);
                const totalcomision = totalActual + (totalActual * porcent);
                totalC.value = totalcomision.toFixed(2);
            });
            break;
        case "2":
            divTarjeta.hidden = false;
            divTarjetaRe.hidden = false;
            divFecha.hidden = false;
            divcvc.hidden = false;
            $("#tarjeta").off("input").on("input", function () {
                const texto = (tarjetaInput ? tarjetaInput.value : this.value).trim();
                const banco = detectarBanco(texto);
                tarjetaRe.value = banco || "Otro";
            });
            break;
        case "4":
            if (divTransferencia) divTransferencia.hidden = false;
            const chk = document.getElementById("confirmarTransferenciaPOS");
            const fol = document.getElementById("folioTransferenciaPOS");
            if (chk) chk.checked = false;
            if (fol) fol.value = "";
            break;
    }
}

function validarDetalleVenta(controla, opcion, accion) {
    $("#frmDetalleVenta").validate({
        rules: {
            cantidad: {
                required: true,
                min: 1
            }
        },
        messages: {
            cantidad: {
                required: "Campo requerido",
                min: "Debe ser al menos 1"
            }
        },
        submitHandler: function () {
            guardarDetalleVenta(controla, opcion, accion);
        }
    });
}

function buscarArticulo(controla, opcion, accion, valor) {
    const tblCont = document.getElementById("tbl");
    const tbody = document.getElementById("tblbuscar");
    if (!tbody || !tblCont) return;
    if (!valor || valor.trim() === "") {
        tbody.innerHTML = "";
        tblCont.hidden = true;
        return;
    }
    fetch(`controlador.php?controla=${controla}&opcion=${opcion}&accion=${accion}&valor=${encodeURIComponent(valor.trim())}`)
        .then((response) => response.json())
        .then((data) => {
            tbody.innerHTML = "";
            if (data.data && data.data.length > 0) {
                tblCont.hidden = false;
                data.data.forEach((articulo) => {
                    const tr = document.createElement("tr");
                    tr.style.cursor = "pointer";
                    tr.innerHTML = `
                        <td>${articulo.articulo}</td>
                        <td>$${articulo.precio}</td>
                        <td><button type="button" class="btn btn-sm btn-outline-primary">Elegir</button></td>
                    `;
                    tr.onclick = function () {
                        agregarArticulo(articulo);
                    };
                    tbody.appendChild(tr);
                });
            } else {
                tblCont.hidden = true;
            }
        });
}

function agregarArticulo(articulo) {
    const elId = document.getElementById("id");
    const elArt = document.getElementById("articulo");
    const elPrecio = document.getElementById("precio");
    const elTbl = document.getElementById("tbl");
    const elCant = document.getElementById("cantidad");
    if (elId) elId.value = articulo.id;
    if (elArt) elArt.textContent = articulo.articulo;
    if (elPrecio) elPrecio.value = articulo.precio;
    if (elTbl) elTbl.hidden = true;
    if (elCant) {
        elCant.value = 1;
        elCant.focus();
    }
}

function buscarArticuloCodigo(controla, opcion, accion, buscar) {
    if (!buscar || buscar.trim() === "") return;
    fetch(`controlador.php?controla=${controla}&opcion=${opcion}&accion=${accion}&buscar=${encodeURIComponent(buscar.trim())}`)
        .then((response) => response.json())
        .then((data) => {
            if (data && data.id) {
                agregarArticulo(data);
            }
        });
}

function guardarDetalleVenta(controla, opcion, accion) {
    let form = document.getElementById("frmDetalleVenta");
    let formData = new FormData(form);
    if (!formData.get("id")) {
        Swal.fire("Atención", "Selecciona primero un artículo válido.", "warning");
        return;
    }

    fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion, {
        method: "POST",
        body: formData,
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                consultarDetalle(controla, opcion, 3);
                form.reset();
                const elArt = document.getElementById("articulo");
                const elId = document.getElementById("id");
                if (elArt) elArt.textContent = "";
                if (elId) elId.value = "";
            } else {
                Swal.fire({
                    title: data.titulo || "Error",
                    text: data.mensaje,
                    icon: data.icono || "error",
                    confirmButtonText: "Aceptar"
                });
            }
        });
}

function consultarDetalle(controla, opcion, accion) {
    fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion)
        .then((response) => response.json())
        .then((data) => {
            let tabla = document.getElementById("tblVenta");
            if (!tabla) return;
            let total = 0;
            tabla.innerHTML = "";
            if (data.data && data.data.length > 0) {
                data.data.forEach((fila) => {
                    total += parseFloat(fila.subtotal);
                    let tr = document.createElement("tr");
                    tr.innerHTML = `
                        <td>${fila.articulo}</td>
                        <td>$${fila.precio}</td>
                        <td>${fila.cantidad}</td>
                        <td>$${fila.subtotal}</td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarArticulo(${fila.idD}, ${controla}, ${opcion}, 6)">
                                Eliminar
                            </button>
                        </td>
                    `;
                    tabla.appendChild(tr);
                });
            } else {
                tabla.innerHTML = `<tr><td colspan="5" class="text-center text-muted">No hay artículos en la venta</td></tr>`;
            }
            const elTotal = document.getElementById("total");
            if (elTotal) elTotal.value = total.toFixed(2);
        });
}

function validarPago(controla, opcion, accion) {
    let form = document.getElementById("frmPago");
    let formData = new FormData(form);
    let total = Number(document.getElementById("total").value);
    let metodoPago = document.getElementById("mPago").value;

    if (total <= 0) {
        Swal.fire({
            title: "Atención",
            text: "No hay artículos para cobrar.",
            icon: "warning",
            confirmButtonText: "Aceptar"
        });
        return;
    }

    if (!metodoPago) {
        Swal.fire({
            title: "Atención",
            text: "Selecciona un método de pago.",
            icon: "warning",
            confirmButtonText: "Aceptar"
        });
        return;
    }

    if (metodoPago === "1") {
        let monto = Number(document.getElementById("monto").value);
        if (isNaN(monto) || monto < total) {
            Swal.fire({
                title: "Monto insuficiente",
                text: "El monto recibido es menor que el total de la venta. Por favor, ingresa una cantidad válida.",
                icon: "warning",
                confirmButtonText: "Aceptar"
            });
            return;
        }
    } else if (metodoPago === "2" || metodoPago === "3") {
        let tarjeta = document.getElementById("tarjeta").value.trim();
        let fecha = document.getElementById("fecha").value;
        let cvc = document.getElementById("cvc").value.trim();

        if (tarjeta.length !== 16 || isNaN(tarjeta)) {
            Swal.fire({
                title: "Tarjeta inválida",
                text: "El número de tarjeta debe tener 16 dígitos numéricos.",
                icon: "warning",
                confirmButtonText: "Aceptar"
            });
            return;
        }

        const revFecha = validarFechaVencimientoTarjeta(fecha);
        if (!revFecha.valida) {
            Swal.fire({
                title: "Fecha inválida",
                text: revFecha.mensaje,
                icon: "warning",
                confirmButtonText: "Aceptar"
            });
            return;
        }

        if (cvc.length < 3 || cvc.length > 4 || isNaN(cvc)) {
            Swal.fire({
                title: "CVC inválido",
                text: "El CVC debe contener 3 o 4 dígitos numéricos.",
                icon: "warning",
                confirmButtonText: "Aceptar"
            });
            return;
        }
    } else if (metodoPago === "4") {
        const folioTransf = document.getElementById("folioTransferenciaPOS")
            ? document.getElementById("folioTransferenciaPOS").value.trim()
            : "";
        const pagoConfirmado = document.getElementById("confirmarTransferenciaPOS")
            ? document.getElementById("confirmarTransferenciaPOS").checked
            : false;

        if (!folioTransf) {
            Swal.fire({
                title: "Folio requerido",
                text: "Debes ingresar el folio de la transferencia.",
                icon: "warning",
                confirmButtonText: "Aceptar"
            });
            return;
        }

        if (!pagoConfirmado) {
            Swal.fire({
                title: "Confirmación requerida",
                text: "Debes confirmar que se recibió el pago por transferencia antes de finalizar la venta.",
                icon: "warning",
                confirmButtonText: "Aceptar"
            });
            return;
        }

        Swal.fire({
            title: "Confirmar Transferencia",
            html: `<p class="mb-1">¿Confirmas que se recibió el pago por <strong>$${total.toFixed(2)}</strong>?</p>
                   <p class="mb-0 text-muted small">Folio de transferencia: <strong>${folioTransf}</strong></p>`,
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Sí, pago recibido",
            cancelButtonText: "Cancelar"
        }).then((res) => {
            if (res.isConfirmed) {
                guardarVenta(controla, opcion, accion, formData);
            }
        });
        return;
    }

    guardarVenta(controla, opcion, accion, formData);
}

function guardarVenta(controla, opcion, accion, formData) {
    let metPago = document.getElementById("mPago").value;
    if (metPago === "3") {
        let totalC = document.getElementById("totalC").value;
        formData.set("total", totalC);
    }

    fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion, {
        method: "POST",
        body: formData,
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                mostrarTicketEnModal(data.idventa);
            } else {
                Swal.fire({
                    title: "Error",
                    text: data.mensaje,
                    icon: "error",
                    confirmButtonText: "Aceptar"
                });
            }
        });
}

function mostrarTicketEnModal(idventa, redirigir = true) {
    fetch("controlador.php?controla=1&opcion=13&accion=0")
        .then((response) => response.text())
        .then((htmlPlantilla) => {
            return fetch("controlador.php?controla=2&opcion=19&accion=8&idventa=" + idventa)
                .then((response) => response.json())
                .then((data) => {
                    const tempDiv = document.createElement("div");
                    tempDiv.innerHTML = htmlPlantilla;

                    if (data.success && data.venta) {
                        const folioSpan = tempDiv.querySelector("#ticketFolio");
                        const fechaSpan = tempDiv.querySelector("#ticketFecha");
                        
                        const metodoSpan = tempDiv.querySelector("#ticketMetodoPago");
                        if (metodoSpan) {
                            let mTexto = "Efectivo";
                            const mVal = String(data.venta.metodopago);
                            if (mVal === "2") mTexto = "Tarjeta de Débito";
                            else if (mVal === "3") mTexto = "Tarjeta de Crédito";
                            else if (mVal === "4") mTexto = "Transferencia";
                            metodoSpan.textContent = mTexto;
                        }

                        if (data.venta.folio_transferencia) {
                            const fCont = tempDiv.querySelector("#ticketFolioTransfContenedor");
                            const fSpan = tempDiv.querySelector("#ticketFolioTransf");
                            if (fCont) fCont.style.display = "block";
                            if (fSpan) fSpan.textContent = data.venta.folio_transferencia;
                        }

                        const accionSpan = tempDiv.querySelector("#ticketAccion");
                        if (accionSpan) {
                            accionSpan.textContent = "Compra / Venta Finalizada";
                        }

                        if (data.venta.cliente) {
                            const clienteCont = tempDiv.querySelector("#ticketClienteContenedor");
                            const clienteSpan = tempDiv.querySelector("#ticketCliente");
                            if (clienteCont) clienteCont.style.display = "block";
                            if (clienteSpan) clienteSpan.textContent = data.venta.cliente;
                        }

                        if (rolUsuario === "Cliente") {
                            const leyendaRecoger = tempDiv.querySelector("#ticketLeyendaRecoger");
                            if (leyendaRecoger) leyendaRecoger.style.display = "block";
                        }

                        const totalSpan = tempDiv.querySelector("#ticketTotal");
                        const tbody = tempDiv.querySelector("#ticketDetalleCuerpo");

                        if (folioSpan) folioSpan.textContent = data.venta.id;
                        if (fechaSpan) fechaSpan.textContent = data.venta.fecharegistro;
                        if (totalSpan) totalSpan.textContent = Number(data.venta.total).toFixed(2);

                        if (tbody) {
                            tbody.innerHTML = "";
                            data.detalles.forEach((det) => {
                                const subtotal = Number(det.subtotal);
                                const fila = tbody.insertRow();
                                fila.insertCell().textContent = det.cantidad;
                                fila.insertCell().textContent = det.articulo;
                                const cPrecio = fila.insertCell();
                                cPrecio.className = "ticket-precio";
                                cPrecio.textContent = "$" + Number(det.precio).toFixed(2);
                                const cSubtotal = fila.insertCell();
                                cSubtotal.className = "ticket-subtotal";
                                cSubtotal.textContent = "$" + subtotal.toFixed(2);
                            });
                        }
                    }

                    const ticketHtmlFinal = tempDiv.innerHTML;

                    Swal.fire({
                        title: "Comprobante de Venta",
                        html: ticketHtmlFinal,
                        width: "430px",
                        showDenyButton: true,
                        showCancelButton: true,
                        confirmButtonText: "Imprimir",
                        denyButtonText: "Descargar Ticket",
                        denyButtonColor: "#198754",
                        cancelButtonText: "Cerrar",
                        focusConfirm: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            imprimirTicket(redirigir);
                        } else if (result.isDenied) {
                            descargarTicketHTML(idventa, ticketHtmlFinal);
                            if (redirigir) redirigirDespuesTicket();
                        } else if (redirigir) {
                            redirigirDespuesTicket();
                        }
                    });
                });
        })
        .catch((error) => {
            console.error("Error al mostrar el ticket:", error);
            if (redirigir) redirigirDespuesTicket();
        });
}

function redirigirDespuesTicket() {
    if (rolUsuario === "Cliente") {
        mostrarVistas(1, 10, 0, 4, 0);
    } else {
        mostrarVistas(1, 12, 0, 4, 0);
    }
}

function descargarTicketHTML(folio, ticketHtml) {
    const documento = `<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Ticket Venta #${folio}</title>
<style>
  body { font-family: 'Courier New', monospace; background: #f8f9fa; display: flex; justify-content: center; padding: 20px; }
  .ticket-container { background: #fff; width: 320px; padding: 16px; border: 1px dashed #333; }
  .ticket-header, .ticket-pie { text-align: center; }
  .ticket-linea { border: 0; border-top: 1px dashed #333; margin: 8px 0; }
  .ticket-tabla { width: 100%; border-collapse: collapse; font-size: 13px; }
  .ticket-tabla th, .ticket-tabla td { padding: 3px 2px; }
  .ticket-precio, .ticket-subtotal { text-align: right; }
  .ticket-total-seccion { display: flex; justify-content: space-between; font-size: 15px; margin: 8px 0; }
  .elemento-oculto { display: none; }
  .text-start { text-align: left; }
  .small { font-size: 12px; }
  .fw-bold { font-weight: bold; }
  .m-0 { margin: 2px 0; }
  .no-print { text-align: center; margin-top: 12px; }
  @media print { .no-print { display: none; } body { background: #fff; padding: 0; } .ticket-container { border: none; } }
</style>
</head>
<body>
  <div>
    ${ticketHtml}
    <div class="no-print">
      <button onclick="window.print()">Imprimir / Guardar como PDF</button>
    </div>
  </div>
</body>
</html>`;
    const blob = new Blob([documento], { type: "text/html;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const enlace = document.createElement("a");
    enlace.href = url;
    enlace.download = `Ticket_Venta_${folio}.html`;
    document.body.appendChild(enlace);
    enlace.click();
    document.body.removeChild(enlace);
    URL.revokeObjectURL(url);
}

function imprimirTicket(redirigir = true) {
    const contenedorTicket = document.querySelector(".swal2-html-container .ticket-container")
        || document.querySelector(".ticket-container");
    if (!contenedorTicket) {
        if (redirigir) redirigirDespuesTicket();
        return;
    }

    const iframe = document.getElementById("frameImpresionTicket");
    if (iframe) {
        const doc = iframe.contentWindow.document;
        doc.open();
        doc.write("<!DOCTYPE html><html><head><meta charset='utf-8'>");
        doc.write("<link rel='stylesheet' href='css/style.css'>");
        doc.write("</head><body>");
        doc.write(contenedorTicket.outerHTML);
        doc.write("</body></html>");
        doc.close();

        setTimeout(() => {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
            if (redirigir) redirigirDespuesTicket();
        }, 300);
    } else {
        window.print();
        if (redirigir) redirigirDespuesTicket();
    }
}

function cancelarVenta(controla, opcion, accion) {
    Swal.fire({
        title: "¿Cancelar venta?",
        text: "Se revertirán todos los detalles agregados.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Sí, cancelar venta",
        cancelButtonText: "Continuar venta"
    }).then((result) => {
        if (result.isConfirmed) {
            fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion)
                .then((response) => response.json())
                .then((data) => {
                    Swal.fire({
                        title: data.titulo,
                        text: data.mensaje,
                        icon: data.icono,
                        confirmButtonText: "Aceptar"
                    }).then(() => {
                        mostrarVistas(1, 12, 0, 4, 0);
                    });
                });
        }
    });
}

function eliminarArticulo(id, controla, opcion, accion) {
    fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion + "&id=" + id)
        .then((response) => response.json())
        .then((data) => {
            consultarDetalle(controla, opcion, 3);
            console.log(data.mensaje);
        });
}

// ----------------- Carrito y Pagos del Cliente -----------------

function agregarAlCarrito(idArticulo, precio, existenciaMax) {
    const inputCant = document.getElementById("cant_tarjeta_" + idArticulo);
    let cantidad = inputCant ? parseInt(inputCant.value) : 1;

    if (isNaN(cantidad) || cantidad <= 0) {
        Swal.fire("Cantidad no válida", "La cantidad debe ser mayor a 0.", "warning");
        return;
    }

    if (cantidad > existenciaMax) {
        Swal.fire("Stock insuficiente", `Solo hay ${existenciaMax} unidades disponibles.`, "warning");
        return;
    }

    const formData = new FormData();
    formData.append("id", idArticulo);
    formData.append("cantidad", cantidad);
    formData.append("precio", precio);
    formData.append("id_usuario", idUsuarioActivo);

    fetch("controlador.php?controla=2&opcion=19&accion=20", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: "¡Agregado!",
                text: data.mensaje,
                icon: "success",
                showCancelButton: true,
                confirmButtonText: "Ir al Carrito",
                cancelButtonText: "Seguir en catálogo"
            }).then(result => {
                if (result.isConfirmed) {
                    mostrarVistas(1, 16, 0, 4, 0);
                }
            });
            if (inputCant) inputCant.value = 1;
        } else {
            Swal.fire("Error", data.mensaje, "error");
        }
    })
    .catch(err => {
        console.error("Error al agregar al carrito:", err);
        Swal.fire("Error", "No se pudo agregar al carrito.", "error");
    });
}

let cuentaAdminParaCliente = null;

function cargarCuentaAdminEnCarrito() {
    fetch("controlador.php?controla=2&opcion=16&accion=5")
        .then(res => res.json())
        .then(res => {
            const selectPago = document.getElementById("mPagoCarrito");
            const optTransf = selectPago ? selectPago.querySelector('option[value="4"]') : null;
            const divDisp = document.getElementById("divTransferenciaDisponible");
            const divNoDisp = document.getElementById("divTransferenciaNoDisponible");

            if (res.success && res.registrada && res.cuenta) {
                cuentaAdminParaCliente = res.cuenta;
                const c = res.cuenta;

                if (optTransf) {
                    optTransf.disabled = false;
                    optTransf.textContent = "Transferencia";
                }

                const elQr = document.getElementById("imgQrTransferenciaAdmin");
                const elBanco = document.getElementById("lblBancoAdmin");
                const elTitular = document.getElementById("lblTitularAdmin");
                const elTarjeta = document.getElementById("lblTarjetaAdmin");
                const elClabe = document.getElementById("clabeAdminTexto");

                if (elQr && typeof generarUrlQrCuenta === "function") elQr.src = generarUrlQrCuenta(c);
                if (elBanco) elBanco.textContent = c.banco || "";
                if (elTitular) elTitular.textContent = c.titular || "";
                if (elTarjeta) elTarjeta.textContent = (typeof formatearNumeroTarjeta === "function") ? formatearNumeroTarjeta(c.numero_tarjeta) : c.numero_tarjeta;
                if (elClabe) elClabe.value = c.clabe_bancaria || "";

                if (divDisp) divDisp.hidden = false;
                if (divNoDisp) divNoDisp.hidden = true;
            } else {
                cuentaAdminParaCliente = null;
                if (optTransf) {
                    optTransf.disabled = true;
                    optTransf.textContent = "Transferencia (No disponible)";
                }
                if (selectPago && selectPago.value === "4") {
                    selectPago.value = "";
                    const divTransf = document.getElementById("divTransferenciaCarrito");
                    if (divTransf) divTransf.hidden = true;
                }
                if (divDisp) divDisp.hidden = true;
                if (divNoDisp) divNoDisp.hidden = false;
            }
        })
        .catch(() => {
            cuentaAdminParaCliente = null;
        });
}

function cargarCarritoCliente() {
    const tbody = document.getElementById("tblCarritoCliente");
    const lblTotal = document.getElementById("lblTotalCarrito");
    const inputTotal = document.getElementById("totalCarritoInput");
    const inputUsuario = document.getElementById("idUsuarioCarrito");
    const inputCliente = document.getElementById("clienteCarrito");

    if (inputUsuario) inputUsuario.value = idUsuarioActivo;
    if (inputCliente) inputCliente.value = nombreUsuario;

    cargarCuentaAdminEnCarrito();

    fetch(`controlador.php?controla=2&opcion=19&accion=21&id_usuario=${idUsuarioActivo}`)
    .then(response => response.json())
    .then(res => {
        if (!tbody) return;
        tbody.innerHTML = "";
        let sumaTotal = 0;

        if (res.data && res.data.length > 0) {
            res.data.forEach(item => {
                const sub = parseFloat(item.subtotal) || 0;
                sumaTotal += sub;
                const tr = document.createElement("tr");
                tr.innerHTML = `
                    <td>
                        <strong>${item.articulo}</strong><br>
                        <small class="text-muted">Cód: ${item.barra}</small>
                    </td>
                    <td class="text-center">$${parseFloat(item.precio).toFixed(2)}</td>
                    <td class="text-center"><span class="badge bg-secondary fs-6">${item.cantidad}</span></td>
                    <td class="text-end fw-bold text-success">$${sub.toFixed(2)}</td>
                    <td class="text-center">
                        <button class="btn btn-outline-danger btn-sm" type="button" onclick="eliminarDelCarrito(${item.idD})">
                            <i class="bi bi-trash"></i> Eliminar
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        } else {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">Tu carrito está vacío. ¡Explora el catálogo y agrega productos!</td></tr>`;
        }

        if (lblTotal) lblTotal.textContent = sumaTotal.toFixed(2);
        if (inputTotal) inputTotal.value = sumaTotal.toFixed(2);
    })
    .catch(err => {
        console.error("Error cargando carrito:", err);
        if (tbody) tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">Error al cargar el carrito</td></tr>`;
    });
}

function eliminarDelCarrito(idDetalle) {
    Swal.fire({
        title: "¿Eliminar producto?",
        text: "Este artículo se quitará de tu carrito.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "Cancelar"
    }).then(result => {
        if (result.isConfirmed) {
            fetch(`controlador.php?controla=2&opcion=19&accion=22&id=${idDetalle}&id_usuario=${idUsuarioActivo}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    cargarCarritoCliente();
                } else {
                    Swal.fire("Error", data.mensaje, "error");
                }
            });
        }
    });
}

let tarjetasGuardadasUsuario = [];

function cargarTarjetasGuardadasCarrito() {
    const divCont = document.getElementById("divTarjetasGuardadas");
    const select = document.getElementById("selectTarjetasGuardadas");
    if (!select || !divCont) return;

    fetch(`controlador.php?controla=2&opcion=19&accion=29&id_usuario=${idUsuarioActivo}`)
        .then(res => res.json())
        .then(res => {
            tarjetasGuardadasUsuario = res.data || [];
            select.innerHTML = '<option value="">-- Ingresar nueva tarjeta --</option>';

            if (tarjetasGuardadasUsuario.length > 0) {
                divCont.style.display = "block";
                tarjetasGuardadasUsuario.forEach((t, idx) => {
                    const enmascarada = t.numero_tarjeta.length > 4 
                        ? '**** **** **** ' + t.numero_tarjeta.slice(-4) 
                        : t.numero_tarjeta;
                    const opt = document.createElement("option");
                    opt.value = idx;
                    opt.textContent = `${t.banco} (${t.tipo}) - ${enmascarada}`;
                    select.appendChild(opt);
                });
            } else {
                divCont.style.display = "none";
            }
        })
        .catch(err => {
            console.error("Error al cargar tarjetas guardadas:", err);
            divCont.style.display = "none";
        });
}

function seleccionarTarjetaGuardada(indice) {
    const inputTarjeta = document.getElementById("tarjetaCarrito");
    const inputBanco = document.getElementById("tarjetaReCarrito");
    const inputFecha = document.getElementById("fechaCarrito");
    const inputCvc = document.getElementById("cvcCarrito");
    const metodoPagoVal = document.getElementById("mPagoCarrito") ? document.getElementById("mPagoCarrito").value : "";

    if (indice === "" || !tarjetasGuardadasUsuario[indice]) {
        if (inputTarjeta) { inputTarjeta.value = ""; inputTarjeta.readOnly = false; }
        if (inputBanco) inputBanco.value = "";
        if (inputFecha) inputFecha.value = "";
        if (inputCvc) inputCvc.value = "";
        return;
    }

    const t = tarjetasGuardadasUsuario[indice];
    if (inputTarjeta) {
        inputTarjeta.value = t.numero_tarjeta;
        inputTarjeta.readOnly = false;
    }
    if (inputBanco) inputBanco.value = t.banco;
    if (inputFecha) inputFecha.value = normalizarMesAnio(t.fecha_vencimiento);
    if (inputCvc) inputCvc.value = t.cvv || "";

    if (metodoPagoVal === "3") {
        calcularComisionCredito(t.banco);
    }
}

function detectarBanco(numero) {
    const clean = numero.replace(/\s+/g, '');
    if (!clean) return "";

    if (clean.startsWith("1000")) return "Banorte";
    if (clean.startsWith("1100")) return "BBVA";
    if (clean.startsWith("1110")) return "Banamex";
    if (clean.startsWith("1111")) return "Banco Azteca";
    if (clean.startsWith("1112")) return "Santander";
    if (clean.startsWith("1122")) return "American Express";

    if (clean.startsWith("4")) return "Visa (BBVA / Santander)";
    if (clean.startsWith("51") || clean.startsWith("52") || clean.startsWith("53") || clean.startsWith("54") || clean.startsWith("55")) return "MasterCard (Banamex / Banorte)";
    if (clean.startsWith("34") || clean.startsWith("37")) return "American Express";

    return clean.length >= 4 ? "Otro Banco Reconocido" : "";
}

function obtenerPorcentajeComisionCredito(banco) {
    const b = String(banco || "");
    if (b.includes("Banamex")) return 0.08;
    if (b.includes("Santander")) return 0.10;
    if (b.includes("Banorte") || b.includes("BBVA") || b.includes("Banco Azteca") || b.includes("American Express")) return 0.05;
    return 0.15;
}

function calcularComisionCredito(banco) {
    const totalInput = Number(document.getElementById("totalCarritoInput").value);
    const totalC = document.getElementById("totalCCarrito");
    const porcent = obtenerPorcentajeComisionCredito(banco);

    const comisionTotal = totalInput + (totalInput * porcent);
    if (totalC) totalC.value = comisionTotal.toFixed(2);
}

function reconocerBancoClabeCliente(valor) {
    const inputBanco = document.getElementById("bancoClienteCarrito");
    if (!inputBanco) return;
    const clean = String(valor || "").replace(/[\s-]+/g, "");
    if (clean.length < 3 || !/^\d+$/.test(clean)) {
        inputBanco.value = "";
        return;
    }
    let banco = (typeof detectarBancoPorClabe === "function") ? detectarBancoPorClabe(clean) : "";
    if (!banco && typeof detectarBanco === "function") {
        banco = detectarBanco(clean);
    }
    inputBanco.value = banco;
}

function copiarClabeAdmin() {
    const input = document.getElementById("clabeAdminTexto");
    if (!input) return;
    navigator.clipboard.writeText(input.value).then(() => {
        Swal.fire({
            toast: true,
            position: "top-end",
            icon: "success",
            title: "CLABE copiada al portapapeles",
            showConfirmButton: false,
            timer: 1800
        });
    }).catch(() => {
        input.select();
        document.execCommand("copy");
    });
}

function seleccionarMetodoPagoCarrito(valor) {
    const divMonto = document.getElementById("divMontoCarrito");
    const divTarjeta = document.getElementById("divTarjetaCarrito");
    const divTransferencia = document.getElementById("divTransferenciaCarrito");
    const divTotalCo = document.getElementById("divTotalCoCarrito");
    const lblTarjeta = document.getElementById("lblNumeroTarjeta");
    const tarjetaRe = document.getElementById("tarjetaReCarrito");
    const tarjeta = document.getElementById("tarjetaCarrito");

    if (divMonto) divMonto.hidden = true;
    if (divTarjeta) divTarjeta.hidden = true;
    if (divTransferencia) divTransferencia.hidden = true;
    if (divTotalCo) divTotalCo.hidden = true;

    const selGuardadas = document.getElementById("selectTarjetasGuardadas");
    if (selGuardadas) selGuardadas.value = "";

    switch (valor) {
        case "1": // Efectivo (queda pendiente hasta que el admin cobre en caja)
            if (divMonto) divMonto.hidden = false;
            break;

        case "2": // Débito
            if (divTarjeta) divTarjeta.hidden = false;
            if (divTotalCo) divTotalCo.hidden = true;
            if (lblTarjeta) lblTarjeta.textContent = "Número de tarjeta de débito (16 dígitos)";
            if (tarjeta) tarjeta.setAttribute("maxlength", "16");
            cargarTarjetasGuardadasCarrito();

            $("#tarjetaCarrito").off("input").on("input", function() {
                const texto = this.value.trim();
                const banco = detectarBanco(texto);
                if (tarjetaRe) tarjetaRe.value = banco;
            });
            break;

        case "3": // Crédito
            if (divTarjeta) divTarjeta.hidden = false;
            if (divTotalCo) divTotalCo.hidden = false;
            if (lblTarjeta) lblTarjeta.textContent = "Número de tarjeta de crédito (16 dígitos)";
            if (tarjeta) tarjeta.setAttribute("maxlength", "16");
            cargarTarjetasGuardadasCarrito();

            $("#tarjetaCarrito").off("input").on("input", function() {
                const texto = this.value.trim();
                const banco = detectarBanco(texto);
                if (tarjetaRe) tarjetaRe.value = banco;
                calcularComisionCredito(banco);
            });
            break;

        case "4": // Transferencia bancaria (QR / CLABE del admin + Comprobante)
            if (divTransferencia) divTransferencia.hidden = false;
            const divDisp = document.getElementById("divTransferenciaDisponible");
            const divNoDisp = document.getElementById("divTransferenciaNoDisponible");
            if (cuentaAdminParaCliente) {
                if (divDisp) divDisp.hidden = false;
                if (divNoDisp) divNoDisp.hidden = true;
                $("#clabeClienteCarrito").off("input keyup change").on("input keyup change", function() {
                    reconocerBancoClabeCliente(this.value);
                });
            } else {
                if (divDisp) divDisp.hidden = true;
                if (divNoDisp) divNoDisp.hidden = false;
            }
            break;
    }
}

function finalizarCompraCarrito() {
    const metPago = document.getElementById("mPagoCarrito") ? document.getElementById("mPagoCarrito").value : "";
    const total = Number(document.getElementById("totalCarritoInput").value);

    if (total <= 0) {
        Swal.fire("Carrito vacío", "Debes tener productos en el carrito para comprar.", "warning");
        return;
    }

    if (!metPago) {
        Swal.fire("Atención", "Selecciona un método de pago.", "warning");
        return;
    }

    if (metPago === "2" || metPago === "3") {
        const numTarjeta = document.getElementById("tarjetaCarrito") ? document.getElementById("tarjetaCarrito").value.trim() : "";
        const fechaVenc = document.getElementById("fechaCarrito") ? document.getElementById("fechaCarrito").value : "";
        const cvc = document.getElementById("cvcCarrito") ? document.getElementById("cvcCarrito").value.trim() : "";
        const banco = document.getElementById("tarjetaReCarrito") ? document.getElementById("tarjetaReCarrito").value.trim() : "";

        if (numTarjeta.length !== 16 || isNaN(numTarjeta)) {
            Swal.fire("Tarjeta inválida", "El número de tarjeta debe tener 16 dígitos numéricos.", "warning");
            return;
        }

        if (!banco) {
            Swal.fire("Banco no reconocido", "No se pudo identificar el banco emisor. Verifica tu tarjeta.", "warning");
            return;
        }

        const revFecha = validarFechaVencimientoTarjeta(fechaVenc);
        if (!revFecha.valida) {
            Swal.fire("Fecha inválida", revFecha.mensaje, "warning");
            return;
        }

        if (cvc.length < 3 || cvc.length > 4 || isNaN(cvc)) {
            Swal.fire("CCV / CVC inválido", "Ingresa un código de seguridad (CCV/CVC) válido de 3 o 4 dígitos numéricos.", "warning");
            return;
        }
    } else if (metPago === "4") {
        if (!cuentaAdminParaCliente) {
            Swal.fire("Método no disponible", "El administrador aún no ha registrado su tarjeta y clave bancaria para recibir transferencias.", "warning");
            return;
        }
        const clabeCli = document.getElementById("clabeClienteCarrito") ? document.getElementById("clabeClienteCarrito").value.trim() : "";
        const bancoCli = document.getElementById("bancoClienteCarrito") ? document.getElementById("bancoClienteCarrito").value.trim() : "";
        if (clabeCli.length !== 18 || isNaN(clabeCli)) {
            Swal.fire("CLABE inválida", "Ingresa tu CLABE interbancaria de 18 dígitos numéricos para posibles devoluciones o cambios.", "warning");
            return;
        }
        if (!bancoCli) {
            Swal.fire("Banco no reconocido", "No se pudo reconocer el banco de tu CLABE interbancaria. Verifica los 3 primeros dígitos.", "warning");
            return;
        }
        const inputComp = document.getElementById("comprobanteCarrito");
        if (!inputComp || !inputComp.files || inputComp.files.length === 0) {
            Swal.fire("Comprobante requerido", "Debes subir el comprobante de tu transferencia antes de enviar el pedido.", "warning");
            return;
        }
        const archivo = inputComp.files[0];
        const ext = archivo.name.split('.').pop().toLowerCase();
        if (!["jpg", "jpeg", "png", "webp", "pdf"].includes(ext)) {
            Swal.fire("Formato no válido", "El comprobante debe ser JPG, PNG, WEBP o PDF.", "warning");
            return;
        }
    }

    const form = document.getElementById("frmPagoCarrito");
    const formData = new FormData(form);

    fetch("controlador.php?controla=2&opcion=19&accion=23", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.pendiente) {
                Swal.fire({
                    title: "Pedido enviado a validación",
                    text: data.mensaje + " Una vez confirmado podrás descargar tu ticket en tu Historial de compras.",
                    icon: "info",
                    confirmButtonText: "Ver Mis Compras"
                }).then(() => {
                    mostrarVistas(1, 17, 0, 4, 0);
                });
            } else {
                Swal.fire({
                    title: "¡Compra finalizada!",
                    text: "Folio de venta: #" + data.idventa,
                    icon: "success",
                    showCancelButton: true,
                    confirmButtonText: "Ver / Descargar Ticket",
                    cancelButtonText: "Seguir Comprando"
                }).then(result => {
                    if (result.isConfirmed) {
                        mostrarTicketEnModal(data.idventa);
                    } else {
                        mostrarVistas(1, 10, 0, 4, 0);
                    }
                });
            }
        } else {
            Swal.fire("Error", data.mensaje, "error");
        }
    })
    .catch(err => {
        console.error("Error al finalizar compra:", err);
        Swal.fire("Error", "Ocurrió un error al procesar el pago.", "error");
    });
}

// ----------------- Pedidos por Transferencia (Submenú Ventas - Admin) -----------------

function cargarPedidosTransferencia() {
    const contenedor = document.getElementById("contenedorPedidosTransferencia");
    if (!contenedor) return;

    fetch("controlador.php?controla=2&opcion=19&accion=30")
        .then(res => res.json())
        .then(res => {
            const pedidos = res.data || [];
            if (pedidos.length === 0) {
                contenedor.innerHTML = `<div class="col-12"><div class="alert alert-info text-center">No hay pedidos pendientes por confirmar.</div></div>`;
                return;
            }

            let html = "";
            pedidos.forEach(p => {
                const totalFmt = parseFloat(p.total).toFixed(2);
                const esEfectivo = String(p.metodopago) === "1";
                const badgeMetodo = esEfectivo
                    ? `<span class="badge bg-success">Efectivo</span>`
                    : `<span class="badge bg-primary">Transferencia</span>`;
                const compSeguro = (p.comprobante || "").replace(/'/g, "\\'");
                const botonComprobante = esEfectivo
                    ? ""
                    : `<button type="button" class="btn btn-outline-info btn-sm text-dark" onclick="verComprobantePedidoModal(${p.id}, '${compSeguro}')">
                         Ver comprobante
                       </button>`;

                html += `
                <div class="col">
                  <div class="card h-100 shadow-sm border-warning">
                    <div class="card-header bg-warning bg-opacity-25 d-flex justify-content-between align-items-center">
                      <strong>Pedido #${p.id}</strong>
                      <div>${badgeMetodo} <span class="badge bg-warning text-dark">Pendiente</span></div>
                    </div>
                    <div class="card-body d-flex flex-column">
                      <p class="mb-1"><strong>Cliente:</strong> ${p.nombre_cliente}</p>
                      <p class="mb-1 small text-muted"><strong>Correo:</strong> ${p.correo}</p>
                      <p class="mb-1 small text-muted"><strong>Fecha:</strong> ${p.fecharegistro}</p>
                      <p class="mb-2 small text-muted"><strong>Artículos:</strong> ${p.total_productos} (${p.total_unidades} uds.)</p>
                      <h5 class="text-success fw-bold mb-3">Total: $${totalFmt}</h5>

                      <div class="d-grid gap-2 mb-3">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="verArticulosPedidoModal(${p.id})">
                          Ver artículos
                        </button>
                        ${botonComprobante}
                      </div>

                      <div class="mt-auto d-flex gap-2">
                        <button type="button" class="btn btn-success btn-sm flex-grow-1" onclick="confirmarFinalizarPedido(${p.id}, ${totalFmt}, '${p.metodopago}')">
                          Finalizar venta
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="rechazarPedidoTransferencia(${p.id})">
                          Rechazar
                        </button>
                      </div>
                    </div>
                  </div>
                </div>`;
            });
            contenedor.innerHTML = html;
        })
        .catch(err => {
            console.error("Error cargando pedidos:", err);
            contenedor.innerHTML = `<div class="col-12"><div class="alert alert-danger">Error al cargar los pedidos pendientes.</div></div>`;
        });
}

function abrirModalPedido(titulo, contenidoHtml) {
    const elModal = document.getElementById("modalPedidoTransferencia");
    const elTitulo = document.getElementById("modalPedidoTitulo");
    const elCuerpo = document.getElementById("modalPedidoCuerpo");
    if (!elModal || !elTitulo || !elCuerpo) return;

    elTitulo.textContent = titulo;
    elCuerpo.innerHTML = contenidoHtml;
    bootstrap.Modal.getOrCreateInstance(elModal).show();
}

function verArticulosPedidoModal(idventa) {
    abrirModalPedido(`Artículos del Pedido #${idventa}`, `<div class="text-center text-muted py-3">Cargando artículos...</div>`);
    fetch("controlador.php?controla=2&opcion=19&accion=8&idventa=" + idventa)
        .then(res => res.json())
        .then(data => {
            if (!data.success || !data.detalles || data.detalles.length === 0) {
                abrirModalPedido(`Artículos del Pedido #${idventa}`, `<div class="alert alert-warning">No se encontraron artículos para este pedido.</div>`);
                return;
            }
            let filas = "";
            data.detalles.forEach((d, i) => {
                filas += `
                    <tr>
                        <td>${i + 1}</td>
                        <td><strong>${d.articulo}</strong></td>
                        <td class="text-center">${d.cantidad}</td>
                        <td class="text-end">$${Number(d.precio).toFixed(2)}</td>
                        <td class="text-end fw-bold">$${Number(d.subtotal).toFixed(2)}</td>
                    </tr>`;
            });
            const total = data.venta ? Number(data.venta.total).toFixed(2) : "0.00";
            const tablaHtml = `
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Artículo</th>
                                <th class="text-center">Cantidad</th>
                                <th class="text-end">Precio Unit.</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>${filas}</tbody>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="4" class="text-end">TOTAL DEL PEDIDO:</td>
                                <td class="text-end text-success fs-5">$${total}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>`;
            abrirModalPedido(`Artículos del Pedido #${idventa}`, tablaHtml);
        })
        .catch(() => {
            abrirModalPedido(`Artículos del Pedido #${idventa}`, `<div class="alert alert-danger">Error al cargar los artículos del pedido.</div>`);
        });
}

function verComprobantePedidoModal(idventa, rutaComprobante) {
    if (!rutaComprobante) {
        abrirModalPedido(`Comprobante del Pedido #${idventa}`, `<div class="alert alert-warning">Este pedido no tiene comprobante adjunto.</div>`);
        return;
    }
    const ext = rutaComprobante.split('.').pop().toLowerCase();
    let vista = "";
    if (ext === "pdf") {
        vista = `<iframe src="${rutaComprobante}" style="width:100%; height:480px;" class="border rounded"></iframe>`;
    } else {
        vista = `<div class="text-center"><img src="${rutaComprobante}" alt="Comprobante de transferencia" class="img-fluid rounded border" style="max-height:500px;"></div>`;
    }
    vista += `<div class="text-center mt-3"><a href="${rutaComprobante}" target="_blank" class="btn btn-sm btn-outline-secondary">Abrir en nueva pestaña</a></div>`;
    abrirModalPedido(`Comprobante del Pedido #${idventa}`, vista);
}

function confirmarFinalizarPedido(idventa, total, metodopago = "4") {
    const totalNum = Number(total);

    if (String(metodopago) === "1") {
        // Pedido en Efectivo: solicitar monto de ingreso y calcular cambio automáticamente
        Swal.fire({
            title: `Cobrar en Efectivo - Pedido #${idventa}`,
            html: `
                <div class="text-start">
                    <p class="mb-3">Total a cobrar: <strong class="text-success fs-5">$${totalNum.toFixed(2)}</strong></p>
                    <div class="mb-3">
                        <label for="swalMontoIngreso" class="form-label fw-bold">Monto de ingreso ($):</label>
                        <input type="number" step="0.01" min="0" id="swalMontoIngreso" class="form-control" placeholder="Ingresa el monto recibido">
                    </div>
                    <div class="mb-1">
                        <label for="swalCambioCalculado" class="form-label fw-bold">Cambio a entregar ($):</label>
                        <input type="text" id="swalCambioCalculado" class="form-control fw-bold" value="$0.00" readonly>
                    </div>
                </div>
            `,
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Confirmar y Finalizar Venta",
            cancelButtonText: "Cancelar",
            didOpen: () => {
                const inputMonto = document.getElementById("swalMontoIngreso");
                const inputCambio = document.getElementById("swalCambioCalculado");
                if (inputMonto && inputCambio) {
                    inputMonto.focus();
                    inputMonto.addEventListener("input", () => {
                        const monto = parseFloat(inputMonto.value);
                        if (isNaN(monto)) {
                            inputCambio.value = "$0.00";
                            inputCambio.className = "form-control fw-bold";
                            return;
                        }
                        const diff = monto - totalNum;
                        if (diff < 0) {
                            inputCambio.value = `Faltan $${Math.abs(diff).toFixed(2)}`;
                            inputCambio.className = "form-control fw-bold text-danger";
                        } else {
                            inputCambio.value = `$${diff.toFixed(2)}`;
                            inputCambio.className = "form-control fw-bold text-success";
                        }
                    });
                }
            },
            preConfirm: () => {
                const monto = parseFloat(document.getElementById("swalMontoIngreso").value);
                if (isNaN(monto) || monto < totalNum) {
                    Swal.showValidationMessage(`El monto de ingreso debe ser mayor o igual al total ($${totalNum.toFixed(2)}).`);
                    return false;
                }
                return { monto };
            }
        }).then(result => {
            if (!result.isConfirmed) return;

            const formData = new FormData();
            formData.append("idventa", idventa);
            formData.append("decision", "finalizar");
            formData.append("monto_recibido", result.value.monto);

            fetch("controlador.php?controla=2&opcion=19&accion=31", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                Swal.fire(data.titulo || (data.success ? "Éxito" : "Error"), data.mensaje, data.icono || (data.success ? "success" : "error"));
                if (data.success) cargarPedidosTransferencia();
            })
            .catch(() => {
                Swal.fire("Error", "No se pudo finalizar el pedido.", "error");
            });
        });
        return;
    }

    // Pedido por Transferencia: confirmar recepción de transferencia
    Swal.fire({
        title: `Validar Transferencia - Pedido #${idventa}`,
        html: `
            <div class="text-start">
                <p class="mb-2">Total del pedido: <strong class="text-success">$${totalNum.toFixed(2)}</strong></p>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Folio de transferencia (opcional):</label>
                    <input type="text" id="swalFolioTransfAdmin" class="form-control form-control-sm" placeholder="Clave de rastreo / folio bancario">
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="swalConfirmaRecibida">
                    <label class="form-check-label fw-bold text-success" for="swalConfirmaRecibida">
                        Confirmo que verifiqué y recibí la transferencia bancaria
                    </label>
                </div>
            </div>
        `,
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Confirmar y Finalizar Venta",
        cancelButtonText: "Cancelar",
        preConfirm: () => {
            const checked = document.getElementById("swalConfirmaRecibida").checked;
            if (!checked) {
                Swal.showValidationMessage("Debes confirmar que se recibió la transferencia antes de finalizar.");
                return false;
            }
            const folio = document.getElementById("swalFolioTransfAdmin").value.trim();
            return { folio };
        }
    }).then(result => {
        if (!result.isConfirmed) return;

        const formData = new FormData();
        formData.append("idventa", idventa);
        formData.append("decision", "finalizar");
        formData.append("confirmado", "1");
        formData.append("folio_transferencia", result.value.folio || "");

        fetch("controlador.php?controla=2&opcion=19&accion=31", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            Swal.fire(data.titulo || (data.success ? "Éxito" : "Error"), data.mensaje, data.icono || (data.success ? "success" : "error"));
            if (data.success) cargarPedidosTransferencia();
        })
        .catch(() => {
            Swal.fire("Error", "No se pudo finalizar el pedido.", "error");
        });
    });
}

function rechazarPedidoTransferencia(idventa) {
    Swal.fire({
        title: `¿Rechazar Pedido #${idventa}?`,
        text: "El pedido quedará cancelado y no se descontará inventario.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        confirmButtonText: "Sí, rechazar",
        cancelButtonText: "Cancelar"
    }).then(result => {
        if (!result.isConfirmed) return;

        const formData = new FormData();
        formData.append("idventa", idventa);
        formData.append("decision", "rechazar");

        fetch("controlador.php?controla=2&opcion=19&accion=31", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            Swal.fire(data.titulo || "Aviso", data.mensaje, data.icono || "info");
            if (data.success) cargarPedidosTransferencia();
        })
        .catch(() => {
            Swal.fire("Error", "No se pudo rechazar el pedido.", "error");
        });
    });
}
