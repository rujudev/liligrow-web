<?php
if (!defined('ABSPATH')) {
    exit(); // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 */
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class CheckoutController
    {

        private $log;
        private $expDAO;

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
            require_once(dirname(__FILE__) . '/../models/expedition.php');
            require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');
            require_once(dirname(__FILE__) . '/../models/nacex_shop_spot.php');
            require_once(dirname(__FILE__) . '/nacex_web_service.php');
            require_once(dirname(__FILE__) . '/shop_list_controller.php');

            $this->expDAO = &ServiceFactory::get_instance()->get(ExpeditionDAO::class);
            $this->log = LogWrapper::get_instance();

            $this->init_hooks();
        }

        private function init_hooks()
        {
            // Create expedition on DB
            add_action('woocommerce_checkout_order_processed', array(
                $this,
                'create_expedition'
            ), PHP_INT_MAX, 3);

            $this->init_nacex_shop_hooks();

            // Disable COD payment methods when NacexShop or International Services selected
            add_filter('woocommerce_available_payment_gateways', array(
                $this,
                'woocommerce_available_payment_gateways'
            ));
        }

        private function init_nacex_shop_hooks()
        {
            // Lo comentamos porque hay temas que no lo cargan y por tanto da errores con el nacexshop
            /*add_action('woocommerce_before_checkout_form', array(
                $this,
                'woocommerce_before_checkout_form'
            ));*/
            add_action('woocommerce_after_checkout_form', array(
                $this,
                'woocommerce_after_checkout_form'
            ));
            add_action('woocommerce_review_order_before_payment', array(
                $this,
                'woocommerce_review_order_before_payment'
            ));
            add_action('woocommerce_checkout_process', array(
                $this,
                'woocommerce_checkout_process'
            ));
            add_action('wp_ajax_save_nacex_shop_spot', array(
                $this,
                'save_nacex_shop_spot'
            ));
        }

        public function create_expedition_from_order($order_id)
        {
            $order = wc_get_order($order_id);
            if (!$order) {
                return false;
            }

            $e = new Expedition();
            $e->setId_envio_order($order_id);
            $e->setRef($order_id);
            $e->setEnt_nom($order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name());

            $order_shipping_methods = $order->get_items('shipping');
            foreach ($order_shipping_methods as $item) {
                $order_shipping_method_id = $item->get_method_id();
            }

            if (NacexCarrier::is_nacex_shop($order_shipping_method_id) && NacexShopSpot::is_session_data_set()) {

                $spot = NacexShopSpot::get_session_data();

                // Set expedition shop info on DB
                $this->set_expedition_shop($spot, $e);

                // Update order shipping info on DB
                $this->update_order_data($spot, $order_id);

                // Clean session
                NacexShopSpot::unset_session_data();
            }

            $result = $this->expDAO->insert($e);

            if ($result) {
                $this->log->write_log("CheckoutController - Expedición creada en la BD. ID: " . $e->getId_envio_order());
            } else {
                $this->log->write_log("CheckoutController - Error al crear la expedición en la BD. ID: " . $e->getId_envio_order(), LogWrapper::ERROR);
            }

            return $result;
        }

        public function create_expedition($order_id)
        {
            if (get_option('nacex_force_genform') == 'SI') {
                $this->log->write_log("CheckoutController - create_expedition() 3a - INICIO - ID: $order_id");
                $this->checkIfExpeditionExist($order_id);
                $this->log->write_log("CheckoutController - create_expedition() 3a - FIN - ID: $order_id");
            } else {
                if (substr($_POST['shipping_method'][0], 0, 5) == 'NACEX' || substr($_POST['shipping_method'][0], 0, 7) == 'E-NACEX') {
                    $this->log->write_log("CheckoutController - create_expedition() - INICIO - ID: $order_id");
                    $this->checkIfExpeditionExist($order_id);
                    $this->log->write_log("CheckoutController - create_expedition() - FIN - ID: $order_id");
                } else {
                    $this->log->write_log("CheckoutController - create_expedition() - ID: $order_id, no documentado con un transportista NACEX");
                }
            }
        }

        private function checkIfExpeditionExist($order_id)
        {
            $this->log->write_log("checkIfExpeditionExist() - INICIO - ID: $order_id");
            $exists_expedition = $this->expDAO->select_by_order($order_id);
            if (!$exists_expedition) {
                $this->log->write_log("checkIfExpeditionExist() - No existe expedicion y creamos una nueva");
                $this->create_expedition_from_order($order_id);
            }
            $this->log->write_log("checkIfExpeditionExist() - FIN - ID: $order_id");
        }

        private function set_expedition_shop($spot, &$e)
        {
            $e->setShop_codigo($spot->get_codigo());
            $e->setShop_alias($spot->get_alias());
            $e->setShop_nombre($spot->get_nombre());
            $e->setShop_direccion($spot->get_direccion());
            $e->setShop_cp($spot->get_cp());
            $e->setShop_poblacion($spot->get_poblacion());
            $e->setShop_provincia($spot->get_provincia());
            $e->setShop_telefono($spot->get_telefono());
        }

        private function update_order_data($spot, $order_id)
        {
            update_post_meta($order_id, '_shipping_address_1', sanitize_text_field($spot->get_direccion()));
            update_post_meta($order_id, '_shipping_address_2', '');
            update_post_meta($order_id, '_shipping_city', sanitize_text_field($spot->get_poblacion()));
            update_post_meta($order_id, '_shipping_state', sanitize_text_field($spot->get_provincia()));
            update_post_meta($order_id, '_shipping_postcode', sanitize_text_field($spot->get_cp()));
            update_post_meta($order_id, '_shipping_country', '');
            update_post_meta($order_id, '_shipping_company', sanitize_text_field($spot->get_nombre()));
            update_post_meta($order_id, '_shipping_first_name', sanitize_text_field($spot->get_alias()));
            update_post_meta($order_id, '_shipping_last_name', '');
            update_post_meta($order_id, '_shipping_phone', sanitize_text_field($spot->get_telefono()));
        }

        public function save_nacex_shop_spot()
        {
            $spot = new NacexShopSpot();

            $spot->set_codigo(filter_input(INPUT_POST, 'codigo'));
            $spot->set_alias(filter_input(INPUT_POST, 'alias'));
            $spot->set_nombre(filter_input(INPUT_POST, 'nombre'));
            $spot->set_direccion(filter_input(INPUT_POST, 'direccion'));
            $spot->set_cp(filter_input(INPUT_POST, 'cp'));
            $spot->set_poblacion(filter_input(INPUT_POST, 'poblacion'));
            $spot->set_provincia(filter_input(INPUT_POST, 'provincia'));
            $spot->set_telefono(filter_input(INPUT_POST, 'telefono'));

            NacexShopSpot::set_session_data($spot);
        }

        public function woocommerce_checkout_process()
        {
            if (isset(WC()->session)) {
                $shipping_methods = WC()->session->get('chosen_shipping_methods');
                if (NacexCarrier::is_nacex_shop($shipping_methods[0])) {
                    if (!NacexShopSpot::is_session_data_set()) {
                        wc_add_notice(__('Please, select one NacexShop point.', 'nacex'), 'error');
                    }
                }
            }
        }


        public function woocommerce_available_payment_gateways($available_gateways)
        {
            if (!is_admin() && isset(WC()->session)) {
                $chosen_methods = WC()->session->get('chosen_shipping_methods');

                if (isset($chosen_methods[0])) {
                    $chosen_shipping = $chosen_methods[0];

                    $cod_pm = get_option('nacex_modulos_reembolso', array());

                    foreach ($cod_pm as $pm) {
                        // If $pm is available and is a NacexShop or International service
                        // then disable $pm
                        if (isset($available_gateways[$pm]) && $chosen_shipping == "NACEX_04" || NacexCarrier::is_nacex_international($chosen_shipping)) {
                            unset($available_gateways[$pm]);
                        }
                    }
                }
            }

            return $available_gateways;
        }

        public function woocommerce_before_checkout_form()
        {
            /*global $woocommerce;
            $postcode = $woocommerce->customer->get_shipping_postcode();*/

            wp_enqueue_script('media-upload');
            wp_enqueue_script('thickbox');
            wp_enqueue_style('thickbox');
            ?>

            <script type="text/javascript">
                function getShop() {

                    jQuery('#order').fadeTo('fast', 0.4);

                    /**
                     * Añadimos llamada ajax para que nos devuelva el html y lo añadamos al contenedor creado en view/nacex_modal.php
                     */
                    var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";

                    // Si existe elemento y si es visible, coge el cp que ha añadido el usuario
                    var shippingCPid = jQuery('#shipping_postcode').length && jQuery('#shipping_postcode').is(":visible") ? '#shipping_postcode' : '#billing_postcode';

                    var pc = jQuery(shippingCPid).val();
                    var params = {'action': 'nacex_shop_maps'};
                    if (pc) params['cp'] = pc;

                    jQuery.ajax({
                        type: 'POST',
                        url: ajaxurl,
                        data: params,
                        beforeSend: function () {
                            // Show image container
                            jQuery("#loader").show();
                        },
                        success: function (result) {
                            loadPopup(result);
                        },
                        error: function (errorThrown) {
                            alert(errorThrown);
                        },
                        complete: function (data) {
                            // Hide image container
                            jQuery("#loader").hide();
                        }
                    });
                    /**
                     * /DANIEL BARREIRO 03/10/2019
                     */

                    jQuery('#order').fadeTo('fast', 1);
                    return false;
                }

                /** INFO: ANTONIO FERNADEZ - 02/10/2019: Añadimos esta funcion para que carge la lista mediante el fichero shop_list_controller.php
                 * pasandole el codigo postal*/

                function getShopWithoutApi() {

                    jQuery('#order').fadeTo('fast', 0.4);

                    /**
                     * DANIEL BARREIRO 03/10/2019 - Añadimos llamada ajax para que nos devuelva el html y lo añadamos al contenedor
                     * creado en view/nacex_modal.php
                     */
                    var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";

                    // Si existe elemento y si es visible, coge el cp que ha añadido el usuario
                    var shippingCPid = jQuery('#shipping_postcode').length && jQuery('#shipping_postcode').is(":visible") ? '#shipping_postcode' : '#billing_postcode';
                    var pc = jQuery(shippingCPid).val();

                    var shippingStreet1 = jQuery('#shipping_address_1').length && jQuery('#shipping_address_1').is(":visible") ? '#shipping_address_1' : '#billing_address_1';
                    var shippingStreet2 = jQuery('#shipping_address_2').length && jQuery('#shipping_address_2').is(":visible") ? '#shipping_address_2' : '#billing_address_2';
                    var shippingCity = jQuery('#shipping_city').length && jQuery('#shipping_city').is(":visible") ? '#shipping_city' : '#billing_city';
                    var shippingRegion = jQuery('#shipping_state').length && jQuery('#shipping_state').is(":visible") ? '#shipping_state' : '#billing_state';
                    var shippingCount = jQuery('#shipping_country').length && jQuery('#shipping_country').is(":visible") ? '#shipping_country' : '#billing_country';
                    var addr = jQuery(shippingStreet1).val() + ' ' + jQuery(shippingStreet2).val() + '|' + jQuery(shippingCity).val() + '|' + jQuery(shippingRegion).val() + '|' + jQuery(shippingCount).val();

                    var params = {'action': 'nacex_shop_list'};
                    if (pc) params['cp'] = pc;
                    if (addr) params['addr'] = addr;

                    jQuery.ajax({
                        type: 'POST',
                        url: ajaxurl,
                        data: params,
                        beforeSend: function () {
                            // Show image container
                            jQuery("#loader").show();
                        },
                        success: function (result) {
                            loadPopup(result);
                        },
                        error: function (errorThrown) {
                            alert(errorThrown);
                        },
                        complete: function (data) {
                            // Hide image container
                            jQuery("#loader").hide();
                        }
                    });
                    /**
                     * /DANIEL BARREIRO 03/10/2019
                     */

                    jQuery('#order').fadeTo('fast', 1);
                    return false;
                }

                function loadPopup(result, title) {
                    // cargamos la thickbox
                    title = (title === undefined) ? '<?php echo __('Nacexshop points', 'nacex') ?>' : title;
                    tb_show(title, '#TB_inline?inlineId=nacex-shop-popup');

                    // Damos estilos a la ventana del thickbox
                    var TB_WIDTH = 95,
                        TB_HEIGHT = 95; // set the new width and height dimensions here..
                    jQuery("#TB_window").animate({
                        marginLeft: 0,
                        width: TB_WIDTH + '%',
                        height: TB_HEIGHT + '%',
                        marginTop: 0,
                        top: 2.5 + '%',
                        left: 2.5 + '%'
                    });

                    // Cargamos el contenido (borramos último caracter [devuelve 0]) del thickbox y le damos estilos
                    jQuery('#TB_ajaxContent').html(result.slice(0, -1));
                    jQuery("#TB_ajaxContent").animate({
                        width: 100 + '%',
                        height: 95.8 + '%'
                    });
                }

                function modalWin(url) {
                    LeftPosition = screen.width ? (screen.width - 700) / 2 : 0;
                    TopPosition = screen.height ? (screen.height - 500) / 2 : 0;
                    ventana = window.open(url, '', 'height=475,width=820,toolbar=no,directories=no,status=no,menubar=no,scrollbars=no,resizable=no,location=no,modal=yes');
                }

                function getPopupShop(codigo_postal_entrega, agencias_clientes) {
                    <?php
                    //include_once WP_PLUGIN_DIR . '/nacex/app/views/nxShop.php';
                    ?>
                    jQuery('form.checkout').fadeTo('fast', 0.4);
                    modalWin('<?php echo plugin_dir_url('nacex') ?>nacex/app/views/nxShop.php?host=www.nacex.es&cp=' + codigo_postal_entrega + '&clientes=' + agencias_clientes);
                    jQuery('form.checkout').fadeTo('fast', 1);
                    return true;
                }

                /*function getPopupShop(carrier_sel, codigo_postal_entrega, agencias_clientes) {
                    let url =  'http://www.nacex.es/selectorNacexShop.do?codigo_postal='+codigo_postal_entrega+'&clientes='+agencias_clientes;
                    var ventana =  window.open(url, '', 'height=600,width=800,toolbar=no,directories=no,status=no,menubar=no,scrollbars=no,resizable=no,location=no,modal=yes');
                    console.log(ventana);
                    console.log(top);
                    if (top.name != null && top.name !== '') {
                        try {
                            ventana.opener.seleccionadoNacexShop('E', top.name, 'L');
                            top.name = '';
                            console.log(ventana);
                            console.log(top);
                        } catch (e) {
                            alert('Error' + e.message);
                        }
                        ventana.close();
                    } else {
                        //http://sv553.altadis.com:8082/selectorNacexShop.do
                        top.name = document.location;
                        document.location = 'http://www.nacex.es/selectorNacexShop.do?codigo_postal='+codigo_postal_entrega+'&clientes='+agencias_clientes;
                    }
                }*/

                /** INFO: ANTONIO FERNADEZ - 02/10/2019: Añadimos esta funcion para que carge la ventana emergente con el listado*/

                function modalWinlist(url) {
                    LeftPosition = screen.width ? (screen.width - 700) / 2 : 0;
                    TopPosition = screen.height ? (screen.height - 500) / 2 : 0;
                    ventana = window.open(url, '', 'height=600,width=800,top=' + (TopPosition - 10) + ',left=' + LeftPosition + ',toolbar=no,directories=no,status=no,menubar=no,scrollbars=no,resizable=no,location=no,modal=yes');
                }

                function seleccionadoNacexShop(tipo, txt, vista = null) {
                    txt = txt.replace(/~/g, " ");
                    var datos = txt.split('|');
                    rellenarNacexShop(datos);
                    //sendData(datos);

                    // Vista 'L' => Listado; 'M' => Mapa
                    //if (vista === 'L' && jQuery('input#shop_item:checked').length === 0) {
                    if (vista === 'L' && jQuery('#nxshop_punto') === '') {
                        alert("<?php echo __('You must select at least one delivery point', 'nacex') ?>");
                        return false;
                    }
                    if (txt === null || txt.length <= 0 || txt.indexOf('|') === -1) {
                        return;
                    }
                }

                function rellenarNacexShop(datos) {

                    jQuery('#nxshop_punto').text(datos[1] === '' ? '-' : datos[1]);
                    jQuery('#nxshop_nombre').text(datos[2] === '' ? '-' : datos[2]);
                    jQuery('#nxshop_direccion').text(datos[3] === '' ? '-' : datos[3]);
                    jQuery('#nxshop_cp').text(datos[4] === '' ? '-' : datos[4]);
                    jQuery('#nxshop_poblacion').text(datos[5] === '' ? '-' : datos[5]);
                    jQuery('#nxshop_provincia').text(datos[6] === '' ? '-' : datos[6]);

                    //tb_remove('#TB_inline?inlineId=nacex-shop-popup');
                    jQuery('#nxshop_table_container').fadeIn();
                    sendData(datos);
                }

                function sendData(datos) {

                    // Se añade aquí la URL porque había problemas con el CORS en algunos clientes
                    var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";
                    jQuery.ajax({
                        type: "POST",
                        url: ajaxurl,
                        data: {
                            action: 'save_nacex_shop_spot',
                            codigo: datos[0],
                            alias: datos[1],
                            nombre: datos[2],
                            direccion: datos[3],
                            cp: datos[4],
                            poblacion: datos[5],
                            provincia: datos[6],
                            telefono: datos[7]
                        },
                        success: function () {
                            console.log('SUCCESS');
                        },
                        beforeSend: function () {
                            console.log('BEFORE SEND');
                        },
                        error: function (errorThrown) {
                            console.log('FAIL');
                            console.log(errorThrown);
                        }
                    });
                }
            </script>
            <?php
        }

        public function woocommerce_after_checkout_form($available_gateways)
        {
            // Hay temas que no soportan el woocommerce_before_checkout_form pero este sí, por lo que lo cargamos aquí directamente
            $this->woocommerce_before_checkout_form();

            if (isset(WC()->session)) {
                // Part 1: Hide shipping based on static choice (Cart)

                // Mostrar la ventana de la selección de puntos
                if (WC()->session->get('chosen_shipping_methods') == null) {

                    $shipping_packages = WC()->cart->get_shipping_packages();
                    $shipping_zone = wc_get_shipping_zone(reset($shipping_packages));

                    $shipping_methods = $shipping_zone->get_shipping_methods();
                    $default_method = null;

                    // Me quiero querdar con el primer método de envío que hay
                    foreach ($shipping_methods as $method) {
                        // Si es menos que la 6.0 lo asigno de una manera; si no, de otra
                        if (version_compare($GLOBALS['wp_version'], "6.0", "<=")) $default_method[] = $method->id . ":" . $method->instance_id;
                        else $default_method[] = $method->id;
                        break;
                    }

                    WC()->session->set('chosen_shipping_methods', $default_method);
                }

                $chosen_methods = WC()->session->get('chosen_shipping_methods');

                if (isset($chosen_methods[0])) {
                    $chosen_shipping_no_ajax = $chosen_methods[0];

                    if (NacexCarrier::is_nacex_shop($chosen_shipping_no_ajax)) {
                        ?>
                        <script type="text/javascript">
                            jQuery('#customer_details .col-2').fadeOut();
                            jQuery('#nxshop_spot_container').fadeIn();
                        </script>
                        <?php
                    } else {
                        ?>
                        <script type="text/javascript">
                            jQuery('#nxshop_spot_container').fadeOut();
                            jQuery('#customer_details .col-2').fadeIn();
                        </script>
                        <?php
                    }

                    // Part 2: Hide shipping based on dynamic choice (Checkout)
                    $nacex_shop_servs = get_option('nacex_available_tip_nxshop_ser', array());
                    $nacex_age_cli = get_option('nacex_agcli');
                    ?>
                    <script type="text/javascript">
                        jQuery('form.checkout').on('change', 'input[name^="shipping_method"]', function () {
                            let val = jQuery(this).val();
                            let shippingCPid = jQuery('#shipping_postcode').length && jQuery('#shipping_postcode').is(":visible") ? '#shipping_postcode' : '#billing_postcode';
                            let pc = jQuery(shippingCPid).val();
                            let agencia = '<?php echo $nacex_age_cli; ?>';

                            if ((<?php echo json_encode($nacex_shop_servs) ?>).indexOf(val) > -1) {
                                jQuery('#customer_details .col-2').fadeOut();
                                jQuery('#nxshop_spot_container').fadeIn();
                                //getShop();
                                getPopupShop(pc, agencia);
                            } else {
                                jQuery('#nxshop_spot_container').fadeOut();
                                jQuery('#customer_details .col-2').fadeIn();
                            }
                        });
                    </script>
                    <?php
                }
            }
        }

        public function woocommerce_review_order_before_payment($available_gateways)
        {
            $exists_nacex_shop_spot = NacexShopSpot::is_session_data_set();
            if ($exists_nacex_shop_spot) {
                $spot = NacexShopSpot::get_session_data();
            }
            if (isset(WC()->session)) {

                // Mostrar el div de la selección de puntos
                if (WC()->session->get('chosen_shipping_methods') == null) {

                    $shipping_packages = WC()->cart->get_shipping_packages();
                    $shipping_zone = wc_get_shipping_zone(reset($shipping_packages));

                    $shipping_methods = $shipping_zone->get_shipping_methods();
                    $default_method = null;

                    // Me quiero querdar con el primer método de envío que hay
                    foreach ($shipping_methods as $method) {
                        // Si es menos que la 6.0 lo asigno de una manera; si no, de otra
                        if (version_compare($GLOBALS['wp_version'], "6.0", "<=")) $default_method[] = $method->id . ":" . $method->instance_id;
                        else $default_method[] = $method->id;
                        break;
                    }

                    WC()->session->set('chosen_shipping_methods', $default_method);
                }

                $chosen_methods = WC()->session->get('chosen_shipping_methods');

                if (isset($chosen_methods[0])) {
                    $is_nxshop_carrier = NacexCarrier::is_nacex_shop($chosen_methods[0]);
                    // Download file droppoint (Nacexshop).
                    /*($chosen_methods[0] == 'NACEX_31') ? $this->nacex_fichero_nacexshop() : null;*/

                    /*if (get_option('nacex_google_api') != '') {
                        $onclick = 'javascript:getShop()';
                    } else {
                        $onclick = 'javascript:getShopWithoutApi()';
                    }*/
                    $nacex_age_cli = get_option('nacex_agcli');
                    $nacex_pc = $exists_nacex_shop_spot ? $spot->get_cp() : '';
                    ?>
                    <div id="nxshop_spot_container" style="margin-bottom: 25px;display: none;">
                        <!--<h3>--><?php //echo __('NacexShop pick up point', 'nacex') ?><!--</h3>-->

                        <a id="nxshop_spot_selection" style="cursor: pointer;"
                           onclick="javascript:getPopupShop('<?php $nacex_pc ?>','<?php echo $nacex_age_cli; ?>')"><?php echo __('Select a NacexShop point', 'nacex') ?></a>

                        <div id='loader' style='display: none;'>
                            <img src='<?php echo plugins_url('nacex/images/loading.gif') ?>'>
                        </div>

                        <style>
                            #nxshop_spot_selection, #nxshop_spot_selection:active {
                                background: #ff5100;
                                padding: 10px;
                                border-radius: 3px;
                                color: #fff;
                                text-decoration: none;
                                border: 1px solid #ff5100;
                            }

                            #nxshop_spot_selection:hover {
                                background: #fff;
                                color: #ff5100;
                                text-decoration: none;
                            }

                            #nxshop_spot_container h3 {
                                background-color: #F0F0F0;
                                color: #6d6d6d;
                                padding-left: 4px;
                            }

                            #loader {
                                position: absolute;
                                margin-top: -81px;
                                width: 325px;
                                padding: 18px;
                                background-color: #fafafa;
                                opacity: 0.9;
                            }

                            #loader img {
                                margin: auto;
                            }
                        </style>

                        <div id="nxshop_table_container"
                            <?php

                            echo $is_nxshop_carrier && $exists_nacex_shop_spot ? '' : 'style="display: none"' ?>>
                            <table>
                                <tr>
                                    <td style="padding: 5px"><strong><?php echo __('Point', 'nacex') ?>:</strong></td>
                                    <td style="padding: 5px">
                                        <p id="nxshop_punto">
                                            <?php echo $exists_nacex_shop_spot ? $spot->get_alias() : '' ?>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding: 5px"><strong><?php echo __('Name', 'nacex') ?>:</strong></td>
                                    <td style="padding: 5px">
                                        <p id="nxshop_nombre">
                                            <?php echo $exists_nacex_shop_spot ? $spot->get_nombre() : '' ?>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding: 5px"><strong><?php echo __('Address', 'nacex') ?>:</strong></td>
                                    <td style="padding: 5px">
                                        <p id="nxshop_direccion">
                                            <?php echo $exists_nacex_shop_spot ? $spot->get_direccion() : '' ?>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding: 5px"><strong><?php echo __('Postcode', 'nacex') ?>:</strong>
                                    </td>
                                    <td style="padding: 5px">
                                        <p id="nxshop_cp">
                                            <?php echo $nacex_pc ?>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding: 5px"><strong><?php echo __('City', 'nacex') ?>:</strong></td>
                                    <td style="padding: 5px">
                                        <p id="nxshop_poblacion">
                                            <?php echo $exists_nacex_shop_spot ? $spot->get_poblacion() : '' ?>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding: 5px"><strong><?php echo __('State', 'nacex') ?>:</strong></td>
                                    <td style="padding: 5px">
                                        <p id="nxshop_provincia">
                                            <?php echo $exists_nacex_shop_spot ? $spot->get_provincia() : '' ?>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <?php
                }
            }
        }

    }

endif;