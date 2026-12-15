<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/nacex_carrier.php');
    require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
    require_once(dirname(__FILE__) . '/nacex_shiping_methods.php');

    add_action('woocommerce_shipping_init', 'init_nacex_shop_methods');
    function init_nacex_shop_methods()
    {
        $methods = ConstantsHolder::getServiciosNacexShop();
        $original = 'Nacex_Shipping_Methods';
        foreach ($methods as $id => $met) {
            $classname = 'Nacex_Shipping_Method_';
            $servicio = explode('_', $id);

            if (isset($servicio[1])) {
                $classname .= $servicio[1];

                // Creamos el alias para la clase general del Servicio
                if (!class_exists($classname)) {
                    //class_alias('Nacex_Shipping_Methods', $classname);
                    // Creado de esta forma al preguntar por el nombre de la clase devolverá el nombre del Alias, no de la Original
                    eval("class $classname extends $original {}");
                }
            }
        }
    }

    //ADD SHIPPING METHOD
    add_filter('woocommerce_shipping_methods', 'add_nacex_shipping_method_shop');
    function add_nacex_shipping_method_shop($methods)
    {
        $avail_serv = get_option('nacex_available_tip_nxshop_ser', array());
        foreach ($avail_serv as $serv_id) {
            if ($serv_id === 'none') {
                continue;
            } else {
                $servicio = explode('_', $serv_id);
                if (isset($servicio[1])) $methods[$serv_id] = 'Nacex_Shipping_Method_' . $servicio[1];
                else $methods['NACEX_' . $serv_id] = 'Nacex_Shipping_Method_' . $serv_id;
            }
        }
        return $methods;
    }

    /** INFO: ANTONIO FERNANDEZ - 23/09/2019: Añadimos el filtro y la función para que muestre los transportistas disponibles
     * dependiente de los paises*/

    add_filter('woocommerce_package_rates', 'available_nacex_shop', 10, 2);

    function available_nacex_shop($available_shipping_methods, $package)
    {

        if ($package['destination']['country'] != 'ES' && $package['destination']['country'] != 'PT' && $package['destination']['country'] != 'AD') {
            foreach ($available_shipping_methods as &$value) {
                if (array_key_exists($value->get_id(), ConstantsHolder::getServiciosNacexShop())) {
                    unset($available_shipping_methods[$value->get_id()]);
                }
            }
        }
        if (get_option('nacex_mostrar_coste0') == 'NO') {
            foreach ($available_shipping_methods as $key => $metodo) {
                if ($metodo->get_cost() == 0.00) {
                    unset($available_shipping_methods[$key]);
                }
            }
        }

        return $available_shipping_methods;
    }

endif;