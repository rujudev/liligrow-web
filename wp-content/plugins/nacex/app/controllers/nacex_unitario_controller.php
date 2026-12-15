<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class NacexUnitarioController
    {

        const SESSION_RESULT_KEY = 'nacex_masivos_responses';

        private $checkout_controller;
        private $expDAO;
        private $log;
        private $nws;

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
            require_once(dirname(__FILE__) . '/../controllers/expedition_standard_controller.php');
            require_once(dirname(__FILE__) . '/../controllers/expedition_shop_controller.php');
            require_once(dirname(__FILE__) . '/../controllers/expedition_international_controller.php');
            require_once(dirname(__FILE__) . '/../controllers/checkout_controller.php');
            require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');

            $this->checkout_controller = &ServiceFactory::get_instance()->get(CheckoutController::class);
            $this->expDAO = &ServiceFactory::get_instance()->get(ExpeditionDAO::class);
            $this->nws = &ServiceFactory::get_instance()->get(NacexWebService::class);
            $this->log = LogWrapper::get_instance();

            add_action('admin_post_generate_expeditions', array($this, 'generate_expeditions'));
            add_action('wp_ajax_check_serv_types', array($this, 'check_serv_types'));
            add_action('wp_ajax_nacex_unitario_search', array($this, 'nacex_unitario_search'));
            add_action('wp_ajax_nacex_unitario_change_status', array($this, 'nacex_unitario_change_status'));
        }

        public function generate_expeditions()
        {
            $orders = json_decode(filter_input(INPUT_POST, 'orders'));
            $this->create_expeditions_from_orders($orders);

            $ctrl_class = $this->get_controller_class_name(filter_input(INPUT_POST, 'tip_serv'));
            if ($ctrl_class) {
                $controller = &ServiceFactory::get_instance()->get($ctrl_class);
                $responses = $controller->send_masivos($orders);
                $_SESSION[self::SESSION_RESULT_KEY] = $responses != null ? serialize($responses) : "";
            }

            // Redirect to Nacex configuration page
            wp_redirect(admin_url('admin.php?page=nacex_masivos'));

            die();
        }

        private function create_expeditions_from_orders($orders)
        {
            foreach ($orders as $order_id) {
                $exists_expedition = $this->expDAO->select_by_order($order_id);
                if (!$exists_expedition) {
                    $this->checkout_controller->create_expedition_from_order($order_id);
                }
            }
        }

        private function get_controller_class_name($tip_serv)
        {
            switch ($tip_serv) {
                case 'std':
                    $ctrl_class = ExpeditionStandardController::class;
                    break;
                case 'shop':
                    $ctrl_class = ExpeditionShopController::class;
                    break;
                case 'int':
                    $ctrl_class = ExpeditionInternationalController::class;
                    break;
                default:
                    return false;
            }
            return $ctrl_class;
        }

        public function nacex_unitario_search()
        {
            if ($_GET['id_pedido'] != null) {
                $expeditions = $this->expDAO->select_by_order($_GET['id_pedido']);
                foreach ($expeditions as $exp) {
                    $info_exp = $this->nws->get_info_envio($exp->get_data()['exp_cod']);
                    if ($info_exp['status'] === 'success') {
                        if ($info_exp['content'][0][0] == 'ERROR') $this->expDAO->bajaExp($exp->get_data()['exp_cod']);
                        else {
                            $expedition = new Expedition($info_exp);
                            $this->expDAO->update($expedition);
                        }
                    }
                }

                // Si un albarán ya se ha entregado???
                $imprimir = ($_GET['reimprimir'] == "false") ? null : true;
                $result = $this->expDAO->select_unitario_albaranes($_GET['id_pedido'], $imprimir);

                wp_send_json_success($result);
            } else {
                $error = new WP_Error('001', 'No user information was retrieved.', 'Some information');
                wp_send_json_error($error);
            }
        }

        public function nacex_unitario_change_status()
        {
            require_once(dirname(__FILE__) . '/../utils/Nacex_Shipping_Utilities.php');
            $_object = new Nacex_Shipping_Utilities();
            $_object->cambiar_estado();
        }

        public function check_serv_types()
        {
            $orders = $_POST['orders'];

            $shipping_methods = array();
            foreach ($orders as $id) {
                $order = wc_get_order($id);
                $order_shipping_methods = $order->get_items('shipping');
                foreach ($order_shipping_methods as $item) {
                    $order_shipping_method_id = $item->get_method_id();
                }
                $serv_type = NacexCarrier::nacex_carrier_type($order_shipping_method_id);
                if (!in_array($serv_type, $shipping_methods)) {
                    if (empty($shipping_methods)) {
                        $shipping_methods[] = $serv_type ? $serv_type : 'std';
                    } else {
                        exit(json_encode(array('status' => 'error')));
                    }
                }
            }
            header('Content-type: application/json');
            exit(json_encode(array('status' => 'success', 'tip_serv' => $shipping_methods[0])));
        }

        static public function render()
        {
            include_once(dirname(__FILE__) . '/../views/nacex_unitario.php');
        }
    }

endif;