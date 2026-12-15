jQuery(document).ready(function () {

    jQuery.validator.addMethod("noSpaces", function (value, element) {
        return value.indexOf(' ') < 0 && value !== "";
    }, conf_form_val.text1);

    jQuery.validator.addMethod("regex", function (value, element, regex) {
        return this.optional(element) || regex.test(value);
    });

    jQuery.validator.addMethod("checkCP", function (value, element) {
        var elem = document.getElementById('nacex_pais_recogida');
        var pais = elem.options[elem.selectedIndex].value;
        if (pais === 'ESPAÑA') {
            return (/^[0-9]{5}$/).test(value);
        } else if (pais === 'PORTUGAL') { // PORTUGAL
            return (/^[0-9]{4}[\-][0-9]{3}$/).test(value);
        } else {
            return false;
        }
    }, conf_form_val.text2);

    jQuery.validator.addMethod("defaultSelected", function (value, element, params) {
        var servSelector = document.getElementById(params);
        var count = 0;
        for (i = 0; i < servSelector.options.length; i++) {
            if (servSelector.options[i].selected) {
                if (value === servSelector.options[i].value) {
                    return true;
                }
                if (servSelector.options[i].value !== 'none') {
                    count++;
                }
            }
        }
        if (count === 0 && element.selectedIndex >= 0) {
            return this.optional(servSelector);
        }
        return false;
    }, conf_form_val.text3);

    jQuery.validator.addMethod("minServices", function (value, element, params) {
        otherSelector = document.getElementById(params['other']);
        var count = 0;
        for (i = 0; i < otherSelector.options.length; i++) {
            if (otherSelector.options[i].selected
                && otherSelector.options[i].value !== 'none')
                count++;
        }
        for (i = 0; i < element.options.length; i++) {
            if (element.options[i].selected
                && element.options[i].value !== 'none')
                count++;
        }
        return count >= params['min'];
    }, conf_form_val.text4);

    jQuery.validator.addMethod("htmlSafe", function (value, element) {
        return !(/[<|>|&|"]/).test(value);
    }, conf_form_val.text5);

    jQuery.validator.addMethod("alphanumericOrEmail", function (value, element) {
        return jQuery.validator.methods.alphanumeric.call(this, value, element)
            || jQuery.validator.methods.email.call(this, value, element);
    }, conf_form_val.text6);

    jQuery('#config_form').validate({
        rules: {

            // Configuración de conexiones
            nacex_url_ws: {
                required: true,
                url: true
            },
            nacex_url_print: {
                required: true,
                url: true
            },
            nacex_host_print: {
                required: true,
                url: true
            },
            nacex_modelo_etiquetadora: {
                required: true,
                alphanumeric: true
            },
            nacex_impresora: {
                required: true,
                htmlSafe: true
            },
            nacex_wsusername: {
                required: true,
                alphanumericOrEmail: true
            },
            nacex_wspassword: {
                required: true,
                noSpaces: true
            },

            // Configuración del abonado
            nacex_agcli: {
                //regex: '^([0-9]{4}[\/][0-9]{5})+(?:[,| ]([0-9]{4}[\/][0-9]{5})*)*$'
                regex: /^[0-9]{4}[\/][0-9]{5}([\,][0-9]{4}[\/][0-9]{5})*$/
            },
            nacex_departamentos: {
                //regex: '^([\\w]*)+(?:[,| ][\\w]*)*$'
                regex: /^[\w]+([\,][\w]+)*$/
            },
            nacex_pais_recogida: "required",
            nacex_cprec: {
                checkCP: true,
                required: true
            },

            // Nacex servicios estándar
            nacex_gen_serv_name: "required",
            "nacex_available_tip_ser[]": {
                minServices: {
                    min: 1,
                    other: 'nacex_available_tip_nxshop_ser'
                }
            },
            nacex_default_tip_ser: {
                defaultSelected: 'nacex_available_tip_ser',
                required: true
            },
            nacex_importe_min_grat_val: "required",
            nacex_metodo_calculo_importe: "required",
            nacex_importe_fijo_val: "required",

            // NacexShop servicios
            nacexshop_gen_serv_name: "required",
            "nacex_available_tip_nxshop_ser[]": {
                minServices: {
                    min: 1,
                    other: 'nacex_available_tip_ser'
                }
            },
            nacex_default_tip_nxshop_ser: {
                defaultSelected: 'nacex_available_tip_nxshop_ser',
                required: true
            },
            nacexshop_importe_min_grat_val: "required",
            nacexshop_metodo_calculo_importe: "required",
            nacexshop_importe_fijo_val: "required",

            // Formulario backend
            nacex_default_tip_ser_int: {
                defaultSelected: 'nacex_available_tip_ser_int'
            },
            nacexint_importe_min_grat_val: "required",
            nacexint_metodo_calculo_importe: "required",
            nacexint_importe_fijo_val: "required",
            nacex_custom_inst_pers: 'required',
            nacex_ref_pers_prefijo: 'required',
            nacex_default_imp_seg: {
                number: true,
                required: true
            },
            nacex_bultos_numero: {
                number: true,
                required: true
            },
            nacex_peso_numero: {
                number: true,
                required: true
            },
            nacex_gastos_manipulacion_val: {
                number: true,
                required: true
            }
        },
        messages: {
            nacex_agcli: {
                regex: conf_form_val.text7
            },
            nacex_departamentos: {
                regex: conf_form_val.text8
            }
        },
        submitHandler: function (form) {
            form.submit();
        }
    });
});

