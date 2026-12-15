<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class NacexZonesController
    {

        const TABLE = 'woocommerce_shipping_zones';

        public static $es_pen = 'NCX - España peninsular';
        public static $can = 'NCX - Canarias';
        public static $bal = 'NCX - Baleares';
        public static $pt = 'NCX - Portugal';
        public static $intee = 'NCX - Internacional Zona 3 - 5';
        public static $intpe = 'NCX - Internacional Zona 1 - 2';

        private $table_name;
        private $log;

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
            require_once(dirname(__FILE__) . '/../utils/database_manager.php');
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');

            $db = &ServiceFactory::get_instance()->get(DatabaseManager::class);
            $this->table_name = $db->table_name(self::TABLE);
            $this->log = LogWrapper::get_instance();
        }

        public static function parse_zones_option_setting($zones)
        {
            $z = array();
            foreach ($zones as $zone) {
                $z[$zone['id']] = $zone['zone_name'];
            }
            return $z;
        }

        public function parse_selected_zones($zones)
        {
            $z = array();
            foreach ($zones as $zone) {
                $name = null;
                switch ($zone) {
                    case ConstantsHolder::ZONA_ESP_PEN:
                        $name = self::$es_pen;
                        break;
                    case ConstantsHolder::ZONA_BALEARES:
                        $name = self::$bal;
                        break;
                    case ConstantsHolder::ZONA_CANARIAS:
                        $name = self::$can;
                        break;
                    case ConstantsHolder::ZONA_PORTUGAL:
                        $name = self::$pt;
                        break;
                    case ConstantsHolder::ZONA_INTERNACIONALEE:
                        $name = self::$intee;
                        break;
                    case ConstantsHolder::ZONA_INTERNACIONALPE:
                        $name = self::$intpe;
                        break;
                }
                if ($name) {
                    $sz = $this->get_zone_by_name($name);
                    if ($sz) {
                        $z[] = $sz->get_id();
                    }
                }
            }
            return $z;
        }

        public function init_zones()
        {
            // Si está habilitado el módulo de woocommerce, creamos e inicializamos las zonas
            if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
                in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
                $this->log->write_log("NacexZonesController - init_zones() - INICIO - Inicialización de las zonas por defecto de los servicios de envío");
                $spain = !mb_detect_encoding(self::$es_pen, "UTF-8") ? iconv(mb_detect_encoding(self::$es_pen), "UTF-8", self::$es_pen) : self::$es_pen;
                $this->create_zone_if_not_exists($this->get_es_pen_states(), 'state', $spain, 'ES');
                $this->create_zone_if_not_exists(array('GC', 'TF'), 'state', self::$can, 'ES');
                $this->create_zone_if_not_exists(array('PM'), 'state', self::$bal, 'ES');
                $this->create_zone_if_not_exists(array('PT'), 'country', self::$pt);
                $this->create_zone_if_not_exists(array('FR', 'DE', 'IT', 'NL', 'GB', 'LU', 'BE'), 'country', self::$intpe);
                $this->create_zone_if_not_exists(array('AT', 'GR', 'SK', 'EE', 'HU', 'IE', 'LV', 'LT', 'PL', 'CZ', 'SE', 'CH', 'FI', 'NO'), 'country', self::$intee);
                $this->log->write_log("NacexZonesController - init_zones() - FIN - Inicialización de las zonas por defecto de los servicios de envío");

                /** DANIEL BARREIRO: 30082019 */
                $this->sort_ncx_default_zones();
            }
        }

        public function get_zone_by_name($zone_name)
        {
            global $wpdb;

            $query = "SELECT zone_id FROM " . $this->table_name . " WHERE zone_name = '$zone_name';";
            $result = $wpdb->get_results($query);

            if (is_array($result) && !empty($result)) {
                $result = new WC_Shipping_Zone($result[0]->zone_id);
            } else {
                $result = false;
            }

            return $result;
        }

        private function create_zone_if_not_exists($location_codes, $locations_type, $zone_name, $country = null)
        {
            $exists = $this->get_zone_by_name($zone_name);
            if (!$exists) {
                $zone = new WC_Shipping_Zone();
                $zone->set_zone_name($zone_name);
                $zone->set_zone_locations(
                    $this->format_locations($location_codes, $locations_type, $country));
                $zone->save();
            }
        }

        public function delete_zones()
        {
            $this->log->write_log("NacexZonesController - delete_zones() - INICIO - Borrado de las zonas por defecto de los servicios de envío");
            $delivery_zones = WC_Shipping_Zones::get_zones();
            foreach ((array)$delivery_zones as $key => $the_zone) {
                if ($the_zone['zone_name'] == self::$es_pen ||
                    $the_zone['zone_name'] == self::$can ||
                    $the_zone['zone_name'] == self::$bal ||
                    $the_zone['zone_name'] == self::$pt ||
                    $the_zone['zone_name'] == self::$intpe ||
                    $the_zone['zone_name'] == self::$intee
                ) {
                    WC_Shipping_Zones::delete_zone($the_zone['id']);
                }
                $this->log->write_log("NacexZonesController - delete_zones() - FIN - Borrado de las zonas por defecto de los servicios de envío");
            }
        }

        private function get_es_pen_states()
        {
            $es_states = WC()->countries->get_states()['ES'];
            unset($es_states['PM'], $es_states['CE'], $es_states['GC'],
                $es_states['ML'], $es_states['TF']);
            return array_keys($es_states);
        }

        private function format_locations($location_codes, $type, $country = null)
        {
            $country_code = $country ? "$country:" : '';

            $formatted_locations = array();
            foreach ($location_codes as $code) {
                $formatted_locations[] = (object)array(
                    'code' => $country_code . $code,
                    'type' => $type
                );
            }
            return $formatted_locations;
        }

        /** DANIEL BARREIRO: 30082019 */
        public function sort_ncx_default_zones()
        {
            $this->log->write_log("NacexZonesController - sort_ncx_default_zones() - INICIO - Reordenación de las zonas para que no que de el la del país general de defecto de woocommerce al principio.");

            //wp_woocommerce_shipping_zones
            global $wpdb;

            $query = "SELECT * FROM " . $this->table_name . " WHERE zone_name NOT LIKE '%NCX%'";
            $result = $wpdb->get_results($query);

            if (is_array($result) && !empty($result)) {
                $sort_index = 99;
                foreach ($result as $res) {
                    if ($res->zone_order < 99) {
                        $zona = WC_Shipping_Zones::get_zone($res->zone_id);
                        $zona->set_zone_order($zona->get_zone_order() + $sort_index);
                        $zona->save();
                    }
                }
            }

            $this->log->write_log("NacexZonesController - sort_ncx_default_zones() - FIN - Reordenación de las zonas para que no que de el la del país general de defecto de woocommerce al principio.");
        }
        /** /DANIEL BARREIRO: 30082019 */
    }

endif;