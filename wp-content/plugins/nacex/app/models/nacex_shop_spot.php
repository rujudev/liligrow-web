<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class NacexShopSpot
    {

        private $codigo;
        private $alias;
        private $nombre;
        private $direccion;
        private $cp;
        private $poblacion;
        private $provincia;
        private $telefono;

        public function __construct()
        {
        }

        public static function set_session_data($spot)
        {
//            $_SESSION['nacex_shop_spot'] = serialize($spot);
            WC()->session->set('nacex_shop_spot', serialize($spot));
        }

        public static function unset_session_data()
        {
//            unset($_SESSION['nacex_shop_spot']);
            WC()->session->__unset('nacex_shop_spot');
        }

        public static function get_session_data()
        {
//            return unserialize($_SESSION['nacex_shop_spot']);
            return unserialize(WC()->session->get('nacex_shop_spot'));
        }

        public static function is_session_data_set()
        {
//            return isset($_SESSION['nacex_shop_spot']);
            return WC()->session->__isset('nacex_shop_spot');
        }

        public function get_codigo()
        {
            return $this->codigo;
        }

        public function get_alias()
        {
            return $this->alias;
        }

        public function get_nombre()
        {
            return $this->nombre;
        }

        public function get_direccion()
        {
            return $this->direccion;
        }

        public function get_cp()
        {
            return $this->cp;
        }

        public function get_poblacion()
        {
            return $this->poblacion;
        }

        public function get_provincia()
        {
            return $this->provincia;
        }

        public function get_telefono()
        {
            return $this->telefono;
        }

        public function set_codigo($codigo)
        {
            $this->codigo = $codigo;
        }

        public function set_alias($alias)
        {
            $this->alias = $alias;
        }

        public function set_nombre($nombre)
        {
            $this->nombre = $nombre;
        }

        public function set_direccion($direccion)
        {
            $this->direccion = $direccion;
        }

        public function set_cp($cp)
        {
            $this->cp = $cp;
        }

        public function set_poblacion($poblacion)
        {
            $this->poblacion = $poblacion;
        }

        public function set_provincia($provincia)
        {
            /** ANTONIO FERNANDEZ - 02/10/2019: Cambiamos la función para que cuando sea un Nacexshop la provicia la ponga por codigo y
             * no por nombre (M en vez de MADRID) para que no falle al hacer cambio de metodo de envio dentro del pedido*/
            $this->provincia = WC()->customer->get_shipping_state();
        }

        public function set_telefono($telefono)
        {
            $this->telefono = $telefono;
        }
    }

endif;