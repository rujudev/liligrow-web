<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class ShoplistController
    {
        protected $ws;
        protected $csv;

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
            require_once(dirname(__FILE__) . '/../views/nacex_shop_list.php');
            require_once(dirname(__FILE__) . '/../views/nacex_shop_window.php');
            require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
            require_once(dirname(__FILE__) . '/../models/tratar_csv_nacexshop.php');

            $this->ws = new NacexWebService();
            $this->csv = new tratar_csv_nacexshop();
        }

        public function agenciasshop($cp, $add)
        {
            $return = $this->getCoordinatesCheckConnection($cp, $add);

            $agencias = $this->ws->getPuntoEntregaGPS($return[1]);
            /** INFO: ANTONIO FERNANDEZ - 05/11/2019: Añadimos foreach para buscar el fichero droppoint */
            $provincias = ConstantsHolder::PROVINCIAS_ES;
            foreach ($provincias as $key => $provincia) {
                if (substr($cp, 0, 2) == $provincia['Codigo']) {
                    $prov = $key;
                    break;
                }
            }
            ViewlistShop::cabecera();
            $chivato = 0;
            $pack_iconos = explode('|', get_option('nacex_logo_pack'));
            $pack_carpeta = $pack_iconos[0];
            $pack_ext = $pack_iconos[1];
            $imghor = plugins_url('/nacex/images/'.$pack_carpeta.'/nacex_servicio_11.'.$pack_ext);
            //echo "<form name='shops' id='shops'>";
            echo "<div class='divlistado'>";

            if ($return[0]) {
                foreach ($agencias as $agencia) {
                    if ($chivato != 0) {
                        // Si hay conexión tratamos los datos de WS
                        $age = $agencia->__toString();
                        $ag = explode("~", $age);

                        // Recuperamos los datos del fichero que no nos devuelve WS
                        $csv_ag = explode("|", $this->csv->importFromCsvFile($ag[0], true)[0]);
                        $ag[] = $csv_ag[2];
                        $ag[] = $csv_ag[16];

                        $this->showList($ag, $imghor, $chivato, $prov);
                    }
                    $chivato++;
                }
            } else {
                $chivato = 1;
                $agencias = $this->getAgenciasTratadas($return[1]);
                foreach ($agencias as $agencia) {
                    $this->showList($agencia, $imghor, $chivato, $prov);
                    $chivato++;
                }
            }
            //echo "</form>";
            echo "<script>
            function hide_show (_object){
                if (document.getElementById(_object.name).style.display == 'none') {
                    // Añadimos el horario para que se muestre en el contenedor de al lado 
                    jQuery('#'+_object.name).appendTo('#horarios');
                    // Ocultamos todos los horarios que estivueran mostrándose
                    jQuery('.horario').hide();
                    // Mostramos el horario pulsado
                    document.getElementById(_object.name).style.display = 'inline-block';
                } else {
                    document.getElementById(_object.name).style.display = 'none';
                }
            };
        </script>
        <style>
            .divlistado {
                width: 70%;
                float: left;
            }
            .agencia img {
                display: inline-block;
                margin-left: 5px;
                vertical-align: middle;
            }
        </style>";

            echo "</div>";
            echo "<div id='horarios'>";
            echo "</div>";

            ViewlistShop::boton();
            ViewlistShop::footer();
        }

        private function showList($ag, $imghor, $chivato, $prov)
        {
            $tienda = $ag[15];
            $shop = $tienda . " (" . $ag[12] . ") | " . $ag[1];
            $sab = ($ag[10] == "null") ? "cerrado" : $ag[10];
            $dom = ($ag[11] == "null") ? "cerrado" : $ag[11];

            /** INFO: ANTONIO FERNANDEZ - 05/11/2019: Añadimos horario en la pantalla shoplist */
            echo "<div class='agencia'>";
            echo "<input type='radio' name='shop_item' id='shop_item' value='$chivato' shopcodigo='$ag[0]' shopalias='$ag[12]' shopnombre='$tienda' shopdireccion='$ag[1]' puebcp='$ag[3]' puebnombre='$ag[2]' provnombre='$prov' />&nbsp" . $shop;
            echo " <a href='#' onClick=\"MyWindow=window.open('https://maps.google.com/?q=$ag[13],$ag[14]','MyWindow','width=1024,height=768'); return false;\">[Ver Mapa]</a>";
            echo " <img name='horario_$chivato' src='$imghor' width='20' height='20' title='Pulsar Para Ver Horario' onclick='hide_show(this);' /> ";
            echo "</div>";
            echo "<div id='horario_$chivato' align='center' style='display: none;' class='horario'>";
            echo "<div id='paragraph' dir='ltr' style='font-size:14pt; color:#000000; font-family:Calibri'>";
            echo "<b>HORARIO - ($ag[12])</b><br>";
            echo "<hr>";
            echo "<table>";
            echo "<tr>";
            echo "<td><i><b>Lunes: </b></i></td><td>" . $ag[5] . "</td>";
            echo "</tr>";
            echo "<tr>";
            echo "<td><i><b>Martes: </b></i></td><td>" . $ag[6] . "</td>";
            echo "</tr>";
            echo "<tr>";
            echo "<td><i><b>Miércoles: </b></i></td><td>" . $ag[7] . "</td>";
            echo "</tr>";
            echo "<tr>";
            echo "<td><i><b>Jueves: </b></i></td><td>" . $ag[8] . "</td>";
            echo "</tr>";
            echo "<tr>";
            echo "<td><i><b>Viernes: </b></i></td><td>" . $ag[9] . "</td>";
            echo "</tr>";
            echo "<tr>";
            echo "<td><i><b>Sábado: </b></i></td><td>" . $sab . "</td>";
            echo "</tr>";
            echo "<tr>";
            echo "<td><i><b>Domingo: </b></i></td><td>" . $dom . "</td>";
            echo "</tr>";
            echo "</table>";
            echo "</div>";
            echo "<hr>";
            echo "</div>";
            echo "<br>";
        }

        public function agenciasshopmaps($cp, $add)
        {
            $window = new NacexShopWindow();
            echo $window->cabecera();
            $icon = plugins_url("/nacex/images/");

            $return = $this->getCoordinatesCheckConnection($cp, $add);

            $agencias = $this->ws->getPuntoEntregaGPS($return[1]);
            /** INFO: ANTONIO FERNANDEZ - 05/11/2019: Añadimos foreach para buscar el fichero droppoint */
            $provincias = ConstantsHolder::PROVINCIAS_ES;
            foreach ($provincias as $key => $provincia) {
                if (substr($cp, 0, 2) == $provincia['Codigo']) {
                    $prov = $key;
                    break;
                }
            }

            $tienda = array();

            // Si hay conexión
            if ($return[0]) {
                $chivato = 0;
                foreach ($agencias as $agencia) {
                    if ($chivato != 0) {
                        // Si hay conexión tratamos los datos de WS
                        $age = $agencia->__toString();
                        $ag = explode("~", $age);

                        // Recuperamos los datos del fichero que no nos devuelve WS
                        $csv_ag = explode("|", $this->csv->importFromCsvFile($ag[0], true)[0]);
                        $ag[] = $csv_ag[2];
                        $ag[] = $csv_ag[16];

                        array_push($tienda, $ag);
                    }
                    $chivato++;
                }
            } else {
                $chivato = 1;
                $agencias = $this->getAgenciasTratadas($return[1]);
                foreach ($agencias as $agencia) {
                    array_push($tienda, $agencia);
                    $chivato++;
                }
            }

            $window->footer($icon, $tienda, $prov);
        }

        private function getCoordinatesCheckConnection($cp, $add = null)
        {
            $coordenadas = $this->ws->get_Agencia3($cp);
            $conn = true;

            // Si no hay conexión, busco las tiendas por el cp
            if ($coordenadas && isset($coordenadas[0]) && $coordenadas[0] != '500ERROR') {
                $lat = floatval($coordenadas[9][0]);
                $long = floatval($coordenadas[10][0]);
                $return = array($lat, $long);
            } else {
                $conn = false;
                if (!is_array($add)) {
                    // Si no hay coordenadas de los mapas, coger por CP: comparar 5 cifras, 3 y 2 hasta que haga un mínimo de 10 puntos
                    $add = explode('|', $add);
                    $address = $add[0] . ', ' . $cp . ', ' . $add[1] . ', ' . $add[2] . ', ' . $add[3];
                    //$address = "$cp?region=$add[3]&geoit=JSON&streetname=$add[0]&cityname=$add[1]";
                    if ($this->getMapsCoordinates($address, $lat, $lon)) $return = array($lat, $lon, $cp);
                    else $return = array($cp);
                } else {
                    $return = array($add[0], $add[1]);
                }
            }
            return [$conn, $return];
        }

        private function getMapsCoordinates($address, &$lat, &$lon)
        {
            //$address = explode('|', $add); // Google HQ
            $prepAddr = str_replace('C/', '', $address);
            $prepAddr = str_replace('  ', ' ', $prepAddr);
            $prepAddr = str_replace(' ', '+', $prepAddr);
            $mapUrl = 'https://maps.google.com/maps/api/geocode/json?key=' . get_option('nacex_google_api') . '&address=' . $prepAddr . '&sensor=false';
            //$mapUrl = 'https://geocode.xyz/'.$prepAddr;

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_URL, $mapUrl);
            $geocode = curl_exec($ch);
            curl_close($ch);

            $output = json_decode($geocode);
            if (isset($output->results[0])) {
                $lat = $output->results[0]->geometry->location->lat;
                $lon = $output->results[0]->geometry->location->lng;
                return true;
            } else return false;
        }

        public function getCoordinatesCenter($postcode)
        {
            $agenciasCPFound = $this->csv->getFileData($postcode, true, false, true, true);
            $agenciasLat = $agenciasLon = 0;

            // Creamos un array con las coordenadas y keys del array $agenciasCPFound para poder referenciarlas luego
            foreach ($agenciasCPFound as $key => $agencia) {
                $agencia = explode('|', $agencia);
                $agenciasLat += floatval(str_replace(',', '.', $agencia[7]));
                $agenciasLon += floatval(str_replace(',', '.', $agencia[8]));
            }

            return $agenciasLat / sizeof($agenciasCPFound) . "," . $agenciasLon / sizeof($agenciasCPFound);
        }

        private function getAgenciasTratadas($latLon)
        {
            $json = array();

            // Cogemos las agencias con el CP de la provincia
            $listadoAgencias = $this->csv->getFileData($latLon[0], true, false, true);

            foreach ($listadoAgencias as $key => $value) {

                if (isset($agenciasCPFound))
                    $values = explode('|', $agenciasCPFound[$key]);
                else
                    $values = explode('|', $value);

                // Construimos el array para poder crear el JSON
                $json[] = array(
                    $values[0],
                    $values[3],
                    $values[5],
                    $values[4],
                    '',
                    $values[9],
                    $values[10],
                    $values[11],
                    $values[12],
                    $values[13],
                    $values[14],
                    $values[15],
                    $values[1],
                    trim($values[7]),
                    trim($values[8]),
                    $values[2],
                    $values[16]
                );
            }

            //return json_encode($json, JSON_UNESCAPED_UNICODE);
            return $json;
        }

//        public function agenciasshop($cp)
//        {
//
//            /** INFO: ANTONIO FERNANDEZ - 05/11/2019: Añadimos foreach para buscar el fichero droppoint */
//            $ws = new NacexWebService();
//            $coordenadas = $ws->get_Agencia3($cp);
//            $lat = floatval($coordenadas[9][0]);
//            $long = floatval($coordenadas[10][0]);
//            $agencias = $ws->getPuntoEntregaGPS($lat, $long);
//            $provincias = ConstantsHolder::PROVINCIAS_ES;
//            foreach ($provincias as $key => $provincia) {
//                if (substr($cp, 0, 2) == $provincia[Codigo]) {
//                    $prov = $key;
//                }
//            }
//            ViewlistShop::cabecera();
//            $chivato = 0;
//            $imghor = plugins_url('/nacex/images/nacex_servicio_11.jpg');
//            //echo "<form name='shops' id='shops'>";
//            echo "<div class='divlistado'>";
//
//            foreach ($agencias as $agencia) {
//                if ($chivato != 0) {
//                    $age = $agencia->__toString();
//                    $ag = explode("~", $age);
//
//                    $tienda = $ag[2];
//                    $shop = $tienda . " (" . $ag[12] . ") | " . $ag[1];
//                    $sab = ($ag[10] == "null") ? "cerrado" : $ag[10];
//                    $dom = ($ag[11] == "null") ? "cerrado" : $ag[11];
//                    /** INFO: ANTONIO FERNANDEZ - 05/11/2019: Añadimos horario en la pantalla shoplist */
//                    echo "<div class='agencia'>";
//                    echo "<input type='radio' name='shop_item' id='shop_item' value='$chivato' shopcodigo='$ag[0]' shopalias='$ag[12]' shopnombre='$tienda' shopdireccion='$ag[1]' puebcp='$ag[3]' puebnombre='$ag[2]' provnombre='$prov' />&nbsp" . $shop;
//                    echo " <a href='#' onClick=\"MyWindow=window.open('https://maps.google.com/?q=$ag[13],$ag[14]','MyWindow','width=1024,height=768'); return false;\">[Ver Mapa]</a>";
//                    echo " <img name='horario_$chivato' src='$imghor' width='20' height='20' title='Pulsar Para Ver Horario' onclick='hide_show(this);' /> ";
//                    echo "</div>";
//                    echo "<div id='horario_$chivato' align='center' style='display: none;' class='horario'>";
//                    echo "<div id='paragraph' dir='ltr' style='font-size:14pt; color:#000000; font-family:Calibri'>";
//                    echo "<b>HORARIO - ($ag[12])</b><br>";
//                    echo "<hr>";
//                    echo "<table>";
//                    echo "<tr>";
//                    echo "<td><i><b>Lunes: </b></i></td><td>" . $ag[5] . "</td>";
//                    echo "</tr>";
//                    echo "<tr>";
//                    echo "<td><i><b>Martes: </b></i></td><td>" . $ag[6] . "</td>";
//                    echo "</tr>";
//                    echo "<tr>";
//                    echo "<td><i><b>Miércoles: </b></i></td><td>" . $ag[7] . "</td>";
//                    echo "</tr>";
//                    echo "<tr>";
//                    echo "<td><i><b>Jueves: </b></i></td><td>" . $ag[8] . "</td>";
//                    echo "</tr>";
//                    echo "<tr>";
//                    echo "<td><i><b>Viernes: </b></i></td><td>" . $ag[9] . "</td>";
//                    echo "</tr>";
//                    echo "<tr>";
//                    echo "<td><i><b>Sábado: </b></i></td><td>" . $sab . "</td>";
//                    echo "</tr>";
//                    echo "<tr>";
//                    echo "<td><i><b>Domingo: </b></i></td><td>" . $dom . "</td>";
//                    echo "</tr>";
//                    echo "</table>";
//                    echo "</div>";
//                    echo "<hr>";
//                    echo "</div>";
//                    echo "<br>";
//                }
//                $chivato++;
//            }
//            //echo "</form>";
//            echo "<script>
//            function hide_show (_object){
//                if (document.getElementById(_object.name).style.display == 'none') {
//                    // Añadimos el horario para que se muestre en el contenedor de al lado
//                    jQuery('#'+_object.name).appendTo('#horarios');
//                    // Ocultamos todos los horarios que estivueran mostrándose
//                    jQuery('.horario').hide();
//                    // Mostramos el horario pulsado
//                    document.getElementById(_object.name).style.display = 'inline-block';
//                } else {
//                    document.getElementById(_object.name).style.display = 'none';
//                }
//            };
//        </script>
//        <style>
//            .divlistado {
//                width: 70%;
//                float: left;
//            }
//            .agencia img {
//                display: inline-block;
//                margin-left: 5px;
//                vertical-align: middle;
//            }
//        </style>";
//
//            echo "</div>";
//            echo "<div id='horarios'>";
//            echo "</div>";
//
//            ViewlistShop::boton();
//            ViewlistShop::footer();
//        }
//
//        public function agenciasshopmaps($cp)
//        {
//            $window = new NacexShopWindow();
//            echo $window->cabecera();
//            $icon = plugins_url("/nacex/images/");
//            $content = scandir(realpath("./../wp-content/plugins/nacex/files/"));
//            foreach ($content as $ficheros) {
//                if (substr($ficheros, 0, 9) == 'droppoint') {
//                    $fichero = $ficheros;
//                }
//            }
//            $file = ABSPATH . "wp-content/plugins/nacex/files/" . $fichero;
//            $csvAsArray = array_map(function ($v) {
//                return str_getcsv($v, "|");
//            }, file($file));
//            $array_num = count($csvAsArray);
//            $ws = new NacexWebService();
//            $coordenadas = $ws->get_Agencia3($cp);
//            $lat = floatval($coordenadas[9][0]);
//            $long = floatval($coordenadas[10][0]);
//            $agencias = $ws->getPuntoEntregaGPS($lat, $long);
//            $provincias = ConstantsHolder::PROVINCIAS_ES;
//            foreach ($provincias as $key => $provincia) {
//                if (substr($cp, 0, 2) == $provincia[Codigo]) {
//                    $prov = $key;
//                }
//            }
//
//            // Este bucle recorre el array de agencias del droppoints
//            $chivato = 0;
//            $tienda = array();
//            foreach ($agencias as $agencia) {
//                if ($chivato != 0) {
//                    $age = $agencia->__toString();
//                    $ag = explode("~", $age);
//                    for ($i = 0; $i < $array_num; ++$i) {
//                        if ($csvAsArray[$i][1] == $ag[12]) {
//                            array_push($tienda, $csvAsArray[$i]);
//                            break;
//                        }
//                    }
//                }
//                $chivato++;
//            }
//            $window->footer($lat, $long, $icon, $tienda, $prov);
//        }
    }

endif;



