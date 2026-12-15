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

// Añadimos utils Nacex_Shipping
require_once(dirname(__FILE__). '/../utils/Nacex_Shipping_Utilities.php');
$nsu = new Nacex_Shipping_Utilities();

// Añadimos la comprobación/descarga del archivo droppoints
require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
$nws = new NacexWebService();

//Check country in order to avoid to create form if the customer didn´t choose NACEX
if (($order->get_shipping_country()) != "ES" && ($order->get_shipping_country()) != "PT" && ($order->get_shipping_country()) != "AD") {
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
        <script src="<?php echo plugins_url('/public/js/nacex_standard_generate_expedition_event_handlers.js', __FILE__); ?>"></script>
        <!-- INFO: ANTONIO FERNANDEZ - 06//11/2019: Incluimos libreria Misc y MessagesandLogs -->
        <script src="<?php echo plugins_url('/../views/public/js/Nacex_MessagesandLogs.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../views/public/js/Nacex_MiscLibrary.js', __FILE__); ?>"></script>


    </head>

<body>

    <?php

    $agcli = get_option('nacex_agcli');
    $depts = get_option('nacex_departamentos');
    $servs = get_option('nacex_available_tip_ser', array());
    $def_serv = get_option('nacex_default_tip_ser', '');
    $bultos = get_option('nacex_bultos');
    $bultos_fijo = get_option('nacex_bultos_numero', '');
    $portes = get_option('nacex_tip_cob');
    $reembolso = get_option('nacex_tip_ree');
    $envio = get_option('nacex_tip_env');
    $retorno = get_option('nacex_ret');
    $imp_aseg = get_option('nacex_default_imp_seg', '');
    $prealerta = get_option('nacex_tip_preal');
    $preal_plus_msg = get_option('nacex_preal_plus_txt');
    $mod_prealerta = get_option('nacex_mod_preal');
    $def_cont = get_option('nacex_default_contenido');
    /** INFO: ANTONIO FERNANDEZ Y PACO PORTERO 03/09/2019: Añadimos linea para que coja nombre de facturación */
    $nom_att = $order->data['shipping']['first_name'] . " " . $order->data['shipping']['last_name'];


    $email = $order->get_billing_email();
    $phone = $order->get_billing_phone();

    //$order_products_total = $order->get_total() - $order->get_shipping_total();
    $orderpm = wc_get_order($order_id);
    //Get Method ID
    foreach ($order->get_items('shipping') as $item_id => $shipping_item_obj) {
        $shipping_method_id = $shipping_item_obj->get_method_id(); // The method ID
    }


    $order_pm = $orderpm->get_payment_method();
    $cod_pm = get_option('nacex_modulos_reembolso', array());
    // Añadimos que el método sea diferente de NACEX_04 (PLUS BAG) porque no se puede documentar con reembolso y tiene que ser siempre 0 el valor
    (in_array($order_pm, $cod_pm) !== FALSE && $shipping_method_id != 'NACEX_04') ? $order_products_total = $order->get_total() : $order_products_total = 0;


    $cart_quantity = 0;
    foreach ($order->get_items() as $item_id => $item_data) {
        $cart_quantity += $item_data->get_quantity();
    }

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
            <p class="form_field field_half">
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
            </p>

            <!--<div class="divider"></div>-->

            <!-- Departamento -->
            <p class="form_field field_half">
                <label class="form_label" for="ncx_ge_departamento"><?php echo __('Department', 'nacex') ?></label>
                <select class="form_input" id="ncx_ge_departamento">
                    <option disabled selected hidden></option>
                    <?php
                    $dept_first = true;
                    foreach (explode(',', $depts) as $dept) {
                        echo '<option' . ($dept_first ? ' selected' : '') . '>' . $dept . '</option>';
                        $dept_first = false;
                    }
                    ?>
                </select>
            </p>

            <!-- Servicio -->
            <p class="form_field field_half">
                <label class="form_label" for="ncx_ge_servicio"><?php echo __('Service', 'nacex') ?></label>
                <select class="form_input" id="ncx_ge_servicio">
                    <?php
                    foreach ($servs as $id) {
                        if ($id != 'none') {
                            //$shipping_method_id = substr($shipping_method_id, 6, 2);
                            echo "<option class='form_input' name='ncx_ge_servicio' id='ncx_ge_servicio'  value='" . substr($id, 6, 2) . "'";
                            //if (ConstantsHolder::SERVICIOS[$shipping_method_id]) echo ' selected = selected';
                            if ($id == $shipping_method_id) echo ' selected = selected';
                            echo ">" . ConstantsHolder::getServiciosNacex()[$id]['nombre'] . "</option>";
                        }
                    }
                    ?>
                </select>
            </p>
            <!--<div class="divider"></div>-->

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
            <p class="form_field field_half" id="ncx_ge_contenido_container">
                <label class="form_label" for="ncx_ge_contenido"><?php echo __('Shipment content', 'nacex') ?></label>
                <select class="form_input" id="ncx_ge_contenido">
                    <option disabled selected hidden></option>
                    <?php
                    foreach (ConstantsHolder::CONTENIDOS as $c) {
                        $selected = $def_cont === $c ? 'selected' : '';
                        echo "<option $selected>$c</option>";
                    }
                    ?>
                </select>
            </p>

            <!--<div class="divider"></div>-->

            <!-- Importe declarado -->
            <p class="form_field field_half"
               id="ncx_ge_importe_declarado_container">
                <label class="form_label"
                       for="ncx_ge_importe_declarado"><?php echo __('Declared amount', 'nacex') ?></label>
                <input class="form_input" id="ncx_ge_importe_declarado" type="number" min="0" step="0.01"
                    <?php echo "value='$order_products_total'" ?> />
            </p>

            <!-- Reembolso -->
            <p class="form_field field_half">
                <label class="form_label"><?php echo __('Refund', 'nacex') ?></label> <span class="radio_group">
                    <label class="radio_button" for="ncx_ge_reembolso_o"> <input
                                type="radio" name="ncx_ge_reembolso" id="ncx_ge_reembolso_o"
                                value="O" <?php echo $reembolso === 'O' ? 'checked' : ''; ?> />
                        <?php echo __('Origen', 'nacex') ?>
                </label> <label class="radio_button" for="ncx_ge_reembolso_d"> <input
                                type="radio" name="ncx_ge_reembolso" id="ncx_ge_reembolso_d"
                                value="D" <?php echo $reembolso === 'D' ? 'checked' : ''; ?> />
                        <?php echo __('Destino', 'nacex') ?>
                </label> <label class="radio_button" for="ncx_ge_reembolso_t"> <input
                                type="radio" name="ncx_ge_reembolso" id="ncx_ge_reembolso_t"
                                value="T" <?php echo $reembolso === 'T' ? 'checked' : ''; ?> />
                        <?php echo __('Tercera', 'nacex') ?>
                </label>
                </span>
            </p>

            <!-- Importe de reembolso -->
            <p class="form_field field_half">
                <label class="form_label" for="ncx_ge_reembolso_imp"><?php echo __('Refund amount', 'nacex') ?></label>
                <input class="form_input" type="number" name="ncx_ge_reembolso_imp" id="ncx_ge_reembolso_imp"
                       step="0.01"
                       min="0" max="2500"<?php echo "value='$order_products_total'" ?> />
            </p>

            <!-- Portes -->
            <p class="form_field field_half">
                <label class="form_label"><?php echo __('Charges', 'nacex') ?></label> <span class="radio_group"> <label
                            class="radio_button" for="ncx_ge_portes_o"> <input type="radio"
                                                                               name="ncx_ge_portes" id="ncx_ge_portes_o"
                                                                               value="O"
                        <?php echo $portes === 'O' ? 'checked' : ''; ?> /> <?php echo __('Origen', 'nacex') ?>
                </label> <label class="radio_button" for="ncx_ge_portes_d"> <input
                                type="radio" name="ncx_ge_portes" id="ncx_ge_portes_d" value="D"
                        <?php echo $portes === 'D' ? 'checked' : ''; ?> /> <?php echo __('Destino', 'nacex') ?>
                </label> <label class="radio_button" for="ncx_ge_portes_t"> <input
                                type="radio" name="ncx_ge_portes" id="ncx_ge_portes_t" value="T"
                        <?php echo $portes === 'T' ? 'checked' : ''; ?> /> <?php echo __('Tercera', 'nacex') ?>
                </label>
                </span>
            </p>

            <!-- Envío -->
            <p class="form_field field_half">
                <input type="hidden" id="default_tip_env" value="<?php echo $envio ?>"/>
                <label class="form_label"><?php echo __('Shipment', 'nacex') ?></label> <span
                        class="radio_group"> <label
                            class="radio_button" for="ncx_ge_envio_0"> <input type="radio"
                                                                              name="ncx_ge_envio" id="ncx_ge_envio_0"
                                                                              value="0"
                        <?php echo $envio === '0' ? 'checked' : ''; ?> /> DOCS
                </label> <label class="radio_button" for="ncx_ge_envio_1"> <input
                                type="radio" name="ncx_ge_envio" id="ncx_ge_envio_1" value="1"
                        <?php echo $envio === '1' ? 'checked' : ''; ?> /> BAG
                </label> <label class="radio_button" for="ncx_ge_envio_2"> <input
                                type="radio" name="ncx_ge_envio" id="ncx_ge_envio_2" value="2"
                        <?php echo $envio === '2' ? 'checked' : ''; ?> /> PAQ
                </label>
                </span>
            </p>

            <!--<div class="divider"></div>-->

            <!-- Retorno -->
            <p class="form_field">
                <label class="form_label"><?php echo __('Return', 'nacex') ?></label> <span class="radio_group">
                    <label class="radio_button" for="ncx_ge_retorno_s"> <input
                                type="radio" name="ncx_ge_retorno" id="ncx_ge_retorno_s" value="S"
                        <?php echo $retorno === 'SI' ? 'checked' : ''; ?> /> <?php echo __('Yes', 'nacex') ?>
                </label> <label class="radio_button" for="ncx_ge_retorno_n"> <input
                                type="radio" name="ncx_ge_retorno" id="ncx_ge_retorno_n" value="N"
                        <?php echo $retorno === 'NO' ? 'checked' : ''; ?> /> <?php echo __('No', 'nacex') ?>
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
                <label class="form_label"
                       for="ncx_ge_importe_asegurado"><?php echo __('Insured amount', 'nacex') ?></label>
                <input class="form_input" id="ncx_ge_importe_asegurado" type="number" min="0" step="0.01"
                    <?php echo 'value="' . $imp_aseg . '"' ?> />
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

            <?php echo $nsu->setButtonGenereteExpedition(); ?>
                   onclick="genExpSubmit(
                           '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
                           '<?php echo $order_id; ?>')"/>

        </div>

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