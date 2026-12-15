function prealertaCheck(email, phone) {
    var display = '';
    if (document.getElementById('ncx_ge_prealerta_n').checked) {
        display = 'none';
        document.getElementById('ncx_ge_prealerta_sms_email_container').style.display = display;
        document.getElementById('ncx_ge_modo_prealerta_container').style.display = display;
    } else {
        var elem_sms = document.getElementById('ncx_ge_prealerta_s');
        var elem_email = document.getElementById('ncx_ge_prealerta_e');

        if (elem_sms.checked) {
            document.getElementById('ncx_ge_prealerta_sms_email').placeholder = 'Teléfono';
            document.getElementById('ncx_ge_prealerta_sms_email').value = phone;
        } else if (elem_email.checked) {
            document.getElementById('ncx_ge_prealerta_sms_email').placeholder = 'E-mail';
            document.getElementById('ncx_ge_prealerta_sms_email').value = email;
        }
    }

    document.getElementById('ncx_ge_prealerta_sms_email_container').style.display = display;
    document.getElementById('ncx_ge_modo_prealerta_container').style.display = display;
}

function genExpSubmit(postUrl, orderId) {
    console.log("Submit URL: " + postUrl);
    console.log("Order id: " + orderId);

    observaciones = new String(jQuery("[id='ncx_ge_obs_ent']").val());
    if (observaciones.length > 76) {
        alert(nsgeeh.text1);
        return;
    }

    jQuery.ajax({
        type: "POST",
        url: postUrl,
        data: {
            action: 'generate_expedition_shop',
            id_envio_order: orderId,
            agcli: jQuery("[id='ncx_ge_agcli']").val(),
            dept: jQuery("[id='ncx_ge_departamento']").val(),
            serv_cod: jQuery("[id='ncx_ge_servicio']").val(),
            bultos: jQuery("[id='ncx_ge_bultos']").val(),
            fecha_exp: jQuery("[id='fecha_exp']").val(),
            portes: getRadioChecked(['ncx_ge_portes_o', 'ncx_ge_portes_d', 'ncx_ge_portes_t']),
            reembolso: getRadioChecked(['ncx_ge_reembolso_o', 'ncx_ge_reembolso_d', 'ncx_ge_reembolso_t']),
            imp_reembolso: jQuery("[id='ncx_ge_reembolso_imp']").val(),
            envio: getRadioChecked(['ncx_ge_envio_0', 'ncx_ge_envio_1', 'ncx_ge_envio_2']),
            ret: getRadioChecked(['ncx_ge_retorno_s', 'ncx_ge_retorno_n']),
            seg: jQuery("[id='ncx_ge_seguro']").val(),
            imp_aseg: jQuery("[id='ncx_ge_importe_asegurado']").val(),
            tip_preal: getRadioChecked(['ncx_ge_prealerta_n', 'ncx_ge_prealerta_s', 'ncx_ge_prealerta_e']),
            preal_sms_email: jQuery("[id='ncx_ge_prealerta_sms_email']").val(),
            modo_preal: 'S',
            atencion: jQuery("[id='ncx_ge_atencion']").val(),
            obs_ent: observaciones,
            inst_adi: jQuery("[id='inst_adi']").val()
        },
        beforeSend: function () {
            console.log('Before GEN-EXP POST');
            document.body.style.cursor = 'wait';
        },
        success: function (data) {
            console.log('Success GEN-EXP POST');

            change_shop_status(postUrl, orderId);

            /*if (data.data[0]["codresponse"] == '404'){
                document.getElementById("erroriner").innerHTML = data.data[0]["response"];
                document.getElementById("erroriner").style.visibility = "visible";
                document.getElementById("erroriner").focus();

                jQuery(document).ajaxComplete(alert('completado'));
            }else{*/
            location.reload();
            //}
        },
        fail: function () {
            console.log('Fail GEN-EXP POST');
            location.reload();
        }
    });
}

function change_shop_status(postUrl, orderId) {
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

// Validar que la fecha no es una anterior
function validateFutureDate(customerDate) {
    var now = moment(new Date()).format("YYYY-MM-DD");
    return customerDate >= now;
}