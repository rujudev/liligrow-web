<?php
if (!defined('ABSPATH')) {
    exit(); // Exit if accessed directly
}
//Check Country to avoid errors with nacex_force_genform.
global $post;

$order_id = $post->ID;
$order = wc_get_order($order_id);

// Añadimos la comprobación/descarga del archivo droppoints
require_once(dirname(__FILE__) . '/../models/tratar_csv_nacexshop.php');
$csv = new tratar_csv_nacexshop();
$csv->checkFileDate();

// Añadimos la comprobación/descarga del archivo droppoints
require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
$nws = new NacexWebService();

//Check country in order to avoid to create form if the customer didn´t choose NACEX
if (($order->get_shipping_country()) == "ES" || ($order->get_shipping_country()) == "PT" || ($order->get_shipping_country()) == "AD" || ($order->get_shipping_country() == "")) {
    return;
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
        <title><?php echo __('Generate Nacex Expeditions', 'nacex') ?></title>

        <!-- Validation scripts -->
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

        <!-- Stylesheet -->
        <link rel="stylesheet" type="text/css"
              href="<?php echo plugins_url('/public/css/nacex_generate_expedition.css', __FILE__); ?>"/>

        <!-- Event handlers checking scripts -->
        <script src="<?php echo plugins_url('/public/js/nacex_international_generate_expedition_event_handlers.js', __FILE__); ?>"></script>
        <!-- INFO: ANTONIO FERNANDEZ - 06//11/2019: Incluimos libreria Misc y MessagesandLogs -->
        <script src="<?php echo plugins_url('/../views/public/js/Nacex_MessagesandLogs.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../views/public/js/Nacex_MiscLibrary.js', __FILE__); ?>"></script>

    </head>

<body>

    <?php

    $agcli = get_option('nacex_agcli');
    $servs = get_option('nacex_available_tip_ser_int', array());
    $def_serv = get_option('nacex_default_tip_ser_int', '');
    $bultos = get_option('nacex_bultos');
    $bultos_fijo = get_option('nacex_bultos_numero', '');
    $portes = get_option('nacex_tip_cob');
    $envio = get_option('nacex_tip_env_int');
    $imp_aseg = get_option('nacex_default_imp_seg', '');
    $prealerta = get_option('nacex_tip_preal');
    $preal_plus_msg = get_option('nacex_preal_plus_txt');
    $mod_prealerta = get_option('nacex_mod_preal');
    $def_cont = get_option('nacex_default_contenido');
    /** INFO: ANTONIO FERNANDEZ Y PACO PORTERO 03/09/2019: Añadimos linea para que coja nombre de facturación */
    $nom_att = $order->data['shipping']['first_name'] . " " . $order->data['shipping']['last_name'];

    $orderpm = wc_get_order($order_id);
    //Get Method ID
    foreach ($order->get_items('shipping') as $item_id => $shipping_item_obj) {
        $shipping_method_id = $shipping_item_obj->get_method_id(); // The method ID
        $shipping_method_instance_id = $shipping_item_obj->get_data()['instance_id']; // The Instance ID
    }

    $shipping_methods = WC()->shipping()->get_shipping_methods();
    //GET OPTIONS FROM SHIPPING METHOD
    foreach ($shipping_methods as $method => $shipping_item_obj) {
        if ($method == $shipping_method_id) {
//GET CONTENIDO
            //$plug_in = $shipping_item_obj->getPluginId();
            $values = get_option("woocommerce_" . $shipping_method_id . "_" . $shipping_method_instance_id . "_settings");
            $contenido_defecto = $values['contenido_defecto'];
        }
    }

    $email = $order->get_billing_email();
    $phone = $order->get_billing_phone();

    $cart_quantity = 0;
    foreach ($order->get_items() as $item_id => $item_data) {
        $cart_quantity += $item_data->get_quantity();
    }

    require_once(dirname(__FILE__) . '/../utils/service_factory.php');
    require_once(dirname(__FILE__) . '/../controllers/additional_order_information_controller.php');
    require_once(dirname(__FILE__) . '/../models/nacex_carrier_international.php');
    $aoi_ctrl = &ServiceFactory::get_instance()->get(AdditionalOrderInformationController::class);
    $customer_obs = $order->data['customer_note'];
    $nacex_obs = $aoi_ctrl->get_observations($order_id);

    // INSTRUCCIONES ADICIONALES CUSTOMIZADAS----------------------------------------------------------------------------------------
    $instrucciones = "";
    $inst_adi_pers = (get_option("NACEX_INST_PERS") == "SI");
    $inst_adi_val = get_option("NACEX_CUSTOM_INST_ADI");
    $inst_adi_conf = get_option("NACEX_INST_PERS");
    $inst_adi_cantyref = (get_option("NACEX_INS_ADI_Q_R") == "SI");

    // Cogemos también las observaciones
    $obs_def1 = '';
    $obs_def2 = '';
    $observaciones = get_option("NACEX_CUSTOM_OBS");

    // Cogemos los comentarios que ha hecho el cliente en el pedido
    $mensaje = '';
    $comentario_cli_sino = get_option("NACEX_COMENTARIOS_CLI_SINO") == "SI";

    if ($comentario_cli_sino) {
        $mensaje = utf8_decode($order->customer_message);
    }   // else implementarlo para módulo específico

    // Rellenamos campo de observaciones con el contenido que le toca
    //if ($inst_adi_pers) {
        if ($observaciones != '') {
            $obs_def1 = substr($observaciones, 0, 38);
            $obs_def2 = substr($observaciones, 38, 38);
        } elseif ($comentario_cli_sino) {    // Observaciones vacías y habilitado el coger comentarios de clientes
            $obs_def1 = substr($mensaje, 0, 38);
            $obs_def2 = substr($mensaje, 38, 38);
            $mensaje = substr($mensaje, 76);
        }
    //}

    if ($inst_adi_cantyref) {
        //Obtenemos más detalles del pedido, como el peso y las referencias
        //$productospedido = Db::getInstance()->ExecuteS('SELECT product_quantity, product_weight, product_reference FROM ' . _DB_PREFIX_ . 'order_detail where id_order = "' . $order_id . '"');
        foreach ($order->get_items() as $producto) {
            //$prodref = str_replace(";", ",", $producto['product_reference']);
            $product = wc_get_product($producto->get_product_id());
            $prodref = $product->get_sku();
            $instrucciones .= " ** " . $producto->get_quantity() . " # " . $prodref;
        }
        $instrucciones .= " ";
    }
    //if ($mensaje != '' && $inst_adi_pers) $instrucciones .= " ** " . $mensaje;

    // Quitamos obligación de instrucciones adicionales habilitado
    if ($mensaje != '') $instrucciones .= " ** " . $mensaje;
	
    /*else {
        $obs_def1 = substr($mensaje, 0, 38);
        $obs_def2 = substr($mensaje, 38, 38);
    }*/
    // Comentadas las líneas de arriba porque no tiene sentido cuando está todo deshabilitado y sólo tenemos las observaciones por defecto (no se muestran)

    //$instrucciones .= " ** " . $inst_adi_val;
    if ($instrucciones != "") $instrucciones .= " ** " . $inst_adi_val;
    elseif ($inst_adi_val) $instrucciones .= $inst_adi_val;

    if (get_option("NACEX_INST_PERS") == "NO") {
        $texto_instrucciones = $instrucciones;
    } else {
        $texto_instrucciones = $instrucciones . get_option("nacex_inst_adic");
    }

    if ($nws->check_connection($nws->get_username(), $nws->get_password())):
        ?>

        <div id="ncx_ge_container" class="form_container">

            <p style="text-align: center;">
                <img
                        src="<?php echo plugins_url('/../../images/nacex_200.png', __FILE__); ?>"
                        alt=""/>
            </p>

            <!-- Agencia/Cliente -->
            <!--		<p class="form_field field_half"> -->
            <label class="form_label" for="ncx_ge_agcli"><?php echo __('Agency/Customer', 'nacex') ?></label>
            <select class="form_input" id="ncx_ge_agcli">
                <option disabled selected hidden></option>
                <?php
                $agcli_first = true;
                foreach (explode(',', $agcli) as $ac) {
                    echo '<option' . ($agcli_first ? ' selected' : '') . '>' . $ac . '</option>';
                    $agcli_first = false;
                }
                ?>
            </select>
            <!--		</p>-->

            <!--<div class="divider"></div>-->

            <!-- Servicio -->
            <p class="form_field field_half">
                <label class="form_label" for="ncx_ge_servicio"><?php echo __('Service', 'nacex') ?></label> <select
                        class="form_input" id="ncx_ge_servicio">
                    <option disabled selected hidden></option>
                    <?php
                    foreach ($servs as $id) {
                        if (ConstantsHolder::getServiciosNacexInt()[$id]) {
                            $selected = $id == $shipping_method_id ? ' selected' : '';
                            //Ajustamos el valor del servicio
                            (ConstantsHolder::getServiciosNacexInt()[$id]['nombre'] == "EURONACEX ECONOMY") ? $valor = "G" : $valor = "H";
                            echo "<option $selected value=\"$valor\">" . ConstantsHolder::getServiciosNacexInt()[$id]['nombre'] . '</option>';
                        }
                    }
                    ?>
                </select>
            </p>

            <!-- Bultos -->
            <p class="form_field field_half">
                <label class="form_label" for="ncx_ge_bultos"><?php echo __('Packages', 'nacex') ?></label> <input
                        class="form_input" id="ncx_ge_bultos" type="number" min="0" step="1"
                    <?php

                    echo 'value="' . ($bultos === 'C' ? $cart_quantity : $bultos_fijo) . '"';
                    ?> />
            </p>

            <!-- Programar fecha de expedición -->
            <p class="form_field field_half">
                <label class="form_label" for="fecha_exp"><b><?php echo __('Expedition date', 'nacex') ?>:</b></label>
                <input type="date" id="fecha_exp" name="fecha_exp" class="form_input"
                       min="<?php echo date('Y-m-d') ?>"
                       value="<?php echo date('Y-m-d') ?>"
                       onkeydown="return false"
                       onblur="javascript:validateFutureDate(this.value)"/>
            </p>

            <!-- Contenido del envío -->
            <p class="form_field field_half">
                <label class="form_label" for="ncx_ge_contenido"><?php echo __('Shipment content', 'nacex') ?></label>
                <select class="form_input" id="ncx_ge_contenido" onchange="nacexcontenido()">
                    <option disabled selected hidden></option>
                    <?php

                    foreach (ConstantsHolder::CONTENIDOS as $c) {
                        $selected = strtoupper($contenido_defecto) === $c ? 'selected' : '';
                        echo "<option $selected>$c</option>";
                    }

                    ?>
                </select>
            </p>

            <p class="form_field field_half">
                <label class="form_label" id="tag_nacex_descripcion_contenido" for="nacex_descripcion_contenido"
                       style="visibility: hidden"><?php echo __('Content description', 'nacex') ?>:</label>
                <input type="hidden" id="nacex_descripcion_contenido" name="nacex_descripcion_contenido" value=""
                       style="width:375px; length=1 maxlength=" 38" onfocusout="descripcioncontenido()">

            </p>

            <!--<div class="divider"></div>-->

            <!-- Importe declarado -->
            <?php
            $importedeclarado = number_format($order->get_subtotal(), 2);
            ?>
            <p class="form_field field_half">
                <label class="form_label"
                       for="ncx_ge_importe_declarado"><?php echo __('Declared amount', 'nacex') ?></label>
                <input class="form_input" id="ncx_ge_importe_declarado" type="number" min="0" step="0.01"
                    <?php echo "value='$importedeclarado'" ?> />
            </p>

            <!-- Portes -->
            <p class="form_field field_half">
                <label class="form_label"><?php echo __('Charges', 'nacex') ?></label> <span class="radio_group"> <label
                            class="radio_button" for="ncx_ge_portes_o"> <input type="radio"
                                                                               name="ncx_ge_portes" id="ncx_ge_portes_o"
                                                                               value="O"
                        <?php echo $portes === 'O' ? 'checked' : ''; ?> /> <?php echo __('Origen', 'nacex') ?>
                </label> <label class="radio_button" for="ncx_ge_portes_t"> <input
                                type="radio" name="ncx_ge_portes" id="ncx_ge_portes_t" value="T"
                        <?php echo $portes === 'T' ? 'checked' : ''; ?> /> <?php echo __('Tercera', 'nacex') ?>
                </label>
                </span>
            </p>

            <!-- Envío -->
            <p class="form_field field_half">
                <label class="form_label"><?php echo __('Shipment', 'nacex') ?></label> <span
                        class="radio_group"> <label
                            class="radio_button" for="ncx_ge_envio_m"> <input type="radio"
                                                                              name="ncx_ge_envio" id="ncx_ge_envio_m"
                                                                              value="M"
                        <?php echo $envio === 'M' ? 'checked' : ''; ?> /> MUESTRA
                </label> <label class="radio_button" for="ncx_ge_envio_d"> <input
                                type="radio" name="ncx_ge_envio" id="ncx_ge_envio_d" value="D"
                        <?php echo $envio === 'D' ? 'checked' : ''; ?> /> DOCUMENTO
                </label>
                </span>
            </p>

            <!-- Seguro -->
            <p class="form_field field_half">
                <label class="form_label" for="ncx_ge_seguro"><?php echo __('Insurance', 'nacex') ?></label> <select
                        class="form_input" id="ncx_ge_seguro">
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
            </p>

            <!--<div class="divider"></div>-->

            <!-- Importe asegurado -->
            <p class="form_field field_half">
            <div style="text-align: left;">
                <label class="form_label"
                       for="ncx_ge_importe_asegurado"><?php echo __('Insured amount', 'nacex') ?></label>
                <input class="form_input" id="ncx_ge_importe_asegurado" type="number" style="width:100px" min="0"
                       step="0.01"<?php echo 'value="' . $imp_aseg . '"' ?> />
            </div>
            </p>

            <!-- Prealerta -->
            <p class="form_field">
                <label class="form_label"><?php echo __('Prealert', 'nacex') ?></label> <span class="radio_group">
                    <label class="radio_button" for="ncx_ge_prealerta_n"> <input
                                type="radio" name="ncx_ge_prealerta" id="ncx_ge_prealerta_n"
                                value="N"
                                onclick="javascript:prealertaCheck('<?php echo $email ?>', '<?php echo $phone ?>')"
                        <?php echo $prealerta === 'N' ? 'checked' : ''; ?> /> <?php echo __('No', 'nacex') ?>
                </label> <label class="radio_button" for="ncx_ge_prealerta_s"> <input
                                type="radio" name="ncx_ge_prealerta" id="ncx_ge_prealerta_s"
                                value="S"
                                onclick="javascript:prealertaCheck('<?php echo $email ?>', '<?php echo $phone ?>')"
                        <?php echo $prealerta === 'S' ? 'checked' : ''; ?> /> SMS
                </label> <label class="radio_button" for="ncx_ge_prealerta_e"> <input
                                type="radio" name="ncx_ge_prealerta" id="ncx_ge_prealerta_e"
                                value="E"
                                onclick="javascript:prealertaCheck('<?php echo $email ?>', '<?php echo $phone ?>')"
                        <?php echo $prealerta === 'E' ? 'checked' : ''; ?> /> Email
                </label>
                </span>
            </p>

            <p class="form_field" id="ncx_ge_prealerta_sms_email_container"
               style="display: <?php echo $prealerta === 'N' || !$prealerta ? 'none' : ''; ?>;">
                <input class="form_input" id="ncx_ge_prealerta_sms_email" type="text"
                       placeholder="<?php echo $prealerta === 'S' ? 'Teléfono' : 'E-mail'; ?>"
                       value="<?php echo $prealerta === 'S' ? $phone : $email; ?>"/>
            </p>

            <!-- Modo prealerta -->
            <p class="form_field" id="ncx_ge_modo_prealerta_container"
               style="display: <?php echo $prealerta === 'N' || !$prealerta ? 'none' : ''; ?>;">
                <label class="form_label"><?php echo __('Prealert mode', 'nacex') ?></label> <span
                        class="radio_group"> <label class="radio_button"
                                                    for="ncx_ge_modo_prealerta_s"> <input type="radio"
                                                                                          name="ncx_ge_modo_prealerta"
                                                                                          id="ncx_ge_modo_prealerta_s"
                                                                                          value="S"
                                                                                          onclick="javascript:modPrealCheck()"
                        <?php echo $mod_prealerta === 'S' ? 'checked' : ''; ?> /> Standard
                </label> <label class="radio_button" for="ncx_ge_modo_prealerta_p"> <input
                                type="radio" name="ncx_ge_modo_prealerta"
                                id="ncx_ge_modo_prealerta_p" value="P"
                                onclick="javascript:modPrealCheck()"
                        <?php echo $mod_prealerta === 'P' ? 'checked' : ''; ?> /> Plus
                </label> <label class="radio_button" for="ncx_ge_modo_prealerta_r"> <input
                                type="radio" name="ncx_ge_modo_prealerta"
                                id="ncx_ge_modo_prealerta_r" value="R"
                                onclick="javascript:modPrealCheck()"
                        <?php echo $mod_prealerta === 'R' ? 'checked' : ''; ?> /> Reparto
                </label> <label class="radio_button" for="ncx_ge_modo_prealerta_e"> <input
                                type="radio" name="ncx_ge_modo_prealerta"
                                id="ncx_ge_modo_prealerta_e" value="E"
                                onclick="javascript:modPrealCheck()"
                        <?php echo $mod_prealerta === 'E' ? 'checked' : ''; ?> /> Reparto
                        Plus
                </label>
                </span>
            </p>

            <p class="form_field" id="ncx_ge_prealerta_message_plus_container"
               style="display: <?php
               if ($prealerta === 'N' || !$prealerta) {
                   echo 'none';
               } else {
                   if ($mod_prealerta === 'S' || $mod_prealerta === 'R' || !$mod_prealerta) {
                       echo 'none';
                   }
               }
               ?>;">
                <input class="form_input" id="ncx_ge_prealerta_message_plus"
                       type="text" placeholder="<?php echo __('Prealert message', 'nacex') ?>"
                       value="<?php echo $preal_plus_msg ?>"/>
            </p>

            <!-- A la atención de -->
            <p class="form_field">
                <label class="form_label"
                       for="ncx_ge_atencion"><?php echo __('For the attention of', 'nacex') ?></label>
                <!-- ANTONIO FERNANDEZ Y PACO PORTERO 03/09/2019: Añadimos en el campo atencion el nombre de envio -->
                <input class="form_input" id="ncx_ge_atencion" type="text"
                       maxlength="60"
                    <?php echo "value='$nom_att'" ?> />
            </p>

            <!-- Observaciones -->
            <?php //$textoObs = !is_null($customer_obs) && $customer_obs != '' ? $customer_obs . ' / ' . $nacex_obs : $nacex_obs;
            ?>
            <p class="form_field">
                <label class="form_label"
                       for="ncx_ge_obs_ent"><?php echo __('Delivery observations', 'nacex') ?></label>
                <input class="form_input" id="ncx_ge_obs_ent" type="text"
                       maxlength="76" value="<?php echo utf8_encode($obs_def1 . $obs_def2) ?>"/>
            </p>

            <!-- Instrucciones adicionales -->
            <?php
            if ($inst_adi_conf == "NO") { ?>
                <p class="form_field">
                    <label class="form_label"
                           for="ncx_ge_obs_ent"><?php echo __('Additional shipping instructions', 'nacex') ?>:</label>
                    <textarea readonly style="width:100%;" length=1 id="inst_adi"
                              maxlength="600"><?php echo utf8_encode($texto_instrucciones) ?></textarea>
                </p>
            <?php } else { ?>
                <p class="form_field">
                    <label class="form_label"
                           for="ncx_ge_obs_ent"><?php echo __('Additional shipping instructions', 'nacex') ?>:</label>
                    <textarea style="width:100%;" length=1 id="inst_adi"
                              maxlength="600"><?php echo utf8_encode($texto_instrucciones) ?></textarea>
                </p>
            <?php } ?>

            <input class="button button-primary" id="ncx_ge_submit" type="button"
                   value="<?php echo __('Generate expedition', 'nacex') ?>"
                   onclick="javascript:genExpSubmit('<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
                           '<?php echo $order_id; ?>')"/>

        </div>
        <script type="text/javascript">
            window.onload = nacexcontenido();
        </script>
        </body>
        </html>

    <?php
    else: //Si no hay conexión con el WS
        ?>
        <div class="notice nacex-info">
            <span class="dashicons dashicons-info nacex-info-icon"></span>
            <p>
                <?php echo __('There is a problem with Nacex Web Service connection and some functionality may be affected.', 'nacex') ?>
                <br>
                <?php echo __('Please, wait few minutes until connextion will be restored. We apologize for the inconvenients', 'nacex') ?>
            </p>
        </div>
    <?php
    endif;
endif; ?>