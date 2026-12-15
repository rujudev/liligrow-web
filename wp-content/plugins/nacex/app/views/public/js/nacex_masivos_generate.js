function prealertaChange() {
    var prealertaNo = document.getElementById('ncx_prealerta_n');
    var modoPrealerta = jQuery('#ncx_modo_prealerta');
    var prealertaPlusMsg = jQuery('#ncx_prealerta_plus_msg');

    if (prealertaNo.checked) {
        modoPrealerta.fadeOut();
        prealertaPlusMsg.fadeOut();
    } else {
        modoPrealerta.fadeIn();
        modPrealCheck();
    }
}

/** INFO: ANTONIO FERNANDEZ - 10/09/2019: Deshabilitamos la funcion para que no compruebe
 si estan marcadas las los check de bultos fijo o articulos de cesta */

/*function bultosChange() {
    var bultos = document.getElementById('ncx_bultos_c');
    //var bultos_fijos_num = jQuery('#ncx_bultos_fijos_num');
    var bultos_fijos_num = jQuery('#ncx_bultos_fijos_num_input');
    
    if (bultos.checked) {
        //bultos_fijos_num.fadeOut();
        bultos_fijos_num.attr('disabled','disabled');
    } else {
        //bultos_fijos_num.fadeIn();
        bultos_fijos_num.removeAttr('disabled');
    }
}*/


function modPrealCheck() {
    var preal_msg = jQuery('#ncx_prealerta_plus_msg');

    if (document.getElementById('ncx_modo_prealerta_s').checked
        || document.getElementById('ncx_modo_prealerta_r').checked) {
        preal_msg.fadeOut();
    } else {
        preal_msg.fadeIn();
    }
}

// Validar que la fecha no es una anterior
function validateFutureDate(customerDate) {
    var now = moment(new Date()).format("YYYY-MM-DD");
    return customerDate >= now;
}

function checkBag() {
    let element = jQuery('#ncx_servicio_std').val();
    if (element === 'NACEX_04') {
        jQuery("#ncx_envio_1").prop("checked", true);
    } else {
        let def = jQuery('#default_tip_env').val();
        jQuery("#ncx_envio_" + def).prop("checked", true);
    }
}

jQuery(document).ready(function () {
    /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Deshabilitamos para que no ejecute la funcion bultosChange */
    //bultosChange();
    checkBag();
    jQuery('#ncx_servicio_std').on('change', function () {
        checkBag();
    });
});
