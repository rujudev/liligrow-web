<?php
if (!defined('ABSPATH')) {
    exit(); // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 */
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :
    ?>

    <!DOCTYPE html>
    <html>
    <head>
        <title><?php _e('Nacex plugin settings', 'nacex') ?></title>

        <?php
        include_once(dirname(__FILE__) . '/../utils/log_wrapper.php');
        include_once(dirname(__FILE__) . '/../utils/constants_holder.php');
        /** DANIEL BARREIRO: 17102019 **/
        include_once(dirname(__FILE__) . '/../models/check_version.php');
        require_once(dirname(__FILE__) . '/../models/user_guide.php');
        /** /DANIEL BARREIRO: 17102019 **/
        require_once(dirname(__FILE__) . '/../views/newServices.php');
        ?>

        <!-- Stylesheet -->
        <link rel="stylesheet" type="text/css"
              href="<?php echo plugins_url('/public/css/configuration.css', __FILE__); ?>"/>

        <!-- Validation scripts -->
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/public/js/config_form_validation.js', __FILE__); ?>"></script>

        <script src="<?php echo plugins_url('/public/js/newServices.js', __FILE__); ?>"></script>

        <!-- Event handlers checking scripts -->
        <script src="<?php echo plugins_url('/public/js/config_form_event_handlers.js', __FILE__); ?>"></script>

        <!-- MD5 Javascript Library -->
        <script src="<?php echo plugins_url('/../../lib/js-md5/md5.min.js', __FILE__); ?>"></script>

        <!-- PHP Modules -->
        <script type="text/javascript">
            jQuery(document).ready(function () {
                jQuery("[name='php_modules']").click(
                    function showPHPModules() {
                        jQuery.ajax({
                            type: "POST",
                            url: "<?php echo plugins_url('/../controllers/php_modules_handler.php', __FILE__); ?>",
                            async: false,
                            beforeSend: function () {
                                jQuery('#modulosResult').html('<img src="<?php echo plugins_url('/../../images/loading.gif', __FILE__); ?>" style="width:30px">');
                            },
                            success: function (response) {
                                    // Mostramos el div
                                     jQuery("#modulosResult").toggle();
                                     jQuery("#modulosResult").html(response);
                            },
                            complete: function () {
                                let text = "<p><em>For more server information, please go to <strong>Tools -> Information -> Server</strong></em></p>";
                                jQuery("#modulosResult").append(text);
                            }
                        });
                    }
                );
                if (jQuery('#nacex_wspassword').val() == "''") {
                    jQuery('#nacex_wspassword').val("");
                }
                onchagedroplist();

                // Muestra los elementos ocultos que dependen de otros
                showDependants();

                /*// Muestra los elementos ocultos que dependen de otros
                jQuery("input[name='nacex_show_carrier_desc']").on("change", function() {
                    jQuery("tr[data-depends='nacex_show_carrier_desc']").toggle("display");
                });*/
            });

            function onchagedroplist() {
                if (document.getElementById("nacex_modelo_etiquetadora").value != 'PDF_B') {
                    jQuery('#tipopapel').value = "ETIQUETA";
                    jQuery('#tipopapel').hide();
                    jQuery('#bandeja').hide();
                } else {
                    jQuery('#tipopapel').show();
                    jQuery('#bandeja').show();
                }
            }

            function showDependants() {

                // Cogemos los campos de los que hay dependencias
                var dependencias = [];
                jQuery('tr[data-depends]').each(function () {
                    dependencias.push(jQuery(this).attr("data-depends"));
                });

                // Quitamos duplicados
                jQuery.unique(dependencias);

                // Mostramos u ocultamos las opciones de desarrollador si coincide con "SI"
                jQuery(dependencias).each(function () {
                    var dep = this;

                    // Lo miramos para cuando carga la página
                    if (jQuery("input[name='" + dep + "']:checked").val() === 'SI') jQuery("tr[data-depends='" + dep + "']").show();
                    else jQuery("tr[data-depends='" + dep + "']").hide();

                    // Lo miramos para cuando cambie
                    jQuery("input[name='" + dep + "']").on("change", function () {
                        if (this.value === 'SI') jQuery("tr[data-depends='" + dep + "']").show();
                        else jQuery("tr[data-depends='" + dep + "']").hide();
                    });
                });
            }
        </script>

    </head>

    <body>
    <!-- INFO: ANTONIO FERNANDEZ  03/10/2019: Añadimos variable nacex_wspassword a la llamada formSumbit -->
    <form id="config_form" name="config_form"
          class="config_form_nacex" style="margin: 20px; margin-left: 0" method="post"
          action="<?php echo esc_url(admin_url('admin-post.php')) ?>"
          onsubmit="formSubmit(this, '<?php echo get_option('nacex_wspassword') ?>')">
        <fieldset>
            <legend> <span class="fieldset_title">
                <?php _e('Connection settings', 'nacex') ?>
            </span>
            </legend>
            <table style="border: 0px; width:100%;">
                <tr>
                    <td class="logo-nacex-by-logista">
                        <img src="<?= plugins_url('/../../images/logos/nacex_logista.png', __FILE__) ?>" />
                    </td>

                    <td class="version">
                        <h2>Ver: <?= Version::get_ncx_version()?></h2>
                    </td>

                    <?php
                    $ug = new UserGuide();
                    $enlace_manual = 'https://www.nacex.com/pages/img/ecommerce/woocommerce/Manual%20NXWoocommerce%202.4.0%20ES.pdf';
                    ?>
                    <td style="text-align:right;">
                        <a href="<?= $enlace_manual?>" target="_blank" id="download-ncx-user-guide" style="color: #ff5100;">
                            <b>Need help?</b>
                            <br><?php _e('Download the module settings user manual', 'nacex') ?>

                            <img src="<?php echo plugins_url('/../../images/icon_pdf.png', __FILE__) ?>"/>
                        </a>
                    </td>

                </tr>

                <!-- /** DANIEL BARREIRO: 17102019 **/-->
                <!--<tr>
                    <?php $chkversion = new CheckVersion(); ?>
                    <td class="columna1"><?php _e('Plugin version', 'nacex') ?></td>
                    <td class="columna2"><b><?php echo $chkversion->check_new_version(); ?></b>
                        <p class="tip">
                            <?php _e('Current version installed.', 'nacex') ?>
                            <br>
                        </p></td>
                </tr>-->
                <!-- /** /DANIEL BARREIRO: 17102019 **/-->
                <tr style="display: none">
                    <?php update_option('nacex_url_ws', ConstantsHolder::URL_WS) ?>
                    <td class="columna1"><?php _e('URL WS:', 'nacex') ?></td>
                    <td class="columna2"><input type="text" name="nacex_url_ws"
                                                id="nacex_url_ws" size="50" disabled
                                                value="<?php echo get_option('nacex_url_ws', '') ?>">
                        <p class="tip">
                            <?php _e('Nacex Web Service URL.', 'nacex') ?>
                            <br>
                            <?php //_e('Ej: http://[servidor_nacex_webservice]/nacex_ws', 'nacex')
                            ?>
                        </p></td>
                </tr>
                <tr>
                    <td colspan="3"><p class="tipseparator"><br></p></td>
                </tr>
                <?php update_option('nacex_url_print', ConstantsHolder::URL_IONA) ?>
                <tr id="nacex_url_iona">
                    <td class="columna1"><?php _e('Print URL', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_url_print"
                                                id="nacex_url_print" size="50" disabled
                                                value="<?php echo get_option('nacex_url_print', '') ?>">
                        <p class="tip">
                            <?php _e('Host Iona\'s URL and port', 'nacex') ?>
                            <br>
                            <a href="https://www.nacex.es/files/iona/iona.zip"><?php _e('Download IONA (Label print)', 'nacex') ?></a>
                            |
                            <strong>
                                <a href="https://www.nacex.es/files/iona/Manual_ioNA.pdf"
                                   target="_blank"><?php _e('Installation manual', 'nacex') ?></a>
                            </strong>
                        </p></td>
                </tr>
                <td class="columna1"><?php _e('Labeller model', 'nacex') ?>:</td>
                <td class="columna2"><select style="width: 335px;"
                                             name="nacex_modelo_etiquetadora" id="nacex_modelo_etiquetadora"
                                             onchange="onchagedroplist();">
                        <option disabled="disabled" selected></option>
                        <optgroup>
                            <?php
                            $mod = get_option('nacex_modelo_etiquetadora');
                            foreach (ConstantsHolder::MODIMP as $m) {
                                ?>
                                <option value="<?php echo $m; ?>"
                                        <?php
                                        if ($mod !== false && $m == $mod) {
                                            echo 'selected';
                                        }
                                        ?>>
                                        <?php
                                        // Si no son PDF, les quitamos el _B
                                        if (strpos($m, 'PDF') === false) echo str_replace('_B', '', $m);
                                        else echo 'LASER';

                                        ?>
                                </option>
                                <?php
                            }
                            ?>
                        </optgroup>
                    </select>
                    <p class="tip"><?php _e('Labeller model', 'nacex') ?></p>
                </td>
                </tr>
                <tr id="tipopapel">
                    <td class="columna1"><?php _e('Paper format', 'nacex') ?>:</td>
                    <td class="columna2"><select style="width: 335px;"
                                                 name="nacex_etiqueta_laser_a6" id="nacex_etiqueta_laser_a6">
                            <optgroup>
                                <?php
                                $eti = get_option('nacex_etiqueta_laser_a6');
                                foreach (ConstantsHolder::ETIQUETA_A6 as $e) {
                                    ?>
                                    <option value="<?php echo $e; ?>"
                                        <?php
                                        if ($eti !== false && $e == $eti) {
                                            echo 'selected';
                                        }
                                        ?>>
                                        <?php echo $e ?>
                                    </option>
                                    <?php
                                }
                                ?>
                            </optgroup>
                        </select>
                        <p class="tip"><?php _e('Paper format', 'nacex') ?>. LASER = A4, Resto: ETIQUETA.</p>
                    </td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Printer', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_impresora"
                                                id="nacex_impresora" size="50"
                                                value="<?php echo get_option('nacex_impresora', '') ?>">
                        <p class="tip">
                            <?php _e('Physical printer name', 'nacex') ?>.
                            <br>
                            <?php _e('Ex:', 'nacex') ?> Kyocera FS-1350DN KX
                        </p></td>
                </tr>
                <tr id="bandeja">
                    <td class="columna1"><?php _e('Tray', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_print_tray"
                                                id="nacex_print_tray" size="50"
                                                value="<?php echo get_option('nacex_print_tray', '') ?>">
                        <p class="tip">
                            <?php _e('Printer tray', 'nacex') ?>
                        </p></td>
                </tr>
                    <!-- Esta comentado ya que ahora redirigimos el punto nacexshop directamente a la web de nacex -->
<!--                <tr>-->
<!--                    <td class="columna1">--><?php //_e('Google Maps API', 'nacex') ?><!--:</td>-->
<!--                    <td class="columna2"><input type="text" name="nacex_google_api"-->
<!--                                                id="nacex_google_api" size="50"-->
<!--                                                value="--><?php //echo get_option('nacex_google_api', '') ?><!--">-->
<!--                        <p class="tip">-->
<!--                            --><?php //_e('Google Maps API Key.', 'nacex') ?>
<!--                        </p></td>-->
<!--                </tr>-->
                <tr>
                    <td class="columna1"><?php _e('Web Service user', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_wsusername"
                                                id="nacex_wsusername" size="50"
                                                value="<?php echo get_option('nacex_wsusername', '') ?>">
                        <p class="tip">
                            <?php _e('Web Service user', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Web Service password', 'nacex') ?>:</td>
                    <td class="columna2">
                        <div id="nacex_wspassword_container"
                             onclick="javascript:passwordClick()">
                            <input type="password" name="nacex_wspassword"
                                   id="nacex_wspassword"
                                   onblur="javascript:passwordBlur(<?php echo __('Click to change password', 'nacex') ?>)"
                                   size="50" value="<?php echo get_option('nacex_wspassword', '') ?>"
                                <?php
                                /*$password = get_option('nacex_wspassword');
                                if ($password) {
                                    /** DANIEL BARREIRO: 30082019 - modificar disabel por readonly */
                                //echo 'readonly placeholder="' . __('Pulse para cambiar contraseña', 'nacex') . '"';
                                /** /DANIEL BARREIRO: 30082019 */
                                //}
                                /** INFO: Inicializamos el campo contraseña con el valor de BB.DD */
                                ?>>

                        </div>
                        <p class="tip">
                            <?php _e('NACEX account password', 'nacex') ?>
                        </p>
                    </td>
                </tr>
                <!-- INFO: Coge el valor del formulario -->
                <tr>
                    <td class="columna1">
                        <input style="cursor: pointer; padding: 7px; width: 250px;text-align: center; font-weight: 400; margin: 10px;" type="button"
                               name="check_ws_connection" id="check_ws_connection"
                               value="<?php _e('Check Web Service connection', 'nacex') ?>"
                               onclick="javascript:checkConnection(
                                       '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                                       '<?php echo plugins_url('/../../images/loading.gif', __FILE__) ?>',
                                       document.getElementById('nacex_wspassword').value,
                                       '<?php echo get_option('nacex_wspassword', '') ?>',
                                       '<?php _e('You must select an origin country', 'nacex') ?>'
                                       )"/>
                    </td>
                    <td class="columna2">
                        <div id="connectionResult" style="text-align: center"></div>
                    </td>
                </tr>
                <tr>
                    <td class="columna1">
                        <input
                                style="cursor: pointer; padding: 7px; width: 250px; text-align: center; margin: 10px; font-weight: 400;" type="button"
                                name="php_modules" id="php_modules"
                                value="<?php _e('PHP Modules', 'nacex') ?>"/>
                    </td>
                    <td class="columna2">
                        <div id="modulosResult" class="updated notice" style="text-align: center; display: none;"></div>
                    </td>
                </tr>
            </table>
        </fieldset>

        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span
                        class="fieldset_title"><?php _e('Subscriber settings', 'nacex') ?></span>
            </legend>
            <table style="border: 0px">
                <tr>
                    <td class="columna1"><?php _e('Agencies/Customers', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_agcli"
                                                id="nacex_agcli" size="50"
                                                value="<?php echo get_option('nacex_agcli', '') ?>">
                        <p class="tip">
                            <?php _e('Comma separated agency/customer codes', 'nacex') ?>
                            <br>
                            <?php _e('Ex:', 'nacex') ?> 1234/01234,4321/04321
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Customer departaments', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_departamentos"
                                                id="nacex_departamentos" size="50"
                                                value="<?php echo get_option('nacex_departamentos', '') ?>">
                        <p class="tip">
                            <?php _e('Comma separated customer departaments. The first one will be used as default', 'nacex') ?>
                            <br>
                            <?php _e('Ex:', 'nacex') ?> DEPT1,2DEPARTAMENTO
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Shipment pick up country', 'nacex') ?>:</td>
                    <td class="columna2"><select style="width: 335px;"
                                                 name="nacex_pais_recogida" id="nacex_pais_recogida">
                            <option disabled="disabled" selected></option>
                                <?php
                                $pais = get_option('nacex_pais_recogida');
                                foreach (ConstantsHolder::PAISES as $p) {
                                    ?>
                                    <option value="<?php echo $p; ?>"
                                        <?php
                                        if ($pais !== false && $p == $pais) {
                                            echo 'selected';
                                        }
                                        ?>>
                                        <?php echo $p ?>
                                    </option>
                                    <?php
                                }
                                ?>
                        </select>
                        <p class="tip"><?php _e('Shipment pick up country', 'nacex') ?></p>
                    </td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Shipment pick up postcode', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_cprec"
                                                id="nacex_cprec" size="50"
                                                value="<?php echo get_option('nacex_cprec', '') ?>">
                        <p class="tip">
                            <?php _e('Pick up postcode or shipment order origin necessary to calculate shipping cost or service estimation for applying to shipping cost', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Show expedition status in frontend', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio"
                                                name="nacex_show_f_expe_state" id="nacex_show_f_expe_state_si"
                                                value="SI"
                            <?php echo get_option('nacex_show_f_expe_state') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_show_f_expe_state"
                                    id="nacex_show_f_expe_state_no" value="NO"
							<?php echo get_option('nacex_show_f_expe_state') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('Show expedition status in frontend when customer see his/her order details', 'nacex') ?>
                        </p></td>
                </tr>

                <tr>
                    <td class="columna1"><?php _e('Enable return labels service (Service 44)?', 'nacex') ?>:</td>
                    <td class="columna2">
                        <input type="radio" name="nacex_servicio44" id="nacex_servicio44_si" value="SI"
                        <?php echo get_option('Nacex_Servicio44') === 'SI' ? 'checked="checked"' : '' ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;">
                            <input type="radio" name="nacex_servicio44" id="nacex_servicio44_no" value="NO"
							<?php if (get_option('Nacex_Servicio44') === 'NO') {
                                echo 'checked="checked"';
                            } elseif(get_option('Nacex_Servicio44') === 'SI'){
                                echo '';
                            } else {
                                echo 'checked="checked"';
                            } ?>>
	                    <?php _e('No', 'nacex') ?>
                            <p class="tip">
                            <?php _e('Customers won\'t be able to print the return label from frontend account. The generated return labels will be removed after 7 days.', 'nacex') ?>
                        </p>
                    </span>
                    </td>
                </tr>

                <tr>
                    <td class="columna1"><?php _e('Expeditions cron background syncro?', 'nacex') ?>:</td>
                    <td class="columna2">
                        <input type="radio" name="nacex_background_syncro" id="nacex_background_syncro_si" value="SI"
                            <?php echo get_option('nacex_background_syncro') === 'SI' ? 'checked="checked"' : '' ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;">
                            <input type="radio" name="nacex_background_syncro" id="nacex_background_syncro_no"
                                   value="NO"
							<?php if (get_option('nacex_background_syncro') === 'NO') {
                                echo 'checked="checked"';
                            } elseif (get_option('nacex_background_syncro') === 'SI') {
                                echo '';
                            } else {
                                echo 'checked="checked"';
                            } ?>>
	                        <?php _e('No', 'nacex') ?>
                        </span>
                        <p class="tip">
                            <?php _e('It will sync every 4 hours by default', 'nacex') ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Install and initialize zones', 'nacex') ?>:</td>
                    <td class="columna2" style="height: 30px;">
                        <div class="notice nacex-warning">
                            <span class="dashicons dashicons-warning nacex-warning-icon"></span>
                            <p><?php _e('If you activate this option <strong>all the current carriers and zones configuration will be overwritten</strong>.<br>Please, check and reassign necessary values after click the button if convenient.', 'nacex') ?>
                            </p>
                        </div>
                        <input
                            style="cursor: pointer; padding: 7px; width: 250px;" type="button"
                                name="init_zones" id="init_zones"
                                value="<?php _e('Initialize zones', 'nacex') ?>"
                                onclick="javascript:initZones(
                                        '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                                        '<?php echo plugins_url('/../../images/loading.gif', __FILE__) ?>'
                                        )"/>
                        <div id="initZones"></div>
                        <p class="tip">
                            <?php _e('Install the zones Nacex uses by default and initializes them', 'nacex') ?>
                        </p>
                    </td>
                </tr>
            </table>
        </fieldset>

        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span
                        class="fieldset_title"><?php _e('Nacex Standard services', 'nacex') ?></span>
            </legend>
            <?php $newServices = new newServices(); ?>
            <table>
                <td class="columna1"><?php _e('Standard service types', 'nacex') ?>:</td>
                <td class="columna2"><select multiple="multiple"
                                             style="width: 335px; height: 110px"
                                             name="nacex_available_tip_ser[]" id="nacex_available_tip_ser"
                                             onclick="javascript:defaultServiceSelector(
                                        'nacex_available_tip_ser',
                                        'nacex_default_tip_ser_sel')">
                        <option value="none" selected style="opacity: 0.7;">
                            <?php _e('Standard service types', 'nacex') ?>
                        </option>
                        <?php
                        $nats_sel_serv = get_option('nacex_available_tip_ser');
                        foreach (ConstantsHolder::getServiciosNacex() as $serv => $value) {
                            $servname = $value["nombre"] ?? '';
                            $servdesc = $value["descripcion"] ?? '';
                            ?>
                            <option value="<?php echo $serv; ?>"
                                <?php
                                if ($nats_sel_serv !== false && in_array($serv, $nats_sel_serv)) {
                                    echo 'selected';
                                }
                                ?>>
                                <?php echo $serv . ' - ' . $servname ?>
                            </option>
                            <?php
                        }
                        ?>
                    </select>
                    <p class="tip">
                        <?php _e('Available service types (multiselection)', 'nacex') ?>
                    </p></td>
                <td class="columna3">
                    <?php
                    $newServices->printNewServiceButtons('Std');
                    $newServices->printAddNewService('Std');
                    $newServices->printRemoveNewService('Std');
                    $newServices->printEditNewService('Std');
                    ?>
                </td>
                </tr>
            </table>
        </fieldset>
        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span
                        class="fieldset_title"><?php _e('NacexShop services', 'nacex') ?></span>
            </legend>
            <table style="border: 0px">
                <tr>
                    <td class="columna1"><?php _e('NacexShop service types', 'nacex') ?>:</td>
                    <td class="columna2"><select multiple="multiple"
                                                 style="width: 335px;" name="nacex_available_tip_nxshop_ser[]"
                                                 id="nacex_available_tip_nxshop_ser"
                                                 onclick="javascript:defaultServiceSelector(
                                        'nacex_available_tip_nxshop_ser',
                                        'nacex_default_tip_nxshop_ser_sel')">
                            <option value="none" selected style="opacity: 0.7;">
                                <?php _e('NacexShop service types', 'nacex') ?>
                            </option>
                            <?php
                            $natnss_sel_serv = get_option('nacex_available_tip_nxshop_ser');
                            foreach (ConstantsHolder::getServiciosNacexShop() as $serv => $value) {
                                $servname = $value["nombre"]?? '';
                                $servdesc = $value["descripcion"]?? '';
                                ?>
                                <option value="<?php echo $serv; ?>"
                                    <?php
                                    if ($natnss_sel_serv !== false && in_array($serv, $natnss_sel_serv)) {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $serv . ' - ' . $servname ?>
                                </option>
                                <?php
                            }
                            ?>
                        </select>
                        <p class="tip">
                            <?php _e('Available service types (multiselection)', 'nacex') ?>
                        </p></td>
                    <td class="columna3">
                        <?php
                        $newServices->printNewServiceButtons('Shp');
                        $newServices->printAddNewService('Shp');
                        $newServices->printRemoveNewService('Shp');
                        $newServices->printEditNewService('Shp');
                        ?>
                    </td>
                </tr>
            </table>
        </fieldset>

        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span
                        class="fieldset_title"><?php _e('Nacex International', 'nacex') ?></span>
            </legend>
            <table style="border: 0px">
                <tr>
                    <td class="columna1"><?php _e('International service types available', 'nacex') ?>:</td>
                    <td class="columna2"><select multiple="multiple"
                                                 style="width: 335px;" name="nacex_available_tip_ser_int[]"
                                                 id="nacex_available_tip_ser_int"
                                                 onclick="javascript:defaultServiceSelector(
                                        'nacex_available_tip_ser_int',
                                        'nacex_default_tip_ser_int_sel')">
                            <option value="none" selected style="opacity: 0.7;">
                                <?php _e('International service types', 'nacex') ?>
                            </option>
                            <?php
                            $natsi_sel_serv = get_option('nacex_available_tip_ser_int');
                            foreach (ConstantsHolder::getServiciosNacexInt() as $serv => $value) {
                                $servname = $value["nombre"];
                                $servdesc = $value["descripcion"];
                                ?>
                                <option value="<?php echo $serv; ?>"
                                    <?php
                                    if ($natsi_sel_serv !== false && in_array($serv, $natsi_sel_serv)) {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $serv . ' - ' . $servname ?>
                                </option>
                                <?php
                            }
                            ?>
                        </select>
                        <p class="tip">
                            <?php _e('Available service types (multiselection)', 'nacex') ?>
                        </p></td>
                </tr>

            </table>
        </fieldset>

        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span
                        class="fieldset_title"><?php _e('Backend form', 'nacex') ?></span>
            </legend>
            <table style="border: 0px">
                <tr>
                    <td class="columna1"><?php _e('Selecciona los roles con permisos:', 'nacex') ?></td>
                    <td class="columna2"><select multiple="multiple"
                                                 style="width: 335px; height: 100px;" name="nacex_available_roles[]"
                                                 id="nacex_available_roles">
                            <option value="none" selected style="opacity: 0.7;">
                                <?php _e('Roles predeterminados de Wordpress', 'nacex') ?>
                            </option>
                            <?php
                            global $wp_roles;
                            $all_roles = $wp_roles->get_names();
                            $role_options = get_option('nacex_available_roles');
                            foreach ($all_roles as $rol) {
                                if ($rol != 'Administrator' && $rol != 'Author' && $rol != 'Contributor' && $rol != 'Subscriber' && $rol != 'Customer'){
                                    ?>
                                    <option value="<?php echo $rol; ?>"
                                        <?php
                                        if ($role_options !== false && in_array($rol, $role_options)) {
                                            echo 'selected';
                                        }
                                        ?>>
                                        <?php echo $rol ?>
                                    </option>
                                    <?php
                                }
                            }
                            ?>
                        </select>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Update order status on printing label', 'nacex') ?>:</td>
                    <td class="columna2"><select style="width: 335px;" name="nacex_cambiar_estado_imprimir">
                            <option disabled="disabled" selected="selected"></option>
                            <?php
                            $sel_cambiar = get_option('nacex_cambiar_estado_imprimir');
                            $estados = wc_get_order_statuses();
                            array_push($estados, "NONE");
                            foreach ($estados as $estado) {
                                ?>
                                <option value="<?php echo $estado; ?>"
                                    <?php
                                    if ($sel_cambiar !== false && $estado == $sel_cambiar) {
                                        echo 'selected';
                                    } elseif ($sel_cambiar == false && $estado == "NONE") {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $estado ?>
                                </option>
                                <?php
                            }
                            ?>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Update order status on cancel expedition', 'nacex') ?>:</td>
                    <td class="columna2"><select style="width: 335px;" name="nacex_cambiar_estado_cancelar">
                            <option disabled="disabled" selected="selected"></option>
                            <?php
                            $sel_cambiar = get_option('nacex_cambiar_estado_cancelar');
                            $estados = wc_get_order_statuses();
                            array_push($estados, "NONE");
                            foreach ($estados as $estado) {
                                ?>
                                <option value="<?php echo $estado; ?>"
                                    <?php
                                    if ($sel_cambiar !== false && $estado == $sel_cambiar) {
                                        echo 'selected';
                                    } elseif ($sel_cambiar == false && $estado == "NONE") {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $estado ?>
                                </option>
                                <?php
                            }
                            ?>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Update order status on documenting expedition', 'nacex') ?>:</td>
                    <td class="columna2"><select style="width: 335px;" name="nacex_cambiar_estado_generar">
                            <option disabled="disabled" selected="selected"></option>
                            <?php
                            $sel_cambiar = get_option('nacex_cambiar_estado_generar');
                            $estados = wc_get_order_statuses();
                            array_push($estados, "NONE");
                            foreach ($estados as $estado) {
                                ?>
                                <option value="<?php echo $estado; ?>"
                                    <?php
                                    if ($sel_cambiar !== false && $estado == $sel_cambiar) {
                                        echo 'selected';
                                    } elseif ($sel_cambiar == false && $estado == "NONE") {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $estado ?>
                                </option>
                                <?php
                            }
                            ?>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Update order status when shipment is delivered', 'nacex') ?>:</td>
                    <td class="columna2"><select style="width: 335px;" name="nacex_cambiar_estado_ok">
                            <option disabled="disabled" selected="selected"></option>
                            <?php
                            $sel_cambiar = get_option('nacex_cambiar_estado_ok');
                            $estados = wc_get_order_statuses();
                            array_push($estados, "NONE");
                            foreach ($estados as $estado) {
                                ?>
                                <option value="<?php echo $estado; ?>"
                                    <?php
                                    if ($sel_cambiar !== false && $estado == $sel_cambiar) {
                                        echo 'selected';
                                    } elseif ($sel_cambiar == false && $estado == "NONE") {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $estado ?>
                                </option>
                                <?php
                            }
                            ?>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Default Charge Type', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_tip_cob"
                                                id="nacex_tip_cob_o" value="O"
                            <?php echo get_option('nacex_tip_cob') === 'O' ? 'checked="checked"' : ''; ?>>
                        <?php _e('O - Origen', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_cob" id="nacex_tip_cob_d" value="D"
							<?php echo get_option('nacex_tip_cob') === 'D' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('D - Destino', 'nacex') ?>
                    </span> <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_cob" id="nacex_tip_cob_t" value="T"
							<?php echo get_option('nacex_tip_cob') === 'T' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('T - Tercera', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <span style="color: blue; font-weight: bold;">
                            <?php _e('In International shipping ONLY available in ORIGIN', 'nacex') ?>
                        </span><br>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Cash on delivery modules', 'nacex') ?>:</td>
                    <td class="columna2"><select multiple="multiple"
                                                 style="width: 335px; height: 110px"
                                                 name="nacex_modulos_reembolso[]" id="nacex_modulos_reembolso">
                            <option value="none" selected style="opacity: 0.7;">
                                <?php _e('Cash on delivery modules', 'nacex') ?>
                            </option>
                            <?php
                            try {
                                $modulos = get_option('nacex_modulos_reembolso');
                                foreach (WC()->payment_gateways->payment_gateways as $method) {
                                    if ($method->enabled == 'yes') {
                                        ?>
                                        <option
                                                value="<?php echo $method->id; ?>"
                                            <?php
                                            if ($modulos !== false && in_array($method->id, $modulos)) {
                                                echo 'selected';
                                            }
                                            ?>>
                                            <?php echo $method->title; ?>
                                        </option>
                                        <?php
                                    }
                                }
                            } catch (Exception $e) {
                                $this->log->write_log("Error: " . $e);
                                try {
                                    $this->log->write_log(var_dump(WC()->payment_gateways));
                                    $this->log->write_log(var_dump(WC()->payment_gateways->get_available_payment_gateways()));
                                } catch (Exception $e2) {
                                }
                            }

                            // var_dump(WC()->payment_gateways);
                            ?>
                        </select>
                        <p class="tip">
                            <?php _e('Select cash on delivery payment modules enabled. For multiple selection press Ctrl + click', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Default refund type', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_tip_ree"
                                                id="nacex_tip_ree_o" value="O"
                            <?php echo get_option('nacex_tip_ree') === 'O' ? 'checked="checked"' : ''; ?>>
                        <?php _e('O - Origen', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_ree" id="nacex_tip_ree_d" value="D"
							<?php echo get_option('nacex_tip_ree') === 'D' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('D - Destino', 'nacex') ?>
                    </span> <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_ree" id="nacex_tip_ree_t" value="T"
							<?php echo get_option('nacex_tip_ree') === 'T' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('T - Tercera', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <span style="color: blue; font-weight: bold;">
                            <?php _e('In Internacional shipping REFUND is NOT available', 'nacex') ?>
                        </span>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Default shipment type', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_tip_env"
                                                id="nacex_tip_env_0" value="0"
                            <?php echo get_option('nacex_tip_env') === '0' ? 'checked="checked"' : ''; ?>>
                        <?php _e('0 - DOCS', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_env" id="nacex_tip_env_1" value="1"
							<?php echo get_option('nacex_tip_env') === '1' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('1 - BAG', 'nacex') ?>
                    </span> <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_env" id="nacex_tip_env_2" value="2"
							<?php echo get_option('nacex_tip_env') === '2' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('2 - PAQ', 'nacex') ?>
                    </span>
                        <p class="tip"><?php _e('Shipment type for Spain, Portugal and Andorra', 'nacex') ?></p>
                    </td>
                </tr>
                <tr>
                    <td class="columna1"></td>
                    <td class="columna2"><input type="radio" name="nacex_tip_env_int"
                                                id="nacex_tip_env_int_m" value="M"
                            <?php echo get_option('nacex_tip_env_int') === 'M' ? 'checked="checked"' : ''; ?>>
                        <?php _e('M - MUESTRAS', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_env_int" id="nacex_tip_env_int_d"
                                    value="D"
							<?php echo get_option('nacex_tip_env_int') === 'D' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('D - DOCUMENTOS', 'nacex') ?>
                    </span>
                        <p class="tip"><?php _e('Rest of Europe', 'nacex') ?></p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Add Additional Instructions to label', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_inst_pers"
                                                id="nacex_inst_pers_si" value="SI"
                            <?php echo get_option('nacex_inst_pers') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_inst_pers" id="nacex_inst_pers_no" value="NO"
                                <?php echo get_option('nacex_inst_pers') === 'NO' ? 'checked="checked"' : ''; ?>>
                            <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('It allows adding instructions to shipment by additional instructions', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Report quantity and reference in Additional Instructions', 'nacex') ?>
                        :
                    </td>
                    <td class="columna2"><input type="radio" name="nacex_ins_adi_q_r"
                                                id="nacex_ins_adi_q_r_si" value="SI"
                            <?php echo get_option('nacex_ins_adi_q_r') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_ins_adi_q_r" id="nacex_ins_adi_q_r_no" value="NO"
							<?php echo get_option('nacex_ins_adi_q_r') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('Report product quantity in the order and its references. They will be added in Additional Instructions field', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Additional Instructions text', 'nacex') ?>:</td>
                    <td class="columna2"><textarea name="nacex_inst_adic"
                                                   id="nacex_inst_adic" rows="6" cols="50"
                                                   maxlength="600"><?php echo get_option('nacex_inst_adic') ?></textarea>
                        <p class="tip">
                            <?php _e('Additional Instructions content that will be added on generating all shipments by default', 'nacex') ?>
                            <br>
                            <?php _e('It can be a plain text or a filename located in', 'nacex') ?>
                            <i><?php echo str_replace("\\", "/", ABSPATH) . "wp-content/plugins/nacex/includes/" ?></i> <?php _e('that contains a PHP script', 'nacex') ?>
                            <br>
                            <?php _e('Max. size: 600 chars.', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <!-- antes nacex_obs -->
                    <td class="columna1"><?php _e('Observations text', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" id="nacex_custom_obs"
                                                name="nacex_custom_obs" size="50" maxlength="76"
                            <?php echo "value='" . get_option('nacex_custom_obs', '') . "'"; ?> />
                        <p class="tip">
                            <?php _e('Observations content that will be added on generating all shipments by default', 'nacex') ?>
                            <br>
                            <?php _e('It can be a plain text or a filename located in', 'nacex') ?>
                            <i><?php echo str_replace("\\", "/", ABSPATH) . "wp-content/plugins/nacex/includes/" ?></i> <?php _e('that contains a PHP script', 'nacex') ?>
                            <br>
                            <?php _e('Max. size: 76 chars.', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Customer feedback capture', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_comentarios_cli_sino"
                                                id="nacex_comentarios_cli_sino_si" value="SI"
                            <?php echo get_option('nacex_comentarios_cli_sino') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_comentarios_cli_sino" id="nacex_comentarios_cli_sino_no"
                                    value="NO"
							<?php echo get_option('nacex_comentarios_cli_sino') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('If the field Observations text is empty, feedback is added to observations and all the text that exceeds 76 characters is filled in additional instructions. If observation text field is filled, feedback goes into additional instructions.', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Default Return shipment', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_ret"
                                                id="nacex_ret_si" value="SI"
                            <?php echo get_option('nacex_ret') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_ret" id="nacex_ret_no" value="NO"
							<?php echo get_option('nacex_ret') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <span style="color: blue; font-weight: bold;">
                            <?php _e('In International shipments is NOT available management RETURN shipments', 'nacex') ?>
                        </span>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Custom reference', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_ref_pers"
                                                id="nacex_ref_pers_si" value="SI"
                                                onclick="javascript:radioButtonCheck('nacex_ref_pers', '_no')"
                            <?php echo get_option('nacex_ref_pers') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_ref_pers" id="nacex_ref_pers_no"
                                    value="NO"
                                    onclick="javascript:radioButtonCheck('nacex_ref_pers', '_no')"
							<?php echo get_option('nacex_ref_pers') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('The reference is composed by a custom prefix and an ID (order id). Reference must have 20 digit max.', 'nacex') ?>
                        </p></td>
                </tr>
                <tr id="nacex_ref_pers"
                    style="display: <?php echo get_option('nacex_ref_pers') === 'SI' ? '' : 'none'; ?>;">
                    <td class="columna1"><?php _e('Custom reference prefix', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text"
                                                name="nacex_ref_pers_prefijo" id="nacex_ref_pers_prefijo"
                                                size="50"
                                                value="<?php echo get_option('nacex_ref_pers_prefijo', '') ?>">
                        <p class="tip">
                            <?php _e('Shipment reference prefix. It doesn\'t have to contain blank spaces nor special chars.', 'nacex') ?>
                            <br>
                            <?php _e('Ex:', 'nacex') ?> NACEX_
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Default insurance type', 'nacex') ?>:</td>
                    <td class="columna2"><select style="width: 335px;"
                                                 name="nacex_default_tip_seg">
                            <option disabled="disabled" selected="selected"></option>
                            <?php
                            $sel_seg = get_option('nacex_default_tip_seg');
                            foreach (ConstantsHolder::SEGUROS as $seg => $value) {
                                $segname = $value["nombre"];
                                $segdesc = $value["descripcion"];
                                ?>
                                <option value="<?php echo $seg; ?>"
                                    <?php
                                    if ($sel_seg !== false && $seg == $sel_seg) {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $segname ?>
                                </option>
                                <?php
                            }
                            ?>
                        </select>
                        <p class="tip"><?php _e('Default insurance type', 'nacex') ?></p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Default insured amount', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text"
                                                name="nacex_default_imp_seg" id="nacex_default_imp_seg" size="50"
                                                value="<?php echo get_option('nacex_default_imp_seg', '') ?>">
                        <p class="tip"><?php _e('Default insured amount', 'nacex') ?> (€)</p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Default prealert type', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_tip_preal"
                                                id="nacex_tip_preal_n" value="N"
                                                onclick="javascript:prealertaCheck()"
                            <?php echo get_option('nacex_tip_preal') === 'N' ? 'checked="checked"' : ''; ?>>
                        <?php _e('No prealert', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_preal" id="nacex_tip_preal_s"
                                    value="S" onclick="javascript:prealertaCheck()"
							<?php echo get_option('nacex_tip_preal') === 'S' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('SMS', 'nacex') ?>
                    </span> <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_tip_preal" id="nacex_tip_preal_e"
                                    value="E" onclick="javascript:prealertaCheck()"
							<?php echo get_option('nacex_tip_preal') === 'E' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('E-mail', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('All orders will be generated with selected prealert', 'nacex') ?>
                        </p></td>
                </tr>
                <tr id="nacex_mod_preal"
                    style="display: <?php echo get_option('nacex_tip_preal') === 'N' || !get_option('nacex_tip_preal') ? 'none' : ''; ?>;">
                    <td class="columna1"><?php _e('Default prealert mode', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_mod_preal"
                                                id="nacex_mod_preal_s" value="S"
                                                onclick="javascript:modPrealCheck()"
                            <?php echo get_option('nacex_mod_preal') === 'S' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Standard', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_mod_preal" id="nacex_mod_preal_p"
                                    value="P" onclick="javascript:modPrealCheck()"
							<?php echo get_option('nacex_mod_preal') === 'P' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('Plus', 'nacex') ?>
                    </span> <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_mod_preal" id="nacex_mod_preal_r"
                                    value="R" onclick="javascript:modPrealCheck()"
							<?php echo get_option('nacex_mod_preal') === 'R' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('Reparto', 'nacex') ?>
                    </span> <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_mod_preal" id="nacex_mod_preal_e"
                                    value="E" onclick="javascript:modPrealCheck()"
							<?php echo get_option('nacex_mod_preal') === 'E' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('Reparto Plus', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('Type of message to send:', 'nacex') ?><br>
                            &nbsp;&nbsp;- <?php _e('Standard: Basic alert message', 'nacex') ?><br>
                            &nbsp;&nbsp;- <?php _e('Plus: "Standard" message type with added text', 'nacex') ?><br>
                            &nbsp;&nbsp;- <?php _e('Reparto: "Standard" message type sent when package arrives to destiny agency', 'nacex') ?>
                            <br>
                            &nbsp;&nbsp;- <?php _e('Reparto Plus: "Reparto" message type with added text', 'nacex') ?>
                        </p></td>
                </tr>
                <tr id="nacex_preal_plus_msg" style="display: <?php
                $nacex_tip_preal = get_option('nacex_tip_preal');
                if ($nacex_tip_preal === 'N' || !$nacex_tip_preal) {
                    echo 'none';
                } else {
                    $nacex_mod_preal = get_option('nacex_mod_preal');
                    if ($nacex_mod_preal === 'S' || $nacex_mod_preal === 'R' || !$nacex_mod_preal) {
                        echo 'none';
                    }
                }
                ?>;">
                    <td class="columna1"><?php _e('Prealert Plus message', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_preal_plus_txt"
                                                id="nacex_preal_plus_txt" size="50"
                                                value="<?php echo get_option('nacex_preal_plus_txt', '') ?>">
                        <p class="tip"><?php _e('Additional prealert text. Max. 720 chars.', 'nacex') ?></p>
                    </td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Shipping packages', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_bultos"
                                                id="nacex_bultos_c" value="C"
                                                onclick="radioButtonCheck('nacex_bultos', '_c')"
                            <?php echo get_option('nacex_bultos') === 'C' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Cart items', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_bultos" id="nacex_bultos_f" value="F"
                                    onclick="radioButtonCheck('nacex_bultos', '_c')"
							<?php echo get_option('nacex_bultos') === 'F' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('Fixed packages', 'nacex') ?>
                    </span>
                        <p class="tip"><?php _e('Way to calculate shipping packages number.', 'nacex') ?></p>
                    </td>
                </tr>
                <tr id="nacex_bultos" style="display: <?php echo get_option('nacex_bultos') === 'F' ? '' : 'none'; ?>;">
                    <td class="columna1"><?php _e('Fixed shipping packages', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_bultos_numero"
                                                id="nacex_bultos_numero" size="50"
                                                value="<?php echo get_option('nacex_bultos_numero', '') ?>">
                        <p class="tip"><?php _e('Put shipping packages number for all shipments', 'nacex') ?></p>
                    </td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Shipping weight', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_peso"
                                                id="nacex_peso_c" value="C"
                                                onclick="radioButtonCheck('nacex_peso', '_c')"
                            <?php echo get_option('nacex_peso') === 'C' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Cart items', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_peso" id="nacex_peso_f" value="F"
                                    onclick="radioButtonCheck('nacex_peso', '_c')"
							<?php echo get_option('nacex_peso') === 'F' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('Fixed weight', 'nacex') ?>
                    </span>
                        <p class="tip"><?php _e('Way to calculate shipping weight.', 'nacex') ?></p>
                    </td>
                </tr>
                <tr id="nacex_peso" style="display: <?php echo get_option('nacex_peso') === 'F' ? '' : 'none'; ?>;">
                    <td class="columna1"><?php _e('Fixed kilos number', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text" name="nacex_peso_numero"
                                                id="nacex_peso_numero" size="50"
                                                value="<?php echo get_option('nacex_peso_numero', '') ?>">
                        <p class="tip"><?php _e('Put weight for all shipments', 'nacex') ?></p>
                    </td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Apply handling fee', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio"
                                                name="nacex_gastos_manipulacion" id="nacex_gastos_manipulacion_si"
                                                value="SI"
                                                onclick="radioButtonCheck('nacex_gastos_manipulacion', '_no')"
                            <?php echo get_option('nacex_gastos_manipulacion') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_gastos_manipulacion"
                                    id="nacex_gastos_manipulacion_no" value="NO"
                                    onclick="radioButtonCheck('nacex_gastos_manipulacion', '_no')"
							<?php echo get_option('nacex_gastos_manipulacion') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip"><?php _e('It allows to add extra charges to shipping costs.', 'nacex') ?></p>
                    </td>
                </tr>
                <tr id="nacex_gastos_manipulacion"
                    style="display: <?php echo get_option('nacex_gastos_manipulacion') === 'SI' ? '' : 'none'; ?>;">
                    <td class="columna1"><?php _e('Handling fee', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text"
                                                name="nacex_gastos_manipulacion_val"
                                                id="nacex_gastos_manipulacion_val" size="50"
                                                value="<?php echo get_option('nacex_gastos_manipulacion_val', '') ?>">
                        <p class="tip"><?php _e('Amount added in shipping costs for handling expenses', 'nacex') ?></p>
                    </td>
                </tr>
            </table>
        </fieldset>

        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span
                        class="fieldset_title"><?php _e('Frontend form', 'nacex') ?></span>
            </legend>
            <table style="border: 0px">
                <tr>
                    <td class="columna1"><?php _e('Frontend services logo\'s width', 'nacex') ?>:</td>
                    <td class="columna2"><input type="text"
                                                name="nacex_logoservs_width" id="nacex_logoservs_width" size="1"
                                                maxLength="3"
                                                value="<?php echo get_option('nacex_logoservs_width', '') ?>"> px
                        <p class="tip">
                            <?php _e('Leave blank for original size', 'nacex') ?>
                        </p></td>
                </tr>

                <tr>
                    <td class="columna1"><?php _e('Show carrier description', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio"
                                                name="nacex_show_carrier_desc" id="nacex_show_carrier_desc_si"
                                                value="SI"
                            <?php echo get_option('nacex_show_carrier_desc') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_show_carrier_desc"
                                    id="nacex_show_carrier_desc_no" value="NO"
							<?php echo get_option('nacex_show_carrier_desc') === 'NO' ? 'checked="checked"' : ''; ?>>
	                        <?php _e('No', 'nacex') ?>
                        </span>
                    </td>
                </tr>
                <?php
                // Si se muestra la descripción, entonces que se puedan editar los logos y el color
                //if(get_option('nacex_show_carrier_desc') === 'SI') :
                ?>
                <tr data-depends="nacex_show_carrier_desc">
                    <td class="columna1"><?php _e('Nacex logo\'s pack', 'nacex') ?>:</td>
                    <td class="columna2">
                        <select name="nacex_logo_pack" id="nacex_logo_pack">
                            <?php
                            $pack = get_option('nacex_logo_pack');
                            foreach (ConstantsHolder::PACKSLOGOS as $k => $pck) {
                                ?>
                                <option value="<?php echo $k; ?>"
                                    <?php
                                    if ($pack !== false && $k == $pack) {
                                        echo 'selected';
                                    }
                                    ?>>
                                    <?php echo $pck ?>
                                </option>
                                <?php
                            }
                            ?>
                        </select>
                    </td>
                </tr>
                <tr data-depends="nacex_show_carrier_desc">
                    <td class="columna1"><?php _e('Service description color', 'nacex') ?>:</td>
                    <td class="columna2">
                        <input type="color" id="nacex_carrier_desc_color" name="nacex_carrier_desc_color"
                               value="<?php echo get_option('nacex_carrier_desc_color', '') ?>">
                        <p class="tip">
                            <?php _e('Leave blank for Nacex corporate color', 'nacex') ?>
                        </p>
                    </td>
                </tr>
                <?php //endif; // END get_option('nacex_show_carrier_desc') === SI
                ?>
                <tr>
                    <td class="columna1"><?php _e('Show 0 cost rates', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio"
                                                name="nacex_mostrar_coste0" id="nacex_mostrar_coste0_si"
                                                value="SI"
                            <?php echo get_option('nacex_mostrar_coste0') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_mostrar_coste0"
                                    id="nacex_mostrar_coste0_no" value="NO"
							<?php echo get_option('nacex_mostrar_coste0') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('It let show or hide carriers which cost is', 'nacex') ?> 0 €
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Show Generate Expedition form to 3rd party carriers', 'nacex') ?>:
                    </td>
                    <td class="columna2"><input type="radio" name="nacex_force_genform"
                                                id="nacex_force_genform_si" value="SI"
                            <?php echo get_option('nacex_force_genform') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_force_genform"
                                    id="nacex_force_genform_no" value="NO"
							<?php echo get_option('nacex_force_genform') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('Show Generate Expedition form to 3rd party carriers', 'nacex') ?>
                        </p></td>
                </tr>
            </table>
        </fieldset>

        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span class="fieldset_title"><?php _e('Debug', 'nacex') ?></span>
            </legend>
            <table style="border: 0px">
                <tr>
                    <td class="columna1"><?php _e('Enable Nacex logs', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_save_log"
                                                id="nacex_save_log_si" value="SI"
                            <?php echo get_option('nacex_save_log') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_save_log" id="nacex_save_log_no"
                                    value="NO"
							<?php echo get_option('nacex_save_log') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('Save a diary log trace in folder', 'nacex') ?>
                            plugins/nacex/log/aaaa-mm-dd-nacex.log<br>
                            <?php _e('They can see from "Nacex > See Logs" menu option', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Show runtime errors', 'nacex') ?>:</td>
                    <td class="columna2"><input type="radio" name="nacex_show_errors"
                                                id="nacex_show_errors_si" value="SI"
                            <?php echo get_option('nacex_show_errors') === 'SI' ? 'checked="checked"' : ''; ?>>
                        <?php _e('Yes', 'nacex') ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_show_errors" id="nacex_show_errors_no"
                                    value="NO"
							<?php echo get_option('nacex_show_errors') === 'NO' ? 'checked="checked"' : ''; ?>>
	                    <?php _e('No', 'nacex') ?>
                    </span>
                        <p class="tip">
                            <?php _e('For debugging purposes only when necessary.', 'nacex') ?>
                        </p></td>
                </tr>
                <tr>
                    <td class="columna1"><?php _e('Limpiar la base de datos al desactivar el plugin:', 'nacex')
                        ?></td>
                    <td class="columna2"><input type="radio" name="nacex_clean_db"
                                                id="nacex_clean_db_si" value="SI"
                            <?php echo get_option('nacex_clean_db') === 'SI' ? 'checked="checked"' : '';
                            ?>>
                        <?php _e('Yes', 'nacex')
                        ?>
                        <span style="margin-left: 20px;"> <input
                                    type="radio" name="nacex_clean_db" id="nacex_clean_db_no"
                                    value="NO"
							<?php echo get_option('nacex_clean_db') === 'NO' ? 'checked="checked"' : '';
                            ?>>
	                    <?php _e('No', 'nacex')
                        ?>
                    </span>
                        <p class="tip">
                            <?php _e('Al desactivar el plugin de Nacex, eliminar todos los datos generados de la base de datos y las zonas de envío.', 'nacex')
                            ?>
                        </p></td>
                </tr>
                <!--<tr>
                    <td class="columna1"><?php /*_e('Actualizar estado de expediciones y pedidos', 'nacex') */
                ?>:</td>
                    <td class="columna2" style="height: 30px;">
                        <div class="notice nacex-warning">
                            <span class="dashicons dashicons-warning nacex-warning-icon" style="font-size: 38px;"></span>
                            <p>Pulsando el botón se actualizarán las expediciones y los estados de los pedidos directamente en Base de Datos</p>
                        </div>

                        <select style="width: 335px;" name="nacex_ignorar_cambiar_estado">
                            <option disabled="disabled" selected="selected"></option>
                            <?php
                /*                            $sel_cambiar = get_option('nacex_ignorar_cambiar_estado');
                                            $estados = wc_get_order_statuses();
                                            array_push($estados, "NONE");
                                            foreach ($estados as $estado) {
                                                */
                ?>
                                <option value="<?php /*echo $estado; */
                ?>"
                                    <?php
                /*                                    if ($sel_cambiar !== false && $estado == $sel_cambiar) {
                                                        echo 'selected';
                                                    } elseif ($sel_cambiar == false && $estado == "NONE") {
                                                        echo 'selected';
                                                    }
                                                    */
                ?>>
                                    <?php /*echo $estado */
                ?>
                                </option>
                                <?php
                /*                            }
                                            */
                ?>
                        </select>

                        <input type="text"
                               name="last_id_pedido" id="last_id_pedido"/>

                        <input
                                style="cursor: pointer; padding: 7px;" type="button"
                                name="update_order_statuses" id="update_order_statuses"
                                value="Actualizar estados de pedidos y expediciones"
                                onclick="javascript:updateOrderStatuses(
                                        '<?php /*echo esc_url(admin_url('admin-ajax.php')) */
                ?>',
                                        '<?php /*echo plugins_url('/../../images/loading.gif', __FILE__) */
                ?>'
                                        );"/>
                        <div id="updateOrderStatuses"></div>
                        <p class="tip">Actualiza el estado de los pedidos según la configuración de estados de expediciones</p>
                    </td>
                </tr>-->
            </table>
        </fieldset><!-- /** DANIEL BARREIRO: 17102019 **/-->
        <br/>

        <fieldset>
            <legend>
                <img
                        src="<?php echo plugins_url('/../../images/logos/NACEX_logo.svg', __FILE__); ?>"
                        alt="" style="width: 75px"/> <span
                        class="fieldset_title"><?php _e('News and Updates', 'nacex') ?></span>
            </legend>
            <table style="border: 0px">
                <tr>
                    <td class="columna1"><?php _e('Feedback form sender email', 'nacex') ?>:</td>
                    <td class="columna2"><input type="email"
                                                name="nacex_feedback_sender" id="nacex_feedback_sender"
                                                value="<?php echo get_option('nacex_feedback_sender', '') ?>"/>
                        <p class="tip">
                            <?php _e('Email address from which Customer Service form will be sent.', 'nacex') ?>

                            <span style="color: blue; font-weight: bold;">
                                <strong><?php _e("If there is some SMTP plugin installed in WordPress you must fill in with the same email.", 'nacex') ?></strong>
                            </span><br>
                        </p>
                    </td>
                </tr>
            </table>
        </fieldset>
        <!-- /** /DANIEL BARREIRO: 17102019 **/-->

        <input type="hidden" name="action" value="config_form">
        <?php
        wp_nonce_field('save_config_action', 'save_config_field');
        submit_button(__('Save settings', 'nacex'), 'primary', 'submit_config');
        ?>
    </form>

    </body>
    </html>

<?php endif; ?>