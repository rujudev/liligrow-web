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

    require_once(dirname(__FILE__) . '/nacex_carrier.php');
    require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
    require_once(dirname(__FILE__) . '/../controllers/nacex_zones_controller.php');
    require_once(dirname(__FILE__) . '/../utils/Nacex_Shipping_Utilities.php');

    class Nacex_Shipping_Method_998 extends WC_Shipping_Method
    {
        public function __construct($instance_id = 0)
        {
            $new_class = new Nacex_Shipping_Utilities ();

            $this->instance_id = absint($instance_id);
            $this->id = 'NACEX_998';//this is the id of our shipping method
            $this->method_title = __(ConstantsHolder::getServiciosNacexInt()['NACEX_998']['nombre'], 'nacex');
            $this->method_description = __(ConstantsHolder::getServiciosNacexInt()['NACEX_998']['descripcion'], 'nacex');
            //add to shipping zones list
            $this->supports = array(
                'shipping-zones',
                //'settings', //use this for separate settings page
                'instance-settings',
                'instance-settings-modal',
            );
            //make it always enabled
            $this->title = __(ConstantsHolder::getServiciosNacexInt()['NACEX_998']['nombre'], 'nacex');
            $this->enabled = 'yes';
            $this->init();
        }

        function init()
        {
            // Load the settings API
            $this->init_form_fields();
            $this->init_settings();
            // Save settings in admin if you have any defined
            add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
        }

        //Fields for the settings page
        function init_form_fields()
        {
            //fileds for the modal form from the Zones window
            $new_class = new Nacex_Shipping_Utilities ();
            $form_fields = $new_class->init_form($this->method_title, $this->method_description, $this->id);
            $this->instance_form_fields = $form_fields;
            //$this->form_fields - use this with the same array as above for setting fields for separate settings page
        }

        public function calculate_shipping($package = array())
        {
            //as we are using instances for the cost and the title we need to take those values drom the instance_settings
            $intance_settings = $this->instance_settings;
            // Register the rate
            $new_class = new Nacex_Shipping_Utilities ();
            $taxes = !($this->instance_settings['tax_status'] === 'none');

            /** INFO: ANTONIO FERNANDEZ - 02/09/2019: Añadimos $label para que tenga en que cuando el envio es gratuito
             * ponga el nombre del servicio y al lado Gratis */

            $label = $new_class->label($package, $this->instance_settings['precio_fijo'], $this->instance_settings['precio_min_gratuito'], $this->instance_settings['precio_calculo_automatico'], $this->instance_settings['precio_zona_peso'], $this->id, $intance_settings['title']);

            $this->add_rate(array(
                    'id' => $this->id,
                    'label' => $label,
                    'cost' => $new_class->calculate_shipping_cost($package, $this->instance_settings['precio_fijo'], $this->instance_settings['precio_min_gratuito'], $this->instance_settings['precio_calculo_automatico'], $this->instance_settings['precio_zona_peso'], $this->id, $intance_settings['title']),
                    'package' => $package,
                    'taxes' => $taxes,
                    'calc_tax' => $this->instance_settings['calc_tax']
                )
            );
        }
    }

    class Nacex_Shipping_Method_999 extends WC_Shipping_Method
    {
        public function __construct($instance_id = 0)
        {
            $new_class = new Nacex_Shipping_Utilities ();

            $this->instance_id = absint($instance_id);
            $this->id = 'NACEX_999';//this is the id of our shipping method
            $this->method_title = __(ConstantsHolder::getServiciosNacexInt()['NACEX_999']['nombre'], 'nacex');
            $this->method_description = __(ConstantsHolder::getServiciosNacexInt()['NACEX_999']['descripcion'], 'nacex');
            //add to shipping zones list
            $this->supports = array(
                'shipping-zones',
                //'settings', //use this for separate settings page
                'instance-settings',
                'instance-settings-modal',
            );
            //make it always enabled
            $this->title = __(ConstantsHolder::getServiciosNacexInt()['NACEX_999']['nombre'], 'nacex');
            $this->enabled = 'yes';
            $this->init();
        }

        function init()
        {
            // Load the settings API
            $this->init_form_fields();
            $this->init_settings();
            // Save settings in admin if you have any defined
            add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
        }

        //Fields for the settings page
        function init_form_fields()
        {
            //fileds for the modal form from the Zones window
            $new_class = new Nacex_Shipping_Utilities ();
            $form_fields = $new_class->init_form($this->method_title, $this->method_description, $this->id);
            $this->instance_form_fields = $form_fields;
            //$this->form_fields - use this with the same array as above for setting fields for separate settings page
        }

        public function calculate_shipping($package = array())
        {
            //as we are using instances for the cost and the title we need to take those values drom the instance_settings
            $intance_settings = $this->instance_settings;
            // Register the rate
            $new_class = new Nacex_Shipping_Utilities ();

            $taxes = !($this->instance_settings['tax_status'] === 'none');

            /** INFO: ANTONIO FERNANDEZ - 02/09/2019: Añadimos $label para que tenga en que cuando el envio es gratuito
             * ponga el nombre del servicio y al lado Gratis */

            $label = $new_class->label($package, $this->instance_settings['precio_fijo'], $this->instance_settings['precio_min_gratuito'], $this->instance_settings['precio_calculo_automatico'], $this->instance_settings['precio_zona_peso'], $this->id, $intance_settings['title']);

            $this->add_rate(array(
                    'id' => $this->id,
                    'label' => $label,
                    'cost' => $new_class->calculate_shipping_cost($package, $this->instance_settings['precio_fijo'], $this->instance_settings['precio_min_gratuito'], $this->instance_settings['precio_calculo_automatico'], $this->instance_settings['precio_zona_peso'], $this->id, $intance_settings['title']),
                    'package' => $package,
                    'taxes' => $taxes,
                    'calc_tax' => $this->instance_settings['calc_tax']
                )
            );
        }
    }

//ADD SHIPPING METHOD
    add_filter('woocommerce_shipping_methods', 'add_nacex_shipping_method_int');
    function add_nacex_shipping_method_int($methods)
    {
        $avail_serv = get_option('nacex_available_tip_ser_int', array());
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

    add_filter('woocommerce_package_rates', 'available_nacex_internacional', 10, 2);

    function available_nacex_internacional($available_shipping_methods, $package)
    {

        if ($package['destination']['country'] == 'ES' || $package['destination']['country'] == 'PT' || $package['destination']['country'] == 'AD') {
            foreach ($available_shipping_methods as &$value) {
                if (array_key_exists($value->get_id(), ConstantsHolder::getServiciosNacexInt())) {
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