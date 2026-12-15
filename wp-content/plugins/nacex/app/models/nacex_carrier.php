<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once dirname(__FILE__) . './../../../woocommerce/includes/class-wc-tax.php';

    abstract class NacexCarrier extends WC_Shipping_Method
    {

        public static function is_nacex_carrier($code)
        {
            return self::is_nacex_standard($code)
                || self::is_nacex_shop($code)
                || self::is_nacex_international($code);
        }

        public static function is_nacex_standard($code)
        {
            return in_array($code, array_keys(ConstantsHolder::getServiciosNacex()));
        }

        public static function is_nacex_shop($code)
        {
//SET PREFIX NACEX_ TO GENERATE THE SHIPMENT
            if (substr($code, 0, 5) != "NACEX") {
                $code = "NACEX_" . $code;
            }

            return in_array($code, array_keys(ConstantsHolder::getServiciosNacexShop()));
        }

        public static function is_nacex_international($code)
        {
            return in_array($code, array_keys(ConstantsHolder::getServiciosNacexInt()));
        }

        public static function nacex_carrier_type($code)
        {
            if (self::is_nacex_standard($code)) {
                return 'std';
            } else if (self::is_nacex_shop($code)) {
                return 'shop';
            } else if (self::is_nacex_international($code)) {
                return 'int';
            } else {
                return false;
            }
        }

//SET PARAMETERS FOR CARRIER IN CART
        public static function get_carrier_info($id)
        {
            switch (self::nacex_carrier_type($id)) {
                case 'std':
                    return ConstantsHolder::getServiciosNacex()[$id];
                case 'shop':
                    return ConstantsHolder::getServiciosNacexShop()[$id];
                case 'int':
                    return ConstantsHolder::getServiciosNacexInt()[$id];
                default:
                    return false;
            }
        }
    }

    add_filter('woocommerce_cart_shipping_method_full_label', 'nacex_shipping_label', PHP_INT_MAX, 2);
    function nacex_shipping_label($label, $method)
    {
        $pack_iconos = explode('|', get_option('nacex_logo_pack'));
        $pack_carpeta = $pack_iconos[0];
        $pack_ext = $pack_iconos[1];
        $posicion_moneda = get_option('woocommerce_currency_pos');
        $labelMod = $label;
        if ($posicion_moneda == 'right' || $posicion_moneda == 'right_space') {
            if (substr($label, -6, 6) != "GRATIS" && strpos($label, 'amount">') !== false) {
                $label = substr($label, 0, -43);
                $pos1 = explode('amount">', $label);
                $label = $pos1[0] . 'amount"><b>' . $pos1[1];
                $pos2 = explode('<span class="woocommerce-Price-currencySymbol">', $labelMod);
                $label = $pos2[0] . '</b><span class="woocommerce-Price-currencySymbol">';
                if (sizeof($pos2) > 1) $label .= $pos2[1];
            }
        }

        $info = NacexCarrier::get_carrier_info($method->get_method_id());
        if ($info) {
            $width = '20px';
            //$image_url = plugins_url("/../../images/" . $pack_carpeta . '/' . $info['imagen'] . '.' . $pack_ext, __FILE__);
            $uri_image = "nacex/images/" . $pack_carpeta . '/' . $info['imagen'] . '.' . $pack_ext;
            $image_url = plugin_dir_url('nacex') . $uri_image;

            // Exist image path, not to a URL
            if (!file_exists(WP_PLUGIN_DIR . '/' . $uri_image)) {
                if (NacexCarrier::is_nacex_shop($method->get_method_id())) {
                    $image_url = plugin_dir_url('nacex') . "nacex/images/" . $pack_carpeta . '/' . "nacexshop_servicio_31." . $pack_ext;
                } else {
                    $image_url = plugin_dir_url('nacex') . "nacex/images/" . $pack_carpeta . '/' . "nacex_servicio_27." . $pack_ext;
                }
            }

            // Configuramos si mostramos la descripción desde admin
            $isDescEnabled = get_option('nacex_show_carrier_desc') === 'SI';

            // Si está habilitada, rellenamos descripción
            $desc = $isDescEnabled ? $info['descripcion'] : '';

            // Check DB for modified image or description
            $modified_info = get_option("woocommerce_" . $method->get_method_id() . "_settings");
            if ($modified_info) {
                $image_url = $modified_info[NacexCarrier::$field_image_url];
                $desc = $isDescEnabled ? $modified_info[NacexCarrier::$field_description] : '';
            }
            $img_html = "  <img style='width: $width; vertical-align:top;' src='$image_url'>";

            if ($isDescEnabled) {
                $desc_html = "<br><b style='display: table-cell; font-size: 13px; color:" . get_option('nacex_carrier_desc_color') . ";'>$desc</b></br>";
                $label .= $img_html . $desc_html;
            } else $label .= $img_html;
        }
        return $label;
    }

    /** INFO: Función para calcular las tasas de los gastos de manipulación - como tasa (que no iumpuesto) */
    function woocommerce_nacex_handling_fee()
    {
        if (get_option('nacex_gastos_manipulacion') == 'SI' && (isset($_POST["shipping_method"]) == false || substr($_POST["shipping_method"][0], 0, 5) == 'NACEX')) {
            global $woocommerce;
            $handling_fee = get_option('nacex_gastos_manipulacion_val');
            $woocommerce->cart->add_fee(__('Handling', 'nacex'), $handling_fee, true);
        }
    }

    add_action('woocommerce_cart_calculate_fees', 'woocommerce_nacex_handling_fee');

    /** INFO: ANTONIO FERNANDEZ - 13/11/2019: Función para añadir el total de envio (Envio + Manipulación) */

    add_action('woocommerce_cart_totals_before_order_total', 'nacex_handling_label', 9, 0);
    add_action('woocommerce_review_order_before_order_total', 'nacex_handling_label', 9, 0);
    function nacex_handling_label()
    {
        if (get_option('nacex_gastos_manipulacion') == 'SI' && (isset($_POST["shipping_method"]) == false || substr($_POST["shipping_method"][0], 0, 5) == 'NACEX')) {
            $taxes = new WC_Tax();
            $ratesloc = $taxes::get_tax_location();
            $rate = array(
                'country' => $ratesloc[0],
                'state' => '',
                'city' => $ratesloc[3],
                'postcode' => $ratesloc[2],
                'tax_class' => '',
            );
            $ivarates = $taxes::find_rates($rate);
            // A algún cliente le pasaba que tenía sólo el array[3] y no tenía la key [1], por lo que decidí hacer esto
            $keys = array_keys($ivarates);

            echo "<tr class='cart-handling'>
                      <tr class='cart-handling'>
                        <th>" . __('Total shipping', 'nacex') . "</th>
                        <td data-title='TotalEnvio'>
                            <span class='woocommerce-Price-amount amount'><b>";
            //echo number_format(get_option('nacex_gastos_manipulacion_val') * (1 + ($ivarates[1]['rate'] / 100)) + WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2);
            echo number_format(get_option('nacex_gastos_manipulacion_val') * (1 + ($ivarates[$keys[0]]['rate'] / 100)) + WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2);
            echo "<span class='woocommerce-Price-currencySymbol'>€</span>
                            </b></span>
                        </td>
                      </tr>";
        }
    }
endif;