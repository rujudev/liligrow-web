<?php

class tratar_csv_nacexshop
{
    protected $log;
    protected $ws;
    protected $FILE_NAME = '';
    protected $pluginPath = '';

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');

        $this->log = LogWrapper::get_instance();
        $this->ws = new NacexWebService;
        $this->pluginPath = plugin_dir_path(__FILE__) . '../../files/';
    }

    public function importFromCsvFile($shop_codigo, $isShop)
    {

        // Actualizamos el fihcero si es necesario
        $this->checkFileDate();

        /** Depurar todo esto */
        // Si no existe la carpeta 'files' la creo
        $file = $this->pluginPath . $this->FILE_NAME;

        if ($matches = $this->searchFile($shop_codigo, $file, $isShop)) {
            return $matches[0];
        } else {
            $this->log->write_log("No se ha encontrado la tienda con código $shop_codigo en el archivo $file");
            return false;
        }
    }

    public function checkFileDate()
    {

        // Miro el nombre del archivo que tengo guardado en la ruta
        if ($url = glob($this->pluginPath . 'droppoint*.csv')) {
            // Nos quedamos con el nombre del archivo sin la / inicial ni la extensión
            $fileName = substr(strrchr($url[0], '/'), 1, -4);

            $hoy = date('Ymd');

            // Cogemos la fecha del archivo que nos quedemos descargar
            $fileDate = explode('_', $fileName);
            $fileDate = $fileDate[1];

            $this->FILE_NAME = $fileName . '.csv';

            // Miramos los meses para descargar el archivo (se actualiza 1 vez al mes)
            $mesFichero = date('m', strtotime($fileDate));
            $mesHoy = date('m');
            $anyFichero = date('Y', strtotime($fileDate));
            $anyHoy = date('Y');

            // La fecha de hoy es más nueva que la del fichero
            if (strtotime($hoy) > strtotime($fileDate) && ($mesFichero != $mesHoy || $anyFichero != $anyHoy)) {
                // Descargamos el nuevo fichero
                if ($this->getFicheroNacexShop() != null && $newFileName = $this->getFicheroNacexShop()) {
                    // Borrar archivo antiguo
                    unlink($this->pluginPath . $fileName . '.csv') or die($this->log->write_log(__("Couldn't delete file", 'nacex')));
                    $this->FILE_NAME = $newFileName;
                }
            }
        } else { // Si no hay ningún archivo descargado
            // Descargamos el nuevo fichero
            if ($this->getFicheroNacexShop() != null && $newFileName = $this->getFicheroNacexShop()) {
                // Borrar archivo antiguo
                $this->FILE_NAME = $newFileName;
            } else {
                $this->FILE_NAME = '';
            }
        }
    }

    private function getFicheroNacexShop($data = 'ALL')
    {

        $url = $this->ws->getFicheroNacexShop($data);

        if ($url != null) {

            // Accedemos a través de Curl para poder controlar los posibles errores 500 o de conexión que puedan haber
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            //curl_setopt($ch, CURLOPT_HEADER, 1);

            $report = curl_exec($ch);

            curl_close($ch);

            // Manejamos errores
            $res = preg_split("/\n+/", $report);
            if (preg_match('(500|error)', strtolower($res[0]))) {  // Si el elemento contiene
                return false;
            }

            if ($report) {

                /*$headers = get_headers($url, true);
                $headers = array_combine(array_map("strtolower", array_keys($headers)), $headers);

                $fileName = isset($headers['content-disposition']) ? strstr($headers['content-disposition'], "=") : null;
                $fileName = trim($fileName, "=\"'");*/
                $hoy = date('Ymd');
                $fileName = "droppoints_$hoy.csv";

                $my_save_dir = ABSPATH . 'wp-content/plugins/nacex/files/';

                file_put_contents($my_save_dir . $fileName, $report);

                return $fileName;
            } else {
                $this->log->write_log('No se ha podido descargar el archivo de Información de NacexShop');
            }
        }
        return null;
    }

    private function searchFile($shop_codigo, $file, $isShop)
    {

        // get the file contents, assuming the file to be readable (and exist)
        $contents = trim(file_get_contents($file));
        // Codificamos los caracteres correctamente
        $contents = utf8_encode($contents);

        // Si es tienda coge el código, si no, coge el alias
        if ($isShop) {
            // escape special characters in the query
            $pattern = preg_quote($shop_codigo . '|', '/');
            // finalise the regular expression, matching the whole line (starting with)
            $pattern = "/^$pattern.*\$/m";
        } else {
            // EL -00 es de las agencias
            $pattern = preg_quote($shop_codigo . '-00', '/');
            // finalise the regular expression, matching the whole line (contains)
            $pattern = "/^.*$pattern.*\$/m";
        }

        // search, and store all matching occurences in $matches
        preg_match_all($pattern, $contents, $matches);

        return $matches;
    }

    public function getFileData($shop_codigo, $isShop, $isConnection = true, $cpSearch = false, $cpCenter = false)
    {

        // Número de puntos shop que se mostrarán cuando haya un error de WS
        $numResultados = 15;
        $file = glob($this->pluginPath . 'droppoint*.csv');

        // La conexión WS funciona correctamente
        if ($isConnection) {
            if ($matches = $this->searchFile($shop_codigo, $file[0], $isShop)) {
                return $matches[0];
            } else {
                $this->log->write_log("No se ha encontrado la tienda con código $shop_codigo en el archivo");
                return false;
            }
        } else { // No hay conexión WS
            if (!$cpSearch) {
                if ($matches = $this->searchCP($shop_codigo, $file[0], 3)) return $matches[0];
                else {
                    $this->log->write_log("No se ha encontrado el código postal $shop_codigo en el archivo");
                    return false;
                }
            } else {    // Buscamos por CP
                $digits = [5, 4, 3, 2];  // Num. de digitos del CP por los que hacer la búsqueda de coincidencias
                $contador = 0;
                $arrayShops = array();
                foreach ($digits as $d) {
                    $matches = $this->searchCP($shop_codigo, $file[0], $d);
                    $resultados[] = $matches[0];
                    //$contador += sizeof($resultados[sizeof($resultados) - 1]);
                    if (!empty($arrayShops))
                        $arrayShops = array_merge($arrayShops, $resultados[sizeof($resultados) - 1]);
                    else
                        $arrayShops = $resultados[sizeof($resultados) - 1];

                    $contador += sizeof($arrayShops);
                    if ($numResultados < $contador) {
                        $arrayShops = array_slice($arrayShops, 0, $numResultados);
                        break;
                    }

                    // Para buscar el centro de un CP para selección de punto de usuario
                    if (!empty($arrayShops) && $cpCenter) break;
                }
                return $arrayShops;
            }
        }
    }

    private function searchCP($cp, $file, $digits)
    {

        // get the file contents, assuming the file to be readable (and exist)
        $contents = trim(file_get_contents($file));
        // Codificamos los caracteres correctamente
        $contents = utf8_encode($contents);

        // Aislamos el código de la provincia
        if (strlen($cp) == 5 && $digits != 5) $pc = substr($cp, 0, $digits);

        // escape special characters in the query
        if (isset($pc)) $pattern = '\|' . $pc . '(\d{' . (5 - $digits) . '})\|';
        else $pattern = '\|' . $cp . '\|';
        // finalise the regular expression, matching the whole line (starting with)
        $pattern = "/^.*$pattern.*\$/m";

        preg_match_all($pattern, $contents, $matches);


        return $matches;
    }

    public function searchLatLon($latlon)
    {

        $file = glob($this->pluginPath . 'droppoint*.csv');

        // get the file contents, assuming the file to be readable (and exist)
        $contents = file_get_contents($file[0]);
        // Codificamos los caracteres correctamente
        $contents = utf8_encode($contents);

        $lat = $latlon[0];
        $lon = $latlon[1];
        $latI = 0;
        $latS = 0;
        $lonI = 0;
        $lonS = 0;
        $lat2 = explode('.', round($lat, 2));
        $lon2 = explode('.', round($lon, 2));

        /* Miramos de coger las ubicaciones de los alrededores
         * [0-30] => -0.5 / 0.5
         * [30-60] => 1
         * [60-99] => 0.5 / +0.5
         */
        // LATITUD
        if (intval($lat2[0]) < 0) {
            if (intval($lat2[1]) < 35) {
                $latI = intval($lat2[0]) + 1.5;
                $latS = intval($lat2[0]) - 1;
            } elseif (intval($lat2[1]) < 65) {
                $latI = intval($lat2[0]) + 0.5;
                $latS = intval($lat2[0]) - 1.5;
            } elseif (intval($lat2[1]) <= 99) {
                $latI = intval($lat2[0]);
                $latS = intval($lat2[0]) - 2;
            }
        } else {
            if (intval($lat2[1]) < 35) {
                $latI = intval($lat2[0]) - 1.5;
                $latS = intval($lat2[0]) + 1;
            } elseif (intval($lat2[1]) < 65) {
                $latI = intval($lat2[0]) - 0.5;
                $latS = intval($lat2[0]) + 1.5;
            } elseif (intval($lat2[1]) <= 99) {
                $latI = intval($lat2[0]);
                $latS = intval($lat2[0]) + 2;
            }
        }

        $limitesLat = "";
        for ($i = $latI; $i < $latS; $i += 0.1) {
            if (strpos($i, '.'))
                $val = str_replace('.', ',', $i);
            else
                $val = $i . ',0';

            $limitesLat .= "$val(\d*)|";
        }
        $limitesLat = substr($limitesLat, 0, -1);

        // LONGITUD
        if (intval($lon2[0]) < 0) {
            if (intval($lon2[1]) < 35) {
                $lonI = intval($lon2[0]) + 1.5;
                $lonS = intval($lon2[0]) - 1.5;
            } elseif (intval($lon2[1]) < 65) {
                $lonI = intval($lon2[0]) + 0.5;
                $lonS = intval($lon2[0]) - 1.5;
            } elseif (intval($lon2[1]) <= 99) {
                $lonI = intval($lon2[0]);
                $lonS = intval($lon2[0]) - 2;
            }
        } else {
            if (intval($lon2[1]) < 35) {
                $lonI = intval($lon2[0]) - 1.5;
                $lonS = intval($lon2[0]) + 1.5;
            } elseif (intval($lon2[1]) < 65) {
                $lonI = intval($lon2[0]) - 0.5;
                $lonS = intval($lon2[0]) + 1.5;
            } elseif (intval($lon2[1]) <= 99) {
                $lonI = intval($lon2[0]);
                $lonS = intval($lon2[0]) + 2;
            }
        }

        $limitesLon = "";
        for ($i = $lonI; $i < $lonS; $i += 0.1) {
            if (strpos($i, '.'))
                $val = str_replace('.', ',', $i);
            else
                $val = $i . ',0';

            $limitesLon .= "$val(\d*)|";
        }
        $limitesLon = substr($limitesLon, 0, -1);

        // escape special characters in the query
        $pattern = '(' . $limitesLat . ')\| ?(' . $limitesLon . ')';
        // finalise the regular expression, matching the whole line (starting with)
        $pattern = "/^.*$pattern.*\$/m";

        // search, and store all matching occurences in $matches
        preg_match_all($pattern, $contents, $matches);

        return $matches;
    }

    public function searchAgenciaShopCustomerSelected($shop_codigo)
    {

        $file = glob($this->pluginPath . 'droppoint*.csv');

        $tienda = $this->searchFile($shop_codigo, $file[0], true)[0];

        $contents = file_get_contents($file[0]);
        // Codificamos los caracteres correctamente
        $contents = utf8_encode($contents);

        // Cogemos el alias de la tienda ( codigo|ALIAS-xx|... )
        $alias = explode('-', explode('|', $tienda[0])[1])[0];

        $pattern = preg_quote('|' . $alias, '|');
        // finalise the regular expression, matching the whole line (contains)
        $pattern = "/^.*$pattern-[0-9]{2}\|.*\$/m";

        // search, and store all matching occurences in $matches
        preg_match_all($pattern, $contents, $matches);

        return $matches;
    }

//    public function searchLatLon($latlon) {
//
//        $file = glob($this->pluginPath . '*.csv');
//
//        // get the file contents, assuming the file to be readable (and exist)
//        $contents = file_get_contents($file[0]);
//        // Codificamos los caracteres correctamente
//        $contents = utf8_encode($contents);
//
//        $lat = $latlon[0]; $lon = $latlon[1]; $latI = 0; $latS = 0; $lonI = 0; $lonS = 0;
//        $lat2 = explode('.',round($lat,2)); $lon2 = explode('.',round($lon,2));
//
//        /* Miramos de coger las ubicaciones de los alrededores
//         * [0-30] => -0.5 / 0.5
//         * [30-60] => 1
//         * [60-99] => 0.5 / +0.5
//         */
//        // LATITUD
//        if(intval($lat2[0]) < 0) {
//            if(intval($lat2[1]) < 35) {
//                $latI = intval($lat2[0]) + 1.5;
////                $latS = intval($lat2[0]) - 1.5;
//                $latS = intval($lat2[0]) - 1;
//            } elseif(intval($lat2[1]) < 65) {
//                $latI = intval($lat2[0]) + 0.5;
//                $latS = intval($lat2[0]) - 1.5;
//            } elseif(intval($lat2[1]) <= 99) {
////                $latI = intval($lat2[0]) - 0.5;
//                $latI = intval($lat2[0]);
//                $latS = intval($lat2[0]) - 2;
//            }
//        } else {
//            if(intval($lat2[1]) < 35) {
//                $latI = intval($lat2[0]) - 1.5;
////                $latS = intval($lat2[0]) + 1.5;
//                $latS = intval($lat2[0]) + 1;
//            } elseif(intval($lat2[1]) < 65) {
//                $latI = intval($lat2[0]) - 0.5;
//                $latS = intval($lat2[0]) + 1.5;
//            } elseif(intval($lat2[1]) <= 99) {
////                $latI = intval($lat2[0]) + 0.5;
//                $latI = intval($lat2[0]);
//                $latS = intval($lat2[0]) + 2;
//            }
//        }
//
//        $limitesLat = "";
//        for($i = $latI; $i < $latS; $i += 0.1) {
//            if(strpos($i,'.'))
//                $val = str_replace('.', ',', $i);
//            else
//                $val = $i . ',0';
//
//            $limitesLat .= "$val(\d*)|";
//        }
//        $limitesLat = substr($limitesLat, 0, -1);
//
//        // LONGITUD
//        if(intval($lon2[0]) < 0) {
//            if(intval($lon2[1]) < 35) {
//                $lonI = intval($lon2[0]) + 1.5;
//                $lonS = intval($lon2[0]) - 1.5;
//            } elseif(intval($lon2[1]) < 65) {
//                $lonI = intval($lon2[0]) + 0.5;
//                $lonS = intval($lon2[0]) - 1.5 ;
//            } elseif(intval($lon2[1]) <= 99) {
//                $lonI = intval($lon2[0]);
//                $lonS = intval($lon2[0]) - 2;
//            }
//        } else {
//            if(intval($lon2[1]) < 35) {
//                $lonI = intval($lon2[0]) - 1.5;
//                $lonS = intval($lon2[0]) + 1.5;
//            } elseif(intval($lon2[1]) < 65) {
//                $lonI = intval($lon2[0]) - 0.5;
//                $lonS = intval($lon2[0]) + 1.5 ;
//            } elseif(intval($lon2[1]) <= 99) {
//                $lonI = intval($lon2[0]);
//                $lonS = intval($lon2[0]) + 2;
//            }
//        }
//
//        $limitesLon = "";
//        for($i = $lonI; $i < $lonS; $i += 0.1) {
//            if(strpos($i,'.'))
//                $val = str_replace('.', ',', $i);
//            else
//                $val = $i . ',0';
//
//            $limitesLon .= "$val(\d*)|";
//        }
//        $limitesLon = substr($limitesLon, 0, -1);
//
//        // escape special characters in the query
//        $pattern = '('.$limitesLat.')\| ?('.$limitesLon.')';
//        // finalise the regular expression, matching the whole line (starting with)
//        $pattern = "/^.*$pattern.*\$/m";
//
//        // search, and store all matching occurences in $matches
//        preg_match_all($pattern, $contents, $matches);
//
//        return $matches;
//    }
//
//    public function searchAgenciaShopCustomerSelected($shop_codigo) {
//
//        $file = glob($this->pluginPath . '*.csv');
//
//        $tienda = $this->searchFile($shop_codigo,$file[0],true)[0];
//
//        $contents = file_get_contents($file[0]);
//        // Codificamos los caracteres correctamente
//        $contents = utf8_encode($contents);
//
//        // Cogemos el alias de la tienda ( codigo|ALIAS-xx|... )
//        $alias = explode('-',explode('|',$tienda[0])[1])[0];
//
//        $pattern = preg_quote('|' . $alias, '|');
//        // finalise the regular expression, matching the whole line (contains)
//        $pattern = "/^.*$pattern-[0-9]{2}\|.*\$/m";
//
//        // search, and store all matching occurences in $matches
//        preg_match_all($pattern, $contents, $matches);
//
//        return $matches;
//    }

    /**
     * @param Array $element
     *
     * @return string
     */
    public function printIframe($shop, $id, $isShop)
    {

        $alias = explode('-', $shop[1]);
        $bkgrd_image = $isShop ? 'https://www.nacex.es/fotoNacexShop.do?codigo=' . $shop[0] : 'https://www.nacex.es/pages/img/cercadeti/delegaciones/' . $alias[0] . '_foto.jpg';

        $html = '
        <div id="ncx_det_age_' . $id . '" class="Z3" style="border-radius:5px;display:none;">
            <div class="nx-row-padding">
                <div class="c7" style="margin-left:10px;">
                    <img src="https://www.nacex.es/pages/img/cercadeti/mapa2Titulo.gif" width="40px" style="float: left;">
                    <h3>' . __('Agency information', 'nacex') . '</h3>
                </div><br>
                <div id="foto" style="float: left; width: 40.9999%; min-width:220px; height: 200px; background-image: url(' . $bkgrd_image . '); background-repeat: no-repeat; background-size: contain; border: 0px solid black;"></div>
                <div class="c7 texto">
                    <span class="c4">' . __('Agency', 'nacex') . '</span>
                    <span class="c6"><strong>' . $shop[2] . ' (' . $alias[0] . ')</strong></span>
                    <span class="c4">' . __('Postcode', 'nacex') . '</span>
                    <span class="c6"><strong>' . $shop[4] . '</strong></span>
                    <span class="c4">' . __('Address', 'nacex') . '<strong></strong></span><strong>
                    <span class="c6"></span>' . $shop[3] . '</strong>
                    <span class="c4">' . __('City', 'nacex') . '</span>
                    <span class="c6"><strong>' . $shop[5] . '</strong></span>
                    <span class="c4">' . __('State', 'nacex') . '</span>
                    <span class="c6"><strong>' . $this->getProvincia($shop[4]) . '</strong></span>
                </div>
            </div>
        </div>
        ';

        return $html;
    }

    /** DANIEL BARREIRO - 091219 : FASE 3 -> control error conexión WS para mostrar puntos NacexShop **/
    public function getDistances($base_location, $listDistances)
    {
        $distances = array();

        // Calculamos los puntos más cercanos a las coordenadas que le pasamos
        foreach ($listDistances as $key => $location) {
            $a = $base_location[0] - $location['lat'];
            $b = $base_location[1] - $location['lng'];
            $distance = sqrt(($a ** 2) + ($b ** 2));
            // Guardamos la distancia con su $key para poder referenciarla luego
            $distances[$key] = $distance;
        }

        // Los ordenamos de cercano a lejano
        asort($distances);

        // Como el WS devuelve 10 puntos, hacemos lo mismo
        return array_slice($distances, 0, 10, true);
    }

    public function getProvincia($cp)
    {
        $cod_prov = substr($cp, 0, 2);

        $provincias = [
            '01' => 'Alava',
            '02' => 'Albacete',
            '03' => 'Alicante',
            '04' => 'Almería',
            '05' => 'Ávila',
            '06' => 'Badajoz',
            '07' => 'Illes Balears',
            '08' => 'Barcelona',
            '09' => 'Burgos',
            '10' => 'Cáceres',
            '11' => 'Cádiz',
            '12' => 'Castellón',
            '13' => 'Ciudad Real',
            '14' => 'Córdoba',
            '15' => 'A Coruña',
            '16' => 'Cuenca',
            '17' => 'Girona',
            '18' => 'Granada',
            '19' => 'Guadalajara',
            '20' => 'Gipuzkoa',
            '21' => 'Huelva',
            '22' => 'Huesca',
            '23' => 'Jaén',
            '24' => 'León',
            '25' => 'Lleida',
            '26' => 'La Rioja',
            '27' => 'Lugo',
            '28' => 'Madrid',
            '29' => 'Málaga',
            '30' => 'Murcia',
            '31' => 'Navarra',
            '32' => 'Ourense',
            '33' => 'Asturias',
            '34' => 'Palencia',
            '35' => 'Las Palmas',
            '36' => 'Pontevedra',
            '37' => 'Salamanca',
            '38' => 'Santa Cruz de Tenerife',
            '39' => 'Cantabria',
            '40' => 'Segovia',
            '41' => 'Sevilla',
            '42' => 'Soria',
            '43' => 'Tarragona',
            '44' => 'Teruel',
            '45' => 'Toledo',
            '46' => 'Valencia',
            '47' => 'Valladolid',
            '48' => 'Bizkaia',
            '49' => 'Zamora',
            '50' => 'Zaragoza',
            '51' => 'Ceuta',
            '52' => 'Melilla'
        ];

        return $provincias[$cod_prov];
    }
}