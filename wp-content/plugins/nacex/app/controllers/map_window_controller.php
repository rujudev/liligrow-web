<?php
require("C:/xampp/htdocs/wp522/wp-load.php");
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class MapWindow
    {

        public function __construct()
        {
            require_once("../../../../../wp-content/plugins/nacex/app/controllers/nacex_web_service.php");
            require_once("../../../../../wp-content/plugins/nacex/app/utils/constants_holder.php");
            require_once("../../../../../wp-content/plugins/nacex/app/views/nacex_shop_window.php");
            $this->html = new NacexShopWindow;
            $this->init_map();
        }

        private function init_map()
        {
            $this->html->cabecera();
            $this->agenciasshopmaps();
        }

        private function agenciasshopmaps()
        {
            global $woocommerce;
            $cp = $woocommerce->customer->get_shipping_postcode();
            //define('ABSPATH', dirname(__FILE__) . '/');
            $content = scandir("../../../../../wp-content/plugins/nacex/files/");
            $path = realpath('../../../../..');
            $icon = plugins_url("/nacex/images/");
            $file = $path . "/wp-content/plugins/nacex/files/" . $content[2];
            $csvAsArray = array_map(function ($v) {
                return str_getcsv($v, "|");
            }, file($file));
            $array_num = count($csvAsArray);
            $ws = new NacexWebService();
            $coordenadas = $ws->get_Agencia3($cp);
            $lat = floatval($coordenadas[9][0]);
            $long = floatval($coordenadas[10][0]);
            $agencias = $ws->getPuntoEntregaGPS($lat, $long);
            $chivato = 0;
            $tienda = array();
            foreach ($agencias as $agencia) {
                if ($chivato != 0) {
                    $age = $agencia->__toString();
                    $ag = explode("~", $age);
                    for ($i = 0; $i < $array_num; ++$i) {
                        if ($csvAsArray[$i][1] == $ag[12]) {
                            array_push($tienda, $csvAsArray[$i]);
                            break;
                        }
                    }
                }
                $chivato++;
            }
            $chivatomarker = 1;
            echo "<script>";
            echo "var uluru = {lat: " . $lat . " ,lng: " . $long . "}";
            // The map, centered at Uluru
            echo "var map = new google.maps.Map(document.getElementById('map'), {center: uluru,zoom: 13});";
            echo "var iconBase = '" . $icon . "'";
            foreach ($tienda as $punto) {

                echo "var marker" . $chivatomarker . " = new google.maps.Marker({position: {lat: " . str_replace(",", ".", $punto[7]) . ", lng: " . str_replace(",", ".", $punto[8]) . "}, map: map});";
                echo "marker" . $chivatomarker . ".setIcon(iconBase + 'shopIcons/_punto_NACEXshop_50.png');";
                echo "var infowindow" . $chivatomarker . " = new google.maps.InfoWindow({ content:'<h3 style='color:#E68800;'><b><u>" . utf8_encode($punto[2]) . "</u></b></h3><p style='color:#9D9E9D;'><b>" . $punto[3] . "</b></p><p style='color:#9D9E9D;'><b>" . $punto[4] . "</b></p><p style='color:#9D9E9D;'><b>" . $punto[5] . "</b></p><br><div align='right'><input type= 'button' style='background-color:#E68800; border-radius: 5px; font-weight: bold; text-color: #9d9e9d; border: none; outline:none; width:100px; height:30px;' class= 'ncx_shop_list' id='ncx_shop_list' value='Seleccionar' onclick='javascript:seleccionadoNacexShop(E,txt=)'></div>});";
                echo "google.maps.event.addListener(marker" . $chivatomarker . " , click, function() { infowindow" . $chivatomarker . ".open(map,marker" . $chivatomarker . ");});";

                $chivatomarker++;
            }
            echo "</script>";
            $this->html->footer();
        }
    }
endif;