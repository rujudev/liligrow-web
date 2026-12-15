<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class NacexWebService
{
    private $url;

    private $log;

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/../utils/notice_handler.php');
        require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');

        ini_set("soap.wsdl_cache_enabled", "0");

        $this->url = ConstantsHolder::URL_WS . 'soap';

        $this->log = LogWrapper::get_instance();
        $this->init_hooks();
    }

    private function init_hooks()
    {
        add_action('wp_ajax_check_connection', array($this, 'ajax_check_connection'));
    }

    public function set_url($url)
    {
        $this->url = $url;
    }

    /** INFO: ANTONIO FERNANDEZ - 29/08/2019: En la siguiente funcion añadimos la variable bulto para que se tenga en cuenta a la hora de valorar */

    public function get_shipping_cost($cp_rec, $cp_ent, $tip_ser, $tip_env, $kil = '', $del_cli = '', $num_cli = '', $bul = '')
    {
        $response = $this->get_valoracion($cp_rec, $cp_ent, $tip_ser, $tip_env, $kil, $del_cli, $num_cli, $bul);

        if (isset($response[0]) && $response[0] === '500ERROR') { // Si es un error 500 por falta de conexión con WS
            return '500ERROR';
        }

        if ($response[0] == 'ERROR') {
            // Si da error miramos con otros tipos de envío
            $arrayEnv = [0, 1, 2]; // [0] => ['value'] = 0; ['label'] = DOCS; ['descripcion'] = 'Bla bla bla'
            unset($arrayEnv[$tip_env]);  // Eliminamos la opción por defecto, que es la que miramos primero
            $arrayEnv = array_reverse($arrayEnv, true);

            foreach ($arrayEnv as $tip_env) {
                $response = $this->get_valoracion($cp_rec, $cp_ent, $tip_ser, $tip_env,
                    $kil, $del_cli, $num_cli, $bul);
                if (!($response[0] == 'ERROR')) break;
            }

            if ($response[0] == 'ERROR') return false; // Si no existe el método en ningún caso, devuelve falso
        }

        /** INFO: ANTONIO FERNANDEZ 28/08/2019: Añadimos el siguiente IF para que tenga en cuenta los gasto de manipulación */

        if (get_option('nacex_gastos_manipulacion') === 'NO') {
            $cost = floatval(str_replace(',', '.', $response[1]));
        } else {
            $cost = floatval(str_replace(',', '.', $response[1]));
            $cost = $cost + get_option('nacex_gastos_manipulacion_val');
        }
        return $cost;
    }

    /** INFO: ANTONIO FERNANDEZ - 29/08/2019: En la siguiente funcion añadimos la variable bulto para que se tenga en cuenta a la hora de valorar */

    public function get_valoracion($cp_rec, $cp_ent, $tip_ser, $tip_env, $kil = '', $del_cli = '', $num_cli = '', $bul = '')
    {
        // Eliminamos los - que puedan haber en los CP (sobretodo de Portugal)
        $cp_ent = str_replace('-', '', $cp_ent);

        // Cogemos el valor de peso con las unidades convertidas a KG
        $kil = ConstantsHolder::convertWeight($kil);

        $xml =
            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
            <soapenv:Header/>
            <soapenv:Body>
                <typ:getValoracion>
                    <String_1>' . $this->get_username() . '</String_1>
                    <String_2>' . $this->get_password() . '</String_2>
                    <arrayOfString_3>cp_rec=' . $cp_rec . '</arrayOfString_3>
                    <arrayOfString_3>cp_ent=' . $cp_ent . '</arrayOfString_3>
                    <arrayOfString_3>tip_ser=' . $tip_ser . '</arrayOfString_3>
                    <arrayOfString_3>tip_env=' . $tip_env . '</arrayOfString_3>' .
            ($kil === '' ? '' : '<arrayOfString_3>kil=' . $kil . '</arrayOfString_3>') .
            ($bul === '' ? '' : '<arrayOfString_3>bul=' . $bul . '</arrayOfString_3>') .
            //($tarifa     === '' ? '' : '<arrayOfString_3>tarifa='.  $tarifa.    '</arrayOfString_3>').
            ($del_cli === '' ? '' : '<arrayOfString_3>del_cli=' . $del_cli . '</arrayOfString_3>') .
            ($num_cli === '' ? '' : '<arrayOfString_3>num_cli=' . $num_cli . '</arrayOfString_3>') .
            '
                </typ:getValoracion>
            </soapenv:Body>
        </soapenv:Envelope>';

        $response = $this->request($xml, 'getValoracion');
        //return $response["status"] === "success" ? $response["content"] : false;

        // Si no es un error 500 (no conexión con WS)
        if (isset($response["status"])) {
            return $response["status"] === "success" ? $response["content"] : false;
        } elseif (isset($response[0]) && $response[0] == '500ERROR') {
            $this->log->write_log('getValoracion:: devolvemos código de error de comunicación con WS');
            return [$response[0]];
        }
    }

    public function get_username()
    {
        return get_option('nacex_wsusername');
    }

    // Web Service REQUESTS
    public function get_password()
    {
        return get_option('nacex_wspassword');
    }

    public function getSystemInfo()
    {
        $env = PHP_OS;
        $env .= ';' . phpversion();

        $plugin_folder_wc = get_plugins('/' . 'woocommerce');
        $plugin_file_wc = 'woocommerce.php';
        $version_wc = $plugin_folder_wc[$plugin_file_wc]['Version'];

        $env .= ';Woocommerce-' . $version_wc . '@Wordpress-' . $GLOBALS['wp_version'];
        //$env .= ';Wordpress' .  . '@Woocommerce ' . $version_wc;

        $plugin_folder_nx = get_plugins('/' . 'nacex');
        $plugin_file_nx = 'nacex.php';
        $version_nx = $plugin_folder_nx[$plugin_file_nx]['Version'];

        $env .= ';Nacex-ShippingMethod-' . $version_nx;

        $xml = 'environment=' . $env;
        return $xml;

    }

    private function request($xml, $method)
    {
        //if ($xml != false) $this->log->log_ws_request($xml, $method);
        $this->log->log_ws_request($xml, $method);

        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
            curl_setopt($ch, CURLOPT_HEADER, FALSE);
            curl_setopt($ch, CURLOPT_FORBID_REUSE, TRUE);
            curl_setopt($ch, CURLOPT_FRESH_CONNECT, TRUE);
            curl_setopt($ch, CURLOPT_URL, $this->url);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
            curl_setopt($ch, CURLOPT_USERAGENT,
                'Mozilla/5.0 (compatible; MSIE 9.0; Windows NT 6.1; Trident/5.0)');
            curl_setopt($ch, CURLOPT_HTTPHEADER,
                array("Content-Type: text/xml; charset=utf-8"));

            $response = curl_exec($ch);

            // Cojo la info de la llamada de la página para ver si hay un errores
            $info = curl_getinfo($ch);

        } catch (Exception $e) {
            $msg = "Error en el módulo CURL de PHP: " . $e->getMessage();
            $this->log->log_ws_response($msg, $method, LogWrapper::ERROR);

            return ["status" => "error", "content" => $msg];
        }

        // Si hay error 500, devuélvemelo
        if (($response == false && $info['http_code'] == 0) || (preg_match('/5\w{2}/', $info['http_code']) == 1))
            return $this->treat_result(500, $method);

        /** DANIEL BARREIRO: 02092019 - No hacía nada en error porque no cogía el Status 500 y se quedaba en bucle */
        /*if (curl_errno($ch) || strpos(strtoupper($response), self::$NOT_FOUND) || strpos($response, self::$ERROR)) {
            $msg = "Error al conectar con el Webservice de Nacex.";
            $this->log->log_ws_response($msg, $method, LogWrapper::ERROR);

            return ["status" => "error", "content" => $msg];
        }*/
        /** /DANIEL BARREIRO: 02092019 - Modificar función */

        if ($response !== false) $this->log->log_ws_response($response, $method, LogWrapper::INFO);

        /** INFO: Al poner dar error de conexion ws no se queda colgado */
        if (!strpos($response, 'HTTP Status 500')) {
            $result = $this->treat_result($response, $method);
            return ["status" => "success", "content" => $result];
        } else {
            $_result = array();
            array_push($_result, "ERROR");
        }
    }

    private function treat_result($result, $method)
    {
        /*xml = new SimpleXMLElement($result);
        $xml->registerXPathNamespace("ns0", "urn:soap/types");
        return $xml->xpath('//ns0:' . $method . 'Response/result');*/
        if (!is_numeric($result)) {
            if ($result != false) {
                $xml = new SimpleXMLElement($result);
                $xml->registerXPathNamespace("ns0", "urn:soap/types");
                return $xml->xpath('//ns0:' . $method . 'Response/result');
            } else {
                return '';
            }
        } else {
            $this->log->log_ws_response('Ha habido un error de comunicación con el WS.', $method, LogWrapper::ERROR);
            return array('500ERROR');
        }
    }

    public function check_connection($user, $pass)
    {
        // Hacemos que el país sea válido para cuando miren de Portugal
        $pais = get_option('nacex_pais_recogida');
        $cod = substr($pais, 0, 3);

        $result = $this->get_codigo_pais($user, $pass, $cod);

        if (is_array($result) && isset($result[0]) && $result[0] !== 'ERROR') {
            return isset($result) && $result[0] !== 'ERROR' && $result != null;
        }
    }

    public function get_codigo_pais($username, $password, $cod)
    {
        $pass = str_replace("'", "", $password);

        if ($username != "" && $username != " " && $password != "" && $password != " ") {

            $xml =
                '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
                <soapenv:Header/>
                <soapenv:Body>
                    <typ:getCodigoPais>
                        <String_1>' . $username . '</String_1>
                        <String_2>' . $pass . '</String_2>
                        <arrayOfString_3>' . $cod . '</arrayOfString_3>  
                        <ArrayOfString_3>' . $this->getSystemInfo() . '</ArrayOfString_3>                      
                    </typ:getCodigoPais>
                </soapenv:Body>
             </soapenv:Envelope>';

            $response = $this->request($xml, 'getCodigoPais');
            return array_key_exists("status", $response) && $response["status"] === "success" ? $response["content"] : false;
        }
        return null;
    }

    public function get_info_envio($exp_cod)
    {
        $username = $this->get_username();
        $password = $this->get_password();
        $tipo = "E";

        $xml =
            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
                <soapenv:Header/>
                <soapenv:Body>
                    <typ:getInfoEnvio>
                        <String_1>' . $username . '</String_1>
                        <String_2>' . $password . '</String_2>
                        <String_3>' . $tipo . '</String_3>
                        <String_4>' . $exp_cod . '</String_4>
                        <String_5></String_5>
                        <String_6></String_6>
                </typ:getInfoEnvio>
                </soapenv:Body>
            </soapenv:Envelope>';

        $response = $this->request($xml, 'getInfoEnvio');
        return $response;
    }

    public function ajax_check_connection()
    {
        $this->log->write_log('NacexWebService - INICIO - Probar conexión WS');

        //$this->url = filter_input(INPUT_POST, 'ws_url') . 'soap';
        $user = filter_input(INPUT_POST, 'usr');
        $pass = filter_input(INPUT_POST, 'pass');
        //$cod = 'ESP';

        // Hacemos que el país sea válido para cuando miren de Portugal
        //$pais = get_option('nacex_pais_recogida');
        $pais = filter_input(INPUT_POST, 'pais');
        $cod = substr($pais, 0, 3);

        $result = $this->get_codigo_pais($user, $pass, $cod);

        if ($result != null && $result) {
            if ($result[0]->__toString() != 'ERROR') {
                ?>
                <div class="updated notice" style="margin:10px">
                <p><?php echo __('Successful Webservice connection', 'nacex') ?>!</p>
                </div><?php

                $this->log->write_log('NacexWebService - FIN -  Probar conexión WS: Conexión con Webservice correcta!');
            } else {
                ?>
                <div class="error notice" style="margin:10px">
                <p><?php echo __('Webservice error', 'nacex') ?>: <?php echo $result[1]->__toString() ?></p>
                </div><?php

                $this->log->write_log('NacexWebService - FIN -  Probar conexión WS: Error de Webservice: ' . $result[1]->__toString());
            }
        } else {
            ?>
            <div class="error notice" style="margin:10px">
            <p><?php echo __('Error obtaining Nacex Webservice response', 'nacex') ?></p>
            </div><?php

            $this->log->write_log('NacexWebService - FIN -  Probar conexión WS: Error obteniendo respuesta del Webservice de Nacex.');
        }

        die();
    }

    public function checkGetEtiqueta($modelo, $cod_exp)
    {
        $this->log->write_log("checkGetEtiqueta :: cod_exp: " . $cod_exp);

        /*$nacexWSusername = get_option('nacex_wsusername');
        $nacexWSpassword = get_option('nacex_wspassword');*/

        if ($this->get_username() != "" && $this->get_username() != " " && $this->get_password() != "" && $this->get_password() != " ") {
            $XML = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
					<soapenv:Header/>
					<soapenv:Body>
						<typ:getEtiqueta>
							<String_1>' . $this->get_username() . '</String_1>
							<String_2>' . $this->get_password() . '</String_2>
							<String_3>' . $cod_exp . '</String_3>
							<String_4>' . $modelo . '</String_4>
						</typ:getEtiqueta>
					</soapenv:Body>
				</soapenv:Envelope>';

            $this->log->write_log("checkGetEtiqueta :: XML: " . $XML);

            $response = $this->request($XML, 'getEtiqueta');
            $this->log->write_log("checkGetEtiqueta :: XML: " . $response["status"]);
            $this->log->write_log("checkGetEtiqueta :: XML: " . $response['content'][0]);
            $this->log->write_log("FIN checkGetEtiqueta\n----");
            if ($response['content'][0] == "ERROR") {
                return false;
            }
            return true;
        }
        return null;
    }

    public function put_expedicion($expDTO)
    {
        if ($this->get_username() != "" && $this->get_username() != " " && $this->get_password() != "" && $this->get_password() != " ") {
            $xml =
                '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
                <soapenv:Header/>
                <soapenv:Body>
                    <typ:putExpedicion>
                        <String_1>' . $this->get_username() . '</String_1>
                        <String_2>' . $this->get_password() . '</String_2>' .
                $expDTO->get_xml() . '
                        <arrayOfString_3>' . $this->getSystemInfo() . '</arrayOfString_3>
                    </typ:putExpedicion>
                </soapenv:Body>
            </soapenv:Envelope>';

            $response = $this->request($xml, 'putExpedicion');
            return $response["status"] === "success" ? $response["content"] : false;
        }
        return null;
    }

    public function put_expedicionDev($expDTO)
    {
        if ($this->get_username() != "" && $this->get_username() != " " && $this->get_password() != "" && $this->get_password() != " ") {
            $xml =
                '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
            <soapenv:Header/>
            <soapenv:Body>
                <typ:putExpedicionDev>
                    <String_1>' . $this->get_username() . '</String_1>
                    <String_2>' . $this->get_password() . '</String_2>' .
                $expDTO->get_xml() . '
                    <arrayOfString_3>modelo=PDF_B</arrayOfString_3>
                    <arrayOfString_3>' . $this->getSystemInfo() . '</arrayOfString_3>
                </typ:putExpedicionDev>
            </soapenv:Body>
        </soapenv:Envelope>';

            $response = $this->request($xml, 'putExpedicionDev');
            return $response["status"] === "success" ? $response["content"] : false;
        }
        return null;
    }

    public function get_estado_expedicion($exp_cod)
    {
        $xml =
            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
            <soapenv:Header/>
            <soapenv:Body>
                <typ:getEstadoExpedicion>
                    <String_1>' . $this->get_username() . '</String_1>
                    <String_2>' . $this->get_password() . '</String_2>
                    <String_3>' . $exp_cod . '</String_3>
                    <String_4></String_4>
                    <String_5></String_5>
                    <String_6></String_6>
                    <String_7></String_7>
                    <String_8>' . $this->getSystemInfo() . '</String_8>
                </typ:getEstadoExpedicion>
            </soapenv:Body>
         </soapenv:Envelope>';

        $response = $this->request($xml, 'getEstadoExpedicion');
        //return $response["status"] === "success" ? $response["content"] : false;

        // Si no es un error 500 (no conexión con WS)
        if (isset($response["status"])) {
            return $response["status"] === "success" ? $response["content"] : false;
        } elseif (isset($response[0]) && $response[0] == '500ERROR') {
            $this->log->write_log('get_Agencia3:: devolvemos código de error de comunicación con WS');
            return [$response[0]];
        }
    }

    public function cancel_expedicion($exp_cod)
    {
        $xml =
            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
            <soapenv:Header/>
            <soapenv:Body>
                <typ:cancelExpedicion>
                    <String_1>' . $this->get_username() . '</String_1>
                    <String_2>' . $this->get_password() . '</String_2>
                    <arrayOfString_3>expe_codigo=' . $exp_cod . '</arrayOfString_3>
                    <arrayOfString_3></arrayOfString_3>
                    <arrayOfString_3></arrayOfString_3>
                    <arrayOfString_3></arrayOfString_3>
                    <arrayOfString_3>' . $this->getSystemInfo() . '</arrayOfString_3>
                </typ:cancelExpedicion>
            </soapenv:Body>
        </soapenv:Envelope>';

        $response = $this->request($xml, 'cancelExpedicion');
        return $response["status"] === "success" ? $response["content"] : false;
    }

    /** INFO: ANTONIO FERNANDEZ - 26/09/2019: Buscar información agencia con sus coordenadas*/

    public function get_Agencia3($postcode)
    {
        // Eliminamos los - que puedan haber en los CP (sobretodo de Portugal)
        $postcode = str_replace('-', '', $postcode);

        $ext = "EXT";
        $xml =
            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
            <soapenv:Header/>
            <soapenv:Body>
                <typ:getAgencia3>
                    <String_1>' . get_option('nacex_wsusername') . '</String_1>
                    <String_2>' . get_option('nacex_wspassword') . '</String_2>
                    <String_3>' . $postcode . '</String_3>
                    <String_4></String_4>
                    <String_5>' . $ext . '</String_5>
                </typ:getAgencia3>
            </soapenv:Body>
         </soapenv:Envelope>';
        $response = $this->request($xml, 'getAgencia3');
        //return $response["status"] === "success" ? $response["content"] : false;

        // Si no es un error 500 (no conexión con WS)
        if (isset($response["status"])) {
            return $response["status"] === "success" ? $response["content"] : false;
        } elseif (isset($response[0]) && $response[0] == '500ERROR') {
            $this->log->write_log('get_Agencia3:: devolvemos código de error de comunicación con WS');
            return [$response[0]];
        }
    }

    /** INFO: ANTONIO FERNANDEZ - 26/09/2019: Busca 10 puntos mas cercanos con latitud y longitud*/

//    public function getPuntoEntregaGPS($lat, $long)
//    {
//        $xml =
//            '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
//            <soapenv:Header/>
//            <soapenv:Body>
//                <typ:getPuntoEntregaGPS>
//                    <String_1>' . $this->get_username() . '</String_1>
//                    <String_2>' . $this->get_password() . '</String_2>
//                    <arrayOfString_3>' . $lat . '</arrayOfString_3>
//                    <arrayOfString_3>' . $long . '</arrayOfString_3>
//                </typ:getPuntoEntregaGPS>
//            </soapenv:Body>
//         </soapenv:Envelope>';
//
//        $response = $this->request($xml, 'getPuntoEntregaGPS');
//        return $response["status"] === "success" ? $response["content"] : false;
//    }

    public function getPuntoEntregaGPS($latLon)
    {
        if (1 < sizeof($latLon)) {
            $xml =
                '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:typ="urn:soap/types">
            <soapenv:Header/>
            <soapenv:Body>
                <typ:getPuntoEntregaGPS>
                    <String_1>' . $this->get_username() . '</String_1>
                    <String_2>' . $this->get_password() . '</String_2>
                    <arrayOfString_3>' . $latLon[0] . '</arrayOfString_3>
                    <arrayOfString_3>' . $latLon[1] . '</arrayOfString_3>
                </typ:getPuntoEntregaGPS>
            </soapenv:Body>
             </soapenv:Envelope>';

            $response = $this->request($xml, 'getPuntoEntregaGPS');

            // Si no es un error 500 (no conexión con WS)
            if (isset($response["status"])) {
                return $response["status"] === "success" ? $response["content"] : false;
            } elseif (isset($response[0]) && $response[0] == '500ERROR') {
                $this->log->write_log('getPuntoEntregaGPS:: devolvemos código de error de comunicación con WS');
                return [$response[0]];
            }
        }
    }

    /** INFO: ANTONIO FERNANDEZ - 26/09/2019: Se descarga el fichero Nacexshop*/

    public function getFicheroNacexShop($type)
    {
        $get = null;
        if ($this->get_username() != "" && $this->get_username() != " " && $this->get_password() != "" && $this->get_password() != " ") {
            require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
            //require_once(WP_PLUGIN_DIR . '/app/utils/constants_holder.php');
            $url = ConstantsHolder::URL_WS;
            $get = $url . 'ws?method=getFicheroNacexShop&user=' . $this->get_username() . '&pass=' . $this->get_password() . '&data=' . $type . '|' . $this->getSystemInfo();
        }
        return $get;
    }
}