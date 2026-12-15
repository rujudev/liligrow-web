<?php

class Nacex_Shipping_Utilities
{

    protected $log;

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/../models/rate_dao.php');
        require_once(dirname(__FILE__) . '/../utils/notice_handler.php');

        $this->log = LogWrapper::get_instance();
    }

//INIT_FORM METHOD STANDARD, NACEXSHOP Y INTERNACIONAL
    public function init_form($title, $description, $id)
    {
//CREATE HREF FOR TABLE RATE
        if (in_array($id, array_keys(ConstantsHolder::getServiciosNacex()))) {
            $href = esc_url(admin_url('admin.php?page=nacex&ncx_serv=std'));
        } elseif (in_array($id, array_keys(ConstantsHolder::getServiciosNacexInt()))) {
            $href = esc_url(admin_url('admin.php?page=nacex&ncx_serv=int'));
        } elseif (in_array($id, array_keys(ConstantsHolder::getServiciosNacexShop()))) {
            $href = esc_url(admin_url('admin.php?page=nacex&ncx_serv=shop'));
        }
        $form_fields = array(
            'title' => array(
                'title' => __($title, 'nacex'),
                'type' => 'text',
                'description' => __($description, 'nacex'),
                'default' => __($title, 'nacex')
            ),
            'precio_fijo' => array(
                'title' => __('Fixed price', 'nacex'),
                'type' => 'price',
                'required' => true,
                'default' => ('0')
            ),
            'precio_min_gratuito' => array(
                'title' => __('Minimum free price', 'nacex'),
                'type' => 'number',
                'required' => true,
                'default' => ('0')
            ),
            'precio_zona_peso' => array(
                'title' => __('Table Rates management', 'nacex'),
                'type' => 'select',
                'required' => true,
                'default' => ('0'),
                'options' => array("NO" => __("No", 'nacex'),
                    "YES" => __("Yes", 'nacex')),
            ),
            /*'customize_button' => array(
                'type'          => 'button',
                'description'   => 'Crear Table Rate.',
                'default'       => ('Crear Table Rate'),
                'custom_attributes' => array(
                    'onclick' => "window.open('$href','_blank');",
                ),
            ),*/
            'precio_calculo_automatico' => array(
                'title' => __('Auto calculation', 'nacex'),
                'type' => 'select',
                'default' => 'NO',
                'required' => true,
                'options' => array("NO" => __("No", 'nacex'),
                    "YES" => __("Yes", 'nacex')),
            ),
            /** DANIEL BARREIRO: 29082019 **/
            'tax_status' => array(
                'title' => __('Tax status', 'nacex'),
                'type' => 'select',
                'class' => 'wc-enhanced-select',
                'default' => 'taxable',
                'options' => array(
                    'taxable' => __('Taxable', 'nacex'),
                    'none' => __('None', 'nacex'),
                ),
            ),
            'calc_tax' => array(
                'title' => __('Tax calculation', 'nacex'),
                'type' => 'select',
                'class' => 'wc-enhanced-select',
                'default' => 'per_order',
                'options' => array(
                    'per_item' => __('Per item', 'nacex'),
                    'per_order' => __('Per order', 'nacex'),
                ),
            )
        );
        if ($id == 'NACEX_998' || $id == 'NACEX_999') {
            $contenido = array("none" => "NONE");
            foreach (ConstantsHolder::CONTENIDOS as $cont) {
                if ($cont != "NONE") {
                    $contenido += array($cont => $cont);
                }
            }
            $a = array(
                'contenido_defecto' => array(
                    'title' => __('Default content', 'nacex'),
                    'type' => 'select',
                    'required' => true,
                    'options' => ($contenido),
                    'default' => ('none')));
            $form_fields += $a;
        }
        return $form_fields;
    }

//METHOD CALCULATE SHIPPING COST

    public function mas_de_un_envio($order_id)
    {
        $order = wc_get_order($order_id);
        $shipping_methods = $order->get_shipping_methods();
        if (sizeof($shipping_methods) > 1) {
            echo NoticeHandler::notice(__("More than one shipping method detected, it is possible than when generating the order it will fail.", 'nacex'), NoticeHandler::WARNING);
            return false;
        }
        return true;
    }
//WEBSERVICE CALCULATE SHIPPING COST

    /**INFO: ANTONIO FERNANDEZ - 02/09/2019: Añadimos esta función que se llama desde nacex carrier para
     * que cuando el envio es coste cero en el carro pondrá el transportista + Gratis. 23/09/2019: Añadimos que nos muestre
     * los gastos de manipulación tras el precio del envio*/

    public function label($package, $precio_fijo, $precio_min_gratuito, $precio_cal_automatico, $precio_zona_peso, $id, $titulo)
    {

        if ($this->calculate_shipping_cost($package, $precio_fijo, $precio_min_gratuito, $precio_cal_automatico, $precio_zona_peso, $id) != 0) {
            return $titulo;
        } else {
            return $titulo . "  - " . __("FREE", 'nacex');
        }
    }

    /** INFO: ANTONIO FERNANDEZ - 03/09/2019:  Reestruturamos la funcion para que sea mas eficiente y añada el metodo del envio
     * para que lo tenga en cuenta en el calculo del precio por table (cost_tarifa)*/

    public function calculate_shipping_cost($package, $precio_fijo, $precio_min_gratuito, $precio_calculo_automatico, $precio_zona_peso, $id)
    {
        $cost_method = 0;

        // Revisamos los cupones
        foreach (WC()->cart->get_applied_coupons() as $code) {
            $coupon = new WC_Coupon($code);
            if ($coupon->get_free_shipping()) return $cost_method;
        }

        //$woocommerce->cart->get_cart_total() por tema de que no coge el total del precio cuando se aplican cupones
        $cart_subtotal = (float)WC()->cart->get_subtotal() + WC()->cart->get_subtotal_tax() - (WC()->cart->get_discount_total() + WC()->cart->get_discount_tax());
        if ($cart_subtotal >= $precio_min_gratuito && $precio_min_gratuito != 0 && $precio_min_gratuito != '') {
            return $cost_method;
        }
        if ($precio_zona_peso == "YES") {
            $cost_tarifa = $this->calculate_shipping_cost_tarifa($package, $id);
            if ($cost_tarifa !== false) {
                $cost_method += $cost_tarifa->get_importe();
            }
        } elseif ($precio_calculo_automatico == "NO") {
            $cost_method = $precio_fijo;
        } else {
            //calculo automatico
            $id = substr($id, 6, 2);
            $cost_ws = $this->calculate_shipping_cost_ws($package, $id, $precio_fijo);
            if ($cost_ws !== false) {
                $cost_method += $cost_ws;
            }
        }
        return $cost_method;
    }


    private function calculate_shipping_cost_tarifa($package, $id)
    {
        $shipping_zone = WC_Shipping_Zones::get_zone_matching_package($package);
        //$shipping_method= WC_Shipping_Rate::

        //$zone = $shipping_zone->get_id();
        $zone = $shipping_zone->get_data()["zone_name"];
        $weight = $this->get_package_weight($package);
        $new_class = new RateDAO ();
        $rate = $new_class->select_rate_for_package($zone, $weight, $id);

        return $rate;
    }

    private function get_package_weight($package)
    {
        $kil = 0;
        foreach ($package['contents'] as $item) {
            $q = $item['quantity'];
            $w = floatval(str_replace(',', '.', $item['data']->get_weight()));
            $w = ConstantsHolder::convertWeight($w);
            $kil += $q * $w;
        }
        return $kil;
    }

    /** INFO: ANTONIO FERNANDEZ - 03/09/2019:  Añadimos el metodo del envio
     * para que lo tenga en cuenta en el calculo del precio por table*/
//TABLE RATE CALCULATE SHIPPING COST
    private function calculate_shipping_cost_ws($package, $id, $precio_fijo)
    {
        $data = $this->get_package_data($package, $id);
//        if (!$data['cp_ent']) {
//            return false;
//        }

        // Intento de arreglar el problema con los kilos cogidos del producto con decimales separados por .
        $kilos = floatval(str_replace(',', '.', $data['kil']));
        // Check session
        $session_key = $data['cp_ent'] . '-' . $data['tip_ser'] . '-' . $kilos;
        $session_cost = WC()->session->get($session_key);
        if (!is_null($session_cost)) {
            // Return the cost saved in session
            return $session_cost;
        }


        // WS request
        $nws = &ServiceFactory::get_instance()->get(NacexWebService::class);
        $nws->set_url(get_option('nacex_url_ws') . 'soap');
        $cost_ws = $nws->get_shipping_cost(
            $data['cp_rec'], $data['cp_ent'],
            $data['tip_ser'], $data['tip_env'],
            $kilos, $data['del_cli'], $data['num_cli'], $data['bul']);
        /** INFO: ANTONIO FERNANDEZ - 29/08/2019: añadimos la variable bulto para que se tenga en cuenta a la hora de valorar WS */

        if ($cost_ws === '500ERROR') { // Si es un error 500 por falta de conexión con WS

            $this->log->write_log('calculateWithWebService:: ERROR DE COMUNICACIÓN CON WS.');
            $this->log->write_log('calculateWithWebService:: comprobamos configuración de TableRates');

            /* Controlamos que si son islas (07,35,38) o Ceuta o Melilla (51,52) NO se muestre el método NacexShop */
            $cod_prov = substr($data['cp_ent'], 0, 2);
            $prov_no_nxshp = ['07', '35', '38', '51', '52'];
            $servicio = NacexCarrier::nacex_carrier_type('NACEX_' . $data['tip_ser']);
            if ($servicio != 'shop' || ($servicio == 'shop' && !in_array($cod_prov, $prov_no_nxshp))) {
                // Miramos si hay configuradas tarifas para la zona
                $cost_ws = $this->calculate_shipping_cost_tarifa($package, $id);

                // Miramos si hay algún precio fijo por defecto
                if (!$cost_ws) {
                    $this->log->write_log('calculateWithWebService:: no hay configurada una tarifa. Asignamos el precio por defecto.');
                    $cost_ws = $precio_fijo;
                }
            } else $cost_ws = false;
        }

        // Set session
        WC()->session->set($session_key, $cost_ws);

        // Return the cost calculated from the WS
        return $cost_ws;
    }

    private function get_package_data($package, $id)
    {
        $agcli = explode(',', get_option('nacex_agcli'))[0];

        /** INFO: ANTONIO FERNANDEZ - 29/08/2019: Añadimos las dos siguientes lineas para que tenga coja, Kilos Fijo o articulos de Cesta */
        $kilos = get_option('nacex_peso');
        $kilos_fijo = get_option('nacex_peso_numero', '');
        ($kilos === 'C' ? $kil = $this->get_package_weight($package) : $kil = $kilos_fijo);
        //$kil = $this->get_package_weight($package,$id);
        //HECHO POR MI

        /** INFO: ANTONIO FERNANDEZ - 29/08/2019: Añadimos las dos siguientes lineas para que tenga coja, bultos fijo o articulos de cesta
         * y a parte que lo tenga en cuenta para la valoración del envio*/

        $bultos = get_option('nacex_bultos');
        $bultos_fijo = get_option('nacex_bultos_numero', '');
        ($bultos === 'C' ? $bul = $this->get_package_quantity($package) : $bul = $bultos_fijo);
        //$bul = $this->get_package_quantity($package,$id);

        $data = array(
            'cp_rec' => get_option('nacex_cprec'),
            'cp_ent' => $package['destination']['postcode'],
            'tip_ser' => $id,
            'tip_env' => get_option('nacex_tip_env'),
            'kil' => $kil < 1 ? 1 : $kil, // The WS does not accept < 1 kg
            /**  INFO: ANTONIO FERNANDEZ - 29/08/2019: Añadimos bultos al array*/
            'bul' => $bul,
            'del_cli' => explode('/', $agcli)[0],
            'num_cli' => explode('/', $agcli)[1]
        );

        return $data;
    }

    /**  INFO: ANTONIO FERNANDEZ - 29/08/2019: Creamos la funcion para que recoja el total de articulos de la cesta*/
    private function get_package_quantity($package)
    {
        $bul = 0;
        foreach ($package['contents'] as $item) {
            $q = $item['quantity'];
            $bul += $q;
        }
        return $bul;
    }

    public function cambiar_estado($parametros = null)
    {
        $this->log->write_log("ExpeditionController - change_status() - INICIO");
        if (is_null($parametros)) {
            if (get_option('nacex_cambiar_estado_imprimir') != "NONE" || get_option('nacex_cambiar_estado_cancelar') != "NONE" ||
                get_option('nacex_cambiar_estado_generar') != "NONE" || get_option('nacex_cambiar_estado_ok') != "NONE") {
                $i = 0;
                $estados = wc_get_order_statuses();
                $keys = array_keys(wc_get_order_statuses());
                foreach ($estados as $estado) {
                    if (($estado == get_option('nacex_cambiar_estado_imprimir') && $_POST['accion'] == "imprimiendo") || ($estado == get_option('nacex_cambiar_estado_cancelar') && $_POST['accion'] == "cancelar") ||
                        ($estado == get_option('nacex_cambiar_estado_generar') && $_POST['accion'] == "generar")) {
                        //($estado == get_option('nacex_cambiar_estado_generar') && $_POST['accion'] == "generar") || ($estado == get_option('nacex_cambiar_estado_ok') && $_POST['accion'] == "completar")) {
                        $order = new WC_Order($_POST['id_envio_order']);
                        //MATCH STATUS WITH THE KEY
                        $order->update_status(substr($keys[$i], 3, 15), __('Stats changed by Nacex module', 'nacex'));
                        $order->save();
                        $this->log->write_log("ExpeditionController - change_status() - FIN -  " . substr($keys[$i], 3, 15));
                    }
                    $i++;
                }
//RESPONSE TO MASIVO
                if ($_POST['cliente'] == "nacex_masivo_change_status") {
                    $expeditions = array();
                    array_push($expeditions, array(
                        'codresponse' => '200',
                    ));
                    wp_send_json_success($expeditions);
                }
            }
            die();
        } else { // Modificamos los estados de los pedidos desde las actualizaciones de expedición de Diana
            if (get_option('nacex_cambiar_estado_imprimir') != "NONE" || get_option('nacex_cambiar_estado_cancelar') != "NONE" ||
                get_option('nacex_cambiar_estado_generar') != "NONE" || get_option('nacex_cambiar_estado_ok') != "NONE") {
                $i = 0;
                $estados = wc_get_order_statuses();
                $keys = array_keys(wc_get_order_statuses());
                foreach ($estados as $estado) {
                    if (($estado == get_option('nacex_cambiar_estado_ok') && $parametros['accion'] == "ok") ||
                        ($estado == get_option('nacex_cambiar_estado_cancelar') && $parametros['accion'] == "cancelar") ||
                        ($estado == get_option('nacex_cambiar_estado_generar') && $parametros['accion'] == "generar")) {
                        $order = new WC_Order($parametros['id_order']);
                        //MATCH STATUS WITH THE KEY
                        $order->update_status(substr($keys[$i], 3, 15), __('Stats changed by Nacex module', 'nacex'));
                        $order->save();
                        $this->log->write_log("ExpeditionController - change_status() - FIN -  " . substr($keys[$i], 3, 15));
                    }
                    $i++;
                }
            }
        }
    }

    /***
     * DANIEL BARREIRO 17102019 - Modificado 19122019
     * Conexión FTP
     */
    public function get_new_version($version)
    {
        try {
            if ($lista[] = $this->readFTPFolder($version)) {

                $fileName = $lista[0];
                $localpath = wp_get_upload_dir()['basedir'] . '/' . $fileName;

                if (in_array($fileName, $lista)) {
                    $this->log->write_log('Función get_new_version:: trayendo archivo de FTP a la carpeta del servidor ' . $localpath);
                    if ($this->FTPCurlConnection('file', $localpath, $fileName)) return $fileName;
                    else return false;
                } else {
                    echo 'The file does not exist.';
                    $this->log->write_log('El archivo no existe');
                    return false;
                }
            }
        } catch (\Exception $e) {
            echo NoticeHandler::notice("Error en la función getNewVersion::", NoticeHandler::ERROR);
            echo NoticeHandler::notice($e->getMessage(), NoticeHandler::ERROR);
        }
    }

    /*private function readFTPFolder($searchFile)
    {
        $i = 0;
        $return = false;

        foreach ($this->FTPCurlConnection('list') as $row) {
            if ($i < 2) {
                $i++;
                continue;
            } else {
                $l = explode(' ', $row);
                if (strpos(trim($l[sizeof($l) - 1]), $searchFile) !== false) {
                    $return = trim($l[sizeof($l) - 1]);
                    break;
                }
                $i++;
            }
        };

        return $return;
    }

    public function FTPCurlConnection($tipo, $filepath = null, $filename = null)
    {
        $datos_ftp = ConstantsHolder::URIS['ftp'];

        if ($datos_ftp) {
            // Separo URL y credenciales de acceso
            $acceso = explode('@', $datos_ftp);
            $cred = preg_replace('#^ftp?://#', '', $acceso[0]);
            $url_ftp = $acceso[1];

            $ch = curl_init();

            if ($tipo == 'list') {
                curl_setopt($ch, CURLOPT_URL, "ftp://$url_ftp" . ConstantsHolder::URIS['rutaFtp'] . '/');
                //curl_setopt($ch, CURLOPT_PORT, FTP_CONNECTION_PORT);
                curl_setopt($ch, CURLOPT_USERPWD, $cred);
                //curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_DIRLISTONLY, TRUE);
                $files_list = curl_exec($ch);
                curl_close($ch);

                // The list of all files names on folder
                return explode("\n", $files_list);

            } elseif ($tipo == 'file' && !is_null($filepath) && !is_null($filename)) {
                $fp = fopen($filepath, 'w+');
                curl_setopt($ch, CURLOPT_URL, "ftp://$url_ftp" . ConstantsHolder::URIS['rutaFtp'] . '/' . $filename);
                //curl_setopt($ch, CURLOPT_PORT, FTP_CONNECTION_PORT);
                curl_setopt($ch, CURLOPT_USERPWD, $cred);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_FILE, $fp);
                curl_exec($ch);

                curl_close($ch);
                fclose($fp);

                return (filesize($filepath) > 0) ? true : false;
            }
        } else return false;
    }*/

    public function setButtonGenereteExpedition(){

        $service44_active = get_option('nacex_servicio44');

        if ($service44_active == 'SI') {
            $html = '<input class="button button-primary" id="ncx_ge_submit" type="button"
                   value="'. __('Print refund and expedition labels', 'nacex') . '"';
        } else {
            $html = '<input class="button button-primary" id="ncx_ge_submit" type="button"
                   value="'. __('Generate expedition', 'nacex') . '"';
        }

        return $html;
    }

    /** Descargamos los PDF de las etquetas **/
    public function generateLabelPDF($base64, $folder, $exp)
    {
        $url = 'https://pda.nacex.com/nacex_ws/base64topdf.jsp';

        // create a new cURL resource
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'base64=' . $base64);
        // Desactivamos la petición del certificado de seguridad ya que en aquellas paginas sin un certificado funcionarian tambein.
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER,false);
        // Receive server response ...
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $server_output = curl_exec($ch);

        // Revisamos errores
        $httpReturnCode = curl_getinfo($ch);
        $e = curl_errno($ch);
        $error = curl_error($ch);

        if ($server_output) {
            $filePath =  dirname(__DIR__) . '/../files/' . $folder . '/';
            $fileName = $exp . '.pdf';

            file_put_contents($filePath . $fileName, $server_output);
            $this->log->write_log('generateLabelPDF :: PDF generado Correctamente');
        } else {
            $this->log->write_log('generateLabelPDF :: No se ha podido generar el PDF de la etiqueta ERROR:'. $error);
        }

        curl_close($ch);
    }

    /* Comprueba que el fichero pdf exista
     * Return True or False */
    public static function existFileLabelPDF($folder, $exp)
    {
        self::checkFilesLabelPDF();
        $filePath = dirname(__DIR__) . '/../files/' . $folder . '/';
        $fileName = $exp . '.pdf';

        return file_exists($filePath . $fileName);
    }

    /**
     * Comprobamos los archivos que hay en la carpeta de las etiquetas de devolución porque sólo se pueden imprimir una vez (tienen un solo uso)
     * Se mantendrán en la carpeta durante 7 días
     */
    public static function checkFilesLabelPDF()
    {

        // Comprobamos los archivos que hay en la carpeta de las etiquetas de dev
        $filePath = dirname(__DIR__) . '/../files/etiquetas_dev/';

        // Miramos los archivos del directorio
        $files = scandir($filePath);
        $tiempoMaximo = 3600 * 24 * 7; // 7 días

        $limit = time() - $tiempoMaximo;

        foreach ($files as $file) {
            if (is_file($filePath . $file)) {
                if (filemtime($filePath . $file) < $limit) {
                    unlink($filePath . $file);
                }
            }
        }
    }

    public function getChangeLog($currentVersion)
    {
        $fileArray = array();
        $html = '';
        try {
            $fileName = 'history.txt';

            if ($file = $this->readFTPFolder($fileName)) {
                $localpath = wp_get_upload_dir()['basedir'] . '/' . $fileName;

                if ($this->FTPCurlConnection('file', $localpath, $fileName)) {
                    $fileArray = file($localpath);  // Transfiero contenido archivo a Array
                    unlink($localpath);
                }
            }

            // Para comprobar el archivo local de una versión más actualizada y que está correcto
            $foundPrevious = preg_grep("/\[$currentVersion\]/", $fileArray);

            for ($i = 0; $i < key($foundPrevious); $i++) {  // Printamos desde el principio hasta la versión actual
                if (strpos($fileArray[$i], ']') !== false) {
                    $vers = trim(preg_replace("/\[[^0-9\.]*\]/", "", $fileArray[$i]));
                    $html .= '<p><strong>' . $vers . '</strong></p>';
                } else
                    $html .= $fileArray[$i] . '<br/>';
            }
            return $html;

        } catch (\Exception $e) {
            echo NoticeHandler::notice(__('Error in getNewVersion method', 'nacex') . "::", NoticeHandler::ERROR);
            echo NoticeHandler::notice($e->getMessage(), NoticeHandler::ERROR);
        }
    }

    /** Feedbacck Datos */
    public function dropDownFormOptions()
    {
        $datos = [
            "co" => __('Operational consultation', 'nacex'),
            "cc" => __('Commertial consultation', 'nacex'),
            "ca" => __('Agency consultation', 'nacex'),
            "ien" => __('Shipping issue', 'nacex'),
            "iex" => __('Expedition issue', 'nacex'),
            "imm2" => __('Woocommerce module issue', 'nacex'),
            "dim" => __('Module installation doubts', 'nacex'),
            "dcm" => __('Module configuration doubts', 'nacex'),
            "dg" => __('General doubts', 'nacex')
        ];

        return $datos;
    }
    /** /DANIEL BARREIRO: 17102019 - Modificado 19122019 **/

    // Encuentra un resultado parcial en las keys de los arrays
    function array_find_key($needle, array $haystack)
    {
        foreach ($haystack as $key => $value) {
            if (false !== stripos($key, $needle)) {
                return $key;
            }
        }
        return -1;
    }
}
