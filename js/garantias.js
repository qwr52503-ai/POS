// =========================================================
//  MÓDULO DE GARANTÍAS
// =========================================================

function cargarGarantiasPendientesAdmin() {
    const tbody = document.getElementById("tblGarantiasPendientes");
    if (!tbody) return;

    fetch("controlador.php?controla=2&opcion=19&accion=26&tipo_filtro=garantias")
        .then(res => res.json())
        .then(res => {
            tbody.innerHTML = "";
            if (res.data && res.data.length > 0) {
                res.data.forEach(item => {
                    const esCambio = (item.tipo === "cambio");
                    const badgeTipo = esCambio
                        ? '<span class="badge bg-info text-dark"><i class="bi bi-arrow-left-right"></i> Cambio de Producto</span>'
                        : '<span class="badge bg-primary"><i class="bi bi-shield-check"></i> Garantía (Devolución)</span>';

                    let detalleCambio = `<span class="text-muted">Devolución solicitada</span>`;
                    let textoDiff = `<span class="text-muted">$0.00</span>`;
                    if (esCambio) {
                        detalleCambio = `<strong>${item.articulo_nuevo || 'No especificado'}</strong>`;
                        const diff = parseFloat(item.diferencia || 0);
                        if (diff > 0) {
                            textoDiff = `<span class="text-danger fw-bold">+$${diff.toFixed(2)} (Cobrado)</span>`;
                        } else if (diff < 0) {
                            textoDiff = `<span class="text-success fw-bold">-$${Math.abs(diff).toFixed(2)} (Saldo a favor)</span>`;
                        } else {
                            textoDiff = `<span class="text-secondary">$0.00</span>`;
                        }
                    }

                    const articuloEsc = escaparTextoJS(item.articulo);
                    const articuloNuevoEsc = escaparTextoJS(item.articulo_nuevo || '');
                    const tr = document.createElement("tr");
                    tr.innerHTML = `
                        <td><strong>#${item.iddevolucion}</strong></td>
                        <td>#${item.folio_venta}</td>
                        <td>${item.fecharegistro}</td>
                        <td>${item.cliente || 'Cliente registrado'}</td>
                        <td>${badgeTipo}</td>
                        <td><strong>${item.articulo}</strong> <small class="text-muted">(${item.cantidad} pza)</small></td>
                        <td>${detalleCambio}</td>
                        <td class="text-end">${textoDiff}</td>
                        <td><small>${item.motivo}</small></td>
                        <td class="text-center"><span class="badge bg-warning text-dark">Pendiente</span></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-success" title="Validar / Confirmar garantía" onclick="responderGarantiaPendiente(${item.iddevolucion}, 'Aprobado', '${item.tipo}', '${articuloEsc}', '${articuloNuevoEsc}')">
                                    <i class="bi bi-check-lg"></i> Validar
                                </button>
                                <button type="button" class="btn btn-danger" title="Rechazar / Cancelar garantía" onclick="responderGarantiaPendiente(${item.iddevolucion}, 'Cancelado', '${item.tipo}', '${articuloEsc}', '')">
                                    <i class="bi bi-x-lg"></i> Rechazar
                                </button>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="11" class="text-center text-muted py-4">No hay solicitudes de garantía pendientes.</td></tr>`;
            }
        })
        .catch(err => {
            console.error("Error al cargar garantías pendientes:", err);
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="11" class="text-center text-danger py-4">Error al cargar las solicitudes de garantía.</td></tr>`;
            }
        });
}

function responderGarantiaPendiente(iddevolucion, decision, tipo, articulo, articuloNuevo) {
    let accionTexto = (decision === 'Aprobado') ? 'validar y confirmar' : 'rechazar/cancelar';
    let info = "";
    if (decision === 'Aprobado') {
        if (tipo === 'cambio') {
            info = `Se entregará ${articuloNuevo} y se reintegrará ${articulo} al inventario.`;
        } else {
            info = `Al validarse la garantía, el cliente tendrá habilitado el botón para proceder con la devolución en su historial.`;
        }
    } else {
        info = "La solicitud quedará cancelada y el artículo volverá a su estado normal.";
    }

    Swal.fire({
        title: `¿Deseas ${accionTexto} la garantía?`,
        text: info,
        icon: (decision === 'Aprobado') ? "question" : "warning",
        showCancelButton: true,
        confirmButtonColor: (decision === 'Aprobado') ? '#198754' : '#dc3545',
        cancelButtonColor: "#6c757d",
        confirmButtonText: (decision === 'Aprobado') ? 'Sí, validar' : 'Sí, rechazar',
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
                    if (data.success && decision === 'Aprobado' && data.reembolso_realizado && Number(data.monto_reembolso) > 0) {
                        const monto = Number(data.monto_reembolso);
                        if (data.metodopago === '4' && data.clabe_cliente) {
                            htmlMsj += `<br><br><div class="alert alert-success text-start small">` +
                                `<strong>Regreso de saldo restante por Transferencia:</strong> $${monto.toFixed(2)}<br>` +
                                `<strong>Banco destino:</strong> ${data.banco_cliente || 'Reconocido'}<br>` +
                                `<strong>CLABE del cliente:</strong> ${data.clabe_cliente}<br>` +
                                `<span class="text-muted">Se notificó al cliente en su menú sobre el regreso de dinero.</span>` +
                                `</div>`;
                        } else {
                            htmlMsj += `<br><br><div class="alert alert-success text-center small">` +
                                `<strong>Regreso de saldo restante:</strong> $${monto.toFixed(2)}<br>` +
                                `<span class="text-muted">Se notificó al cliente en su menú sobre el reembolso.</span>` +
                                `</div>`;
                        }
                    }
                    Swal.fire({
                        title: data.titulo || (data.success ? "Éxito" : "Error"),
                        html: htmlMsj,
                        icon: data.icono || (data.success ? "success" : "error")
                    });
                    if (data.success) {
                        cargarGarantiasPendientesAdmin();
                    }
                })
                .catch(err => {
                    console.error("Error al responder garantía:", err);
                    Swal.fire("Error", "Error al procesar la respuesta de la garantía", "error");
                });
        }
    });
}

function solicitarGarantiaCliente(iddetalle, articulo, cantidad, precio, idArticulo) {
    const totalOriginal = parseFloat(precio) * parseInt(cantidad);

    // Obtener lista de artículos con existencia para posible cambio
    fetch("controlador.php?controla=2&opcion=19&accion=28")
        .then(res => res.json())
        .then(dataArticulos => {
            const lista = dataArticulos.data || [];
            let opcionesSelect = '<option value="" selected disabled>Selecciona un artículo...</option>';
            lista.forEach(item => {
                const precioNuevo = parseFloat(item.precio);
                opcionesSelect += `<option value="${item.id}" data-precio="${precioNuevo}" data-nombre="${item.articulo}">
                    ${item.articulo} - $${precioNuevo.toFixed(2)} (Disp: ${item.existencia})
                </option>`;
            });

            const htmlModal = `
                <div class="text-start">
                    <p class="mb-2"><strong>Artículo original:</strong> ${articulo} (${cantidad} pza/s) - Total: <strong>$${totalOriginal.toFixed(2)}</strong></p>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tipo de Garantía:</label>
                        <select id="swalTipoGarantia" class="form-select" onchange="window.cambiarTipoGarantiaForm(this.value, ${totalOriginal}, ${cantidad})">
                            <option value="devolucion" selected>Solicitar Devolución del Producto</option>
                            <option value="cambio">Hacer Cambio por Otro Producto</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Motivo de la Garantía:</label>
                        <select id="swalMotivoGarantiaSelect" class="form-select mb-2">
                            <option value="Falla de fábrica" selected>Falla de fábrica</option>
                            <option value="Roto / Dañado">Roto / Dañado</option>
                            <option value="Caducado">Caducado</option>
                            <option value="Empaque en mal estado">Empaque en mal estado</option>
                            <option value="Producto equivocado">Producto equivocado</option>
                        </select>
                        <textarea id="swalMotivoGarantia" class="form-control form-control-sm" rows="2" placeholder="Describe a detalle la falla o defecto (opcional)..."></textarea>
                    </div>

                    <!-- Sección para Cambio de producto (oculta inicialmente) -->
                    <div id="seccionCambioProducto" style="display: none;" class="p-2 border rounded bg-light mb-3">
                        <label class="form-label fw-bold">Seleccionar Nuevo Producto:</label>
                        <select id="swalNuevoArticulo" class="form-select mb-2" onchange="window.calcularDiferenciaCambio(${totalOriginal}, ${cantidad})">
                            ${opcionesSelect}
                        </select>

                        <div id="infoDiferenciaCambio" class="alert alert-info py-2 px-3 small mb-2" style="display: none;"></div>

                        <!-- Sección de pago si la diferencia es mayor -->
                        <div id="seccionPagoDiferencia" style="display: none;">
                            <label class="form-label fw-bold small">Método de pago para liquidar diferencia:</label>
                            <select id="swalMetodoPagoDiff" class="form-select form-select-sm">
                                <option value="1" selected>Efectivo en tienda</option>
                                <option value="2">Tarjeta de Débito</option>
                                <option value="3">Tarjeta de Crédito</option>
                                <option value="4">Transferencia Bancaria</option>
                            </select>
                        </div>
                    </div>
                </div>
            `;

            // Funciones auxiliares para interactividad en la alerta
            window.cambiarTipoGarantiaForm = function (tipo, totalOrig, cant) {
                const sec = document.getElementById("seccionCambioProducto");
                if (sec) {
                    sec.style.display = (tipo === "cambio") ? "block" : "none";
                }
                if (tipo === "cambio") {
                    window.calcularDiferenciaCambio(totalOrig, cant);
                }
            };

            window.calcularDiferenciaCambio = function (totalOrig, cant) {
                const sel = document.getElementById("swalNuevoArticulo");
                const info = document.getElementById("infoDiferenciaCambio");
                const secPago = document.getElementById("seccionPagoDiferencia");
                if (!sel || !info) return;

                const selectedOption = sel.options[sel.selectedIndex];
                const precioNuevo = parseFloat(selectedOption.getAttribute("data-precio") || 0);

                if (!selectedOption.value) {
                    info.style.display = "none";
                    if (secPago) secPago.style.display = "none";
                    return;
                }

                const totalNuevo = precioNuevo * cant;
                const diff = totalNuevo - totalOrig;
                info.style.display = "block";

                if (diff > 0) {
                    info.className = "alert alert-warning py-2 px-3 small mb-2";
                    info.innerHTML = `<strong>Diferencia a pagar:</strong> $${diff.toFixed(2)} (El nuevo artículo cuesta más).`;
                    if (secPago) secPago.style.display = "block";
                } else if (diff < 0) {
                    info.className = "alert alert-success py-2 px-3 small mb-2";
                    info.innerHTML = `<strong>Saldo a tu favor:</strong> $${Math.abs(diff).toFixed(2)} (El nuevo artículo cuesta menos, se aplicará saldo a favor).`;
                    if (secPago) secPago.style.display = "none";
                } else {
                    info.className = "alert alert-primary py-2 px-3 small mb-2";
                    info.innerHTML = `<strong>Mismo costo:</strong> Sin diferencia a cobrar ni devolver.`;
                    if (secPago) secPago.style.display = "none";
                }
            };

            Swal.fire({
                title: "Trámite de Garantía",
                html: htmlModal,
                width: "550px",
                showCancelButton: true,
                confirmButtonText: "Enviar Solicitud",
                cancelButtonText: "Cancelar",
                focusConfirm: false,
                preConfirm: () => {
                    const tipo = document.getElementById("swalTipoGarantia").value;
                    const selMotivo = document.getElementById("swalMotivoGarantiaSelect").value;
                    const textoExtra = document.getElementById("swalMotivoGarantia").value.trim();
                    const motivo = textoExtra ? `${selMotivo} - ${textoExtra}` : selMotivo;

                    let idNuevo = null;
                    let metPagoDiff = 1;
                    if (tipo === "cambio") {
                        const sel = document.getElementById("swalNuevoArticulo");
                        if (!sel || !sel.value) {
                            Swal.showValidationMessage("¡Debes seleccionar el artículo por el cual deseas cambiar!");
                            return false;
                        }
                        idNuevo = sel.value;
                        const selPago = document.getElementById("swalMetodoPagoDiff");
                        if (selPago) metPagoDiff = selPago.value;
                    }

                    return { tipo, motivo, idNuevo, metPagoDiff };
                }
            }).then(result => {
                if (result.isConfirmed) {
                    const vals = result.value;
                    const formData = new FormData();
                    formData.append("iddetalle", iddetalle);
                    formData.append("tipo_garantia", vals.tipo);
                    formData.append("motivo", vals.motivo);
                    formData.append("id_usuario", idUsuarioActivo);
                    if (vals.tipo === "cambio") {
                        formData.append("id_articulo_nuevo", vals.idNuevo);
                        formData.append("metodo_pago_diff", vals.metPagoDiff);
                    }

                    fetch("controlador.php?controla=2&opcion=19&accion=25", {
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
                            console.error("Error al procesar garantía:", err);
                            Swal.fire("Error", "Error al procesar la solicitud de garantía", "error");
                        });
                }
            });
        })
        .catch(err => {
            console.error("Error al cargar artículos para cambio:", err);
            Swal.fire("Error", "No se pudo obtener el catálogo de artículos para el cambio.", "error");
        });
}
