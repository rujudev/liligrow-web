<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

$ncx_tip_serv = filter_input(INPUT_GET, 'tip_serv');

//$ncx_orders = $_GET['expedition'];

    /*switch ($ncx_tip_serv) {
        case 'shop':
            $ncx_serv_list = ConstantsHolder::SERVICIOS_NACEX_SHOP;
            $ncx_option_serv = 'nacex_available_tip_nxshop_ser';
            $ncx_option_def_serv = 'nacex_default_tip_nxshop_ser';
            break;
        case 'int':
            $ncx_serv_list = ConstantsHolder::SERVICIOS_INT;
            $ncx_option_serv = 'nacex_available_tip_ser_int';
            $ncx_option_def_serv = 'nacex_default_tip_ser_int';
            break;
        default: // std
            $ncx_serv_list = ConstantsHolder::SERVICIOS;
            $ncx_option_serv = 'nacex_available_tip_ser';
            $ncx_option_def_serv = 'nacex_default_tip_ser';
            break;
    }*/


// AGENCIA/CLIENTE
    $ncx_agcli = get_option('nacex_agcli');
    $ncx_agcli_first = true;
    $ncx_agcli_options_list = '';
    foreach (explode(',', $ncx_agcli) as $ac) {
        $ncx_agcli_options_list .= '<option' . ($ncx_agcli_first ? ' selected' : '') . ">$ac</option>";
        $ncx_agcli_first = false;
    }

// DEPARTAMENTO

    $ncx_dpto = get_option('nacex_departamentos');
    $ncx_dpto = explode(",", $ncx_dpto);
    $ncx_dpto_options_list = false;

    foreach ($ncx_dpto as $dpto) {
        $ncx_dpto_options_list .= "<option value='$dpto'>"
            . $dpto
            . '</option>';
    }

// SHIPPING METHODS
    $ncx_servs_std = get_option('nacex_available_tip_ser', array());
    $ncx_servs_shop = get_option('nacex_available_tip_nxshop_ser', array());
    $ncx_servs_int = get_option('nacex_available_tip_ser_int', array());
//$ncx_servs      = get_option($ncx_option_serv, array());
//$ncx_def_serv   = get_option($ncx_option_def_serv, '');

    $ncx_serv_options_list_std = false;
    foreach ($ncx_servs_std as $id) {
        if ($id != "none") {
            //$selected = $ncx_def_serv === $id ? ' selected' : '';
            //$id_value = substr($id,6,2);
            $serviciosstd = ConstantsHolder::getServiciosNacex();
            $serviciostd = $serviciosstd[$id]['nombre'];
            $ncx_serv_options_list_std .= "<option value='$id'>"
                . $serviciostd
                . '</option>';
        }
    }
    $ncx_serv_options_list_shop = false;
    foreach ($ncx_servs_shop as $id) {
        if ($id != "none") {
            //$selected = $ncx_def_serv === $id ? ' selected' : '';
            //$id_value = substr($id,6,2);
            $serviciosshop = ConstantsHolder::getServiciosNacexShop();
            $servicioshop = $serviciosshop[$id]['nombre'];
            $ncx_serv_options_list_shop .= "<option value='$id'>"
                . $servicioshop
                . '</option>';
        }
    }
    $ncx_serv_options_list_int = false;
    foreach ($ncx_servs_int as $id) {
        if ($id != "none") {
            //$selected = $ncx_def_serv === $id ? ' selected' : '';
            //$id_value = substr($id,6,2);
            $serviciosint = ConstantsHolder::getServiciosNacexInt();
            $servicioint = $serviciosint[$id]['nombre'];
            $ncx_serv_options_list_int .= "<option value='$id'>"
                . $servicioint
                . '</option>';
        }
    }

// BULTOS
    $ncx_bultos = get_option('nacex_bultos');
    $ncx_bultos_num = get_option('nacex_bultos_numero');

// PORTES
    $ncx_portes = get_option('nacex_tip_cob');

// REEMBOLSO
    $ncx_reembolso = get_option('nacex_tip_ree');

// ENVÍO
    $ncx_envio = get_option('nacex_tip_env');
    $ncx_envio_int = get_option('nacex_tip_env_int');

// RETORNO
    $ncx_retorno = get_option('nacex_ret');

// SEGURO
    $ncx_sel_seg = get_option('nacex_default_tip_seg');
    $ncx_imp_aseg = get_option('nacex_default_imp_seg', '');

// PREALERTA
    $ncx_prealerta = get_option('nacex_tip_preal');
    $ncx_preal_plus_msg = get_option('nacex_preal_plus_txt');
    $ncx_mod_prealerta = get_option('nacex_mod_preal', 'S');

// CONTENIDO
    $ncx_def_cont = get_option('nacex_default_contenido');

// OBSERVACIONES
    $ncx_def_obs = get_option('nacex_custom_obs');

    ?>

    <html>
    <head>
        <title><?php echo __('Unitary search', 'nacex') ?></title>

        <!-- Validation scripts -->
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

        <!-- Event Handlers -->
        <script src="<?php echo plugins_url('/public/js/nacex_unitario_generate.js', __FILE__); ?>"></script>
        <!-- Stylesheet -->
        <link rel="stylesheet" type="text/css"
              href="<?php echo plugins_url('/public/css/nacex_masivos_generate.css', __FILE__); ?>"/>
    </head>
    <body>

    <h2><?php echo __('Expedition parameters', 'nacex') ?></h2>

    <span><i><?php echo __('You must fill in the following fields in order to generate the expeditions properly', 'nacex') ?></i></span>
    <br/>
    <span><i><?php echo __('These parameters will be applied automatically to all expeditions to generate', 'nacex') ?></i></span>
    <br/>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')) ?>">

        <table>

            <tr>
                <td class="column_left">
                    <label for="ncx_agcli"><b><?php echo __('Agency/Customer', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <select class="form_input" id="ncx_agcli" name="agcli" required>
                        <option disabled selected hidden></option>
                        <?php echo $ncx_agcli_options_list; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td class="column_left">
                    <label for="ncx_dpto"><b><?php echo __('Department', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <select class="form_input" id="ncx_dpto" name="dpto">
                        <option disabled selected hidden></option>
                        <?php echo $ncx_dpto_options_list; ?>
                    </select>
                </td>
            </tr>
            <tr id="container_ncx_servicio_std" style="display: none;">
                <td class="column_left">
                    <label for="ncx_servicio"><b><?php echo __('Service', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <select class="form_input" id="ncx_servicio_std" name="servicio" required>
                        <option disabled selected hidden></option>
                        <?php echo $ncx_serv_options_list_std; ?>
                    </select>
                </td>
            </tr>
            <tr id="container_ncx_servicio_shop" style="display: none;">
                <td class="column_left">
                    <label for="ncx_servicio"><b><?php echo __('Service', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <select class="form_input" id="ncx_servicio_shop" name="servicio" required>
                        <option disabled selected hidden></option>
                        <?php echo $ncx_serv_options_list_shop; ?>
                    </select>
                </td>
            </tr>
            <tr id="container_ncx_servicio_int" style="display: none;">
                <td class="column_left">
                    <label for="ncx_servicio"><b><?php echo __('Service', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <select class="form_input" id="ncx_servicio_int" name="servicio" required>
                        <option disabled selected hidden></option>
                        <?php echo $ncx_serv_options_list_int; ?>
                    </select>
                </td>
            </tr>

            <tr>
                <td class="column_left">
                    <label><b><?php echo __('Packages', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <input class="form_input" type="number" min="0" step="1" required
                           name="bultos_num" id="ncx_bultos_fijos_num_input"
                           placeholder="<?php echo __('Shipping packages', 'nacex') ?>"
                           value="43"/>
                </td>
            </tr>
            <!--<td class="column_right">
                        <label class="radio_button" for="ncx_bultos_c">
                            <input type="radio"
                                   name="bultos"
                                   id="ncx_bultos_c"
                                   value="C"
                                   onclick="bultosChange()"
                                   required
                                   <?php //echo $ncx_bultos === 'C' ? 'checked' : '';
            ?>/>
                            Artículos cesta
                        </label>
                        <label class="radio_button" for="ncx_bultos_f">
                            <input type="radio"
                                   name="bultos"
                                   id="ncx_bultos_f"
                                   value="F"
                                   onclick="bultosChange()"
                                   required
                                   <?php //echo ncx_bultos === 'F' ? 'checked' : '';
            ?>/>
                            Bultos fijos
                        </label>
                    </td>-->
            <!--</tr>
                <tr id="ncx_bultos_fijos_num" style="display: <?php //echo $ncx_bultos === 'F' ? '' : 'none'
            ?>">
                <tr id="ncx_bultos_fijos_num">
                    <td class="column_left"></td>
                    <td class="column_right">
                        <input class="form_input" type="number" min="0" step="1" required
                               name="bultos_num" id="ncx_bultos_fijos_num_input" placeholder="Número de bultos"
                               value=""/>
                    </td>-->

            <tr>
                <td class="column_left">
                    <label for="fecha_exp"><b><?php echo __('Expedition date', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <input type="date" id="fecha_exp" name="fecha_exp" min="<?php echo date('Y-m-d') ?>"
                           value="<?php echo date('Y-m-d') ?>"
                           onkeydown="return false"
                           onblur="javascript:validateFutureDate(this.value)"/>
                </td>
            </tr>
            <tr>
                <td class="column_left">
                    <label><b><?php echo __('Charges', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <label class="radio_button" for="ncx_portes_o">
                        <input type="radio"
                               name="portes"
                               id="ncx_portes_o"
                               value="O"
                               required
                            <?php echo $ncx_portes === 'O' ? 'checked' : ''; ?>/>
                        <?php echo __('Origen', 'nacex') ?>
                    </label>
                    <label class="radio_button" for="ncx_portes_d">
                        <input type="radio"
                               name="portes"
                               id="ncx_portes_d"
                               value="D"
                               required
                            <?php echo $ncx_portes === 'D' ? 'checked' : ''; ?>/>
                        <?php echo __('Destino', 'nacex') ?>
                    </label>
                    <label class="radio_button" for="ncx_portes_t">
                        <input type="radio"
                               name="portes"
                               id="ncx_portes_t"
                               value="T"
                               required
                            <?php echo $ncx_portes === 'T' ? 'checked' : ''; ?>/>
                        <?php echo __('Tercera', 'nacex') ?>
                    </label>
                </td>
            </tr>

            <tr>
                <td class="column_left">
                    <label><b><?php echo __('Refund', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <label class="radio_button" for="ncx_reembolso_o">
                        <input type="radio"
                               name="reembolso"
                               id="ncx_reembolso_o"
                               value="O"
                               required
                            <?php echo $ncx_reembolso === 'O' ? 'checked' : ''; ?>/>
                        <?php echo __('Origen', 'nacex') ?>
                    </label>
                    <label class="radio_button" for="ncx_reembolso_d">
                        <input type="radio"
                               name="reembolso"
                               id="ncx_reembolso_d"
                               value="D"
                               required
                            <?php echo $ncx_reembolso === 'D' ? 'checked' : ''; ?>/>
                        <?php echo __('Destino', 'nacex') ?>
                    </label>
                    <label class="radio_button" for="ncx_reembolso_t">
                        <input type="radio"
                               name="reembolso"
                               id="ncx_reembolso_t"
                               value="T"
                               required
                            <?php echo $ncx_reembolso === 'T' ? 'checked' : ''; ?>/>
                        <?php echo __('Tercera', 'nacex') ?>
                    </label>
                </td>
            </tr>

            <tr>
                <td class="column_left">
                    <label><b><?php echo __('Shipment', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <input type="hidden" id="default_tip_env" value="<?php echo $ncx_envio ?>"/>
                    <label class="radio_button" for="ncx_envio_0">
                        <input type="radio"
                               name="envio"
                               id="ncx_envio_0"
                               value="0"
                               required
                            <?php
                            if ($ncx_tip_serv !== 'int') {
                                if ($ncx_envio === '0') {
                                    echo 'checked';
                                }
                            } else {
                                echo 'disabled';
                            }
                            ?>/>
                        DOCS
                    </label>
                    <label class="radio_button" for="ncx_envio_1">
                        <input type="radio"
                               name="envio"
                               id="ncx_envio_1"
                               value="1"
                               required
                            <?php
                            if ($ncx_tip_serv !== 'int') {
                                if ($ncx_envio === '1') {
                                    echo 'checked';
                                }
                            } else {
                                echo 'disabled';
                            }
                            ?>/>
                        BAG
                    </label>
                    <label class="radio_button" for="ncx_envio_2">
                        <input type="radio"
                               name="envio"
                               id="ncx_envio_2"
                               value="2"
                               required
                            <?php
                            if ($ncx_tip_serv !== 'int') {
                                if ($ncx_envio === '2') {
                                    echo 'checked';
                                }
                            } else {
                                echo 'disabled';
                            }
                            ?>/>
                        PAQ
                    </label>
                    <label class="radio_button" for="ncx_envio_m">
                        <input type="radio"
                               name="envio"
                               id="ncx_envio_m"
                               value="M"
                               required
                            <?php
                            if ($ncx_tip_serv === 'int') {
                                if ($ncx_envio_int === 'M') {
                                    echo 'checked';
                                }
                            } else {
                                echo 'disabled';
                            }
                            ?>/>
                        MUESTRA
                    </label>
                    <label class="radio_button" for="ncx_envio_d">
                        <input type="radio"
                               name="envio"
                               id="ncx_envio_d"
                               value="D"
                               required
                            <?php
                            if ($ncx_tip_serv === 'int') {
                                if ($ncx_envio_int === 'D') {
                                    echo 'checked';
                                }
                            } else {
                                echo 'disabled';
                            }
                            ?>/>
                        DOCUMENTO
                    </label>
                </td>
            </tr>

            <tr>
                <td class="column_left">
                    <label><b><?php echo __('Return', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <label class="radio_button" for="ncx_retorno_s">
                        <input type="radio"
                               name="retorno"
                               id="ncx_retorno_s"
                               value="S"
                               required
                            <?php
                            if ($ncx_tip_serv !== 'int') {
                                if ($ncx_retorno === 'SI') {
                                    echo 'checked';
                                }
                            } else {
                                echo 'disabled';
                            }
                            ?>
                        />
                        SI
                    </label>
                    <label class="radio_button" for="ncx_retorno_n">
                        <input type="radio"
                               name="retorno"
                               id="ncx_retorno_n"
                               value="N"
                               required
                            <?php
                            if ($ncx_tip_serv !== 'int') {
                                if ($ncx_retorno === 'NO') {
                                    echo 'checked';
                                }
                            } else {
                                echo 'disabled';
                            }
                            ?>
                        />
                        <?php echo __('No', 'nacex') ?>
                    </label>
                </td>
            </tr>

            <tr>
                <td class="column_left">
                    <label for="ncx_seguro"><b><?php echo __('Insurance', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <select class="form_input" id="ncx_seguro" name="seguro" required>
                        <?php
                        foreach (ConstantsHolder::SEGUROS as $seg => $value) {
                            $segname = $value["nombre"];
                            $segdesc = $value["descripcion"];
                            ?>
                            <option value="<?php echo $seg; ?>"
                                <?php
                                if ($ncx_sel_seg !== false && $seg == $ncx_sel_seg) {
                                    echo 'selected';
                                }
                                ?>>
                                <?php echo $segname ?>
                            </option>
                            <?php
                        }
                        ?>
                    </select>
                </td>
            </tr>

            <tr>
                <td class="column_left">
                    <label for="ncx_importe_asegurado"><b><?php echo __('Insured amount', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <input class="form_input" id="ncx_importe_asegurado"
                           type="number" min="0" step="0.01" name="imp_aseg" required
                        <?php echo "value='$ncx_imp_aseg'" ?>
                    />
                </td>
            </tr>

            <tr>
                <td class="column_left"><label><b><?php echo __('Prealert', 'nacex') ?>:</b></label></td>
                <td class="column_right">
                    <label class="radio_button" for="ncx_prealerta_n">
                        <input type="radio"
                               name="prealerta"
                               id="ncx_prealerta_n"
                               value="N"
                               onclick="prealertaChange()"
                               required
                            <?php echo $ncx_prealerta === 'N' ? 'checked' : ''; ?>/>
                        <?php echo __('No', 'nacex') ?>
                    </label>
                    <label class="radio_button" for="ncx_prealerta_s">
                        <input type="radio"
                               name="prealerta"
                               id="ncx_prealerta_s"
                               value="S"
                               onclick="prealertaChange()"
                               required
                            <?php echo $ncx_prealerta === 'S' ? 'checked' : ''; ?>/>
                        SMS
                    </label>
                    <label class="radio_button" for="ncx_prealerta_e">
                        <input type="radio"
                               name="prealerta"
                               id="ncx_prealerta_e"
                               value="E"
                               onclick="prealertaChange()"
                               required
                            <?php echo $ncx_prealerta === 'E' ? 'checked' : ''; ?>/>
                        Email
                    </label>
                </td>
            </tr>

            <tr id="ncx_modo_prealerta"
                style="display: <?php echo $ncx_prealerta === 'N' ? 'none' : '' ?>">
                <td class="column_left"><label><b><?php echo __('Prealert mode', 'nacex') ?>:</b></label></td>
                <td class="column_right">
                    <label class="radio_button" for="ncx_modo_prealerta_s">
                        <input type="radio"
                               name="modo_prealerta"
                               id="ncx_modo_prealerta_s"
                               value="S"
                               onclick="modPrealCheck()"
                            <?php echo $ncx_mod_prealerta === 'S' ? 'checked' : ''; ?>/>
                        Standard
                    </label>
                    <label class="radio_button" for="ncx_modo_prealerta_p">
                        <input type="radio"
                               name="modo_prealerta"
                               id="ncx_modo_prealerta_p"
                               value="P"
                               onclick="modPrealCheck()"
                            <?php echo $ncx_mod_prealerta === 'P' ? 'checked' : ''; ?>/>
                        Plus
                    </label>
                    <label class="radio_button" for="ncx_modo_prealerta_r">
                        <input type="radio"
                               name="modo_prealerta"
                               id="ncx_modo_prealerta_r"
                               value="R"
                               onclick="modPrealCheck()"
                            <?php echo $ncx_mod_prealerta === 'R' ? 'checked' : ''; ?>/>
                        Reparto
                    </label>
                    <label class="radio_button" for="ncx_modo_prealerta_e">
                        <input type="radio"
                               name="modo_prealerta"
                               id="ncx_modo_prealerta_e"
                               value="E"
                               onclick="modPrealCheck()"
                            <?php echo $ncx_mod_prealerta === 'E' ? 'checked' : ''; ?>/>
                        Reparto Plus
                    </label>
                </td>
            </tr>

            <tr id="ncx_prealerta_plus_msg"
                style="display: <?php echo $ncx_prealerta === 'N' || $ncx_mod_prealerta === 'S' || $ncx_mod_prealerta === 'R' ? 'none' : '' ?>">
                <td class="column_left"></td>
                <td class="column_right">
                    <input class="form_input" id="ncx_prealerta_message_plus"
                           type="text" placeholder="<?php echo __('Prealert message', 'nacex') ?>"
                           name="prealerta_msg_plus"
                           value="<?php echo $ncx_preal_plus_msg ?>"/>
                </td>
            </tr>
            <tr id="container_ncx_contenido" style="display: none;">
                <td class="column_left"><label><b><?php echo __('Shipment content', 'nacex') ?>:</b></label></td>
                <td class="column_right">
                    <select class="form_input" id="ncx_ge_contenido" onchange="Nacex_MiscLibrary.nacexcontenido()">
                        <option disabled selected hidden></option>
                        <?php

                        foreach (ConstantsHolder::CONTENIDOS as $c) {
                            echo "<option>$c</option>";
                        }
                        ?>
                </td>
            </tr>

            <tr id="container_ncx_descripcion_contenido" style="display: none;">
                <td class="column_left"><label><b><?php echo __('Content description', 'nacex') ?>:</b></label></td>
                <td class="column_right">
                    <input type="hidden" id="nacex_descripcion_contenido" name="nacex_descripcion_contenido" value=""
                           style="width:375px; length=1 maxlength="
                           size="80"
                           value="<?php echo $ncx_def_cont ?>"
                           onfocusout="Nacex_MiscLibrary.descripcioncontenido()"/>
                </td>


            </tr>
            <tr id="container_ncx_importe_declarado" style="display: none;">
                <td class="column_left"><label><b><?php echo __('Declared amount', 'nacex') ?>:</b></label></td>
                <td class="column_right">
                    <input class="form_input"
                           id="ncx_ge_importe_declarado" value="0" type="number" min="0" step="0.01"
                    />
                </td>
            </tr>

            <tr>
                <td class="column_left">
                    <label for="ncx_obs_ent"><b><?php echo __('Delivery observations', 'nacex') ?>:</b></label>
                </td>
                <td class="column_right">
                    <input class="form_input" id="ncx_obs_ent"
                           name="obs_ent" type="text" value="<?php echo $ncx_def_obs ?>"/>
                </td>
            </tr>


            <?php if ($ncx_tip_serv === 'int') { ?>

                <tr>
                    <td colspan="2">
                        <hr>
                    </td>
                </tr>

                <tr>
                    <td class="column_left"><b><?php echo __('INTERNATIONAL', 'nacex') ?></b></td>
                    <td class="column_right"></td>
                </tr>
                <tr>
                    <td>
                        <i><?php echo __('Order information will be used as declared value for shipment', 'nacex') ?></i>
                    </td>
                    <td></td>
                </tr>

                <tr>
                    <td class="column_left">
                        <label for="ncx_contenido"><b><?php echo __('Shipment content', 'nacex') ?>:</b></label>
                    </td>
                    <td class="column_right">
                        <select class="form_input" id="ncx_contenido" name="contenido" required>
                            <option disabled selected hidden></option>
                            <?php
                            foreach (ConstantsHolder::CONTENIDOS as $c) {
                                $selected = $ncx_def_cont === $c ? 'selected' : '';
                                echo "<option $selected>$c</option>";
                            }
                            ?>
                        </select>
                    </td>
                </tr>

            <?php } ?>

        </table>
    </form>

    </body>
    </html>

<?php endif; ?>