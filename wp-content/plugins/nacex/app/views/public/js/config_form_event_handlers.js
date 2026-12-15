/*
* @param id Id of the element to hide/show
* @param hiddenSufix Sufix to be added to 'id'. 'id'+'hiddenSufix' 
*        references the radio button that hides the element 'id'
*/
function radioButtonCheck(id, hiddenSufix) {
    display = '';
    if (document.getElementById(id + hiddenSufix).checked) {
        display = 'none';
    }
    document.getElementById(id).style.display = display;
}

function prealertaCheck() {
    var no_preal = jQuery('#nacex_tip_preal_n');

    var mod_preal = jQuery('#nacex_mod_preal');
    if (no_preal.is(':checked')) {
        mod_preal.hide();
        jQuery('#nacex_preal_plus_msg').hide();
    } else {
        mod_preal.show();
        modPrealCheck();
    }
}

function modPrealCheck() {
    var plus = jQuery('#nacex_mod_preal_p');
    var rep_plus = jQuery('#nacex_mod_preal_e');

    var plus_msg = jQuery('#nacex_preal_plus_msg');
    if (plus.is(':checked') || rep_plus.is(':checked')) {
        plus_msg.show();
    } else {
        plus_msg.hide();
    }
}

function impresionCheck() {
    var display_iona = 'none';
    var display_applet = 'none';
    if (document.getElementById('nacex_impresion_iona').checked) {
        display_iona = '';
        document.getElementById('nacex_url_print').value = '';
    } else if (document.getElementById('nacex_impresion_applet').checked) {
        display_applet = '';
        document.getElementById('nacex_host_print').value = '';
    }
    document.getElementById('nacex_url_iona').style.display = display_iona;
    document.getElementById('nacex_url_applet').style.display = display_applet;
}

function defaultServiceSelector(available, row) {
    var elem_a = document.getElementById(available);
    var elem_r = document.getElementById(row);
    var display = '';

    var count = 0;
    for (i = 0; i < elem_a.options.length; i++) {
        if (elem_a.options[i].selected
            && elem_a.options[i].value !== 'none')
            count++;
    }

    if (count === 0) {
        display = 'none';
    }

    elem_r.style.display = display;
}

/** DANIEL BARREIRO: 02092019 - Modificar función */
function checkConnection(url, loadImg, formpass, dbPass, mensaje) {
    // Comprobamos que hayan seleccionado un país
    let pais = jQuery('#nacex_pais_recogida').val();
    if (pais === '' || pais === undefined || pais === null) {
        alert(mensaje);
        return false;
    }

    if (formpass !== '') {
        var pass = md5Hash(formpass, dbPass);
    }
    jQuery.ajax({
        type: "POST",
        url: url,
        data: {
            action: 'check_connection',
            ws_url: jQuery("[name='nacex_url_ws']").val(),
            usr: jQuery("[name='nacex_wsusername']").val(),
            pass: pass,
            pais: pais
        },
        beforeSend: function () {
            jQuery('#connectionResult').html('<img src="' + loadImg + '" style="width:30px">');
        },
        success: function (response) {
            jQuery('#connectionResult').html(response);
        }
    });
}

/** DANIEL BARREIRO: 30082019 - Modificar función */
function passwordClick() {
    var elem = document.getElementById('nacex_wspassword');
    // En vez de deshabilitar el campo hacemos que sea sólo lectura para poder aplicarle las funcionalidades de campo
    if (jQuery(elem).is('[readonly]')) {
        jQuery(elem).prop('readonly', false);
        elem.placeholder = '';
        elem.focus();
    }
}

function passwordBlur(mess) {
    var elem = document.getElementById('nacex_wspassword');
    if (elem.value === '') {
        jQuery(elem).prop('readonly', true);
        elem.placeholder = mess;
    }
}

/** /DANIEL BARREIRO: 30082019 */

function formSubmit(form, _pwd_bbdd) {
    /** 03/10/2019: Añadimos nuevo if para que tenga en cuenta todos los casos en la codificación - Eliminamos contraseña password POST*/
    passform = form.nacex_wspassword.value.replace(/'/g, "");
    form.nacex_wspassword.value = passform;
    if (passform != '') {
        var hash = md5Hash(form.nacex_wspassword.value, _pwd_bbdd);
        form.nacex_wspassword.value = hash;
    }
}

function md5Hash(_formpwd, _pwd_bbdd) {
    if (_pwd_bbdd !== _formpwd) {
        return md5(_formpwd).toUpperCase();
    }
    return _formpwd;
}


////////////////////////////////////////////////////////////////////////////////
//                  Método de cálculo del importe de envío                    //
////////////////////////////////////////////////////////////////////////////////

// Nacex Estándar

function enableImpMinGrat() {
    jQuery('#nacex_importe_min_grat').show();
    changeImpMinGrat();
}

function disableImpMinGrat() {
    jQuery('#nacex_importe_min_grat').hide();
    jQuery('#nacex_metodo_calculo_importe_row').show();
    changeMetCalImp();
}

function changeImpMinGrat() {
    if (jQuery('#nacex_importe_min_grat_val').val() > 0) {
        jQuery('#nacex_metodo_calculo_importe_row').show();
        changeMetCalImp();
    } else {
        jQuery('#nacex_metodo_calculo_importe_row').hide();
        jQuery('#nacex_importe_fijo').hide();
        jQuery('#nacex_importe_zona_peso').hide();
    }
}

function changeMetCalImp() {
    var impFijo = jQuery('#nacex_importe_fijo');
    var zonaPeso = jQuery('#nacex_importe_zona_peso');

    var method = jQuery('#nacex_metodo_calculo_importe option:selected').val();

    if (method === 'fijo') {
        zonaPeso.hide();
        impFijo.show();
    } else if (method === 'tarifa') {
        impFijo.hide();
        zonaPeso.show();
    } else {
        impFijo.hide();
        zonaPeso.hide();
    }
}

// NacexShop

function enableImpMinGratShop() {
    jQuery('#nacexshop_importe_min_grat').show();
    changeImpMinGratShop();
}

function disableImpMinGratShop() {
    jQuery('#nacexshop_importe_min_grat').hide();
    jQuery('#nacexshop_metodo_calculo_importe_row').show();
    changeMetCalImpShop();
}

function changeImpMinGratShop() {
    if (jQuery('#nacexshop_importe_min_grat_val').val() > 0) {
        jQuery('#nacexshop_metodo_calculo_importe_row').show();
        changeMetCalImpShop();
    } else {
        jQuery('#nacexshop_metodo_calculo_importe_row').hide();
        jQuery('#nacexshop_importe_fijo').hide();
        jQuery('#nacexshop_importe_zona_peso').hide();
    }
}

function changeMetCalImpShop() {
    var impFijo = jQuery('#nacexshop_importe_fijo');
    var zonaPeso = jQuery('#nacexshop_importe_zona_peso');

    var method = jQuery('#nacexshop_metodo_calculo_importe option:selected').val();

    if (method === 'fijo') {
        zonaPeso.hide();
        impFijo.show();
    } else if (method === 'tarifa') {
        impFijo.hide();
        zonaPeso.show();
    } else {
        impFijo.hide();
        zonaPeso.hide();
    }
}

// International

function enableImpMinGratInt() {
    jQuery('#nacexint_importe_min_grat').show();
    changeImpMinGratInt();
}

function disableImpMinGratInt() {
    jQuery('#nacexint_importe_min_grat').hide();
    jQuery('#nacexint_metodo_calculo_importe_row').show();
    changeMetCalImpInt();
}

function changeImpMinGratInt() {
    if (jQuery('#nacexint_importe_min_grat_val').val() > 0) {
        jQuery('#nacexint_metodo_calculo_importe_row').show();
        changeMetCalImpInt();
    } else {
        jQuery('#nacexint_metodo_calculo_importe_row').hide();
        jQuery('#nacexint_importe_fijo').hide();
        jQuery('#nacexint_importe_zona_peso').hide();
    }
}

function changeMetCalImpInt() {
    var impFijo = jQuery('#nacexint_importe_fijo');
    var zonaPeso = jQuery('#nacexint_importe_zona_peso');

    var method = jQuery('#nacexint_metodo_calculo_importe option:selected').val();

    if (method === 'fijo') {
        zonaPeso.hide();
        impFijo.show();
    } else if (method === 'tarifa') {
        impFijo.hide();
        zonaPeso.show();
    }/* else {
        impFijo.hide();
        zonaPeso.hide();
    }*/
}


function initZones(url, loadImg) {
    jQuery.ajax({
        type: "POST",
        url: url,
        data: {
            action: 'init_zones'
        },
        beforeSend: function () {
            jQuery('#initZones').html('<img src="' + loadImg + '" style="width:30px">');
        },
        success: function (response) {
            jQuery('#initZones').html(response);
        }
    });
}

function updateOrderStatuses(url, loadImg) {
    var estadoIgnorar = jQuery('select[name="nacex_ignorar_cambiar_estado"]').val();
    var lastIdPedido = jQuery('input[name="last_id_pedido"]').val();

    jQuery.ajax({
        type: "POST",
        url: url,
        data: {
            action: 'update_order_statuses',
            nacex_ignorar_cambiar_estado: estadoIgnorar,
            last_id_pedido: lastIdPedido,
        },
        beforeSend: function () {
            jQuery('#updateOrderStatuses').html('<img src="' + loadImg + '" style="width:30px">');
        },
        success: function (response) {
            jQuery('#updateOrderStatuses').html(response);
        }
    });
}

/** DANIEL BARREIRO: 17102019 **/
jQuery(document).ready(function ($) {
    jQuery('#accordion').click(function () {
        jQuery('#contentChangelog').slideToggle();
    });
});