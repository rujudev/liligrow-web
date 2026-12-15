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
    require_once(dirname(__FILE__) . '/../controllers/nacex_zones_controller.php');
    require_once(dirname(__FILE__) . '/../utils/Nacex_Shipping_Utilities.php');

    class Nacex_Shipping_Methods extends WC_Shipping_Method
    {
        public function __construct($instance_id = 0)
        {
            $this->instance_id = absint($instance_id);

            // Comprobamos los ID's por defecto para asignárselo desde un principio
            $this->id = $this->assignMethodId();//this is the id of our shipping method

            // Verificamos el tipo de servicios que es (std o shp)
            $servicios = ConstantsHolder::getAllTypeServices($this->id);
            //$this->method_title = __($servicios[$this->id]['nombre'], 'nacex');

            // Lo que intentamos hacer es coger el nombre que nos ponen en el campo del servicio del admin
            //woocommerce_NACEX_27_title
            $request = isset($_REQUEST['data']) && $_REQUEST['data']['woocommerce_' . $this->id . '_title'] ? $_REQUEST['data']['woocommerce_' . $this->id . '_title'] : null;
            if (is_null($request)) $this->method_title = isset($servicios[$this->id]['frontend']) ? __($servicios[$this->id]['frontend'], 'nacex') : __($servicios[$this->id]['nombre'], 'nacex');
            else $this->method_title = $request;

            // Los nuevos  métodos no tienen descripción de momento, por lo que tendremos que ponerles el nombre
            $descripcion = (isset($servicios[$this->id]['descripcion'])) ?
                $servicios[$this->id]['descripcion'] :
                $this->method_title;

            $this->method_description = __($descripcion, 'nacex');
            //add to shipping zones list
            $this->supports = array(
                'shipping-zones',
                //'settings', //use this for separate settings page
                'instance-settings',
                'instance-settings-modal',
            );
            //make it always enabled
            $this->title = __($servicios[$this->id]['nombre'], 'nacex');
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

            //$label = $new_class->label($package, $this->instance_settings['precio_fijo'], $this->instance_settings['precio_min_gratuito'], $this->instance_settings['precio_calculo_automatico'], $this->instance_settings['precio_zona_peso'], $this->id, $intance_settings['title']);
            $label = $new_class->label($package, $this->instance_settings['precio_fijo'], $this->instance_settings['precio_min_gratuito'], $this->instance_settings['precio_calculo_automatico'], $this->instance_settings['precio_zona_peso'], $this->id, $this->instance_settings['title']);

            $this->add_rate(array(
                    'id' => $this->id,
                    'label' => $label,
                    'cost' => $new_class->calculate_shipping_cost($package, $this->instance_settings['precio_fijo'], $this->instance_settings['precio_min_gratuito'], $this->instance_settings['precio_calculo_automatico'], $this->instance_settings['precio_zona_peso'], $this->id, $this->method_title),
                    'package' => $package,
                    //'taxes' => true,
                    'taxes' => $taxes,
                    'calc_tax' => $this->instance_settings['calc_tax']
                )
            );
        }

        private function assignMethodId()
        {
            $utils = new Nacex_Shipping_Utilities ();

            $nombre_clase = get_class($this);
            $id_clase = explode('_', $nombre_clase); // El id será la última posición

            $existe_id = $utils->array_find_key($id_clase[sizeof($id_clase) - 1], ConstantsHolder::getAllServices());
            return ($existe_id !== -1) ? $existe_id : '';
        }
    }

endif;