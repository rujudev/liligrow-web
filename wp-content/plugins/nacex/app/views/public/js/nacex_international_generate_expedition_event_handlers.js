function prealertaCheck(email, phone) {
    var display = '';
    if (document.getElementById('ncx_ge_prealerta_n').checked) {
        display = 'none';
        document.getElementById('ncx_ge_prealerta_message_plus_container').style.display = display;
    } else {
        modPrealCheck();

        var elem_sms = document.getElementById('ncx_ge_prealerta_s');
        var elem_email = document.getElementById('ncx_ge_prealerta_e');

        if (elem_sms.checked) {
            document.getElementById('ncx_ge_prealerta_sms_email').placeholder = nigeeh.text4;
            document.getElementById('ncx_ge_prealerta_sms_email').value = phone;
        } else if (elem_email.checked) {
            document.getElementById('ncx_ge_prealerta_sms_email').placeholder = nigeeh.text5;
            document.getElementById('ncx_ge_prealerta_sms_email').value = email;
        }
    }

    document.getElementById('ncx_ge_prealerta_sms_email_container').style.display = display;
    document.getElementById('ncx_ge_modo_prealerta_container').style.display = display;
}

function modPrealCheck() {
    var display = '';
    if (document.getElementById('ncx_ge_modo_prealerta_s').checked
        || document.getElementById('ncx_ge_modo_prealerta_r').checked) {
        display = 'none';
    }
    document.getElementById('ncx_ge_prealerta_message_plus_container').style.display = display;
}

function genExpSubmit(postUrl, orderId) {
    console.log("Submit URL: " + postUrl);
    console.log("Order id: " + orderId);

    if ((document.getElementById("ncx_ge_contenido").value) == "NONE") {
        alert("El Campo Contenido del Envío no Puede ser NONE.");
        setTimeout(function () {
            document.getElementById("ncx_ge_contenido").focus();
        }, 2);
    } else {
        var contenido;

        (document.getElementById("ncx_ge_contenido").value == "OTROS") ? contenido = document.getElementById("nacex_descripcion_contenido").value : contenido = document.getElementById("ncx_ge_contenido").value;

        observaciones = new String(jQuery("[id='ncx_ge_obs_ent']").val());
        if (observaciones.length > 76) {
            alert(nigeeh.text1);
            return;
        }

        jQuery.ajax({
            type: "POST",
            url: postUrl,
            data: {
                action: 'generate_expedition_international',
                id_envio_order: orderId,
                agcli: jQuery("[id='ncx_ge_agcli']").val(),
                serv_cod: jQuery("[id='ncx_ge_servicio']").val(),
                bultos: jQuery("[id='ncx_ge_bultos']").val(),
                fecha_exp: jQuery("[id='fecha_exp']").val(),
                contenido: jQuery("[id='ncx_ge_contenido']").val(),
                imp_decl: jQuery("[id='ncx_ge_importe_declarado']").val(),
                portes: 'O',
                envio: getRadioChecked(['ncx_ge_envio_m', 'ncx_ge_envio_d']),
                seg: jQuery("[id='ncx_ge_seguro']").val(),
                imp_aseg: jQuery("[id='ncx_ge_importe_asegurado']").val(),
                tip_preal: getRadioChecked(['ncx_ge_prealerta_n', 'ncx_ge_prealerta_s', 'ncx_ge_prealerta_e']),
                preal_sms_email: jQuery("[id='ncx_ge_prealerta_sms_email']").val(),
                modo_preal: getRadioChecked(['ncx_ge_modo_prealerta_s', 'ncx_ge_modo_prealerta_p', 'ncx_ge_modo_prealerta_r', 'ncx_ge_modo_prealerta_e']),
                preal_msg_plus: jQuery("[id='ncx_ge_prealerta_message_plus']").val(),
                atencion: jQuery("[id='ncx_ge_atencion']").val(),
                obs_ent: observaciones,
                inst_adi: jQuery("[id='inst_adi']").val()
                //cont: contenido
            },
            beforeSend: function () {
                console.log('Before GEN-EXP POST');
                document.body.style.cursor = 'wait';
            },
            success: function () {
                console.log('Success GEN-EXP POST');

                change_int_status(postUrl, orderId)

                location.reload();
            },
            fail: function () {
                console.log('Fail GEN-EXP POST');
                location.reload();
            }
        });
    }
}

function change_int_status(postUrl, orderId) {
    console.log('Success -- change_status');

    return new Promise((resolve, reject) => {
        jQuery.ajax({
            type: "POST",
            url: postUrl,
            async: false,
            data: {
                action: 'change_status',
                id_envio_order: orderId,
                accion: 'generar'
            },
            beforeSend: function () {
                console.log('Before change_status POST');
                document.body.style.cursor = 'wait';
            },
            success: function () {
                console.log('Success change_status POST');
                window.location.reload(false);
            },
            fail: function () {
                console.log('Fail change_status POST');
                window.location.reload(false);
            }
        });
    });
}

function getRadioChecked(radios) {
    for (i = 0; i < radios.length; i++) {
        var elem = jQuery("[id='" + radios[i] + "']");
        if (elem.is(':checked')) return elem.val();
    }
}

function nacexcontenido() {

    if ((document.getElementById("ncx_ge_contenido").value) == "OTROS") {

        document.getElementById("tag_nacex_descripcion_contenido").style.visibility = "visible";
        document.getElementById("nacex_descripcion_contenido").type = "text";
        document.getElementById("nacex_descripcion_contenido").focus();

    } else {

        document.getElementById("tag_nacex_descripcion_contenido").style.visibility = "hidden";
        document.getElementById("nacex_descripcion_contenido").type = "hidden";

    }

}

function descripcioncontenido() {

    var x = document.getElementById("nacex_descripcion_contenido").value;

    x = x.trim();

    if ((document.getElementById("ncx_ge_contenido").value) == "OTROS" && (x == "")) {

        alert(nigeeh.text3);
        setTimeout(function () {
            document.getElementById("nacex_descripcion_contenido").focus();
        }, 2);
        document.getElementById("nacex_descripcion_contenido").value = "";

    } else {

        document.getElementById("nacex_descripcion_contenido").value = x;

    }

}

// Validar que la fecha no es una anterior
function validateFutureDate(customerDate) {
    var now = moment(new Date()).format("YYYY-MM-DD");
    return customerDate >= now;
}