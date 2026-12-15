<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class RatesController
    {

        private $dao;
        private $log;

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../models/rate_dao.php');
            require_once(dirname(__FILE__) . '/../controllers/rates_nacex_list_table.php');
            require_once(dirname(__FILE__) . '/../controllers/rates_controller.php');
            require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');

            $this->dao = &ServiceFactory::get_instance()->get(RateDAO::class);
            $this->log = LogWrapper::get_instance();

            $this->init();
        }

        public function init()
        {
            add_action('wp_ajax_nacex_save_rate', array($this, 'save_rate'));
            add_action('wp_ajax_nacex_update_rate', array($this, 'update_rate'));
            add_action('wp_ajax_nacex_delete_rate', array($this, 'delete_rate'));
            add_action('wp_ajax_nacex_refresh_rates_table_std', array($this, 'refresh_rates_table_std'));
            add_action('wp_ajax_nacex_get_shipping_zones', array($this, 'get_shipping_zones'));
            /** INFO: ANTONIO FERNANDEZ - 07/09/2019: Añadimos la accion para ejecutar la funcion que devuelve la zona y metodo
             * para su edición*/
            add_action('wp_ajax_nacex_get_shipping_zones_methods', array($this, 'get_shipping_zones_methods'));
        }

        /*
        function screen_options_table($status, $option, $value) {
            return $value;
        }
        */
        public function refresh_rates_table_std()
        {
            $list = new RatesNacexStandardListTable();

            $this->prepare_and_display_list_table($list);
            $valid = $this->are_rates_valid('std');

            exit($valid ? '1' : '0');
        }

        /*public function refresh_rates_table_shop() {
             $list = new RatesNacexShopListTable();

             $this->prepare_and_display_list_table($list);
             $valid = $this->are_rates_valid('shop');

             exit($valid ? '1' : '0');
         }

         public function refresh_rates_table_int() {
             $list = new RatesNacexInternationalListTable();

             $this->prepare_and_display_list_table($list);
             $valid = $this->are_rates_valid('int');

             exit($valid ? '1' : '0');
         }*/

        private function prepare_and_display_list_table($list_table)
        {
            $list_table->prepare_items();
            $list_table->display();
        }

        /** INFO: ANTONIO FERNANDEZ - 07/09/2019: Añadimos la funcion para devolver la zona y metodo en un array
         * Si devuelvo el array con return o exit no funciona, ya que js no lo interpreta, asi que lo devolvemos con JSON*/

        public function get_shipping_zones_methods()
        {
            $zone_name_selected = filter_input(INPUT_GET, 'zone_selected');
            $method_name_selected = filter_input(INPUT_GET, 'method_selected');
            $zonas = $this->get_shipping_zones_as_html_options($zone_name_selected);
            $metodos = $this->get_shipping_methods_as_html_options($method_name_selected);
            $options = array(
                'zonas' => $zonas,
                'metodos' => $metodos,
            );
            wp_send_json_success($options);
            //exit(json_encode($options));
        }

        public function get_shipping_zones()
        {
            $zone_name_selected = filter_input(INPUT_GET, 'zone_selected');
            $options = $this->get_shipping_zones_as_html_options($zone_name_selected);
            exit($options);
            /*$options = array(
                'zonas' => $zonas,
            );
            wp_send_json_success($options);*/

        }

        public function get_shipping_zones_as_html_options($zone_id = null)
        {
            $zones = $this->dao->get_all_zones();
            $options = '';
            foreach ($zones as $zone) {
                $id = $zone['zone_id'];
                $name = $zone['zone_name'];
                $selected = $zone_id === $name ? ' selected' : '';
                $options .= "<option value='$name' $selected>$name</option>";
                /** INFO: ANTONIO FERNÁNDEZ - 06/09/2019: Comprueba que solo sean zonas NACEX*/
                /*if (substr($name, 0, 3) == 'NCX') {
                    $options .= "<option value='$name' $selected>$name</option>";
                }*/
            }
            return $options;
        }

        /*public function get_shipping_method() {
            $method_name_selected = filter_input(INPUT_GET, 'zone_selected');
            $options = $this->get_shipping_methods_as_html_options()($method_name_selected);
            exit($options);
        }*/

        /** INFO: ANTONIO FERNÁNDEZ - 06/09/2019: Añade los metodos de envio en la inserción del table rate */
        public function get_shipping_methods_as_html_options()
        {
            $methods = WC()->shipping->get_shipping_methods();
            $options = '';
            $options = "<option></option>";
            foreach ($methods as $method) {
                $id = $method->id;
                $name = $method->method_title;
                //$selected = $zone_id === $id ? ' selected' : '';
                /** INFO: ANTONIO FERNÁNDEZ - 06/09/2019: Comprueba que solo sean servicios NACEX*/
                if (substr($id, 0, 5) == 'NACEX') {
                    $options .= "<option value='$id'>$name</option>";
                }
            }
            return $options;
        }

        public function get_shipping_methods()
        {
            $methods = WC()->shipping->get_shipping->methods();
            foreach ($methods as $method) {
                /* $id = $zone['zone_id'];
                 $name = $zone['zone_name'];
                 $selected = $zone_id === $id ? ' selected' : '';
                 $options .= "<option value='$id' $selected>$name</option>";*/
            }
            //return $options;
        }

        public function save_rate()
        {
            $zona = filter_input(INPUT_POST, 'zona');
            $peso = filter_input(INPUT_POST, 'peso');
            $importe = filter_input(INPUT_POST, 'importe');
            $tip_serv = filter_input(INPUT_POST, 'tip_serv');

            $this->log->write_log("RatesController - save_rate() - INICIO - Guardar tarifa - Zona: $zona | Peso: $peso | Importe: $importe | Servicio: $tip_serv");

            $result = $this->create_rate_db($zona, $peso, $importe, $tip_serv);

            if ($result) {
                $response_array['status'] = 'success';
            } else {
                $response_array['status'] = 'error';
            }

            $this->log->write_log("RatesController - save_rate() - FIN - Guardar tarifa - Zona: $zona | Peso: $peso | Importe: $importe | Servicio: $tip_serv", $result ? LogWrapper::INFO : LogWrapper::ERROR);

            header('Content-type: application/json');
            exit(json_encode($response_array));
        }

        public function update_rate()
        {
            $rate = filter_input(INPUT_POST, 'rate');
            $zona = filter_input(INPUT_POST, 'zona');
            /** INFO: ANTONIO FERNANDEZ - 09/09/2019: Añadimos metodo para que lo tenga en cuenta el metodo a la hora de actualizarlo*/
            $metodo = filter_input(INPUT_POST, 'metodo');
            $peso = filter_input(INPUT_POST, 'peso');
            $importe = filter_input(INPUT_POST, 'importe');

            $this->log->write_log("RatesController - update_rate() - INICIO - Guardar tarifa - Zona: $zona | Peso: $peso | Importe: $importe");

            $result = $this->update_rate_db($rate, $zona, $metodo, $peso, $importe);

            if ($result) {
                $response_array['status'] = 'success';
                $log_type = LogWrapper::INFO;
            } else if ($result === 0) {
                $response_array['status'] = 'warning';
                $log_type = LogWrapper::WARNING;
            } else {
                $response_array['status'] = 'error';
                $log_type = LogWrapper::ERROR;
            }

            $this->log->write_log("RatesController - update_rate() - FIN - Guardar tarifa - Zona: $zona | Peso: $peso | Importe: $importe", $log_type);

            header('Content-type: application/json');
            exit(json_encode($response_array));
        }

        public function delete_rate()
        {
            $id = filter_input(INPUT_POST, 'rate');

            $this->log->write_log("RatesController - delete_rate() - INICIO - Guardar tarifa - ID: $id");

            $result = $this->dao->delete($id);

            if ($result) {
                $response_array['status'] = 'success';
            } else {
                $response_array['status'] = 'error';
            }

            $this->log->write_log("RatesController - delete_rate() - FIN - Guardar tarifa - ID: $id", $result ? LogWrapper::INFO : LogWrapper::ERROR);

            header('Content-type: application/json');
            exit(json_encode($response_array));
        }

        private function update_rate_db($id, $zona, $metodo, $peso, $importe)
        {
            $rate = $this->dao->select($id);
            if (!is_null($zona)) {
                $rate->set_zona_id($zona);
            }
            /** INFO: ANTONIO FERNANDEZ - 09/09/2019: Añadimos metodo para que lo tenga en cuenta el metodo a la hora de actualizarlo */
            if (!is_null($metodo)) {
                $rate->set_tip_serv($metodo);
            }
            if (!is_null($peso)) {
                $rate->set_peso($peso);
            }
            if (!is_null($importe)) {
                $rate->set_importe($importe);
            }

            $result = $this->dao->update($rate);
            return $result;
        }

        private function create_rate_db($zona, $peso, $importe, $tip_serv)
        {
            $rate = new Rate();
            $rate->set_zona_id($zona);
            $rate->set_peso($peso);
            $rate->set_importe($importe);
            $rate->set_tip_serv($tip_serv);

            $result = $this->dao->insert($rate);
            return $result;
        }

        static public function render()
        {
            include_once(dirname(__FILE__) . '/../views/rates.php');
        }

        public function are_rates_valid($tip_serv)
        {
            $rates = $this->dao->select_all($tip_serv);
            $base_rates_number = count(array_filter($rates, array($this, 'filter_rates')));
            $zones_number = $this->count_zones($rates);
            return $base_rates_number === $zones_number;
        }

        private function count_zones($rates)
        {
            $zones = array();
            foreach ($rates as $r) {
                if (!in_array($r->get_zona_id(), $zones)) {
                    $zones[] = $r->get_zona_id();
                }
            }
            return count($zones);
        }

        private function filter_rates($rate)
        {
            return $rate->get_peso() === 0;
        }
    }

endif;