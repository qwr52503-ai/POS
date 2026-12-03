// =========================================================
//  MÓDULO DE DEVOLUCIONES
// =========================================================

let articulosDevolucion = [];

function buscardetalledevolucion(folio) {
    let tbody = document.getElementById("tbldevolucion");
    let lblMonto = document.getElementById("lbl_monto_devolucion");
    let valor = folio.trim();
    if (lblMonto) lblMonto.innerText = "$0.00";

    if (valor === "" || isNaN(valor)) {
        articulosDevolucion = [];
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted">Ingresa un folio de venta para ver los artículos</td></tr>`;
        }
        return;
    }

    fetch("controlador.php?controla=2&opcion=19&accion=11&folio=" + encodeURIComponent(valor))
        .then((response) => response.json())
        .then((res) => {
            if (!tbody) return;
            tbody.innerHTML = "";

            if (res.data && res.data.length > 0) {
                articulosDevolucion = res.data;
                articulosDevolucion.forEach((item, index) => {
                    let tr = document.createElement("tr");
                    let precioUnitario = parseFloat(item.precioventa) || (parseFloat(item.total) / parseInt(item.cantidad));
                    let subtotal = parseFloat(item.total);

                    tr.innerHTML = `
                        <td>${index + 1}</td>
                        <td><strong>${item.articulo}</strong><br><small class="text-muted">Código: ${item.codigobarra}</small></td>
                        <td>${item.cantidad}</td>
                        <td>$${precioUnitario.toFixed(2)}</td>
                        <td>$${subtotal.toFixed(2)}</td>
                        <td>
                            <select class="form-select form-select-sm sel-motivo-devolucion" id="motivoDev_${index}">
                                <option value="Producto equivocado" selected>Producto equivocado</option>
                                <option value="Roto / Dañado">Roto / Dañado</option>
                                <option value="Caducado">Caducado</option>
                                <option value="Falla de fábrica">Falla de fábrica</option>
                                <option value="Empaque en mal estado">Empaque en mal estado</option>
                            </select>
                        </td>
                        <td>
                            <div class="form-check d-flex justify-content-center">
                                <input class="form-check-input chk-devolucion" type="checkbox" value="${item.iddetalle}" data-subtotal="${subtotal}" data-index="${index}" onchange="actualizarmontodevolucion()">
                            </div>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                articulosDevolucion = [];
                tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted">No se encontraron artículos o la venta ya fue devuelta</td></tr>`;
            }
        })
        .catch((err) => {
            articulosDevolucion = [];
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">Error al buscar el folio de venta</td></tr>`;
            }
        });
}

function actualizarmontodevolucion() {
    let checkboxes = document.querySelectorAll(".chk-devolucion:checked");
    let suma = 0;
    checkboxes.forEach((chk) => {
        suma += parseFloat(chk.getAttribute("data-subtotal")) || 0;
    });

    let lbl = document.getElementById("lbl_monto_devolucion");
    if (lbl) {
        lbl.innerText = "$" + suma.toFixed(2);
    }
}

function procesardevolucion(opcion, div) {
    let checkboxes = document.querySelectorAll(".chk-devolucion:checked");

    if (checkboxes.length === 0) {
        Swal.fire({
            title: "Atención",
            text: "Debes seleccionar al menos un artículo para devolver.",
            icon: "warning",
            confirmButtonText: "Aceptar",
        });
        return;
    }

    let seleccionados = [];
    let montoTotalDevolucion = 0;
    checkboxes.forEach((chk) => {
        let idx = parseInt(chk.getAttribute("data-index"));
        if (articulosDevolucion[idx]) {
            let itemCopia = Object.assign({}, articulosDevolucion[idx]);
            const selMotivo = document.getElementById("motivoDev_" + idx);
            itemCopia.motivo = selMotivo ? selMotivo.value : "Producto equivocado";
            montoTotalDevolucion += parseFloat(itemCopia.total || 0);
            seleccionados.push(itemCopia);
        }
    });

    Swal.fire({
        title: "¿Confirmar Devolución?",
        html: `Se procesará la devolución de <strong>${seleccionados.length}</strong> artículo(s).<br>` +
            `Monto a devolver en efectivo: <strong class="text-success">$${montoTotalDevolucion.toFixed(2)}</strong>.`,
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Sí, aceptar",
        cancelButtonText: "Cancelar",
    }).then((result) => {
        if (!result.isConfirmed) return;

        let formdata = new FormData();
        formdata.append("articulos", JSON.stringify(seleccionados));

        fetch("controlador.php?controla=2&opcion=19&accion=" + opcion, {
            method: "POST",
            body: formdata,
        })
            .then((response) => response.json())
            .then((res) => {
                let mensajeCompleto = res.mensaje || (res.success ? "Devolución procesada." : "No se pudo procesar la devolución.");
                if (res.success) {
                    const montoReembolso = Number(res.monto_reembolso || montoTotalDevolucion || 0);
                    if (res.metodopago === '4' && res.clabe_cliente) {
                        mensajeCompleto += `<br><br><div class="alert alert-success text-start small mb-0">` +
                            `<strong>Reembolso por Transferencia:</strong> $${montoReembolso.toFixed(2)}<br>` +
                            `<strong>Banco destino:</strong> ${res.banco_cliente || 'Reconocido'}<br>` +
                            `<strong>CLABE del cliente:</strong> ${res.clabe_cliente}<br>` +
                            `<span class="text-muted">Se envió la notificación de reembolso al menú del cliente.</span>` +
                            `</div>`;
                    } else {
                        mensajeCompleto += `<br><br><div class="alert alert-success text-center mb-0">` +
                            `<i class="bi bi-cash-stack"></i> <strong>Reintegro de Efectivo:</strong> Entregar <strong>$${montoReembolso.toFixed(2)}</strong> en efectivo al cliente.</div>`;
                    }
                }

                Swal.fire({
                    title: res.titulo || (res.success ? "Éxito" : "Error"),
                    html: mensajeCompleto,
                    icon: res.icono || (res.success ? "success" : "error"),
                    confirmButtonText: "Aceptar",
                }).then(() => {
                    if (res.success) {
                        cancelardevolucion();
                    }
                });
            })
            .catch((err) => {
                Swal.fire("Error", "Error al comunicarse con el servidor", "error");
            });
    });
}

function cancelardevolucion() {
    limpiarContendor(3);
    mostrarVistas(1, 14, 0, 4, 0);
}

function cargarDevolucionesPendientes() {
    const tbody = document.getElementById("tblDevolucionesPendientes");
    if (!tbody) return;

    fetch("controlador.php?controla=2&opcion=19&accion=26&tipo_filtro=devoluciones")
        .then(res => res.json())
        .then(res => {
            tbody.innerHTML = "";
            if (res.data && res.data.length > 0) {
                res.data.forEach(item => {
                    const articuloEsc = escaparTextoJS(item.articulo);
                    const tr = document.createElement("tr");
                    tr.innerHTML = `
                        <td><strong>#${item.iddevolucion}</strong></td>
                        <td>#${item.folio_venta}</td>
                        <td>${item.fecharegistro}</td>
                        <td>${item.cliente || 'Cliente registrado'}</td>
                        <td><strong>${item.articulo}</strong></td>
                        <td class="text-center">${item.cantidad}</td>
                        <td class="text-end fw-bold text-primary">$${parseFloat(item.total_devolucion).toFixed(2)}</td>
                        <td><small>${item.motivo}</small></td>
                        <td class="text-center"><span class="badge bg-warning text-dark">Pendiente</span></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-success" title="Confirmar y reintegrar existencias" onclick="responderDevolucionPendiente(${item.iddevolucion}, 'Aprobado', '${articuloEsc}', ${item.cantidad})">
                                    <i class="bi bi-check-lg"></i> Confirmar
                                </button>
                                <button type="button" class="btn btn-danger" title="Rechazar o cancelar devolución" onclick="responderDevolucionPendiente(${item.iddevolucion}, 'Cancelado', '${articuloEsc}', ${item.cantidad})">
                                    <i class="bi bi-x-lg"></i> Cancelar
                                </button>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="10" class="text-center text-muted py-4">No hay devoluciones pendientes de confirmación.</td></tr>`;
            }
        })
        .catch(err => {
            console.error("Error al cargar devoluciones pendientes:", err);
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="10" class="text-center text-danger py-4">Error al cargar las solicitudes pendientes.</td></tr>`;
            }
        });
}

function responderDevolucionPendiente(iddevolucion, decision, articulo, cantidad) {
    const accionTexto = (decision === 'Aprobado') ? 'confirmar y aprobar' : 'cancelar/rechazar';
    const confirmBtn = (decision === 'Aprobado') ? 'Sí, confirmar devolución' : 'Sí, cancelar devolución';
    const colorBtn = (decision === 'Aprobado') ? '#198754' : '#dc3545';

    Swal.fire({
        title: `¿Deseas ${accionTexto} la devolución?`,
        text: `Artículo: ${articulo} (${cantidad} unidad/es). ${decision === 'Aprobado' ? 'Se procesará la devolución y el reintegro de efectivo al cliente.' : 'No se modificará el stock.'}`,
        icon: (decision === 'Aprobado') ? "question" : "warning",
        showCancelButton: true,
        confirmButtonColor: colorBtn,
        cancelButtonColor: "#6c757d",
        confirmButtonText: confirmBtn,
        cancelButtonText: "Volver"
    }).then(result => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append("iddevolucion", iddevolucion);
            formData.append("decision", decision);

            fetch("controlador.php?controla=2&opcion=19&accion=27", {
                method: "POST",
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    let htmlMsj = data.mensaje;
                    if (data.success && decision === 'Aprobado') {
                        const monto = Number(data.monto_reembolso || data.total_monto || 0);
                        let metodoDesc = "Efectivo";
                        if (data.metodopago === '2') metodoDesc = "Tarjeta de Débito";
                        else if (data.metodopago === '3') metodoDesc = "Tarjeta de Crédito";
                        else if (data.metodopago === '4') metodoDesc = "Transferencia";

                        if (data.metodopago === '4' && data.clabe_cliente) {
                            htmlMsj += `<br><br><div class="alert alert-success text-start small">` +
                                `<strong>Reembolso por Transferencia:</strong> $${monto.toFixed(2)}<br>` +
                                `<strong>Banco destino:</strong> ${data.banco_cliente || 'Reconocido'}<br>` +
                                `<strong>CLABE del cliente:</strong> ${data.clabe_cliente}<br>` +
                                `<span class="text-muted">Se envió la notificación de reembolso al menú del cliente.</span>` +
                                `</div>`;
                        } else {
                            htmlMsj += `<br><br><div class="alert alert-success text-center">` +
                                `<i class="bi bi-cash-coin fs-4"></i><br>` +
                                `<strong>Reintegro de Efectivo:</strong> $${monto.toFixed(2)}<br>` +
                                `<small class="text-muted">(Compra realizada originalmente con: ${metodoDesc}). Se notificó al cliente en su menú.</small>` +
                                `</div>`;
                        }
                    }

                    Swal.fire({
                        title: data.titulo || (data.success ? "Éxito" : "Error"),
                        html: htmlMsj,
                        icon: data.icono || (data.success ? "success" : "error")
                    });

                    if (data.success) {
                        cargarDevolucionesPendientes();
                    }
                })
                .catch(err => {
                    console.error("Error al responder devolución:", err);
                    Swal.fire("Error", "Error al procesar la respuesta de la devolución", "error");
                });
        }
    });
}

function solicitarDevolucionCliente(iddetalle, articulo, cantidad, idArticulo) {
    const htmlModalDev = `
        <div class="text-start">
            <p class="mb-2">Vas a solicitar la devolución de <strong>${cantidad}</strong> unidad(es) de: <strong>${articulo}</strong>.</p>
            <div class="mb-3">
                <label class="form-label fw-bold">Selecciona el motivo de la devolución:</label>
                <select id="swalMotivoDevolucionSelect" class="form-select">
                    <option value="Producto equivocado" selected>Producto equivocado</option>
                    <option value="Roto / Dañado">Roto / Dañado</option>
                    <option value="Caducado">Caducado</option>
                    <option value="Falla de fábrica">Falla de fábrica</option>
                    <option value="Empaque en mal estado">Empaque en mal estado</option>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label small text-muted">Detalles o comentarios adicionales (opcional):</label>
                <input type="text" id="swalMotivoDevolucionExtra" class="form-control form-control-sm" placeholder="Detalle adicional...">
            </div>
        </div>
    `;

    Swal.fire({
        title: `¿Devolver ${articulo}?`,
        html: htmlModalDev,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Solicitar Devolución",
        cancelButtonText: "Cancelar",
        preConfirm: () => {
            const motivoSel = document.getElementById("swalMotivoDevolucionSelect").value;
            const extra = document.getElementById("swalMotivoDevolucionExtra").value.trim();
            const motivoFinal = extra ? `${motivoSel} - ${extra}` : motivoSel;
            return motivoFinal;
        }
    }).then(result => {
        if (result.isConfirmed) {
            const motivo = result.value || "Producto equivocado";
            const articulos = [{
                iddetalle: iddetalle,
                idarticulos_sucursal: idArticulo,
                cantidad: cantidad,
                motivo: motivo,
                id_usuario: idUsuarioActivo
            }];

            const formData = new FormData();
            formData.append("articulos", JSON.stringify(articulos));
            formData.append("origen", "cliente");

            fetch("controlador.php?controla=2&opcion=19&accion=12", {
                method: "POST",
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    Swal.fire(data.titulo || (data.success ? "Éxito" : "Error"), data.mensaje, data.icono || (data.success ? "success" : "error"));
                    if (data.success) {
                        cargarHistorialComprasCliente();
                    }
                })
                .catch(err => {
                    Swal.fire("Error", "Error al procesar la devolución", "error");
                });
        }
    });
}
