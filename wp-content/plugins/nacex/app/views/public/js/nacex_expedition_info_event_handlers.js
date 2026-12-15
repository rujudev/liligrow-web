function cancelExpedition(url, expCod, orderId) {
    jQuery.ajax({
        type: "POST",
        url: url,
        data: {
            action: 'cancel_expedition',
            exp_cod: expCod
        },
        beforeSend: function () {
            console.log('Before CANCEL-EXP POST');
            document.body.style.cursor = 'wait';
        },
        success: function () {
            console.log('Success CANCEL-EXP POST');
            console.log('Changing Status Cancel.');

            jQuery.ajax({
                type: "POST",
                url: url,
                data: {
                    action: 'change_status',
                    id_envio_order: orderId,
                    accion: 'cancelar'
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

            window.top.location.reload();
        },
        fail: function () {
            console.log('Fail CANCEL-EXP POST');
            window.top.location.reload();
        }
    });
}

/*function printExpedition(wsUrl, expCod, user, pass, iona, model, name,tray,orderId,postUrl) {
    var url = wsUrl + 'ws?method=getEtiqueta&user=' + user +
            '&pass=' + pass +
            '&data=modelo=' + model +
            '|codexp=' + expCod;
    
    console.log('PRINT: ' + url);
    console.log('IONA: ' + iona);

    var params = tray ?
        { url: url, init_string: name + '|' + tray + '|0|S|S' } :
        { url: url, impresora: name };
    
    var p = jQuery.post(iona + 'print', params);
    
    p.done(function (data) {
        console.log('Print - DONE');
        console.log('Sending POST ');

        jQuery.ajax({
            type: "POST",
            url: postUrl,
            data: {
                action: 'change_status',
                id_envio_order: orderId,
                accion: 'imprimiendo'
            },
            beforeSend: function() {
                console.log('Before change_status POST');
                document.body.style.cursor='wait';
            },
            success: function() {
                console.log('Success change_status POST');
                window.location.reload(false);
            },
            fail: function() {
                console.log('Fail change_status POST');
                window.location.reload(false);
            }
        });
    });
    p.fail(function (data) {
        console.log('Print - ERROR');
    });

}*/

/** INFO: ANTONIO FERNANDEZ - 06/11/2019: Cambiamos forma de imprimir. */

async function procesar_imprimir_pedido_iona(expCod, orderId, albaran, urlws, user, pass, modeloimp, nombreimp, bandeja, papel, urlprint, ajax) {

    try {
        Nacex_MiscLibrary.set_session_storage_json_error_data(expCod, orderId, albaran);

        var callws = urlws + 'ws?method=getEtiqueta&user=' + user +
            '&pass=' + pass +
            '&data=modelo=' + modeloimp +
            '|codexp=' + expCod;

        const _result_imprimir_iona = await imprimir_iona(urlprint, modeloimp, nombreimp, bandeja, papel, callws);
        console.log(Nacex_MessagesandLogs.messages(10010) + "CODEXP:  " + expCod + "    ALBARAN:   " + albaran + "    PEDIDO:   " + orderId);

        //message("Albarán:   "+albaran+"   Cod. Expedición:   "+expCod+"    Pedido:    "+orderId+ "  Ha sido Impreso.","","'notice notice-success'");

        await nacex_change_status(orderId, ajax, 'imprimiendo');
        //console.log(Nacex_MessagesandLogs.messages(10028)+orderId);
    } catch (_e) {
        var _data = JSON.parse(sessionStorage.getItem('error_data'));
        if (_e === 'error_conectando_con_iona') {
            document.getElementById('message').innerHTML = "<div class='notice notice-error  is-dismissible' style='margin-left: 0; margin-right: 0;'><p>" + neieh.text1 + ":   " + albaran + "   Cod. Expedición:   " + expCod + "    Pedido:    " + orderId
        } else {
            document.getElementById('message').innerHTML = "<div class='notice notice-error  is-dismissible' style='margin-left: 0; margin-right: 0;'><p>" + neieh.text2 + " :   " + _e
        }
        console.error(_e);
    }
}

// function get_etiqueta(_expCod, _urlws, _userws, _passws, _modeloimp) {
//     const _wsUrl = _urlws;
//     const _user = _userws;
//     const _pass = _passws;
//     const _modelo = _modeloimp;
//
//     return new Promise((resolve, reject) => {
//         var _url = _wsUrl + 'ws?method=getEtiqueta&user=' + _user +
//             '&pass=' + _pass +
//             '&data=modelo=' + _modelo +
//             '|codexp=' + _expCod;
//
//         let p = jQuery.post({
//             url: _url
//         });
//
//         p.done(function (_data) {
//             if (_data.substring(0, 5) === 'ERROR') {
//                 resolve(_data);
//             }
//             resolve(_data);
//         });
//         p.fail(function (_data) {
//             console.error(Nacex_MessagesandLogs.messages(10013));
//             reject('KO');
//         });
//
//     });
// }

function imprimir_iona(_urlprint, _modeloimp, _nombreimp, _bandeja, _papel, _callws = null) {
    const _iona = _urlprint;

    if (_papel === 'A6') {
        _papel = 6;
    } else {
        _papel = 1;
    }

    return new Promise((resolve, reject) => {
        console.log(Nacex_MessagesandLogs.messages(10011) + _iona);

        if (_callws === null) {
            let p = jQuery.post(_iona + 'print', {
                eti: _callws,
                impresora: _nombreimp
            });
            p.done(function (_data) {
                resolve('OK');
            });
            p.fail(function (_data) {
                console.error(Nacex_MessagesandLogs.messages(10012) + _data.responseText);
                reject('error_conectando_con_iona');
            });
        } else {
            let p = jQuery.post(_iona + 'print', {
                url: _callws,
                impresora: _nombreimp,
                bandeja: _bandeja,
                etiquetas: _papel
            });
            p.done(function (_data) {
                resolve('OK');
            });
            p.fail(function (_data) {
                console.error(Nacex_MessagesandLogs.messages(10012) + _data.responseText);
                reject('error_conectando_con_iona');
            });
        }
    });
}

function nacex_change_status(_pedido, _postUrl, _accion) {
    var _data = {
        action: 'nacex_masivo_change_status',
        id_envio_order: _pedido
    };
    return new Promise((resolve, reject) => {

        jQuery.ajax({
            type: "POST",
            url: _postUrl,
            data: {
                accion: _accion,
                action: 'nacex_masivo_change_status',
                cliente: 'nacex_masivo_change_status',
                id_envio_order: _pedido
            },
            beforeSend: function () {
                console.log('MODULO NACEX - INFO - PEDIDO NACEX CHANGE STATUS - ENVIANDO DATOS.');
            },
            success: function (_data) {
                resolve(Nacex_MessagesandLogs.messages(10026) + _pedido);
            },
            fail: function (_data) {
                reject(Nacex_MessagesandLogs.messages(10025) + _pedido);
            }
        });
    });
}

// INFO: ANTONIO FERNANDEZ - 04/09/2019: Creamos la función para que capture los datos del botón C@mbio
function changeExpedition(url, expCod) {
    jQuery.ajax({
        type: 'POST',
        url: url,
        data: {
            action: 'change_expedition',
            exp_cod: expCod
        },
        success: function () {
            window.location.reload(false);
        },
        fail: function () {
            window.location.reload(false);
        }
    });
}

/** INFO: DANI BARREIRO - 02/12/2019: Cuando Woocommerce Admin está activado siempre mostramos avisos de WS*/

jQuery(document).ready(function () {
    jQuery('#wp__notice-list').removeClass('woocommerce-layout__notice-list-hide');
    jQuery('#wp__notice-list').addClass('woocommerce-layout__notice-list-show');
});