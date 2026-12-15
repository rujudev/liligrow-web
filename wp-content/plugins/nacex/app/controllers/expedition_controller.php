<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    abstract class ExpeditionController
    {

        private $expDAO;
        private $nws;
        private $aoi_ctrl;
        private $log;
        private $csv;

        public function __construct()
        {
            $this->require_files();

            $this->expDAO = &ServiceFactory::get_instance()->get(ExpeditionDAO::class);
            $this->nws = &ServiceFactory::get_instance()->get(NacexWebService::class);
            $this->aoi_ctrl = &ServiceFactory::get_instance()->get(AdditionalOrderInformationController::class);
            $this->log = LogWrapper::get_instance();

            $this->init_hooks();
        }

        private function require_files()
        {
            require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
            require_once(dirname(__FILE__) . '/../models/expedition_dto.php');
            require_once(dirname(__FILE__) . '/../models/expedition.php');
            require_once(dirname(__FILE__) . '/../models/nacex_carrier.php');
            require_once(dirname(__FILE__) . '/../models/tratar_csv_nacexshop.php');
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
            require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');
            require_once(dirname(__FILE__) . '/../utils/notice_handler.php');
            require_once(dirname(__FILE__) . '/../utils/Nacex_Shipping_Utilities.php');
            require_once(dirname(__FILE__) . '/nacex_web_service.php');
            require_once(dirname(__FILE__) . '/additional_order_information_controller.php');
        }

        /**
         * Initializes the hooks.
         */
        private function init_hooks()
        {
            // Form post hooks
            add_action('wp_ajax_cancel_expedition', array($this, 'cancel_expedition'));
            add_action('wp_ajax_change_expedition', array($this, 'change_expedition'));
            $this->init_specific_hooks();

            $this->csv = new tratar_csv_nacexshop();
            //$this->csv->checkFileDate();  // Parece que esta invocación hacía que se llamara muchas veces y, por tanto, se creara y destruyera el archivo muchas veces
        }

        protected abstract function init_specific_hooks();


        public function send_expedition()
        {
            $this->log->write_log("ExpeditionController - send_expedition() - INICIO");

            if (!isset($name)) {
                $name = $_POST;
            }
            $get_post_input = function ($name) {
                return filter_input(INPUT_POST, $name);
            };

            // Comprobamos si está ya creado el registro de expedición en la BBDD
            $createdEbayExp = $this->expDAO->select_by_order($name['id_envio_order']);

            // Si está instalado un módulo de eBay, crea la expedición en la tabla porque, como no se ha hecho el pedido manualmente
            // no se ha creado la entrada en BBDD
            if (in_array('wp-lister-ebay/wp-lister-ebay.php', apply_filters('active_plugins', get_option('active_plugins')))
                && empty($createdEbayExp)) {
                $this->create_expedition_from_post_data($name);
            }

            $expDTO = $this->prepare_expedition_dto($get_post_input, $name);

            $response = $this->put_expedition($expDTO,$get_post_input('serv_cod'));

            /** INFO: ANTONIO FERNANDEZ - 27/11/2019: Esperamos 4 segundos tras el putexpedition para recuperar el getEstadoExpedition */
            sleep(4);
            $this->save_send_response_in_session($response);

            // Die if the WS returns an error
            if ($response[0] == 'ERROR') {
//RESPONSE OBJECT JSON TO AJAX
                if ($_POST['cliente'] == "masivo_crear_expedicion") {
                    $expeditions = array();
                    $msg = $response[0] . "|" . $response[1] . "|" . $response[2];
                    array_push($expeditions, array(
                        'codresponse' => '404',
                        'response' => '' . $msg . '',
                    ));
                    wp_send_json_success($expeditions);
                }
                //die();
                return false;
            } else {

                $nsu = new Nacex_Shipping_Utilities();

                // Guardamos los PDFs de las expediciones, Solo para NacexShop y Estándar
                if (get_option('Nacex_Servicio44') === 'SI') {
                    if ($get_post_input('serv_cod') != "G" || $get_post_input('serv_cod') != "H") {
                        if (!is_null($response[14]) && !is_null($response[17])) {
                            $nsu->generateLabelPDF((string)$response[14], 'etiquetas', $response[0]);
                            $nsu->generateLabelPDF((string)$response[17], 'etiquetas_dev', $response[0]);
                            $this->log->write_log("ExpeditionController - send_expedition() - generateLabelPDF: OK");
                        }
                    }
                }

                $exp = $expDTO->get_expedition();
                $exists_exp = !is_null($exp->getExp_cod());

                $this->set_exp_from_ws_response($exp, $response);
                $exp->setFecha_alta(current_time('mysql'));
                // Añadimos el estdo de la expedicion
                $estado_exp = $this->nws->get_estado_expedicion($exp->getExp_cod());
                $exp->setEstado((string)$estado_exp[4]);

                // Update expedition info on DB
                if ($exists_exp) {
                    $result = $this->expDAO->insert($exp);
                } else {
                    $result = $this->expDAO->update($exp);
                }

                if (!$result) {
                    $this->save_db_error_in_session($exp->getExp_cod());
                    //die();
                    return false;
                }

                // Cambiamos el estado del pedido, teniendo en cuenta que no ha habido ningún error en la documentación de la expedición
                $parametros = [
                    'accion' => "generar",
                    'id_order' => $name['id_envio_order']
                ];
                $nsu->cambiar_estado($parametros);

                $this->log->write_log("ExpeditionController - send_expedition() - FIN");
//RESPONSE OBJECT JSON TO AJAX
                if ($_POST['cliente'] == "masivo_crear_expedicion") {
                    $expeditions = array();
                    /** INFO: ANTONIO FERNANDEZ - 20/09/2019: Devolvemos el codexp para la impresión masivo */
                    array_push($expeditions, array(
                        'codresponse' => '200',
                        'exp' => $response[1],
                        'codexp' => $response[0]

                    ));
                    wp_send_json_success($expeditions);
                }

                //die();
                return true;
            }
        }

        public function change_status()
        {
            require_once(dirname(__FILE__) . '/../utils/Nacex_Shipping_Utilities.php');
            $_object = new Nacex_Shipping_Utilities();
            $_object->cambiar_estado();
        }

        public function cancel_expedition()
        {
            $this->log->write_log("ExpeditionController - cancel_expedition() - INICIO");

            $exp_cod = filter_input(INPUT_POST, 'exp_cod');

            $this->nws->set_url(get_option('nacex_url_ws') . 'soap'); /* TODO: fix */
            $response = $this->nws->cancel_expedicion($exp_cod);

            /******** DANIEL BARREIRO - 03032020 : Agregar fecha de baja en BBDD  *******/
            /* Añadimos el dar de baja la expedición en BBDD*/
            $this->expDAO->bajaExp($exp_cod);

            $this->save_cancel_response_in_session($response);

            $this->log->write_log("ExpeditionController - cancel_expedition() - FIN");

            die();
        }

        public function change_expedition()
        {
            $this->log->write_log("ExpeditionController - change_expedition() - INICIO");
            /** INFO: ANTONIO FERNANDEZ - 04/09/2019 antes recibia el codigo de ID y ahora
             * recibe el codigo de expedición para NACEX CAMBIO*/
            // Get expedition ID from the request
            $expcod = filter_input(INPUT_POST, 'exp_cod');
            // Select the expedition from the DB
            $exp = $this->expDAO->select_by_exp_cod($expcod);

            // Create an expedition DTO object with the expedition info
            $dto = new ExpeditionDTO($exp);
            // Get all the information of the expedition from the WS
            $info_envio = $this->nws->get_info_envio($expcod);

            // Does the expedition exist?
            if ($info_envio['status'] == 'ERROR') {
                $this->log->write_log("ExpeditionController - change_expedition() - FIN - La expedición a cambiar no existe");
                die();
            }

            // Set expedition data

            $dto->set_departamento($info_envio['content'][5]->__toString());
            $dto->set_tip_envio($info_envio['content'][9]->__toString());
            $dto->set_tip_cobro("O");
            $exp->setRet("S");
            $serv_cod = array_keys(ConstantsHolder::NACEX_CAMBIO)[0];
            $exp->setServ_cod($serv_cod);
            $exp->setServ(ConstantsHolder::NACEX_CAMBIO[$serv_cod]);

            // Cash on delivery payment method?
            $order = wc_get_order($exp->getId_envio_order());
            $order_pm = $order->get_payment_method();
            $cod_pm = get_option('nacex_modulos_reembolso', array());
            if (in_array($order_pm, $cod_pm)) {
                $dto->set_ree(0);
                $exp->setImp_ree(0);
            }

            // Send expedition
            $response = $this->nws->put_expedicion($dto);
            if ($response != null) {
                $this->save_change_response_in_session($response);

                if ($response[0]->__toString() === 'ERROR') {
                    $this->log->write_log("ExpeditionController - change_expedition() - FIN - No se ha podido crear la expedición en el Web Service");
                    die();
                }

                $this->set_exp_from_ws_response($exp, $response);
                $exp->setFecha_alta(current_time('mysql'));

                // Añadimos el estdo de la expedicion
                $estado_exp = $this->nws->get_estado_expedicion($exp->getExp_cod());
                $exp->setEstado((string)$estado_exp[4]);

                $this->expDAO->insert($exp);

                $this->log->write_log("ExpeditionController - change_expedition() - FIN - Expedición cambiada con éxito");

                die();
            }
        }

        public function send_masivos($orders_ids)
        {
            $this->log->write_log("ExpeditionController - send_masivos() - INICIO");
            $attrs = $this->get_masivos_params();

            $responses = array();
            foreach ($orders_ids as $id) {
                $attrs['id_envio_order'] = $id;

                $callback = function ($name) use ($id, $attrs) {
                    $cart_quantity = 0;
                    $order = wc_get_order($id);
                    foreach ($order->get_items() as $item_id => $item_data) {
                        $cart_quantity += $item_data->get_quantity();
                    }

                    switch ($name) {
                        case 'bultos':
                            if ($attrs[$name] === 'C') {
                                return $cart_quantity;
                            } else {
                                return $attrs['bultos_num'];
                            }
                        case 'imp_decl':
                            return $order->get_total();
                        case 'preal_sms_email':
                            if ($attrs['tip_preal'] === 'S') {
                                return $order->get_billing_phone();
                            } else if ($attrs['tip_preal'] === 'E') {
                                return $order->get_billing_email();
                            }
                            return null;
                        case 'obs_ent':
                            return $this->aoi_ctrl->get_observations($id);
                        default:
                            return $attrs[$name];
                    }
                };

                $expDTO = $this->prepare_expedition_dto($callback);
                $response = $this->put_expedition($expDTO);
                if ($response != null) {
                    $responses[$id] = array(
                        'status' => $response[0]->__toString() === 'ERROR' ? 'error' : 'success',
                        'msg' => $response[1]->__toString()
                    );

                    if ($response[0]->__toString() === 'ERROR') {
                        continue;
                    }

                    $exp = $expDTO->get_expedition();
                    $this->set_exp_from_ws_response($exp, $response);
                    $exp->setFecha_alta(current_time('mysql'));
                    // Update expedition info on DB
                    $this->expDAO->update($exp);
                }

                $this->log->write_log("ExpeditionController - send_masivos() - FIN");

                return $responses;
            }
            return null;
        }

        private function get_masivos_params()
        {
            $params = array(
                'agcli' => filter_input(INPUT_POST, 'agcli'),
                'serv_cod' => filter_input(INPUT_POST, 'servicio'),
                'bultos' => filter_input(INPUT_POST, 'bultos'),
                'bultos_num' => filter_input(INPUT_POST, 'bultos_num'),
                'portes' => filter_input(INPUT_POST, 'portes'),
                'reembolso' => filter_input(INPUT_POST, 'reembolso'),
                'envio' => filter_input(INPUT_POST, 'envio'),
                'ret' => filter_input(INPUT_POST, 'retorno'),
                'seg' => filter_input(INPUT_POST, 'seguro'),
                'imp_aseg' => filter_input(INPUT_POST, 'imp_aseg'),
                'tip_preal' => filter_input(INPUT_POST, 'prealerta'),
                'modo_preal' => filter_input(INPUT_POST, 'modo_prealerta'),
                'preal_msg_plus' => filter_input(INPUT_POST, 'prealerta_msg_plus'),
                'obs_ent_1' => filter_input(INPUT_POST, 'obs_ent'),
                'contenido' => filter_input(INPUT_POST, 'contenido'),
                'fecha_exp' => filter_input(INPUT_POST, 'fecha_exp')
            );

            return $params;
        }

        private function prepare_expedition_dto($callback, $postData = null)
        {
            $this->log->write_log("ExpeditionController - prepare_expedition_dto() - INICIO");

            // Get expedition info from DB
            $exps = $this->expDAO->select_by_order($callback('id_envio_order'));
            //Check for manual order with external carrier

            // Si la expedición que buscamos no existe, creamos una nueva
            if (!is_null($exps) && !empty($exps)) {
                $exp = $exps[0];
                $order = wc_get_order($exp->getId_envio_order());
            } else {

                if (!is_null($postData)) $this->create_expedition_from_post_data($postData);
                else $this->create_expedition_from_post_data($callback);

                // Get expedition info from DB
                $exps = $this->expDAO->select_by_order($callback('id_envio_order'));
                //Check for manual order with external carrier

                $exp = $exps[0];

                $order = wc_get_order($exp->getId_envio_order());
                //$order = wc_get_order($callback('id_envio_order'));
            }

// Update expedition object with POST info
            if ($callback('serv_cod') == "G" || $callback('serv_cod') == "H") {
                require_once(dirname(__FILE__) . '/expedition_international_controller.php');
                $expedition_int = new ExpeditionInternationalController();
                /** INFO: ANTONIO FERNANDEZ -23/08/2019: Añadimos $order para poder hacer pedidos internacionales porque se quedaba bloqueado. */
                $expedition_int->set_exp_from_request($exp, $callback, $order);

            } elseif (!isset(ConstantsHolder::getServiciosNacexShop()['NACEX_' . $callback('serv_cod')])) {
                require_once(dirname(__FILE__) . '/expedition_shop_controller.php');
                /** INFO: ANTONIO FERNANDEZ -23/08/2019: En la siguiente linea apuntaba a ExpeditionInternationalController y lo hemos cambiado por ExpeditiónShopController */
                $expedition_shop = new ExpeditionShopController();
                $expedition_shop->set_exp_from_request($exp, $callback, $order);
            } else {
                $this->set_exp_from_request($exp, $callback, $order);
            }


            // Update expedition object with order info
            $this->set_exp_from_order($exp, $order);

//Cambiar valor de servicio de 998 o 998 a codigo de nacex G o H

            /*  if ($_POST['serv_cod'] == '998'){

                  $exp->setExp_cod("G");

              }elseif ($_POST['serv_cod'] == '999'){

                  $exp->setExp_cod("H");
              }*/
            // Create a new expedition DTO with the expedition info
            $expDTO = new ExpeditionDTO($exp);

            // Update expedition DTO with POST info
            if ($callback('serv_cod') == "G" || $callback('serv_cod') == "H") {
                $expedition_int->set_exp_dto_from_request($expDTO, $callback);
            } elseif (!isset(ConstantsHolder::getServiciosNacexShop()['NACEX_' . $callback('serv_cod')])) {
                /** INFO */
                $expedition_shop->set_exp_dto_from_request($expDTO, $callback, $order);
            } else {
                /** INFO */
                $this->set_exp_dto_from_request($expDTO, $callback, $order);
            }
            // Update expedition DTO with order info
            /** INFO: ANTONIO FERNANDEZ - 26/08/2019:  He comentado la siguiente linea porque lo que hacia era que si el Modulo contrarrembolso
             * estaba configurado y lo seleccionaban en la compra, se rellenaba la casilla del modulo con el importe del producto y aunque lo cambiaras
             * siempre lo documentaba con este importe.
             */
            // $this->set_exp_dto_from_order($expDTO, $order);

            $this->log->write_log("ExpeditionController - prepare_expedition_dto() - FIN");

            return $expDTO;
        }

        private function put_expedition($expDTO,$serv_cod)
        {
            $this->nws->set_url(get_option('nacex_url_ws') . 'soap'); /* TODO: fix */
            // Comprobamos si tienen el servició 44 activado y si es un servicio Estándar o NacexShop
            $service44_active = get_option('nacex_servicio44');
            if ($service44_active == 'SI' && $serv_cod != 'G' && $serv_cod != 'H'){
                $response = $this->nws->put_expedicionDev($expDTO);
            } else{
                $response = $this->nws->put_expedicion($expDTO);
            }

            return $response;
        }

        protected abstract function save_send_response_in_session($response);

        protected abstract function save_cancel_response_in_session($response);

        protected abstract function save_db_error_in_session($exp_cod);

        protected function save_change_response_in_session($response)
        {
            return;
        }

        /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Añadimos como parametro $order, para que en las dos funciones podamos jugar con
         * el telefono del destinatario y con los bultos*/

        protected abstract function set_exp_from_request(&$exp, $callback, $order);

        protected abstract function set_exp_dto_from_request(&$expDTO, $callback, $order);

        /** INFO: ANTONIO FERNANDEZ - 26/08/2019:  He comentado las siguientes lineas porque lo que hacia era que si el Modulo contrarrembolso
         * estaba configurado y lo seleccionaban en la compra, se rellenaba la casilla del modulo con el importe del producto y aunque lo cambiaras
         * siempre lo documentaba con este importe.
         */

        /*private function set_exp_dto_from_order(&$expDTO, $order) {
            $order_pm = $order->get_payment_method();
            $cod_pm = get_option('nacex_modulos_reembolso', array());

            if (in_array($order_pm, $cod_pm)) {
                $expDTO->set_ree($order->get_total() - $order->get_shipping_total());
            }
        }*/

        private function set_exp_from_order(&$exp, $order)
        {
            $exp->setEnt_tlf($order->get_billing_phone());
            // Quizá debería haber una condición de si es Shop, coge el teléfono de facturación y si no el shipping
            //$exp->setEnt_tlf($order->get_meta('_shipping_telefono')); // shipping_telefono es el ID que se le ha dado al campo
        }

        private function set_exp_from_ws_response(&$exp, $response)
        {
            $exp->setExp_cod($response[0]->__toString());
            $exp->setAg_cod_num_exp($response[1]->__toString());
            $exp->setColor($response[2]->__toString());
            $exp->setEnt_ruta($response[3]->__toString());
            $exp->setEnt_cod($response[4]->__toString());
            //$exp->setEnt_nom        ($response[5]->__toString());
            $exp->setEnt_tlf($response[6]->__toString());
            $exp->setServ($response[7]->__toString());
            $exp->setHora_entrega($response[8]->__toString());
            $exp->setBarcode($response[9]->__toString());
            $exp->setFecha_objetivo($response[10]->__toString());
            $exp->setCambios($response[11]->__toString());
        }

        protected function serialize_response_error($response)
        {
            $size = count($response);
            if ($size === 0) {
                return null;
            }

            $data = array(
                'error' => $response[0]->__toString() === 'ERROR',
                'error_msg' => $size > 1 ? $response[1]->__toString() : ''
            );
            $s = serialize($data);
            return $s;
        }

        private function create_expedition_from_post_data($data)
        {

            $order_id = $data['id_envio_order'];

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

            $result = $this->expDAO->insert($e);

            if ($result) {
                $this->log->write_log("create_expedition_from_post_data - Expedición creada en la BD. ID: " . $e->getId_envio_order());
            } else {
                $this->log->write_log("create_expedition_from_post_data - Error al crear la expedición en la BD. ID: " . $e->getId_envio_order(), LogWrapper::ERROR);
            }
        }
    }

// Crear expedición al crear un pedido desde el administrador
    add_action('save_post', 'save_custom_code_after_order_details', 10, 1);
    function save_custom_code_after_order_details($post_id)
    {
        require_once(dirname(__FILE__) . '/checkout_controller.php');
        require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
        $expDao = new ExpeditionDAO();
        $exps = $expDao->select_by_order($post_id);
        if ($GLOBALS["pagenow"] != 'admin-ajax.php' && isset($_GET['post_type']) && $_GET['post_type'] == 'shop_order' && empty($exps)) {
            $coc = new CheckoutController();
            $coc->create_expedition($post_id);
        }
        return $post_id;
    }

    /** DANIEL BARREIRO - 20190929: Recarga la página al editar el método de envío de un pedido desde el administrador.**/
// Cambio de dropdown de métodos de envío
    add_action('woocommerce_admin_order_items_after_shipping', 'replace_shipping_methods', 20, 4);
    function replace_shipping_methods($order_id)
    {
        if ($GLOBALS["pagenow"] == 'post-new.php') {
            return;
        }
        $sm_zona = '';

        // Cargamos las zonas configuradas
        $shipping_zones = WC_Shipping_Zones::get_zones();

        // Cargamos datos del pedido
        $order = wc_get_order($order_id);
        foreach ($order->get_items('shipping') as $item_id => $shipping_item_obj) {
            $shipping_method_id = $shipping_item_obj->get_method_id(); // The method ID
            $shipping_method_id == 'NACEX_31' ? $country = 'ES' : $country = $order->get_shipping_country();
        }
        //$country = $order->get_shipping_country();
        //$state = WC()->countries->get_states( $country )[$order->get_shipping_state()]; // Nombre entero de la region
        $state = $order->get_shipping_state();

        // Recorremos las zonas
        foreach ($shipping_zones as $zone) {

            // Si el país es ES miramos la provincias
            $locations = $country === 'ES' ? $country . ':' . $state : $country;
            if (!empty($zone['zone_locations'])) {
                foreach ($zone['zone_locations'] as $loc) {

                    // Si código localidad tiene : quiere decir que hay provincia escogida
                    if (strpos($loc->code, ':') !== false) {
                        // Cogemos el id de la zona en concreto PAIS:ZONA
                        if ($locations == $loc->code) {
                            $sm_zona = $zone['shipping_methods'];
                            break;
                        }
                    } else {
                        // Comprobamos que el país sea el mismo
                        if ($country == $loc->code) $sm_zona = $zone['shipping_methods'];
                    }
                }
                if ($sm_zona) break;
            } else $sm_zona = $zone['shipping_methods'];
        }

        $metodos = array();

        foreach ($sm_zona as $met) {
            $metodos[] = [
                'id' => $met->id,
                'title' => $met->method_title /*,
            'free_min' => $met->instance_settings['precio_min_gratuito'],
            'calculo' => $met->instance_settings['precio_calculo_automatico'] === 'YES' ? 'auto' : ($met->instance_settings['precio_zona_peso'] === 'YES' ? 'zona' : $met->instance_settings['precio_fijo'])*/
            ];
        }
        $metodosJs = json_encode($metodos);
        ?>
        <script>
            jQuery(document).ready(function () {
                var metodos = <?php echo $metodosJs; ?>;

                var ids = metodos.map(function (value, index) {
                    return value['id'];
                });

                jQuery('.shipping_method optgroup option').each(function () {
                    var valor = jQuery(this).val();
                    if (valor.indexOf('NACEX_') === 0 && jQuery.inArray(valor, ids) < 0) {
                        jQuery(this).remove();
                    }
                });
            });
            jQuery('.shipping_method').change(function () {
                jQuery('.shipping_method_name').val(jQuery('.shipping_method option:selected').text());
            });
        </script>
        <?php
    }

    /** /DANIEL BARREIRO - 20190929: Recarga la página al editar el método de envío de un pedido desde el administrador.**/

    /** INFO: ANTONIO FERNANDEZ - 25/09/2019: Agrega el encabezado de columna 'Nacex' a la página 'Pedidos'
     * inmediatamente después de la columna 'Estado'.*/

    function Nacex_column_order_header($columns)
    {

        $new_columns = array();

        foreach ($columns as $column_name => $column_info) {

            $new_columns [$column_name] = $column_info;

            if ('order_status' === $column_name) {
                $new_columns ['nacex_state'] = 'Nacex';
                $new_columns ['shipping_method_col'] = __('Shipping method', 'nacex');
            }
        }

        return $new_columns;
    }

    add_filter('manage_edit-shop_order_columns', 'Nacex_column_order_header', 20);

    /** INFO: ANTONIO FERNANDEZ - 25/09/2019: Agrega el contenido de la columna 'Nacex'*/

    function cw_add_order_profit_column_content($column)
    {
        require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
        require_once(dirname(__FILE__) . '/nacex_update_order_statuses.php');
        global $post;
        if ('nacex_state' === $column) {
            $ruta_imagen_nacex = './../wp-content/plugins/nacex/images/transito.svg';
            $ruta_sent = './../wp-content/plugins/nacex/images/checked.gif';
            $ruta_anulada = './../wp-content/plugins/nacex/images/cancelled.png';
            $ruta_print = './../wp-content/plugins/nacex/images/print_icon.png';
            $ruta_no_sent = './../wp-content/plugins/nacex/images/nosent.png';
            $ruta_unitario = esc_url(admin_url("admin.php?page=nacex_unitario"));
            $exp_nacex = new ExpeditionDAO;
            $documentado = $exp_nacex->select_by_order($post->ID);
            //if ($documentado[0]->get_data()['exp_cod'] == null){
            if ($documentado != []) {
                foreach ($documentado as $doc) {
                    if ($doc->get_data()['exp_cod'] == null) {
                        echo "<a href='$ruta_unitario&ref=$post->ID&checked=0'><img src='$ruta_imagen_nacex' title='" . __('Document shipping', 'nacex') . "' align='bottom' width='20'/></a>";
                        echo "<img src='$ruta_no_sent' title='" . __('Not documented', 'nacex') . "' align='bottom' width='20'/>";
                    } elseif ($doc->get_data()['estado'] == 'ANULADA') {
                        echo "<img src='$ruta_anulada' title='" . __('Cancelled', 'nacex') . "' align='bottom' width='20'/>";
                    } elseif ($doc->get_data()['estado'] == 'OK' || $doc->get_data()['estado'] == 'DISP.P.E.') {
                        // Si el estado es OK actualizamos el estado del pedido a lo que han indicado en la configuración
                        if (get_option('nacex_background_syncro') === 'NO') {
                            update_ok_status($doc->get_data()['fecha_estado'], $doc->get_data());
                            echo '<img src="' . $ruta_sent . '" title="' . __('Completed', 'nacex') . '" align="bottom" width="20" onload="update_OK_status(\'' . esc_url(admin_url('admin-ajax.php')) . '\', \'' . $post->ID . '\')"/>';
                        } else {
                            echo '<img src="' . $ruta_sent . '" title="' . __('Completed', 'nacex') . '" align="bottom" width="20"/>';
                        }
                    } else {
                        echo "<a href='$ruta_unitario&ref=$post->ID&checked=1'><img src='$ruta_print' title='" . __('Print shipment', 'nacex') . " " . $doc->get_data()['ag_cod_num_exp'] . "' align='bottom' width='18'/></a>";
                    }
                }
            }
        }
    }

    add_action('manage_shop_order_posts_custom_column', 'cw_add_order_profit_column_content');

    /** Funcionalidad de actualizar estado el pedido cuando la expedición es OK **/
    function update_ok_status($fecha_estado)
    {
        // Miramos las fechas de la actualización de la expedición en BBDD para proceder a cambiar el estado del pedido 1 vez y no siempre
        if (explode(' ', $fecha_estado)[0] == date('Y-m-d')) {

            echo "
                <script>
                        function update_OK_status(postUrl, orderId) {
                            console.log('update_ok_status -- Lista de pedidos');

                            jQuery.ajax({
                                type: 'POST',
                                url: postUrl,
                                async: true,
                                data: {
                                    action: 'change_status',
                                    id_envio_order: orderId,
                                    accion: 'completar'
                                },
                                beforeSend: function () {
                                    console.log('Before change_status POST');
                                    document.body.style.cursor = 'wait';
                                },
                                success: function () {
                                    console.log('Success change_status POST');
                                    //window.location.reload(false);
                                },
                                fail: function () {
                                    console.log('Fail change_status POST');
                                    //window.location.reload(false);
                                }
                            });
                        }
                </script>";
        }
    }

    add_action('manage_shop_order_posts_custom_column', 'update_ok_status', 10, 2);

    /** Implementar actualización del estado de las expediciones como PS1.7 **/
//    function updateExpeditionStatus($_expedicion)
//    {
//        //LogWrapper::get_instance()->write_log("updateExpeditionStatus :: ¿Actualizamos estado de las expediciones en el listado de pedidos?");
//        switch ($_expedicion['estado']) {
//            case "INCIDENCIA EXPEDICION":
//    //15 MINUTES AGO
//                if ((diff_time(strtotime($_expedicion['fecha_estado']))) > 900000) {
//                    //LogWrapper::get_instance()->write_log("INCIDENCIA EXPEDICION :: TRUE - Hemos mirado hace 15 minutos");
//                    return true;
//                } else {
//                    //LogWrapper::get_instance()->write_log("INCIDENCIA EXPEDICION :: FALSE - No ha pasado el tiempo estipulado desde la última consulta");
//                    return false;
//                }
//            case "TRANSITO":
//    //DAY AGO
//                if ((diff_time(strtotime($_expedicion['fecha_estado']))) > 86400000) {
//                    //LogWrapper::get_instance()->write_log("TRANSITO :: TRUE - Hemos mirado hace 1 día");
//                    return true;
//                } else {
//                    //LogWrapper::get_instance()->write_log("TRANSITO :: FALSE - No ha pasado el tiempo estipulado desde la última consulta");
//                    return false;
//                }
//            case "REPARTO":
//    //60 MINUTES AGO
//                if ((diff_time(strtotime($_expedicion['fecha_estado']))) > 3600000) {
//                    //LogWrapper::get_instance()->write_log("REPARTO :: TRUE - Hemos mirado hace 60 minutos");
//                    return true;
//                } else {
//                    //LogWrapper::get_instance()->write_log("REPARTO :: FALSE - No ha pasado el tiempo estipulado desde la última consulta");
//                    return false;
//                }
//            case "PENDIENTE":
//    //60 MINUTES AGO
//                if ((diff_time(strtotime($_expedicion['fecha_estado']))) > 3600000) {
//                    //LogWrapper::get_instance()->write_log("PENDIENTE :: TRUE - Hemos mirado hace 60 minutos");
//                    return true;
//                } else {
//                    //LogWrapper::get_instance()->write_log("PENDIENTE :: FALSE - No ha pasado el tiempo estipulado desde la última consulta");
//                    return false;
//                }
//            default:
//                //LogWrapper::get_instance()->write_log("DEFAULT :: FALSE - El estado de la expedición " . $_expedicion['exp_cod'] . " es " . $_expedicion['estado']);
//                return false;
//        }
//    }
//
//    function diff_time ($_date_expedicion){
//        return abs($_date_expedicion * 1000 - strtotime(date('Y/m/d h:i:s')) * 1000);
//    }

    /** DANIEL BARREIRO - 27/04/2020: Agrega el contenido de la columna "Método de envío"*/

    function add_order_column_content_shipping_method($column)
    {
        require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
        global $post;
        $order = wc_get_order($post->ID);
        if ('shipping_method_col' === $column) {
            if (!is_null($order))
                echo $order->get_shipping_method();
        }
    }

    add_action('manage_shop_order_posts_custom_column', 'add_order_column_content_shipping_method');

    /* Añadimos una columna en el listado de pedidos del FRONTEND para ver el link de seguimiento.
     *
     *
     * function sv_wc_add_my_account_orders_column($columns)
    {
        $new_columns = array();
        foreach ($columns as $key => $name) {
            $new_columns[$key] = $name;
            // add ship-to after order status column
            if ('order-status' === $key) {
                $new_columns['order-ship-to'] = __('Estado envío Nacex', 'textdomain', 'nacex');
            }
        }
        return $new_columns;
    }

    add_filter('woocommerce_my_account_my_orders_columns', 'sv_wc_add_my_account_orders_column');*/
    /**
     * Adds data to the custom "ship to" column in "My Account > Orders".
     *
     * @param \WC_Order $order the order object for the row
     */
    /*function sv_wc_my_orders_ship_to_column($order)
    {
        $id = $order->get_id();
        $exp = array();
        $exp_nacex = new ExpeditionDAO;
        $exp = $exp_nacex->select_by_order($id);
        echo '<div style="color:white !important;">';
        foreach ($exp as $seg) {
            if ($seg->get_data()["ag_cod_num_exp"] != null) {
                echo '<button class="button button-primary" style="background-color: #FF8D33; color: white; font-size: small; margin: 3px" onclick=window.open(' . '"' . 'https://www.nacex.es/seguimientoFormularioExterno.do?intcli=' . $seg->get_data()["ag_cod_num_exp"] . '&intcliv=c' . '"' . ');>Seguimiento: ' . $seg->get_data()["ag_cod_num_exp"] . '</button>';
            }
        }
        echo '</div>';
    }

    add_action('woocommerce_my_account_my_orders_column_order-ship-to', 'sv_wc_my_orders_ship_to_column');*/

    if (get_option('nacex_show_f_expe_state') == "SI") {
        /** INFO: ANTONIO FERNANDEZ - 18/11/2019: Añadimos el tracking del envio dentro del detalle del pedido en el frontend */
        function misha_view_order_and_thankyou_page($order_id)
        {
            $exp = array();
            $expDAO = new ExpeditionDAO();
            $exp = $expDAO->select_by_order($order_id);
            $element = count($exp);
            $fecha_alta = DateTime::createFromFormat("Y-m-d H:i:s", $exp[$element - 1]->get_data()['fecha_alta']);
            if ($fecha_alta != false) {
                echo '<h2 style="color:orange">' . __('Nacex shipping status', 'nacex') . '</h2>';
                if ($exp[$element - 1]->get_data()['estado'] == "ANULADA" || $exp[$element - 1]->get_data()['estado'] == "ENTREGADO") {
                    echo ' <table class="woocommerce-table shop_table gift_info">
                            <tbody>
                            <tr style="color: orangered">
                                <th>' . __('Expedition', 'nacex') . ':</th>
                                <td style="font-weight: bold; display: flex !important; align-items: center">' . $exp[$element - 1]->get_data()["ag_cod_num_exp"] . '</td>
                            </tr>
                            <tr>
                                <th>' . __('Date', 'nacex') . ':</th>
                                <td>' . $fecha_alta->format("d-m-Y H:i:s") . '</td>
                            </tr>
                            <tr>
                                <th>' . __('Status', 'nacex') . ':</th>
                                <td>' . $exp[$element - 1]->get_data()["estado"] . '</td>
                            </tr>';
                } else {
                    $ncxws = ServiceFactory::get_instance()->get(NacexWebService::class);
                    $est = $ncxws->get_estado_expedicion($exp[$element - 1]->get_data()['exp_cod']);
                    echo ' <table class="woocommerce-table shop_table gift_info">
                                    <tbody>
                                    <tr style="color: orangered">
                                        <th>' . __('Expedition', 'nacex') . ':</th>
                                        <td style="font-weight: bold; font-size: 80% ; display: flex !important; align-items: center">' . $exp[$element - 1]->get_data()["ag_cod_num_exp"] . '<button class="button button-primary" style="background-color: #FF8D33; color: white; font-size: xx-small; margin: 3px; width:90px; height:25px" onclick=window.open(' . '"' . 'https://www.nacex.es/seguimientoFormularioExterno.do?intcli=' . $exp[$element - 1]->get_data()["ag_cod_num_exp"] . '&intcliv=c' . '"' . ');>' . __('Tracking', 'nacex') . '</button></td>
                                    </tr>
                                    <tr>
                                        <th>' . __('Register expedition', 'nacex') . ':</th>
                                        <td>' . $fecha_alta->format("d-m-Y H:i:s") . '</td>
                                    </tr>
                                    <tr>
                                    <th>' . __('Obs.', 'nacex') . ':</th>
                                    <td>' . $est[3][0] . '</td>
                                    </tr>
                                    <tr>
                                        <th>' . __('Status', 'nacex') . ':</th>
                                        <td>' . $est[4][0] . '</td>
                                    </tr>';

                }
                echo '</tbody>
                        </table>';
            }

            /*foreach ($exp as $env) {
                $cod = $env->get_data()["exp_cod"];
                $est = $ncxws->get_estado_expedicion($cod);
                $est = json_decode(json_encode($est), TRUE);
                echo '<table class="woocommerce-table shop_table gift_info">
                <tbody>
                <tr style="color: orangered">
                    <th>Expedición:</th>
                    <td style="font-weight: bold; display: flex !important; align-items: center">' . $est[6][0] . '/' . $est[7][0] . '  <button class="button button-primary" style="background-color: #FF8D33; color: white; font-size: xx-small; margin: 3px; width:90px; height:25px" onclick=window.open(' . '"' . 'https://www.nacex.es/seguimientoFormularioExterno.do?intcli='  . $est[6][0] . '/' . $est[7][0] .  '&intcliv=c' . '"' . ');>Seguir envío</button></td>
                </tr>
                <tr>
                    <th>Fecha:</th>
                    <td>' . $est[1][0] . '</td>
                </tr>
                <tr>
                    <th>Hora:</th>
                    <td>' . $est[2][0] . '</td>
                </tr>
                <tr>
                    <th>Obs:</th>
                    <td>' . $est[3][0] . '</td>
                </tr>
                <tr>
                    <th>Estado:</th>
                    <td>' . $est[4][0] . '</td>
                </tr>
                </tbody>
            </table>';*/
        }

        add_action('woocommerce_view_order', 'misha_view_order_and_thankyou_page', 20);
    }
endif;