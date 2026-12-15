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
            document.getElementById('ncx_ge_prealerta_sms_email').placeholder = mass_ev_hand.pac1;
            document.getElementById('ncx_ge_prealerta_sms_email').value = phone;
        } else if (elem_email.checked) {
            document.getElementById('ncx_ge_prealerta_sms_email').placeholder = mass_ev_hand.pac2;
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

function nacex_unitario_search(_postUrl, _id_pedido, _reimprimir) {
    var _data = {
        action: 'nacex_unitario_search',
        id_pedido: _id_pedido,
        reimprimir: _reimprimir
    };

    return new Promise((resolve, reject) => {
        jQuery.getJSON(_postUrl, _data)
            .done(function (_res) {
                if (_res.data[0].codresponse == '404' || _res.data[0].codresponse == '400') {
                    reject(_res);
                } else {
                    resolve([_res, _reimprimir]);
                }
            })
            .fail(function (jqXHR) {
                reject(Nacex_MessagesandLogs.messages(10004) + "(" + jqXHR.status + ")" + "   " + jqXHR.statusText);
            })
    });
}

function nacex_unitario_change_status(_pedido, _postUrl, _accion) {
    var _data = {
        action: 'nacex_unitario_change_status',
        id_envio_order: _pedido
    };
    return new Promise((resolve, reject) => {

        jQuery.ajax({
            type: "POST",
            url: _postUrl,
            data: {
                accion: _accion,
                action: 'nacex_unitario_change_status',
                cliente: 'nacex_unitario_change_status',
                id_envio_order: _pedido
            },
            beforeSend: function () {
                console.log('MODULO NACEX - INFO - NACEX MASIVO CHANGE STATUS - ENVIANDO DATOS.');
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

function delete_table_unitario() {
    return new Promise((resolve, reject) => {
        var table_delete = document.getElementById("table");
        if (table_delete != null) {
            var tblbody_delete = document.getElementById("tblbody");
            tblbody_delete.parentNode.removeChild(tblbody_delete);
            table_delete.parentNode.removeChild(table_delete);
        }
        resolve('OK');
    });
}

function create_table_unitario(res, reimprimir) {
    return new Promise((resolve, reject) => {
        try {
            var table = document.createElement("table");
            table.id = "table";

            var cabecera = document.createElement("tr");
            var cabecera_checkbox = document.createElement("th");
            var cabecera_ir_perdido = document.createElement("th");
            var cabecera_perdido = document.createElement("th");
            var cabecera_ent_nom = document.createElement("th");
            var cabecera_albaran = document.createElement("th");
            var cabecera_metodo_envio = document.createElement("th");

            var cabecera_ir_perdido_text = document.createTextNode(mass_ev_hand.ctm1);
            var cabecera_perdido_text = document.createTextNode(mass_ev_hand.ctm2);
            var cabecera_ent_nom_text = document.createTextNode(mass_ev_hand.ctm4);
            var cabecera_albaran_text = document.createTextNode(mass_ev_hand.ctm5);
            var cabecera_metodo_envio_text = document.createTextNode(mass_ev_hand.ctm6);

            cabecera_ir_perdido.appendChild(cabecera_ir_perdido_text);
            cabecera_perdido.appendChild(cabecera_perdido_text);
            cabecera_ent_nom.appendChild(cabecera_ent_nom_text);
            cabecera_albaran.appendChild(cabecera_albaran_text);
            cabecera_metodo_envio.appendChild(cabecera_metodo_envio_text);
            cabecera_perdido.width = "2%";
            cabecera_ent_nom.width = "9%";
            cabecera_ir_perdido.width = "6%";
            cabecera_albaran.width = "10%";
            cabecera_metodo_envio.width = "2%";

            var checkbox_all = document.createElement("input");
            checkbox_all.type = "checkbox";
            checkbox_all.name = "checkbox_all";
            checkbox_all.setAttribute("onClick", "Nacex_MiscLibrary.check_all('check')");
            if (reimprimir != false) {
                cabecera_checkbox.appendChild(checkbox_all);
            }
            cabecera_checkbox.width = "1%";

            cabecera.appendChild(cabecera_checkbox);
            cabecera.appendChild(cabecera_perdido);
            cabecera.appendChild(cabecera_ent_nom);
            cabecera.appendChild(cabecera_ir_perdido);
            cabecera.appendChild(cabecera_albaran);
            cabecera.appendChild(cabecera_metodo_envio);

            table.appendChild(cabecera);

            for (x = 0; x < res.length; x++) {
                var div = document.getElementById("list");

                var tblBody = document.createElement("tbody");
                tblBody.id = "tblbody";

                var hilera = document.createElement("tr");

                var celda_checkbox = document.createElement("td");
                var celda_id = document.createElement("td");
                var celda_ent_nom = document.createElement("td");
                var celda_albaran = document.createElement("td");
                var celda_metodo_envio = document.createElement("td");
                var url = document.createElement("a");
                var td_url = document.createElement("td");
                var celda_shop_codigo = document.createElement("td");
                celda_checkbox.width = "1%";
                celda_checkbox.align = "center";
                celda_id.width = "2%";
                celda_id.align = "center";
                celda_ent_nom.width = "9%";
                celda_ent_nom.align = "center";
                celda_albaran.width = "10%";
                celda_albaran.align = "center";
                celda_metodo_envio.width = "2%";
                celda_metodo_envio.align = "center";
                td_url.width = "6%";
                td_url.align = "center";

                url.href = res[x].url;

                var checkbox = document.createElement("input");
                checkbox.type = "checkbox";
                checkbox.name = "check";
                checkbox.setAttribute('pedido', res[x].id);
                // Add servicio seleccionado en el pedido para seleccionarlo automaticamente
                checkbox.setAttribute('servicio', res[x].idmetododeenvio);

                if (res[x].exp_cod != null && res[x].estado_exp !== "ANULADA") {
                    checkbox.value = res[x].exp_cod;
                } else {
                    checkbox.value = res[x].tipometododeenvio;
                }
                /** INFO: ANTONIO FERNANDEZ - 04/10/2019 Añadimos a los atributos de la checkbox el id = numero de pedido*/
                if (res[x].ag_cod_num_exp == null) {
                    checkbox.id = res[x].id;
                } else {
                    checkbox.id = res[x].ag_cod_num_exp;
                }

                //checkbox.id = res[x].ag_cod_num_exp;
                checkbox.addEventListener("click", setform);

                var textoCelda_id = document.createTextNode(res[x].id);
                var texto_ent_nom = document.createTextNode(res[x].ent_nom);
                var texto_celda_albaran;
                if (res[x].exp_cod != null && res[x].estado_exp !== "ANULADA") {
                    texto_celda_albaran = document.createTextNode(res[x].ag_cod_num_exp);
                } else {
                    texto_celda_albaran = document.createTextNode(mass_ev_hand.ctm7);
                }
                //var texto_metodo_envio = document.createTextNode(res[x].metododeenvio);
                var texto_url_td = document.createTextNode(mass_ev_hand.ctm8);
                var texto_shop_codigo = document.createTextNode(res[x].shop_codigo);

                // Daniel Barreiro: añadimos opción de
                var metodo_envio_label = document.createElement("span");
                metodo_envio_label.value = res[x].idmetododeenvio;
                var texto_metodo_envio = document.createTextNode(res[x].metododeenvio);
                metodo_envio_label.appendChild(texto_metodo_envio);

                celda_id.id = res[x].id + "pedido";
                celda_ent_nom.id = res[x].id + "nombre_entrega";
                celda_albaran.id = res[x].id + "albaran";
                celda_metodo_envio.id = res[x].id + "metodoenvio";
                celda_shop_codigo.id = res[x].id + "shopcodigo";

                celda_shop_codigo.style = "display:none;";

                celda_id.appendChild(textoCelda_id);
                celda_ent_nom.appendChild(texto_ent_nom);
                celda_albaran.appendChild(texto_celda_albaran);
                celda_checkbox.appendChild(checkbox);
                celda_metodo_envio.appendChild(texto_metodo_envio);
                celda_shop_codigo.appendChild(texto_shop_codigo);
                url.appendChild(texto_url_td);
                td_url.appendChild(url);

                hilera.appendChild(celda_checkbox);
                hilera.appendChild(celda_id);
                hilera.appendChild(celda_ent_nom);
                hilera.appendChild(td_url);
                hilera.appendChild(celda_albaran);
                hilera.appendChild(celda_metodo_envio);
                hilera.appendChild(celda_shop_codigo);

                tblBody.appendChild(hilera);
                table.appendChild(tblBody);
                div.appendChild(table);
            }

            if (reimprimir == true) {
                document.getElementById('title').innerHTML = "<h1>" + mass_ev_hand.ctm9 + "</h1>";
                Nacex_MiscLibrary.showdocumentid('title', 'list', 'botonreimprimir1', 'botonreimprimir2');
                Nacex_MiscLibrary.hidedocumentid("botoncrear");
            } else {
                document.getElementById('title').innerHTML = "<h1>" + mass_ev_hand.ctm10 + "</h1>";
                Nacex_MiscLibrary.showdocumentid('title', 'botoncrear', 'list');
                document.getElementById('ncx_bultos_fijos_num_input').value = res[0].bultos;
                Nacex_MiscLibrary.hidedocumentid("botonreimprimir1", "botonreimprimir2");
            }
            resolve('OK')
        } catch (_e) {
            reject(Nacex_MessagesandLogs.messages(10017) + _e);
        }
    });
}

function check_crear_expedicion(_url, _name) {
    var _checkboxesChecked = Nacex_MiscLibrary.select_checked(_name);

    return new Promise((resolve, reject) => {
        if (_checkboxesChecked.length === 0) {
            alert(mass_ev_hand.cce1);
            reject(Nacex_MessagesandLogs.messages(10021));
        } else {
//CHECK FORM
            /*if (document.getElementById("ncx_bultos_f").checked == true &&
                document.getElementById("ncx_bultos_fijos_num_input").value == ""){
                alert("Debe Introducir un Número de Bultos.");
                reject(Nacex_MessagesandLogs.messages(10023));
            }*/
            if (sessionStorage.getItem('carriermethod') === 'std' || sessionStorage.getItem('carriermethod') === 'terc') {
                if (jQuery("[id='ncx_servicio_std']").val() == null) {
                    alert(mass_ev_hand.cce2);
                    reject(Nacex_MessagesandLogs.messages(10022));
                } else {
                    var _servicio = jQuery("[id='ncx_servicio_std']").val();
                    _servicio = _servicio.substr(6, 2);
                    sessionStorage.setItem('servicio', _servicio);
                }
            } else if (sessionStorage.getItem('carriermethod') == 'shop') {
                if (jQuery("[id='ncx_servicio_shop']").val() == null) {
                    alert(mass_ev_hand.cce2);
                    reject(Nacex_MessagesandLogs.messages(10022));
                } else {
                    var _servicio = jQuery("[id='ncx_servicio_shop']").val();
                    _servicio = _servicio.substr(6, 2);
                    sessionStorage.setItem('servicio', _servicio);
                }
            } else {
                if (jQuery("[id='ncx_servicio_int']").val() == null) {
                    alert(mass_ev_hand.cce2);
                    reject(Nacex_MessagesandLogs.messages(10022));
                } else {
                    var _servicio = jQuery("[id='ncx_servicio_int']").val();
                    _servicio = _servicio.substr(6, 3);
                    if (_servicio == "998") {
                        _servicio = "G"
                    } else {
                        _servicio = "H"
                    }
                    sessionStorage.setItem('servicio', _servicio);
                }
            }
            var _seleccionados = [];
            for (var _total = 0; _total < _checkboxesChecked.length; _total++) {
                _seleccionados.push({
                    pedido: _checkboxesChecked[_total].getAttribute("pedido")

                });
            }
            resolve([_seleccionados, _url]);
        }
    });
}

function crear_expedicion(postUrl, orderId) {
    console.log("MODULO NACEX - INFO - CREAR EXPEDICIÓN URL: " + postUrl);
    console.log("MODULO NACEX - INFO - CREAR EXPEDICIÓN ID: " + orderId);
    var contenido;

    (document.getElementById("ncx_ge_contenido").value === "OTROS") ?
        contenido = document.getElementById("nacex_descripcion_contenido").value :
        contenido = document.getElementById("ncx_ge_contenido").value;

    return new Promise((resolve, reject) => {
        jQuery.ajax({
            type: "POST",
            url: postUrl,
            data: {
                action: 'generate_expedition_standard',
                cliente: 'masivo_crear_expedicion',
                id_envio_order: orderId,
                agcli: jQuery("[id='ncx_agcli']").val(),
                dept: jQuery("[id='ncx_dpto']").val(),
                serv_cod: sessionStorage.getItem('servicio'),
                fecha_exp: jQuery("[id='fecha_exp']").val(),
                /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Quitamos el envio de bultos en el POST */
                bultos: jQuery("[id='ncx_bultos_fijos_num_input']").val(),
                contenido: contenido,
                imp_decl: jQuery("[id='ncx_ge_importe_declarado']").val(),
                portes: getRadioChecked(['ncx_portes_o', 'ncx_portes_d', 'ncx_portes_t']),
                reembolso: getRadioChecked(['ncx_reembolso_o', 'ncx_reembolso_d', 'ncx_reembolso_t']),
                imp_reembolso: jQuery("[id='ncx_reembolso_imp']").val(),
                envio: getRadioChecked(['ncx_envio_0', 'ncx_envio_1', 'ncx_envio_2', 'ncx_envio_m', 'ncx_envio_d']),
                ret: getRadioChecked(['ncx_retorno_s', 'ncx_retorno_n']),
                seg: jQuery("[id='ncx_seguro']").val(),
                imp_aseg: jQuery("[id='ncx_importe_asegurado']").val(),
                tip_preal: getRadioChecked(['ncx_prealerta_n', 'ncx_prealerta_s', 'ncx_prealerta_e']),
                preal_sms_email: jQuery("[id='ncx_prealerta_sms_email']").val(),
                modo_preal: getRadioChecked(['ncx_modo_prealerta_s', 'ncx_modo_prealerta_p', 'ncx_modo_prealerta_r', 'ncx_modo_prealerta_e']),
                preal_msg_plus: jQuery("[id='ncx_prealerta_message_plus']").val(),
                obs_ent: jQuery("[id='ncx_obs_ent']").val(),
            },
            beforeSend: function () {
                console.log('MODULO NACEX - INFO - CREAR EXPEDICIÓN - ENVIANDO.');
            },
            success: function (_data) {
                resolve([_data, orderId]);

                jQuery.ajax({
                    type: "POST",
                    url: postUrl,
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

                window.location.reload(false);
            },
            fail: function (_data) {
                reject(Nacex_MessagesandLogs.messages(10024) + orderId);
            }
        });
    });
}

function reset_page() {
    Nacex_MiscLibrary.hidedocumentid("title", "botoncrear", "botonreimprimir1", "botonreimprimir2", "message", "list");
    document.getElementById('message').innerHTML = "";
    document.getElementById('title').innerHTML = "";
    /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Reiniciamos las variables al pulsar Buscar envios para que
     no se pueda seleccionar envios de distinto tipo*/
    sessionStorage.removeItem('carriermethod');
    sessionStorage.removeItem('chivato');
    sessionStorage.removeItem('error_data');
    sessionStorage.removeItem('servicio');
}

function getRadioChecked(radios) {
    for (i = 0; i < radios.length; i++) {
        var elem = jQuery("[id='" + radios[i] + "']");
        if (elem.is(':checked')) return elem.val();
    }
}

function checkServicio() {
    var element = jQuery('#ncx_ge_servicio').val();
    console.log(element);
    if (jQuery.inArray(element, ['24', '48']) > -1) {
        jQuery('#ncx_ge_contenido_container').show();
        jQuery('#ncx_ge_importe_declarado_container').show();
    } else {
        jQuery('#ncx_ge_contenido_container').hide();
        jQuery('#ncx_ge_importe_declarado_container').hide();
    }
}

//let setform = (_obj) => {
function setform(_obj) {
    if (document.getElementById("reimprimir").checked === false) {

        if (_obj.target.checked === true) {
            var constantes = new Nacex_Constants();
            if (!(constantes.IsNacex(_obj.target.value))) {
                alert(Nacex_MessagesandLogs.messages(10001));
                _obj.target.checked = false;
                return;
            }
            if (sessionStorage.getItem('carriermethod') != null && sessionStorage.getItem('carriermethod') != _obj.target.value) {
                alert(Nacex_MessagesandLogs.messages(10002) + sessionStorage.getItem('carriermethod'));
                _obj.target.checked = false;
                return;

            } else {
                if (sessionStorage.getItem('chivato') != '1') {

                    if (_obj.target.value == 'std' || _obj.target.value == 'terc') {
                        Nacex_MiscLibrary.hide_tr("container_ncx_servicio_shop", "container_ncx_servicio_int");
                        Nacex_MiscLibrary.show_tr("container_ncx_servicio_std");
                        Nacex_MiscLibrary.disable("ncx_envio_m", "ncx_envio_d");
                    } else if (_obj.target.value == 'shop') {
                        Nacex_MiscLibrary.hide_tr("container_ncx_servicio_int", "container_ncx_servicio_std");
                        Nacex_MiscLibrary.show_tr("container_ncx_servicio_shop");
                        Nacex_MiscLibrary.disable("ncx_envio_m", "ncx_envio_d");
                    } else {
                        Nacex_MiscLibrary.disable("ncx_portes_o", "ncx_reembolso_o", "ncx_reembolso_d", "ncx_reembolso_t", "ncx_retorno_s",
                            "ncx_retorno_n", "ncx_envio_0", "ncx_envio_1", "ncx_envio_2");
                        Nacex_MiscLibrary.enable("ncx_envio_m", "ncx_envio_d");
                        Nacex_MiscLibrary.hide_tr("container_ncx_servicio_shop", "container_ncx_servicio_std");
                        Nacex_MiscLibrary.show_tr("container_ncx_servicio_int", "container_ncx_contenido", "container_ncx_importe_declarado");
                    }
                    sessionStorage.setItem('carriermethod', _obj.target.value);
                    sessionStorage.setItem('chivato', '1');

                    // Que se seleccione el servicio del cliente automáticamente
                    jQuery('#ncx_servicio_std option[value=' + _obj.target.attributes.servicio.value + ']').prop('selected', 'selected');
                }
            }
        } else {
            items = Nacex_MiscLibrary.get_checked_or_not('check', 'true');
            if (items.length == 0) {
                sessionStorage.removeItem('carriermethod');
                sessionStorage.removeItem('chivato');
                Nacex_MiscLibrary.hide_tr("container_ncx_servicio_shop", "container_ncx_servicio_std", "container_ncx_servicio_int", "container_ncx_contenido", "container_ncx_importe_declarado");
                Nacex_MiscLibrary.enable("ncx_portes_o", "ncx_reembolso_o", "ncx_reembolso_d", "ncx_reembolso_t", "ncx_retorno_s",
                    "ncx_retorno_n", "ncx_envio_0", "ncx_envio_1", "ncx_envio_2");
            }
        }
    }
}

async function procesar_lista_crear_expedicion(_url, _name) {
    jQuery.LoadingOverlay("show");
    document.getElementById('message').innerHTML = "";
    try {
        const _result_check_crear_expedicion = await check_crear_expedicion(_url, _name);
        console.log(Nacex_MessagesandLogs.messages(10019));
        var _total_con_error = 0;
        var _total_impresos = 0;
        for (var i = 0; i < _result_check_crear_expedicion[0].length; i++) {
            const _result_crear_expedicion = await crear_expedicion(_result_check_crear_expedicion[1], _result_check_crear_expedicion[0][i].pedido);
            console.log(Nacex_MessagesandLogs.messages(10020) + _result_crear_expedicion[0].data[i].exp);

            if (_result_crear_expedicion[0].data[0].codresponse == '404') {
                message(mass_ev_hand.plce1 + ":   " + _result_crear_expedicion[1] + "  " + mass_ev_hand.plce2 + ":  " + _result_crear_expedicion[0].data[0].response, "", "'notice notice-error  is-dismissible'");
                console.error(Nacex_MessagesandLogs.messages(10024) + _result_crear_expedicion[1] + "   " + _result_crear_expedicion[0].data[0].response);
//CHECK = FALSE
                var _checked = Nacex_MiscLibrary.get_checked_or_not("check", true);
                for (var x = 0; x < _checked.length; x++) {
                    if (_checked[x].getAttribute("pedido") == _result_crear_expedicion[1]) {
                        _checked[x].checked = false;
                    }
                }
                _total_con_error++;
            } else {
                /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Añadimos exp[i] para que coja el numero de albaran al crear la expedición*/

                message(mass_ev_hand.plce3 + ":  " + _result_crear_expedicion[1] + "  " + mass_ev_hand.plce4 + ":  " + _result_crear_expedicion[0].data[i].exp[i], "", "'notice notice-success'");
                jQuery("#" + _result_crear_expedicion[1]).val(_result_crear_expedicion[0].data[0].codexp[0]);
                jQuery("#" + _result_crear_expedicion[1]).attr("id", _result_crear_expedicion[0].data[0].exp[0]);
                jQuery("#" + _result_crear_expedicion[1] + "albaran").text(_result_crear_expedicion[0].data[0].exp[0]);
                _total_impresos++;
            }
        }
        Nacex_MiscLibrary.showdocumentid("message");
        /**INFO: ANTONIO FERNANDEZ - 03/10/2019: Si hay errores sigue cargando boton crear, sino boton imprimir.*/
        if (_total_con_error == 0) {
            Nacex_MiscLibrary.showdocumentid("botonreimprimir1", "botonreimprimir2");
            Nacex_MiscLibrary.hidedocumentid("botoncrear");
        } else {
            Nacex_MiscLibrary.hidedocumentid("botonreimprimir1", "botonreimprimir2");
            Nacex_MiscLibrary.showdocumentid("botoncrear");
        }
        //ESTADÍSTICAS
        message(mass_ev_hand.plcetot1 + ": ", i, "'notice notice-info'");
        message(mass_ev_hand.plcetot2 + ": ", _total_con_error, "'notice notice-info'");
        message(mass_ev_hand.plcetot3 + ": ", _total_impresos, "'notice notice-info'");
        window.scrollTo(0, 0);
    } catch (_e) {
        console.error(_e);
    }
    jQuery.LoadingOverlay("hide");
}

async function buscar_envio(_posturl, _id_pedido, _reimprimir) {
    jQuery.LoadingOverlay("show");
    reset_page();

    try {
        const _result_delete_table_masivo = await delete_table_unitario();
        console.log(Nacex_MessagesandLogs.messages(10015));

        const _result_nacex_unitario_search = await nacex_unitario_search(_posturl, _id_pedido, _reimprimir);
        console.log(Nacex_MessagesandLogs.messages(10003));

        const _result_create_table_unitario = await create_table_unitario(_result_nacex_unitario_search[0].data, _result_nacex_unitario_search[1]);
        console.log(Nacex_MessagesandLogs.messages(10018));

    } catch (_e) {
        if (_e.data[0].codresponse == '404' || _e.data[0].codresponse == '400') {
            document.getElementById('message').innerHTML = (_e.data[0].response);
            Nacex_MiscLibrary.showdocumentid("message");
            _e = Nacex_MessagesandLogs.messages(10004);
        }
        console.error(_e);
    }
    jQuery.LoadingOverlay("hide");
}

//let message = (_message, _total = "", _class) => {
function message(_message, _total = "", _class) {
    _messages = "";
    _messages = _messages + "<div class=" + _class + " style='margin-left: 0; margin-right: 0;'>";
    _messages = _messages + "<p>" + _message + "  " + _total;
    document.getElementById('message').innerHTML += _messages;
}

jQuery(document).ready(function () {
    sessionStorage.removeItem('carriermethod');
    sessionStorage.removeItem('chivato');
    sessionStorage.removeItem('error_data');
    sessionStorage.removeItem('servicio');
});

