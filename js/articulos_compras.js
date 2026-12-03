// =========================================================
//  MÓDULO DE ARTÍCULOS Y COMPRAS
// =========================================================

let listaArticulosCliente = [];
function cargarCatalogoCliente(controla = 2, opcion = 17, accion = 4) {
    fetch("controlador.php?controla=" + controla + "&opcion=" + opcion + "&accion=" + accion)
        .then(response => response.json())
        .then(res => {
            let articulos = res.data || [];
            listaArticulosCliente = articulos;
            let contenedor = document.getElementById("contenedorTarjetas");
            let selectFiltro = document.getElementById("filtroCategoria");
            if (!contenedor) return;

            if (selectFiltro) {
                let categorias = [...new Set(articulos.map(a => a.categoria).filter(Boolean))].sort();
                selectFiltro.innerHTML = '<option value="todos" selected>Todas las categorías</option>';
                categorias.forEach(cat => {
                    selectFiltro.innerHTML += `<option value="${cat}">${cat}</option>`;
                });
            }

            renderizarTarjetas(articulos);
        })
        .catch(err => {
            console.error("Error al cargar el catálogo de clientes:", err);
        });
}

function renderizarTarjetas(articulos) {
    let contenedor = document.getElementById("contenedorTarjetas");
    if (!contenedor) return;

    if (!articulos || articulos.length === 0) {
        contenedor.innerHTML = '<div class="col-12"><div class="alert alert-info">No hay artículos disponibles en este momento.</div></div>';
        return;
    }

    let html = "";
    articulos.forEach(art => {
        let stock = parseInt(art.existencia) || 0;
        let badge = stock > 0
            ? `<span class="badge bg-success">Disponible: ${stock}</span>`
            : `<span class="badge bg-danger">Agotado</span>`;
        let precio = parseFloat(art.precio).toFixed(2);
        let nombreCompleto = `${art.articulo} ${art.marca}`.toLowerCase();

        let botonAgregar = stock > 0
            ? `<div class="input-group input-group-sm mt-2">
                 <input type="number" class="form-control text-center" id="cant_tarjeta_${art.id}" value="1" min="1" max="${stock}">
                 <button class="btn btn-primary" type="button" onclick="agregarAlCarrito(${art.id}, ${art.precio}, ${stock})">
                   <i class="bi bi-cart-plus"></i> Agregar carrito
                 </button>
               </div>`
            : `<button class="btn btn-secondary btn-sm mt-2 w-100" disabled>Sin existencias</button>`;

        html += `
        <div class="col tarjeta-item" data-categoria="${art.categoria}" data-nombre="${nombreCompleto}">
          <div class="card h-100 shadow-sm border-0">
            <div class="card-body d-flex flex-column">
              <div class="mb-2">
                <span class="badge bg-info text-dark">${art.categoria}</span>
              </div>
              <h5 class="card-title text-primary">${art.articulo}</h5>
              <p class="card-text text-muted mb-1 small"><strong>Marca:</strong> ${art.marca}</p>
              <p class="card-text text-muted mb-2 small"><strong>Código:</strong> ${art.barra}</p>
              <div class="mt-auto">
                <h4 class="text-success fw-bold mb-2">$${precio}</h4>
                ${badge}
                ${botonAgregar}
              </div>
            </div>
          </div>
        </div>`;
    });
    contenedor.innerHTML = html;
}

function filtrarTarjetas(categoria) {
    let items = document.querySelectorAll(".tarjeta-item");
    let inputTexto = document.getElementById("buscarTexto");
    let texto = inputTexto ? inputTexto.value.toLowerCase().trim() : "";
    items.forEach((item) => {
        let itemCat = item.getAttribute("data-categoria");
        let itemNombre = item.getAttribute("data-nombre") || "";
        let coincideCat = (categoria === "todos" || itemCat === categoria);
        let coincideTexto = (texto === "" || itemNombre.includes(texto));
        if (coincideCat && coincideTexto) {
            item.style.display = "";
        } else {
            item.style.display = "none";
        }
    });
}

function filtrarTarjetasTexto(texto) {
    texto = texto.toLowerCase().trim();
    let selectCat = document.getElementById("filtroCategoria");
    let cat = selectCat ? selectCat.value : "todos";
    let items = document.querySelectorAll(".tarjeta-item");
    items.forEach((item) => {
        let itemCat = item.getAttribute("data-categoria");
        let itemNombre = item.getAttribute("data-nombre") || "";
        let coincideCat = (cat === "todos" || itemCat === cat);
        let coincideTexto = (texto === "" || itemNombre.includes(texto));
        if (coincideCat && coincideTexto) {
            item.style.display = "";
        } else {
            item.style.display = "none";
        }
    });
}

function togglePrecioCompra(existencia) {
    const inputPC = document.getElementById("precio_compra");
    const idArt = document.getElementById("id") ? document.getElementById("id").value : "";
    if (!inputPC) return;

    if (!idArt && idDato == 0 && Number(existencia) > 0) {
        inputPC.disabled = false;
        inputPC.required = true;
    } else {
        inputPC.value = "";
        inputPC.disabled = true;
        inputPC.required = false;
    }
}

function validarFrmArticulos(controla, opcion, accion, iDiv, tipo) {
    $("#frmArticulos").validate({
        rules: {
            barra: { required: true },
            articulo: { required: true },
            precio: { required: true, number: true, min: 0 },
            existencia: { required: true, digits: true, min: 0 },
            precio_compra: {
                required: function () {
                    return !$("#id").val() && idDato == 0 && Number($("#existencia").val()) > 0;
                },
                number: true,
                min: 0.01
            },
            categoria: { required: true },
            marca: { required: true },
            caducidad: { required: true }
        },
        messages: {
            barra: { required: "Llenar el campo código de barra" },
            articulo: { required: "Llenar el campo nombre del artículo" },
            precio: { required: "Llenar el campo precio de venta", number: "Debe ser un número válido", min: "Debe ser mayor o igual a 0" },
            existencia: { required: "Llenar el campo existencia inicial", digits: "Debe ser un número entero", min: "Debe ser mayor o igual a 0" },
            precio_compra: { required: "Llenar el campo precio de compra", number: "Debe ser un número válido", min: "Debe ser mayor a 0" },
            categoria: { required: "Selecciona una categoría" },
            marca: { required: "Llenar la marca" },
            caducidad: { required: "Seleccionar fecha de caducidad" }
        },
        submitHandler: function (form) {
            guardarDatos(controla, opcion, accion, iDiv, tipo);
        }
    });
}

function validarFrmCompras(controla, opcion, accion, iDiv, tipo) {
    $("#frmCompras").validate({
        rules: {
            cantidad: { required: true, digits: true, min: 1 },
            precio_compra: { required: true, number: true, min: 0.01 }
        },
        messages: {
            cantidad: { required: "Llenar el campo cantidad", digits: "Debe ser un número entero", min: "Debe ser al menos 1" },
            precio_compra: { required: "Llenar el campo precio unitario", number: "Debe ser un número válido", min: "Debe ser mayor a 0" }
        },
        submitHandler: function (form) {
            guardarDatos(controla, opcion, accion, iDiv, tipo);
        }
    });
}
