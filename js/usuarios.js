// =========================================================
//  MÓDULO DE USUARIOS
// =========================================================

function validarFrmUsuarios(controla, opcion, accion, iDiv, tipo) {
    $("#frmUsuarios").validate({
        rules: {
            rol: { required: true },
            nombre: { required: true },
            ap: { required: true }, am: { required: true },
            sexo: { required: true },
            correo: { required: true, email: true },
            password: { required: true, minlength: 8 }
        },
        messages: {
            rol: { required: "Selecciona un rol" },
            nombre: { required: "Llenar el campo de nombre" },
            ap: { required: "Llenar el campo de apellido paterno" },
            am: { required: "Llenar el campo de apellido materno" },
            sexo: { required: "Selecciona el tipo de sexo" },
            correo: { required: "Llenar el campo de correo", email: "Debe ser un correo valido" },
            password: { required: "Llenar el campo de contraseña", minlength: "Debe tener al menos 8 digitos" }
        },
        submitHandler: function (form) {
            guardarDatos(controla, opcion, accion, iDiv, tipo);
        }
    });
}

// ----------------- Tarjeta y Clave Bancaria del Administrador -----------------

let cuentaAdminActual = null;

function generarUrlQrCuenta(cuenta) {
    const payload = `CLABE:${cuenta.clabe_bancaria}|TARJETA:${cuenta.numero_tarjeta}|BANCO:${cuenta.banco}|TITULAR:${cuenta.titular}`;
    return `https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=${encodeURIComponent(payload)}`;
}

function formatearNumeroTarjeta(numero) {
    const clean = String(numero || "").replace(/\s+/g, "");
    return clean.replace(/(.{4})/g, "$1 ").trim();
}

function detectarBancoCuentaAdmin(valor) {
    const clean = String(valor || "").replace(/\s+/g, "");
    const inputBanco = document.getElementById("bancoAdmin");
    if (!inputBanco || !clean) return;

    // Reutilizar detectarBancoPorClabe() para CLABE (18 dígitos)
    if (typeof detectarBancoPorClabe === "function") {
        const bancoClabe = detectarBancoPorClabe(clean);
        if (bancoClabe) {
            inputBanco.value = bancoClabe;
            return;
        }
    }

    // Reutilizar detectarBanco() para tarjeta de 16 dígitos
    if (typeof detectarBanco === "function") {
        const detectado = detectarBanco(clean);
        if (detectado) inputBanco.value = detectado;
    }
}

function cargarCuentaAdmin() {
    fetch("controlador.php?controla=2&opcion=16&accion=5")
        .then(res => res.json())
        .then(res => {
            const card = document.getElementById("cardCuentaAdminRegistrada");
            const contFrm = document.getElementById("contenedorFrmCuentaAdmin");
            const btnCancelar = document.getElementById("btnCancelarEdicionCuenta");
            const tituloFrm = document.getElementById("tituloFrmCuentaAdmin");

            if (res.success && res.registrada && res.cuenta) {
                cuentaAdminActual = res.cuenta;
                const c = res.cuenta;

                const elTit = document.getElementById("verTitularAdmin");
                const elBan = document.getElementById("verBancoAdmin");
                const elTar = document.getElementById("verTarjetaAdmin");
                const elCla = document.getElementById("verClabeAdmin");
                const elFec = document.getElementById("verFechaAdmin");
                const elQr = document.getElementById("verQrAdmin");

                if (elTit) elTit.textContent = c.titular || "";
                if (elBan) elBan.textContent = c.banco || "";
                if (elTar) elTar.textContent = formatearNumeroTarjeta(c.numero_tarjeta);
                if (elCla) elCla.textContent = c.clabe_bancaria || "";
                if (elFec) elFec.textContent = normalizarMesAnio(c.fecha_vencimiento) || "No especificada";
                if (elQr) elQr.src = generarUrlQrCuenta(c);

                if (card) card.hidden = false;
                if (contFrm) contFrm.hidden = true;
            } else {
                cuentaAdminActual = null;
                if (card) card.hidden = true;
                if (contFrm) contFrm.hidden = false;
                if (btnCancelar) btnCancelar.hidden = true;
                if (tituloFrm) tituloFrm.textContent = "Registrar Tarjeta y Clave Bancaria";
                const elId = document.getElementById("idCuentaAdmin");
                if (elId) elId.value = "0";
            }
        })
        .catch(err => {
            console.error("Error cargando cuenta bancaria del administrador:", err);
        });
}

function habilitarEdicionCuentaAdmin() {
    if (!cuentaAdminActual) return;
    const c = cuentaAdminActual;
    const contFrm = document.getElementById("contenedorFrmCuentaAdmin");
    const btnCancelar = document.getElementById("btnCancelarEdicionCuenta");
    const tituloFrm = document.getElementById("tituloFrmCuentaAdmin");

    document.getElementById("idCuentaAdmin").value = c.id || 0;
    document.getElementById("titularAdmin").value = c.titular || "";
    document.getElementById("bancoAdmin").value = c.banco || "";
    document.getElementById("tarjetaAdmin").value = c.numero_tarjeta || "";
    document.getElementById("clabeAdmin").value = c.clabe_bancaria || "";
    document.getElementById("fechaAdmin").value = normalizarMesAnio(c.fecha_vencimiento);

    if (tituloFrm) tituloFrm.textContent = "Editar Tarjeta y Clave Bancaria";
    if (btnCancelar) btnCancelar.hidden = false;
    if (contFrm) contFrm.hidden = false;
}

function cancelarEdicionCuentaAdmin() {
    const contFrm = document.getElementById("contenedorFrmCuentaAdmin");
    if (contFrm && cuentaAdminActual) {
        contFrm.hidden = true;
    }
}

function validarFrmCuentaAdmin() {
    $("#frmCuentaAdmin").validate({
        rules: {
            titular: { required: true },
            banco: { required: true },
            numero_tarjeta: { required: true, digits: true, minlength: 16, maxlength: 16 },
            clabe_bancaria: { required: true, digits: true, minlength: 18, maxlength: 18 },
            fecha_vencimiento: { required: true }
        },
        messages: {
            titular: { required: "Ingresa el nombre del titular o beneficiario" },
            banco: { required: "Ingresa el nombre del banco" },
            numero_tarjeta: {
                required: "Ingresa el número de tarjeta",
                digits: "Solo se permiten dígitos numéricos",
                minlength: "La tarjeta debe tener 16 dígitos",
                maxlength: "La tarjeta debe tener 16 dígitos"
            },
            clabe_bancaria: {
                required: "Ingresa la CLABE interbancaria",
                digits: "Solo se permiten dígitos numéricos",
                minlength: "La CLABE debe tener 18 dígitos",
                maxlength: "La CLABE debe tener 18 dígitos"
            },
            fecha_vencimiento: { required: "Selecciona el mes y año de vencimiento" }
        },
        submitHandler: function (form) {
            if (rolUsuario !== "Administrador") {
                Swal.fire("Acceso denegado", "Solo el administrador puede registrar o editar la tarjeta bancaria.", "error");
                return;
            }
            const fechaVal = document.getElementById("fechaAdmin") ? document.getElementById("fechaAdmin").value : "";
            const revFecha = validarFechaVencimientoTarjeta(fechaVal);
            if (!revFecha.valida) {
                Swal.fire("Fecha inválida", revFecha.mensaje, "warning");
                return;
            }
            const formData = new FormData(form);
            formData.append("id_usuario", idUsuarioActivo);
            fetch("controlador.php?controla=2&opcion=16&accion=6", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                Swal.fire({
                    title: data.titulo || (data.success ? "Guardado" : "Error"),
                    text: data.mensaje,
                    icon: data.icono || (data.success ? "success" : "error"),
                    confirmButtonText: "Aceptar"
                });
                if (data.success) {
                    cargarCuentaAdmin();
                }
            })
            .catch(() => {
                Swal.fire("Error", "No se pudo guardar la cuenta bancaria.", "error");
            });
        }
    });
}
