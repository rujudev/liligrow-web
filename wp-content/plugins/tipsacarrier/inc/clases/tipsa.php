<?php

class tipsa {
    protected $url, $agencia, $cliente, $departamento, $contras, $conectado;
    static $msgNum = 0;

    function __construct() {
        if ( get_option('tipsa_modo_ws') == '1' ){
            $this->url = get_option('tipsa_url');
            $this->urlweb = get_option('tipsa_urlwb');
            $this->agencia = get_option('tipsa_codigo_agencia');
            $this->cliente = get_option('tipsa_codigo_cliente');
            $this->departamento = get_option('tipsa_codigo_departamento');
            $this->contras = get_option('tipsa_password_cliente');
        }else{
            $this->url = get_option('tipsa_url_test');
            $this->urlweb = get_option('tipsa_urlwb_test');
            $this->agencia = get_option('tipsa_codigo_agencia_test');
            $this->cliente = get_option('tipsa_codigo_cliente_test');
            $this->departamento = get_option('tipsa_codigo_departamento_test');
            $this->contras = get_option('tipsa_password_cliente_test');
        }
        
        $this->conectado = (isset($_SESSION['tipsa'])) ? true : false;
    }

    // COMPRUEBA SI ESTA LOGUEADO 
    function is_logged() {
        return $this->conectado;
    }

    // LOGUEARSE 
    function login( $modo ) {
        $tiempo_actual = time();

        if ( $this->departamento == '' ){
            $xml = '<?xml version="1.0" encoding="utf-8"?>
            <soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema">
            <soap:Body>
                <LoginWSService___LoginCli>
                    <strCodAge>' . $this->agencia . '</strCodAge>
                    <strCod>' . $this->cliente . '</strCod>
                    <strPass>' . $this->contras . '</strPass>
                </LoginWSService___LoginCli>
            </soap:Body>
            </soap:Envelope>';
        } else {
            $xml = '<?xml version="1.0" encoding="utf-8"?>
            <soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema">
            <soap:Body>
                <LoginWSService___LoginDep>
                <strCodAge>' . $this->agencia . '</strCodAge>
                <strCodCli>' . $this->cliente . '</strCodCli>
                <strCod>' . $this->departamento . '</strCod>
                <strPass>' . $this->contras . '</strPass>
                </LoginWSService___LoginDep>
            </soap:Body>
            </soap:Envelope>';
        }

        writeTipsaLog($xml);
            
        // Control de puertos
        $parte1 = explode('/',$this->url);
        $parte2 = explode(':',$parte1[2]);
        $ip		= $parte2[0];
        $puerto = isset($parte2[1])?$parte2[1]:80;

        @$fp = fsockopen("$ip", $puerto, $errno, $errstr, 10);
        if (!$fp)
        {
            $this->printMessage('Conexion fallida: Verificar que el proveedor de hosting no está bloqueando el puerto 8097',0);
            $msgError = 'Conexion fallida a los servidores de Tipsa';
            writeTipsaLog($msgError);

            return $msgError;
        }

        fclose($fp);
        $respuesta = tipsaPost($xml, $this->url);
        writeTipsaLog(json_encode($respuesta));

        if (isset($respuesta['v1:Result']) && $respuesta['v1:Result'] && $respuesta['v1:strError'] == 0) {
            $data['logueado'] = true;
            $data['tipoUsuario'] = $respuesta['v1:strTipo'];
            $data['nombreUsuario'] = $respuesta['v1:strNom'];
            $data['idSesion'] = $respuesta['v1:strSesion'];
            $data['codRegionalAgencia'] = $respuesta['v1:strCodCR'];
            $data['urlSeguimiento'] = $respuesta['v1:strURLDetSegEnv'];
            $data['urlLogin'] = $this->url;
            $data['urlWS'] = $this->urlweb;
            $_SESSION['tipsa'] = $data;
            $this->conectado = true;

            return 1;
        } else{
            return $respuesta['faultstring'];
        }
    }
    
    // Le pasas la unidad de peso que esté configurada y te devuelve la cifra por la que tienes que DIVIDIR.
    function weigth_to_kg( $unidad_peso ){
        switch ($unidad_peso) {
            case 'kg':
                $peso_division = 1;
                break;

            case 'g':
                $peso_division = 1000;
                break;

            case 'lbs':
                $peso_division = 2.2; //Lo más aproximado sería 2.205
                break;

            case 'oz':
                $peso_division = 35.3; //Lo más aproximado sería 35.274
                break;

            default:
                $peso_division = 1;
                break;
        }
        
        return $peso_division;
    }
    
    // Le pasas la unidad de dimension que esté configurada y te devuelve la cifra por la que tienes que MULTIPLICAR.
    function dimension_to_cm( $unidad_dimension ){
        switch ($unidad_dimension) {
            case 'cm':
                $dimension_multiplicacion = 1;
                break;

            case 'm':
                $dimension_multiplicacion = 100;
                break;

            case 'mm':
                $dimension_multiplicacion = (double) ( 1 / 10 ); 
                break;

            case 'in':
                $dimension_multiplicacion = 2.54;
                break;

            case 'yd':
                $dimension_multiplicacion = 91.44;
                break;

            default:
                $dimension_multiplicacion = 1;
                break;
        }

        return $dimension_multiplicacion;
    }
    
    // Función que me comprueba si el pedido ha sido transformado en envío.
    function isSended($idOrder){
        global $wpdb;

        $tabla = $wpdb->prefix . TIPSA_PLUGIN_TABLE;
        $sql = "SELECT num_albaran FROM $tabla WHERE id_envio_order = $idOrder AND estado_envio = 'true'";
        $albaran = $wpdb->get_var($sql);
        
        if( !is_null($albaran) ){
            return true;
        } else {
            return false;
        }
    }
    
    // PROCESAR UN PEDIDO 
    function realizaEnvio($idOrden, $servicio = TIPSA_SERVICIO_GRATUITO) { //// Por defecto el Economy
        global $wpdb;
        global $woocommerce;
        $order = new WC_Order( $idOrden );
        $tabla1         = $wpdb->prefix . TIPSA_OPTIONS_TABLE;
        $tabla2         = $wpdb->prefix . TIPSA_PLUGIN_TABLE;
        $tabla_pickup   = $wpdb->prefix . TIPSA_PICKUP_TABLE;
        $orden = '_#'.$idOrden;
        $user_id = $order->get_user_id();
        $customer = new WP_User( $user_id );
        $customer_email = $customer -> user_email;

        // Esto es para asignar el servicio en caso de que lo hayan forzado
        $servForzado = $wpdb->get_var("SELECT option_value FROM $tabla1 WHERE option_name = '_#" . $idOrden . "servForzado'");
        if (isset($servForzado)) {
            $servicio = $servForzado;
        }
        
        // RECONECTAMOS, LOGIN EXPIRA EN 10MIN 
        $this->login( false );

        //$is_sended = get_post_meta($idOrden, '_sended');
        $is_sended = $this->isSended($idOrden);
        
        if ($is_sended)
            $this->printMessage('Lo orden #' . $idOrden . ' ya está enviada!', 0);
        else {
            $wc_order = new WC_Order($idOrden);
            $tipsa_reembolso = 0;
            $borrar_registro_temp = false;
            $num_bultosBD = 1;

            // $numero = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_type = 'line_item' AND order_id = '$idOrden'");
            // $num_paquetes = $this->bultosPorEnvio($numero); //se queda obsoleta ya que el administrador fija el nº de bultos en el detalle pedido
            $sql = "SELECT COUNT(*) FROM $tabla1 WHERE option_name = '$orden'";
            $num_reg_bultos = $wpdb->get_var($sql);
            
            $total_carrito = implode(get_post_meta($idOrden, '_order_total'));
            $metodo_pago = implode(get_post_meta($idOrden, '_payment_method'));
            $cp_ori = get_option('cli_codpostal');
            $cod_provincia_origen = substr(get_option('cli_codpostal'), 0, 2);
            
            $pers_contacto = implode(get_post_meta($idOrden, '_shipping_first_name')) . ' ' . implode(get_post_meta($idOrden, '_shipping_last_name'));
            $punto_pickup = '';
            
            if ( $servicio == '50'){
                $punto_pickup           = implode(get_post_meta($idOrden, '_shipping_address_2'));
                $codpostal              = implode(get_post_meta($idOrden, '_shipping_postcode'));
                $ciudad_destino         = implode(get_post_meta($idOrden, '_shipping_city'));
                $nom_des                = implode(get_post_meta($idOrden, '_shipping_company'));
                $dir_des                = implode(get_post_meta($idOrden, '_shipping_address_1'));
            } else {
                $codpostal              = implode(get_post_meta($idOrden, '_shipping_postcode'));
                $cod_provincia_destino  = substr($codpostal, 0, 2);
                $ciudad_destino         = implode(get_post_meta($idOrden, '_shipping_city'));
                $company = implode(get_post_meta($idOrden, '_shipping_company'));
                
                if( strlen($company) > 0 ){
                    $nom_des = $company;
                }else{
                    $nom_des = $pers_contacto;
                }

                $dir_des                = implode(get_post_meta($idOrden, '_shipping_address_1')) . ' ' . implode(get_post_meta($idOrden, '_shipping_address_2')) . ' - ' . implode(get_post_meta($idOrden, '_shipping_city'));
            }
            
            if ( !empty( $email = implode(get_post_meta($idOrden, '_billing_email')) ) && !is_null( $email = implode(get_post_meta($idOrden, '_billing_email')) ) ){
                $email = implode(get_post_meta($idOrden, '_billing_email'));
            } else {
                $email = $customer_email;
            }

            $avisos = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->prefix}options WHERE option_name = 'avisar_email' OR option_name = 'avisar_sms'" );
            $dropshipping = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->prefix}options WHERE option_name = 'tipsa_dropshipping'" );
            $tipsa_dropshipping = $dropshipping[0]->option_value;
            
            $aviso_destinatario = array();
            foreach ($avisos as $aviso) { 
                if ( $aviso->option_value == '' ){
                    $aviso->option_value = '0';
                }
                
                ${$aviso->option_name} = $aviso->option_name;
                $aviso_destinatario[ "${$aviso->option_name}" ] = $aviso->option_value;
            }
            
            $observaciones = '';
            $fecha = date("Y/m/d");
            $fechaTrack = date("d/m/Y");
            $fechaCompleta = date("Y-m-d H:i:s");
            $referencia = $wc_order->get_order_number();

            // Si se ha modificado en nº de bultos, leemos la tabla temporal
            if ($num_reg_bultos >= 1)
            {
                $num_bultosBD = $wpdb->get_var("SELECT option_value FROM $tabla1 WHERE option_name = '$orden'");
                $borrar_registro_temp = true;
            }

            if ( $tipsa_dropshipping == '1' ){
                $items = $wc_order->get_items();

                foreach($items as $item){
                    $producto_id = $item['product_id'];
                    $variation_id = $item['variation_id'];
                    $quantity = $item['quantity'];

                    if ($variation_id == 0){
                        $WCproduct = new WC_product($producto_id);
                        $productSKU = $WCproduct->get_sku();
                        $observaciones .= 'sku = '.$productSKU .' x '.$quantity .' / ';
                    } else {
                        $WCproduct = new WC_product_variation($variation_id);
                        $productSKU = $WCproduct->get_sku();
                        $observaciones .= 'sku = '.$productSKU .' x '.$quantity .' / ';                                                                        
                    }
                }

            }

            $observaciones .= $wc_order->get_customer_note();
            $order = wc_get_order( $idOrden );
            $pais_code = $order->get_shipping_country();
            
            if ( $pais_code == 'PT' ) {    
                $aux_cp = explode('-',$codpostal);
                $aux_cp = 6 . $aux_cp[0];
                $codpostal = intval($aux_cp);
            }
            
            if ( $pais_code == 'AD' ) { 
                $codpostal = '54001';
            }  
            
            if ( get_post_meta($idOrden, '_shipping_phone') ){
                $telefono = str_replace( ' ', '', implode(get_post_meta($idOrden, '_shipping_phone')) );
            } else {
                $telefono = str_replace( ' ', '', implode(get_post_meta($idOrden, '_billing_phone')) );
            }

            $telefono = str_replace( ' ', '', $telefono );
            $order_items = $order->get_items();

            //inicializar las variables antes del calculo
            $largoOri_prov = 0.0;
            $altoOri_prov = 0.0;
            $anchoOri_prov = 0.0;
            $anchoOri_total = 0.0;
            $altoOri_total = 0.0;
            $largoOri_total = 0.0;
            $anchoOri_total = 0.0;
            $altoOri_total = 0.0;
            $volOri_prov = 0.0;
            $pesoOri_prov = 0.0;
            $pesoOri_total = 0.0;
            $product_name = '';
            
            //Esto es para saber si dividir hay que dividir el peso y/o las dimensiones
            $unidad_peso            = get_option('woocommerce_weight_unit'); 
            //Podría haberlo hecho con "wc_get_weight(peso, unidad_que_quiero, unidad_que_tiene)", pero lo hice así
            $peso_dividir           = $this->weigth_to_kg( $unidad_peso );
            $unidad_dimension       = get_option('woocommerce_dimension_unit');
            $dimension_multiplicar  = $this->dimension_to_cm( $unidad_dimension );
            
            foreach ($order_items as $item_id => $item_data) {
                $product_name .= $item_data['name'] . ',';
                $item_quantity = intval( wc_get_order_item_meta($item_id, '_qty', true) );
                $product_id = $item_data->get_product_id();
                $_product = wc_get_product( $product_id );
                
                //Si es una variación, instancio el objeto de la variación para sacar los pesos y dimensiones de el.
                //En caso de que la variación no tenga peso o medidias explícitamente declarados, woocommerce coge los del padre
                if ( 'variable' === $_product->get_type() ) {
                    $variation_id = $item_data->get_variation_id();
                    $variation    = new WC_Product_Variation( $variation_id );
                    $attributes   = $variation->get_attributes();
                    $datos_variacion    = $variation->get_data();                        
                    $datos_padre        = $variation->get_parent_data();

                    $datos_variacion['length']  = floatval($datos_variacion['length']);
                    $datos_variacion['width']   = floatval($datos_variacion['width']);
                    $datos_variacion['height']  = floatval($datos_variacion['height']);
                    
                    $datos_padre['length']  = floatval($datos_padre['length']);
                    $datos_padre['width']   = floatval($datos_padre['width']);
                    $datos_padre['height']  = floatval($datos_padre['height']);

                    //Dimensiones
                    $largoOri_prov  = ( $datos_variacion['length'] ) ?: $datos_padre['length'];
                    $anchoOri_prov  = ( $datos_variacion['width'] ) ?: $datos_padre['width'];
                    $altoOri_prov   = ( $datos_variacion['height'] ) ?: $datos_padre['height'];                        
                    
                    $volOri_prov = $largoOri_prov * $anchoOri_prov * $altoOri_prov;
                    $volOri_prov = $volOri_prov * $item_quantity;
                    
                    //peso
                    $pesoOri_prov = $datos_variacion['weight'] ?: $datos_padre['weight'];
                    $pesoOri_prov = (int)$pesoOri_prov * $item_quantity;
                    
                } else {
                    //coge las dimensiones del producto actual y las multiplica por la cantidad de ese producto
                    if ( $_product->get_length() != '' || $_product->get_width() != '' || $_product->get_height() != '') {
                        $largoOri_prov = floatval( $_product -> get_length() );
                        $anchoOri_prov = floatval( $_product -> get_width() );
                        $altoOri_prov = floatval( $_product -> get_height() );

                        $volOri_prov = $largoOri_prov * $anchoOri_prov * $altoOri_prov ;
                        $volOri_prov = $volOri_prov * $item_quantity;
                    }

                    if( $_product->get_weight() != '' ){
                        $pesoOri_prov = ($_product->get_weight()) * $item_quantity;
                    }
                }
                
                //Dimensiones totales de todos los productos
                $largoOri_total += pow( $volOri_prov, 1/3 );
                $anchoOri_total += pow( $volOri_prov, 1/3 );
                $altoOri_total += pow( $volOri_prov, 1/3 );
                
                //Peso total de los productos
                $pesoOri_total += $pesoOri_prov;
            }
            
            $largoOri_total = $largoOri_total * $dimension_multiplicar;
            $anchoOri_total = $anchoOri_total * $dimension_multiplicar;
            $altoOri_total = $altoOri_total * $dimension_multiplicar;
            $pesoOri_total = $pesoOri_total / $peso_dividir;

            if ( !$pesoOri_total || $pesoOri_total == 0  ){
                $pesoOri_total = 1;
            }
                
            //CASH ON DELIVERY
            if ($metodo_pago == TIPSA_CASH_ON_DELIVERY)
                $tipsa_reembolso = $total_carrito;

            $xml = '<?xml version="1.0" encoding="utf-8"?>
                <soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema">
                    <soap:Header>
                        <ROClientIDHeader xmlns="http://tempuri.org/">
                            <ID>' . $_SESSION['tipsa']['idSesion'] . '</ID>
                        </ROClientIDHeader>
                    </soap:Header>
                    <soap:Body>
                        <WebServService___GrabaEnvio20 xmlns="http://tempuri.org/">
                            <strCodAgeCargo>' . $this->agencia . '</strCodAgeCargo>
                            <strCodAgeOri>' . $this->agencia . '</strCodAgeOri>
                            <dtFecha>' . $fecha . '</dtFecha>
                            <strCodTipoServ>' . $servicio . '</strCodTipoServ>
                            <strCodPuntoConveniencia>' . $punto_pickup . '</strCodPuntoConveniencia>
                            <strCodCli>' . $this->cliente . '</strCodCli>
                            <strNomOri><![CDATA[' . get_option('cli_nombre') . ']]></strNomOri>
                            <strDirOri><![CDATA[' . get_option('cli_direccion') . ']]></strDirOri>
                            <strPobOri><![CDATA[' . get_option('cli_poblacion') . ']]></strPobOri>
                            <strCPOri>' . $cp_ori . '</strCPOri>
                            <strCodProOri></strCodProOri>
                            <dPesoOri>' . $pesoOri_total . '</dPesoOri>
                            <strPersContacto><![CDATA[' . $pers_contacto . ']]></strPersContacto>
                            <strNomDes><![CDATA[' . $nom_des . ']]></strNomDes>
                            <strDirDes><![CDATA[' . $dir_des . ']]></strDirDes>
                            <strPobDes><![CDATA[' . $ciudad_destino . ']]></strPobDes>
                            <strCPDes>' . $codpostal . '</strCPDes>
                            <strCodProDes></strCodProDes>
                            <strTlfDes>' . $telefono . '</strTlfDes>
                            <strDesMoviles>' . $telefono . '</strDesMoviles>
                            <intPaq>' . $num_bultosBD . '</intPaq>
                            <dReembolso>' . $tipsa_reembolso . '</dReembolso>
                            <strRef><![CDATA[' . $referencia . ']]></strRef>
                            <strObs><![CDATA[' . $observaciones . ']]></strObs>
                            <boDesSMS>'. $aviso_destinatario['avisar_sms'] .'</boDesSMS>
                            <boDesEmail>'. $aviso_destinatario['avisar_email'] .'</boDesEmail>
                            <strDesDirEmails>' . $email . '</strDesDirEmails>
                            <boInsert>' . true . '</boInsert>';

                            if( $servicio == '90' || $servicio == '91' || $servicio == '92' ){
                                $xml .= '<dAltoOri>' . $altoOri_total . '</dAltoOri>
                                  <dLargoOri>' . $largoOri_total . '</dLargoOri>
                                  <dAnchoOri>' . $anchoOri_total . '</dAnchoOri>
                                  <strCodPais>' . $pais_code . '</strCodPais>
                                  <strContenido><![CDATA[' . $product_name . ' ]]></strContenido>
                                </WebServService___GrabaEnvio20>
                                </soap:Body>
                              </soap:Envelope>';

                            }else{
                                $xml .= '</WebServService___GrabaEnvio20>
                                    </soap:Body>
                                    </soap:Envelope>';
                            }
                            
            writeTipsaLog($xml);
            $respuesta = tipsaPost($xml, $this->urlweb);
            writeTipsaLog(json_encode($respuesta));

            if (!isset($respuesta['faultcode'])) {
                if (isset($respuesta['v1:strGuidOut'])) {
                    // SI SE HA PROCESADO EL PEDIDO Y OBTENEMOS EL GUID LO GUARDAMOS Y GENERAMOS EL PDF 
                    $cod = trim($respuesta['v1:strGuidOut'], '{}');
                    $url_tracking = str_replace('{GUID}', $cod, $_SESSION['tipsa']['urlSeguimiento']);
                    $url_tracking = str_replace('{FECHA}', $fechaTrack, $url_tracking);
                    $numAlbaran = $respuesta['v1:strAlbaranOut'];

                    $pdf = TIPSA_UPLOADS_URL . $numAlbaran . '.pdf';
                    // $this->descargarEtiqueta($this->agencia, $numAlbaran);
                    
                    //checko si el envío se había generado mal anteriormente. Si es así, lo borro antes de insertarlo bien
                    $sql = "SELECT * FROM $tabla2 WHERE id_envio_order = $idOrden";
                    $consulta = $wpdb->get_results($sql);

                    if ( count($consulta) > 0 ){
                        $wpdb->query("DELETE FROM $tabla2 WHERE id_envio_order = $idOrden");
                    }
                           
                    $sql = "INSERT INTO $tabla2 (id_envio_order, codigo_envio, url_track, codage_cargo, codage_ori, num_albaran, codigo_barras, fecha,bultos, estado_envio) "
                            . "VALUES ($idOrden, '$cod', '$url_tracking', '$this->agencia', '$this->agencia', '$numAlbaran', '$pdf','$fechaCompleta',$num_bultosBD, 'true')";
                   
                    $wpdb->query($sql);

                    if ($borrar_registro_temp)
                        $wpdb->query("DELETE FROM $tabla1 where option_name = $orden");

                    $this->printMessage('Se ha enviado la orden #' . $idOrden, 1);

                    //Por si tienen el plugin de woo-shipment-tracking
                    if ( function_exists( 'wc_st_add_tracking_number' ) ) {
                        wc_st_add_tracking_number( $idOrden, $this->agencia.$this->agencia.$numAlbaran, 'TIPSA', $fecha, $url_tracking );
                    }
                    
                    cambiarEstadoOrden($idOrden);
                } else
                    $this->printMessage('Ha ocurrido un error y no se pudo enviar la orden', 0);
            } else {
                $numAlbaran = explode(":", $respuesta['faultstring']);
                $numAlbaran = $numAlbaran[0];

                switch ($numAlbaran) {
                    case '9':
                        $numAlbaran = 'CP incorrecto';
                        break;

                    case '6':
                        $numAlbaran = 'Tiposervicio no existe o está inactivo';
                        break;

                    case '28':
                        $numAlbaran = 'Servicio incorrecto para el destino seleccionado';
                        break;

                    case '100':
                        $numAlbaran = 'Agencia, usuario o password incorrecto';
                        break;

                    case '42':
                        $numAlbaran = 'Falta el código del punto de recogida';
                        break;

                    case '17':
                        $numAlbaran = 'Error en la admisión del envío';
                        break;

                    default:
                        $numAlbaran = $respuesta['faultstring'];
                        break;
                }

                $sql = "INSERT INTO $tabla2 (id_envio_order, num_albaran, fecha, estado_envio)"
                       . "VALUES ($idOrden, '$numAlbaran', '$fechaCompleta', 'false')";

                $wpdb->query($sql);
                if ($borrar_registro_temp)
                    $wpdb->query("DELETE FROM $tabla1 where option_name = $orden");

                $this->printMessage('Ha ocurrido un error y no se pudo enviar la orden', 0);
            }
        }
    }

    // OBTIENE EL ESTADO DE UN ENVIO 
    function obtenerEstado($albaran) {
        // RECONECTAMOS, LOGIN EXPIRA EN 10MIN 
        $this->login( false );

        $xml = '<?xml version="1.0" encoding = "utf-8"?>
            <soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema">
                <soap:Header>
                    <ROClientIDHeader xmlns="http://tempuri.org/">
                        <ID>' . $_SESSION['tipsa']['idSesion'] . '</ID>
                    </ROClientIDHeader>
                </soap:Header>
                <soap:Body>
                    <WebServService___ConsEnvEstados xmlns="http://tempuri.org/">
                        <strCodAgeCargo>' . $this->agencia . '</strCodAgeCargo>
                        <strCodAgeOri>' . $this->agencia . '</strCodAgeOri>
                        <strAlbaran>' . $albaran . '</strAlbaran>
                    </WebServService___ConsEnvEstados>
                </soap:Body>
            </soap:Envelope>';

        writeTipsaLog($xml);
        $respuesta = tipsaPost($xml, $this->url);
        writeTipsaLog(json_encode($respuesta));

        if ( !empty($respuesta['v1:strEnvEstados']) ){
            if (count($respuesta)>0) {
                $estado = $respuesta['v1:strEnvEstados'];
                $estenv = explode('V_COD_TIPO_EST', $estado);
                $elements = count($estenv);
                $estado = explode('"', $estenv[$elements - 1]);
                $estado = (int) $estado[1];
            }
        } else {
            $estado = 'NO EXISTE EN DINAPAQ';
        }

        return $estado;
    }

    // GENERA EL PDF CON LAS ETIQUETAS *
    function descargarEtiqueta($codageori, $albaran) {
        $this->login( false );
        $rute = TIPSA_UPLOADS . $albaran . '.pdf';

        if (!file_exists($rute)) {
            $xml = '<?xml version="1.0" encoding="utf-8"?>
                <soap:Envelope
                    xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xmlns:xsd="http://www.w3.org/2001/XMLSchema">
                        <soap:Header>
                            <ROClientIDHeader xmlns="http://tempuri.org/">
                                <ID>' . $_SESSION['tipsa']['idSesion'] . '</ID>
                            </ROClientIDHeader>
                        </soap:Header>
                        <soap:Body>
                            <WebServService___ConsEtiquetaEnvio8>
                                <strCodAgeOri>' . $codageori . '</strCodAgeOri>
                                <strAlbaran>' . $albaran . '</strAlbaran>
                                <intIdRepDet>'. TIPSA_CODIGO_ETIQUETA .'</intIdRepDet>
                                <strFormato>pdf</strFormato>
                                <boPrintOptimized>false</boPrintOptimized>
                            </WebServService___ConsEtiquetaEnvio8>
                        </soap:Body>
                </soap:Envelope>';
                
            writeTipsaLog($xml);
            $respuesta = tipsaPost($xml, $this->urlweb);
            writeTipsaLog(json_encode($respuesta));

            if (isset($respuesta['v1:strEtiqueta']) && (!$respuesta['v1:strEtiqueta'] == null)) {
                $pdf = base64_decode($respuesta['v1:strEtiqueta']);
                file_put_contents($rute, $pdf);
                $this->printMessage('La etiqueta ya está disponible', 1);
            } else
                $this->printMessage('La etiqueta no está disponible', 0);
        }
    }
    
    // Descarga etiquetas masivamente
    function descargarEtiquetaMasivo($strEnvios, $intidrepdet) {
        $this->login( false );

        $filename = 'masivo.pdf';
        $rute = TIPSA_UPLOADS . $filename;

        $xml = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tem="http://tempuri.org/">
                    <soapenv:Header>
                    <tem:ROClientIDHeader>
                        <tem:ID>'. $_SESSION['tipsa']['idSesion'] .'</tem:ID>
                    </tem:ROClientIDHeader>
                    </soapenv:Header>
                    <soapenv:Body>
                    <tem:WebServService___ConsEtiquetaEnvioMasiva5>
                        <tem:strenvios>' . $strEnvios . '</tem:strenvios>
                        <tem:intidrepdet>' . $intidrepdet . '</tem:intidrepdet>
                        <tem:strformato>pdf</tem:strformato>
                        <tem:boprintoptimized>false</tem:boprintoptimized>
                    </tem:WebServService___ConsEtiquetaEnvioMasiva5>
                    </soapenv:Body>
                </soapenv:Envelope>';

        writeTipsaLog($xml);
        $respuesta = tipsaPost($xml, $this->urlweb);
        writeTipsaLog(json_encode($respuesta));

        if (isset($respuesta['v1:strEtiqueta']) && (!$respuesta['v1:strEtiqueta'] == null)) {
            // $pdf = base64_decode($respuesta['v1:strEtiqueta']);
            // file_put_contents($rute, $pdf);
            $this->printMessage('La etiqueta ya está disponible', 1);

            return $respuesta['v1:strEtiqueta'];
        } else{
            $this->printMessage('La etiqueta no está disponible', 0);
            return false;
        }
    }
    
    // Recoge datos de la aplicacion y los devuelve (pensado para los ajax que necesite javascript)
    public function getOptions( ) {
        global $tipsa_carrier_settings;
        
        $datos = new stdClass();
        $datos->settings    = $tipsa_carrier_settings;
        $datos->googleApi   = TIPSA_GOOGLE_API;
        $datos->plugin_url  = TIPSA_PLUGIN_URI;
        $datos->uploads     = TIPSA_UPLOADS;
        $datos->uploads_url = TIPSA_UPLOADS_URL;
        
        return $datos;
    }
    
    // Te dice si es de pickup en base al servicio que ha detectado que está seleccionado.
    // @param $servicio_front tiene el formato "nombre de woocommerce del metodo" + ":" + "instance_id del método"
    public function esServicioPickup( $servicio_front ){
        $metodos_envio = obtener_metodos_envio();
        $metodo_wc = explode( ':',$servicio_front);
        $servicio_tipsa = $this->servicio_tipsa($metodo_wc[1], '');

        if( $servicio_tipsa == '50' ){
            return true;
        } else {
            return false;
        }
    }
    
    // Determina si hay algun método de envío asociado a pickup en la configuración
    public function isServicePickupSelected(){
        $metodos_envio = obtener_metodos_envio();
    }
    
    // Consulta punto de pickup
    public function getPuntosPickUp( $codigo_postal, $poblacion ) {
        // Obtener el XML con los puntos PickUp de la ubicacion
        $postResult = $this->wsPuntosPUDO_tipsa( $codigo_postal, $poblacion);
        writeTipsaLog($postResult);

        // Construir el XML con los puntos de SEUR
        $dom = new DOMDocument;
        $dom->loadXML($postResult);
        $note = $dom->getElementsByTagName("strXMLPuntosConvenienciaOut");
        $resp_seur = $note->item(0)->nodeValue;

        if (empty($resp_seur)) {
            return json_encode(array());
        }
        $dom->loadXML($resp_seur);
        $arrayResult = array();
        $puntoentrega = array();
        $horario = array(
            'lunes'     => array(
                'manana' => '',
                'tarde' => ''
            ),
            'martes'    => array(
                'manana' => '',
                'tarde' => ''
            ),
            'miercoles' => array(
                'manana' => '',
                'tarde' => ''
            ),
            'jueves'    => array(
                'manana' => '',
                'tarde' => ''
            ),
            'viernes'   => array(
                'manana' => '',
                'tarde' => ''
            ),
            'sabado'    => array(
                'manana' => '',
                'tarde' => ''
            ),
            'domingo'   => array(
                'manana' => '',
                'tarde' => ''
            ),
        );

        // Recorrer cada punto de entrega
        $note = $dom->getElementsByTagName('data_element');

        foreach ($note as $value) {
            $pudo_id        = $value->getElementsByTagName("pudoId");
            $pudo_id_         = $pudo_id->item(0)->nodeValue;
            $numseg          = $value->getElementsByTagName("address");
            $num_seguimiento = $numseg->item(0)->nodeValue;
            $opening_hours_item       = $value->getElementsByTagName("openingTime");
    
            foreach ($opening_hours_item as $opening_hours_ite => $opening_hours_ite_value) {
                $weekday_elements       = $value->getElementsByTagName("weekDays_element");
    
                foreach ($weekday_elements as $weekday_element => $weekday_element_value) {
                    if (!$weekday_element_value->getElementsByTagName("day")->item(0)) {
                        continue;
                    }
    
                    $hola       = $weekday_element_value->getElementsByTagName("day");
                    $hola_      = $hola->item(0)->nodeValue;
    
                    $horas       = $weekday_element_value->getElementsByTagName("openingHours");
                    $horas_      = $horas->item(0)->nodeValue;
    
                    $horas_ = strpos($horas_, ',') ? $horas_ : $horas_ . ',';
                    list($start_tm, $end_tm) = explode(',', $horas_); //Limito a 2 el número de items en el array (mañana y tarde)
    
                    switch ($hola_) {
                        case 'monday':
                            $horario['lunes']['manana'] = $start_tm;
                            $horario['lunes']['tarde'] = $end_tm;
                            break;
                        case 'tuesday':
                            $horario['martes']['manana'] = $start_tm;
                            $horario['martes']['tarde'] = $end_tm;
                            break;
                        case 'wednesday':
                            $horario['miercoles']['manana'] = $start_tm;
                            $horario['miercoles']['tarde'] = $end_tm;
                            break;
                        case 'thursday':
                            $horario['jueves']['manana'] = $start_tm;
                            $horario['jueves']['tarde'] = $end_tm;
                            break;
                        case 'friday':
                            $horario['viernes']['manana'] = $start_tm;
                            $horario['viernes']['tarde'] = $end_tm;
                            break;
                        case 'saturday':
                            $horario['sabado']['manana'] = $start_tm;
                            $horario['sabado']['tarde'] = $end_tm;
                            break;
                        case 'sunday':
                            $horario['domingo']['manana'] = $start_tm;
                            $horario['domingo']['tarde'] = $end_tm;
                            break;
                    }
                }
            }
   
            $direccion_pudo = (string) $value->getElementsByTagName("address")->item(0)->nodeValue . ' ' . $value->getElementsByTagName("streetNumber")->item(0)->nodeValue;
    
            $puntoentrega = array(
                "id"             => (string) $pudo_id_,
                "nombre"         => (string) $value->getElementsByTagName("name")->item(0)->nodeValue,
                "codigopostal"   => (string) $value->getElementsByTagName("postalCode")->item(0)->nodeValue,
                "direccion"      => (string) $direccion_pudo,
                "localidad"      => (string) $value->getElementsByTagName("cityName")->item(0)->nodeValue,
                "provincia"      => '',
                "comentario"     => '',
                "foto"           => '',
                "poslatitud"     => (string) $value->getElementsByTagName("latitude")->item(0)->nodeValue,
                "poslongitud"    => (string) $value->getElementsByTagName("longitude")->item(0)->nodeValue,
                "parking"        => '',
                "wifi"           => '',
                "alimentacion"   => '',
                "prensarevistas" => '',
                "tarjetacredito" => '',
                "horario"        => $horario
            );

            array_push($arrayResult, $puntoentrega);
        }

        return json_encode($arrayResult);
    }
    
    // Consulta punto de pickup por WS
    function wsPuntosPUDO_tipsa( $codigo_postal, $poblacion ) {
        $this->login( false );
        $xml = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tem="http://tempuri.org/">
                    <soapenv:Header>
                        <tem:ROClientIDHeader>
                            <!--Optional:-->
                            <tem:ID>'. $_SESSION['tipsa']['idSesion'] .'</tem:ID>
                        </tem:ROClientIDHeader>
                    </soapenv:Header>
                    <soapenv:Body>
                        <tem:WebServService___ConsultaPuntosConveniencia>
                            <tem:strCP>'. $codigo_postal .'</tem:strCP>
                            <tem:strPoblacion>'. $poblacion .'</tem:strPoblacion>
                            <tem:strCodPais>ES</tem:strCodPais>
                        </tem:WebServService___ConsultaPuntosConveniencia>
                    </soapenv:Body>
                </soapenv:Envelope>';

        writeTipsaLog($xml);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
        curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
        curl_setopt($ch, CURLOPT_URL, $this->urlweb);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: text/xml'));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $postResult = curl_exec($ch);

        return $postResult;
    }

    // IMPRIME UN MENSAJE EN PANTALLA CON LOS ESTILOS DE WORDPRESS
    function printMessage($mensaje, $success = false) {
        $msg = self::$msgNum + 1;

        $first = ($msg == 1) ? 'first' : '';
    }

    // BORRAR EL PEDIDO EN LA TABLA TIPSA Y DINAPAQ
    function borrarPedidoTipsa($id_orden) {
        global $wpdb;
        
        $tabla = $wpdb->prefix . TIPSA_PLUGIN_TABLE;
        $nuevoEstado = 'completed';
        $borradaOrden = false;
        $sql = "SELECT num_albaran FROM $tabla WHERE id_envio_order = $id_orden";
        $albaran = $wpdb->get_var($sql);
        if( is_null($albaran) ){
            downloads_bulk_action_admin_notice_tipsa('borrar_ko', "El envío $id_orden no ha sido generado todavía");
            return false;
        }

        // RECONECTAMOS, LOGIN EXPIRA EN 10MIN
        $this->login( false );

        // Borramos del Dina
        $xml = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tem="http://tempuri.org/">
                    <soapenv:Header>
                       <tem:ROClientIDHeader>
                          <!--Optional:-->
                          <tem:ID>' . $_SESSION['tipsa']['idSesion'] . '</tem:ID>
                       </tem:ROClientIDHeader>
                    </soapenv:Header>
                    <soapenv:Body>
                       <tem:WebServService___BorraEnvio>
                          <tem:strCodAgeCar>' . $this->agencia . '</tem:strCodAgeCar>
                          <tem:strCodAgeOri>' . $this->agencia . '</tem:strCodAgeOri>
                          <tem:strAlbaran>' . $albaran . '</tem:strAlbaran>
                       </tem:WebServService___BorraEnvio>
                    </soapenv:Body>
                 </soapenv:Envelope>';

        writeTipsaLog($xml);
        $respuesta = tipsaPost($xml, $this->urlweb);
        writeTipsaLog(json_encode($respuesta));
        $estado = $respuesta['v1:intCodErrorOut'];

        // Estado devuelto
        switch ($estado) {
            case 0:
                $mensaje = 'El envío ha sido borrado correctamente.';
                $borradaOrden = true;
                break;
            case 1:
                $mensaje = 'El envío no existe.';
                break;
            case 2:
                $mensaje = 'No tiene permisos para borrar el envío.';
                break;
            case 3:
                $mensaje = 'No tiene permisos para modificar el envío.';
                break;
            default:
                break;
        }

        if ($borradaOrden)
        {
            // Borrar de la tabla si ha sido positivo el borrado en Dina
            $this->borrarEtiquetaTipsa($id_orden);
            $option = 'borrar_ok';
           downloads_bulk_action_admin_notice_tipsa($option, $mensaje);
           return true;
        }else{
           $option = 'borrar_ko';
           downloads_bulk_action_admin_notice_tipsa($option, $mensaje);
           return false;
        }
    }

    // BORRAR LA ETIQUETA TIPSA
    function borrarEtiquetaTipsa($id_orden) {
        global $wpdb;
        $tabla = $wpdb->prefix . TIPSA_PLUGIN_TABLE;
        $path_etiqueta = $wpdb->get_var("SELECT codigo_barras FROM $tabla WHERE id_envio_order = $id_orden");

        if ($wpdb->query("DELETE FROM $tabla where id_envio_order = $id_orden"))
        {
            $this->printMessage('Se ha borrado la orden #' . $id_orden, 1);
        }else{
            $this->printMessage('No se ha borrado la orden #' . $id_orden, 0);

            return false;
        }

        if (isset($path_etiqueta))
        {
            $ruta_archivo = TIPSA_UPLOADS . substr($path_etiqueta,-14);
            if (file_exists($ruta_archivo))
            {
                if (unlink($ruta_archivo))
                {
                    $this->printMessage('Se ha borrado la etiqueta de la orden #' . $id_orden, 1);
                    return true;
                }else{
                    $this->printMessage('No se ha borrado la etiqueta de la orden #' . $id_orden, 0);
                }
            }else{
                $this->printMessage('No existe la etiqueta de la orden #' . $id_orden, 0);
            }
        }else{
            $this->printMessage('No existe la orden #' . $id_orden, 0);
        }
    }

    // DEVUELVE ARRAY CON LAS TARIFAS
    protected function tarifas($tipo = 'peso') { // peso | importe
        $nom_var = ($tipo == 'importe') ? 'precio_carrito' : $tipo;
        $archivo = obtenerOpcion('ruta_tarifas') . 'tarifas.' . $tipo . '.csv';
        $tarifas = Array();

        if ($fp = fopen($archivo, "r")) {
            while (( $data = fgetcsv($fp, 1000, ";")) !== FALSE) {
                $tarifas[] = Array('servicio' => $data[0],
                    'pais' => $data[1],
                    'cp_origen' => $data[2],
                    'cp_destino' => $data[3],
                    'vcomp' => $data[4],
                    'importe' => $data[5],
                    'incremento' =>$data[6]
                );
            }

            fclose($fp);
            return $tarifas;
        } else
            return false;
    }

    // DEVUELVE LA TARIFA ADECUADA
    function dameTarifa($tipo, $servicio, $pais, $cp, $valor) { // peso | importe
        global $e_comm;
        $tarifas = Array();
        $aux_cp	 = Array();
        $tarifas = $this->tarifas($tipo);
        $max = count($tarifas);
        $valor = ceil($valor); //peso o tarifa
        $segmento = Array();
        $hayServicioActivo = false;

        //Chequeo para ANDORRA Y PORTUGAL
        if ($pais == 'PT')
        {
            $aux_cp = explode('-',$cp);
            $aux_cp = 6 . $aux_cp[0];
            $cp = intval($aux_cp);
        }
        else
            if ($pais == 'AD')
                $cp = 54001;
            else
                $cp = intval($cp);

        for ($i = 1; $i < $max; $i++) {
            // Si es un envio para ES-PT-AD
            if ($e_comm->servicioValido($servicio, $pais)) {
                if ($tarifas[$i]['servicio'] == $servicio) {
                    if ($tarifas[$i]['pais'] == $pais) {
                        $cp_origen      = intval($tarifas[$i]['cp_origen']);
                        $cp_destino     = intval($tarifas[$i]['cp_destino']);

                        if ($cp >= $cp_origen) {
                            if ($cp <= $cp_destino)
                            {
                                $hayServicioActivo = true;
                                $segmento[] = Array('servicio' => intval($tarifas[$i]['servicio']),
                                                    'valor' => floatval($tarifas[$i]['vcomp']),
                                                    'precio' => floatval($tarifas[$i]['importe']),
                                                    'incpre' => floatval($tarifas[$i]['incremento']));
                            }
                        }
                    }
                }
            }
        }

        if ($hayServicioActivo != 1)
            return -1;

        // Ordenamos el segmento
        usort($segmento, ordenarAsoc('valor'));

        // Preparamos los datos para el minimo y maximo
        $precio_envio = 0;
        $max = count($segmento);
        $valor_min = floatval($segmento[0]['valor']);
        $precio_min = floatval($segmento[0]['precio']);
        $valor_max = floatval($segmento[$max - 1]['valor']);
        $precio_max = floatval($segmento[$max - 1]['precio']);
        $incremento_despues_max = floatval($segmento[$max - 1]['incpre']);
        $peso_anterior = 0;

        if ($valor <= $valor_min)
            $precio_envio = $precio_min;

        // Sacamos precio
        for ($i = 0; $i < $max; $i++)
        {
            if ($i > 0)
                $peso_anterior = $segmento[$i-1]['valor'];

            if ($valor >= $peso_anterior && $valor <= $segmento[$i]['valor'])
            {
                $precio_envio 	= $segmento[$i]['precio'];
                $incremento 	= $segmento[$i]['incpre'];
                $i = $max;
            }
        }

        // Calculamos el excedente según peso
        if ($tipo == 'peso' && $incremento > 0)
        {
            if (isset($incremento_despues_max))
                $peso_restante = ($valor - $peso_anterior) * $incremento_despues_max;

            $precio_envio += $peso_restante;
        }
        return $precio_envio;
    }

    // BULTOS
    function bultosPorEnvio($numArticulos = 10) {
        $tipo_bultos = (boolean) obtenerOpcion('bultos_envio'); // 0 uno | 1 varible
        $num_articulos_bultos = (int) obtenerOpcion('articulos_bulto');

        return ($tipo_bultos > 0) ? ceil($numArticulos / $num_articulos_bultos) : 1;
    }

    // DETERMINA SI SE DEBE APLICAR IMPUESTOS A UN PAIS
    function agregarImpuesto($pais) {
        $string = str_replace(' ', '', obtenerOpcion('paises_iva'));
        $paises = explode(',', $string);

        return in_array($pais, $paises);
    }

    // DETERMINA SI UN PAIS PERTENECE A LA PENINSULA
    function esPeninsular($pais) {
        return true;
    }

    // DETERMINA SI UN PAIS PERTENECE A LA UE
    function esEuropeo($pais) {
        $paises = Array("DE", "AT", "BE", "BG", "CC", "DK", "SK", "SI", "EE", "FI", "FR", "GR", "GG", "NL", "HU", "IE", "IT", "LV", "LI", "LT", "LU", "MC", "NO", "PL", "GB", "CZ", "RO", "SM", "SE", "CH", "VA");
        return in_array($pais, $paises);
    }

    // DETERMINA SI UN SERVICIO ES VALIDO PARA UN PAIS
    function servicioValido($servId, $pais, $instance_id, $method_name)
    {
        global $tipsa_carrier_servicios;
        global $tipsa_carrier_defaults;
        $array_metodos=array();

        foreach ($tipsa_carrier_defaults as $hola => $holo){
            $comprueba = obtenerOpcion($hola);

            if( substr($hola,0,9) == 'servicio_' ){
                if ( is_array( $comprueba ) ) {
                    foreach ( $comprueba as $mtdo ) {
                        if ($mtdo != 'ninguno'){
                            $comprueba_id = explode('_' , $mtdo);
                            array_push( $array_metodos , $comprueba_id[0] );
                        }
                    }
                }
            }
            
            if( substr($hola,0,15) == 'serviciomanual_' ){
                $comprueba = explode(';' , $comprueba);
                
                foreach ( $comprueba as $mtdo ) {
                    if ($mtdo != ''){
                        $comprueba_id = explode('_' , $mtdo);
                        array_push( $array_metodos , $comprueba_id[0] );
                    }
                }
            }
        }

        if ($this->esPeninsular($pais) && ( in_array($instance_id, $array_metodos) || in_array($method_name, $array_metodos) )) {
            return true;
        }else{
            return false;
        }
    }

    // SACA EL SERVICIO DE TIPSA A PARTIR DEL instance_id o el nombre del método manual
    function servicio_tipsa($instance_id, $method_name){
        global $tipsa_carrier_defaults;

        foreach ($tipsa_carrier_defaults as $hola => $holo){
            $comprueba = obtenerOpcion($hola);
            
            if( substr($hola,0,9) == 'servicio_' ){
                //Si ha entrado aqui, el servicio de tipsa tiene asignado un método de envío.
                //cogemos el instance_id
                if ( is_array( $comprueba ) ) {
                    foreach ( $comprueba as $mtdo ) {
                        if ($mtdo != 'ninguno'){
                            $corte = explode( '_' , $mtdo );
                            $servicio = explode('_', $hola);

                            if ($corte[0] == $instance_id){
                                return $servicio[1];
                            }
                        }
                    }
                }
            }

            if( substr($hola,0,15) == 'serviciomanual_' ){
                $comprueba = explode(';' , $comprueba);

                foreach ( $comprueba as $mtdo ) {
                    if ($mtdo != ''){
                        $corte = explode('_' , $mtdo);
                        $servicio = explode('_', $hola);
                        
                        if ($corte[0] == $method_name){
                            return $servicio[1];
                        }
                    }
                }
            }
        }
        return false;
    }

    // DETERMINA SI UN ENVIO ES GRATIS
    function esGratis($servId, $pais, $total)
    {
        $importe_minimo_gratuito = obtenerOpcion('importe_minimo_gratuito');
        $servicio_grat_nacional = TIPSA_SERVICIO_GRATUITO;
        $importe_minimo_nacional = (float) ($importe_minimo_gratuito > 0) ? $importe_minimo_gratuito : 0;
        
        if ($importe_minimo_nacional > 0)
            if ($total > $importe_minimo_nacional && $servId == 48)  //Solo dejamos gratuito a partir de un importe para el servicio 48
                return ($this->esPeninsular($pais)) ? true : false;

        return ($this->esPeninsular($pais) && $servicio_grat_nacional === $servId) ? true : false;
    }

    // DEVUELVE EL PRECIO DE UN PEDIDO MEDIANTE UN SERVICIO
    function calcularCostesEnvio($servId, $pais, $cod_postal, $peso, $total, $numero) {
        $tipo_tarifa = (boolean) obtenerOpcion('calcular_precio'); // 0 peso | 1 importe
        $impuesto = (float) (obtenerOpcion('impuesto') > 0) ? obtenerOpcion('impuesto') : 0;
        $coste_fijo = (float) (obtenerOpcion('coste_fijo') > 0) ? obtenerOpcion('coste_fijo') : 0;
        $tipo_manipulacion = (boolean) obtenerOpcion('manipulacion'); // 0 fijo | 1 varible
        $coste_manipulacion = (float) ($tipo_manipulacion) ? (($total * intval(obtenerOpcion('manipulacion_margen'))) / 100) : floatval(obtenerOpcion('manipulacion_coste_fijo'));

        if ($peso < 1)
            $peso = 1;

        $coste_envio = 0.00;
        $envio_gratis = $this->esGratis($servId, $pais, $total);

        if (!$envio_gratis) { // El envio no es gratis
            if ($coste_fijo > 0) { // El envio tiene un precio fijo
                $coste_envio = $coste_fijo;
            } else {
                //Si no hay coste_fijo buscamos en el csv el precio
                //necesitamos el tipo_servicio, cp_cliente, pais y peso

                if ($tipo_tarifa)
                    $coste_envio = $this->dameTarifa('importe', $servId, $pais, $cod_postal, $total);
                else
                    $coste_envio = $this->dameTarifa('peso', $servId, $pais, $cod_postal, $peso);

                //Sumamos el MARGEN SOBRE COSTE DE ENV�?O
                $coste_envio += $coste_manipulacion;
            }

            if ($this->agregarImpuesto($pais) && $impuesto > 0)// Por defecto tendrá que estar a 0 en la configuracíon del envio
                $coste_envio += ($coste_envio * $impuesto) / 100; // Sumamos los impuestos si procede, por defecto a 0 en tipsa conf.
        }

        return $coste_envio;
    }

    // Metodo para ordenar arrays con arrays asociativos dentro
    function ordenarAsoc($clave) {
        return function ($x, $y) use ($clave) {
            if ($x[$clave] == $y[$clave]) {
                return 0;
            }

            return ($x[$clave] < $y[$clave]) ? -1 : 1;
        };
    }
}