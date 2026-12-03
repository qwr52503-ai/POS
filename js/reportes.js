// =========================================================
//  MÓDULO DE REPORTES
// =========================================================

function columnasReporte(tipo) {
    switch (tipo) {
        case "usuarios":
            return [
                { data: "id", title: "#" },
                { data: "rol", title: "Rol" },
                { data: "nom_completo", title: "Nombre Completo" },
                { data: "sexo", title: "Sexo" },
                { data: "correo", title: "Correo" }
            ];
        case "productos":
            return [
                { data: "id", title: "#" },
                { data: "categoria", title: "Categoría" },
                { data: "barra", title: "Código de Barra" },
                { data: "articulo", title: "Artículo" },
                { data: "precio", title: "Precio Venta" },
                { data: "marca", title: "Marca" },
                { data: "existencia", title: "Stock" },
                { data: "caducidad", title: "Caducidad" }
            ];
        case "ventas":
            return [
                { data: "id", title: "Folio Venta" },
                { data: "total", title: "Total ($)" },
                { data: "metodopago", title: "Método de Pago" },
                { data: "fecharegistro", title: "Fecha Registro" },
                { data: "cliente", title: "Cliente" }
            ];
        case "devoluciones":
            return [
                { data: "iddevolucion", title: "#" },
                { data: "folio_venta", title: "Folio Venta" },
                { data: "articulo", title: "Artículo" },
                { data: "barra", title: "Código Barra" },
                { data: "cantidad", title: "Cantidad" },
                { data: "motivo", title: "Motivo" },
                { data: "estado", title: "Estado" },
                { data: "fecharegistro", title: "Fecha Registro" },
                { data: "usuario", title: "Atendido Por" }
            ];
        case "garantias":
            return [
                { data: "iddevolucion", title: "#" },
                { data: "folio_venta", title: "Folio Venta" },
                { data: "tipo", title: "Tipo Trámite" },
                { data: "articulo", title: "Artículo Original" },
                { data: "articulo_nuevo", title: "Cambio / Reemplazo" },
                { data: "diferencia", title: "Diferencia ($)" },
                { data: "motivo", title: "Motivo Falla" },
                { data: "estado", title: "Estado" },
                { data: "fecharegistro", title: "Fecha Registro" },
                { data: "usuario", title: "Cliente / Atendido" }
            ];
        default:
            return [];
    }
}

function cargarReporteDataTable() {
    const select = document.getElementById("selectTipoReporte");
    const tipo = select ? select.value : "usuarios";
    const fechaInicio = document.getElementById("fechaInicioReporte") ? document.getElementById("fechaInicioReporte").value : "";
    const fechaFin = document.getElementById("fechaFinReporte") ? document.getElementById("fechaFinReporte").value : "";

    const columnas = columnasReporte(tipo);
    const url = `controlador.php?controla=2&opcion=20&accion=0&tipo=${tipo}&fechaInicio=${encodeURIComponent(fechaInicio)}&fechaFin=${encodeURIComponent(fechaFin)}`;

    if ($.fn.DataTable.isDataTable("#tblReportes")) {
        $("#tblReportes").DataTable().destroy();
        $("#tblReportes").empty();
    }

    $("#tblReportes").DataTable({
        destroy: true,
        ajax: url,
        columns: columnas,
        language: {
            url: "https://cdn.datatables.net/plug-ins/3.1.1/i18n/es-ES.json",
            paginate: { next: "Siguiente", previous: "Anterior" }
        }
    });

    const contGanancias = document.getElementById("contenedorGananciasMes");
    if (contGanancias) {
        if (tipo === "ventas") {
            contGanancias.hidden = false;
            cargarGananciasPorMes(fechaInicio, fechaFin);
        } else {
            contGanancias.hidden = true;
        }
    }
}

function cargarGananciasPorMes(fechaInicio, fechaFin) {
    const tbody = document.getElementById("tblGananciasMes");
    const tfoot = document.getElementById("tfootGananciasMes");
    if (!tbody) return;

    const url = `controlador.php?controla=2&opcion=20&accion=0&tipo=ganancias_mes&fechaInicio=${encodeURIComponent(fechaInicio)}&fechaFin=${encodeURIComponent(fechaFin)}`;
    fetch(url)
        .then(response => response.json())
        .then(res => {
            const filas = res.data || [];
            tbody.innerHTML = "";
            if (tfoot) tfoot.innerHTML = "";

            if (filas.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-3">No hay registros de ventas ni compras para el periodo seleccionado.</td></tr>`;
                return;
            }

            let sumaVentas = 0;
            let sumaCompras = 0;
            let sumaGanancia = 0;

            filas.forEach(item => {
                const ventas = parseFloat(item.total_ventas) || 0;
                const compras = parseFloat(item.total_compras) || 0;
                const ganancia = parseFloat(item.ganancia) || 0;

                sumaVentas += ventas;
                sumaCompras += compras;
                sumaGanancia += ganancia;

                const claseGanancia = ganancia >= 0 ? "text-success fw-bold" : "text-danger fw-bold";
                const tr = document.createElement("tr");
                tr.innerHTML = `
                    <td><strong>${item.mes_nombre}</strong></td>
                    <td class="text-end">$${ventas.toFixed(2)}</td>
                    <td class="text-end">$${compras.toFixed(2)}</td>
                    <td class="text-end ${claseGanancia}">$${ganancia.toFixed(2)}</td>
                `;
                tbody.appendChild(tr);
            });

            if (tfoot) {
                const claseTotal = sumaGanancia >= 0 ? "text-success" : "text-danger";
                tfoot.innerHTML = `
                    <tr>
                        <td>TOTAL GENERAL</td>
                        <td class="text-end">$${sumaVentas.toFixed(2)}</td>
                        <td class="text-end">$${sumaCompras.toFixed(2)}</td>
                        <td class="text-end ${claseTotal}">$${sumaGanancia.toFixed(2)}</td>
                    </tr>
                `;
            }
        })
        .catch(err => {
            console.error("Error cargando ganancias por mes:", err);
            tbody.innerHTML = `<tr><td colspan="4" class="text-center text-danger">Error al calcular las ganancias por mes.</td></tr>`;
        });
}

function cambiarTipoReporte(tipo) {
    cargarReporteDataTable();
}

function filtrarReporte() {
    cargarReporteDataTable();
}

function limpiarFiltrosReporte() {
    const fi = document.getElementById("fechaInicioReporte");
    const ff = document.getElementById("fechaFinReporte");
    if (fi) fi.value = "";
    if (ff) ff.value = "";
    cargarReporteDataTable();
}

function descargarReporteExcel() {
    const select = document.getElementById("selectTipoReporte");
    const tipo = select ? select.value : "usuarios";
    const fechaInicio = document.getElementById("fechaInicioReporte") ? document.getElementById("fechaInicioReporte").value : "";
    const fechaFin = document.getElementById("fechaFinReporte") ? document.getElementById("fechaFinReporte").value : "";

    const url = `reporte_excel.php?tipo=${encodeURIComponent(tipo)}&fechaInicio=${encodeURIComponent(fechaInicio)}&fechaFin=${encodeURIComponent(fechaFin)}`;
    window.location.href = url;
}
