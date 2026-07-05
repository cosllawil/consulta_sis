<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Consulta SIS</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>

<h2>Consultar SIS del paciente</h2>

<label>DNI del paciente</label><br>
<input type="text" id="dni" maxlength="8" placeholder="Ingrese DNI">

<br><br>

<h3>Ingrese el captcha del SIS</h3>
<img id="imgCaptcha" src="" style="border:1px solid #999; width:250px; height:100px; object-fit:contain;">

<br>
<a href="#" id="actualizarCaptcha">Actualizar código</a>

<br><br>

<input type="text" id="captcha" maxlength="5" placeholder="Captcha">
<button type="button" id="btnValidar">Validar</button>

<div id="resultado" style="margin-top:20px;"></div>

<script>
$(document).ready(function () {
    cargarCaptcha();
});

function cargarCaptcha() {
    $("#resultado").html("");

    $.ajax({
        url: "iniciar_sis.php",
        type: "POST",
        dataType: "json",
        data: { dni: "00000000" },
        success: function(resp) {
            if (resp.ok) {
                $("#imgCaptcha").attr("src", "mostrar_captcha.php?t=" + new Date().getTime());
            } else {
                alert(resp.mensaje);
            }
        },
        error: function(xhr) {
            alert("Error al iniciar SIS:\n" + xhr.responseText);
        }
    });
}

$("#actualizarCaptcha").on("click", function(e) {
    e.preventDefault();
    cargarCaptcha();
});

$("#btnValidar").on("click", function () {
    let dni = $("#dni").val().trim();
    let captcha = $("#captcha").val().trim();

    if (dni.length !== 8) {
        alert("Ingrese un DNI válido.");
        return;
    }

    if (captcha === "") {
        alert("Ingrese el captcha.");
        return;
    }

    $.ajax({
        url: "validar_sis.php",
        type: "POST",
        dataType: "json",
        data: {
            dni: dni,
            captcha: captcha
        },
        beforeSend: function () {
            $("#btnValidar").prop("disabled", true).text("Validando...");
        },
        success: function(resp) {
            if (resp.activo) {
                $("#resultado").html(`
                    <div style="border:1px solid #28a745; padding:15px; color:#155724;">
                        <h3>✅ PACIENTE CON SIS ACTIVO</h3>
                        <b>Nombres:</b> ${resp.nombres}<br>
                        <b>DNI:</b> ${resp.dni}<br>
                        <b>N° Afiliación:</b> ${resp.numeroAfiliacion}<br>
                        <b>Estado:</b> ${resp.estado}<br>
                        <b>Tipo Asegurado:</b> ${resp.tipoAsegurado}<br>
                        <b>Tipo Seguro:</b> ${resp.tipoSeguro}<br>
                        <b>Plan Beneficio:</b> ${resp.planBeneficio}<br>
                        <b>Establecimiento:</b> ${resp.establecimiento}
                    </div>
                `);
            } else {
                $("#resultado").html(`
                    <div style="border:1px solid #dc3545; padding:15px; color:#721c24;">
                        <h3>❌ PACIENTE SIN SIS ACTIVO</h3>
                        ${resp.mensaje}
                    </div>
                `);

                cargarCaptcha();
            }
        },
        error: function(xhr) {
            alert("Error real:\n" + xhr.responseText);
        },
        complete: function () {
            $("#btnValidar").prop("disabled", false).text("Validar");
        }
    });
});
</script>

</body>
</html>