<?php

if (!function_exists('set_html_content_type'))
{
	function set_html_content_type()
	{
		return 'text/html';
	}
}

// Actualiza el estado del pedido al que se le haya indicado en la configuracion.
function cambiarEstadoOrden($idOrden, $nota = '') {
    $order = new WC_Order($idOrden);
    $nuevoEstado = get_option('tipsa_actualizar_estado');

    if( isset($nuevoEstado) && !empty($nuevoEstado) ){
        $order->update_status($nuevoEstado, $nota);
    }
}

function obtenerOpcion($nombre) {
    global $tipsa_carrier_defaults;
    
    return (isset($tipsa_carrier_defaults[$nombre])) ? get_option($nombre, $tipsa_carrier_defaults[$nombre]) : get_option($nombre);
}

function obtener_metodos_envio(){
    global $wpdb;
    global $woocommerce;
    global $e_comm, $tipsa_carrier_servicios;

    $shippingMethods = new WC_Shipping_Zone;
    $metodos = $shippingMethods -> get_shipping_methods($enabled_only = false, $context = 'admin');

    $Shipping = new WC_shipping_zones();
    $zones = $Shipping -> get_zones();

    $array_zonas = array();
    foreach ($zones as $zonas){
        $nombre_zona = $zonas['zone_name'];
        $shipping_methods = $zonas['shipping_methods'];

        //entra dentro de cada zona, y lee los métodos de envío que tiene.
        $i = 0;
        foreach ($shipping_methods as $numero_de_metodo){
            $title = $numero_de_metodo -> title;
            $wc_name = $numero_de_metodo -> id;
            $method_order = $numero_de_metodo -> method_order;
            $instance_id = $numero_de_metodo -> instance_id;
            $metodos_envio = $title;
            $array_zonas[$nombre_zona][$i] = ['instance_id' => $instance_id, 'wc_name' => $wc_name,'title' => $title ] ;
            ++$i;
        }
    }

    return $array_zonas;
}
 
function writeTipsaLog($txt) {
    if ( obtenerOpcion('tipsa_guardar_logs') == "1" ) {
        global $wp_version; 
        $debug = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 2 );
        $path = explode( DS, $debug[0]['file'] );
        $file = end($path);
        
        $DateObj = new Datetime('now');
        $fecha = $DateObj->format("Y-m-d H:i:s.u");

        // Buscar Fichero que tenga mas de 30 dias
        $date_future = strtotime('-30 day', strtotime(date ( "Ymd" )));
        $date_future = date('Ymd', $date_future);

        if (file_exists(TIPSA_LOGS_URI . "tipsa_" . $date_future . ".log")) {
            unlink(TIPSA_LOGS_URI . "tipsa_" . $date_future . ".log");
        }

        $logname = TIPSA_LOGS_URI . "tipsa_" . date ( "Ymd" ) . ".log";
        $logfile = fopen ( $logname, "a" ) or die("Can't create file");

        $registrerCall = "// INICIO REGISTRO //\n";
        $registrerCall .= "Fecha: " . $fecha . "\n";
        $registrerCall .= "Version WP: " . $wp_version . "\n";
        $registrerCall .= "Version WC: " . WC_VERSION . "\n";
        $registrerCall .= "Fichero: " . $file .":". $debug[0]['line'] . "\n";
        $registrerCall .= "Funcion: ". $debug[1]['function'] . "\n";
        $registrerCall .= "Response: ". addslashes($txt) . "\n";
        $registrerCall .= "// FIN REGISTRO //\n";

        fwrite ( $logfile, $registrerCall );
        fclose($logfile);
    }
}

function xml2array($contents, $get_attributes = 1, $priority = 'tag') {
    if (!function_exists('xml_parser_create'))
        return array();

    $parser = xml_parser_create();
    xml_parser_set_option($parser, XML_OPTION_TARGET_ENCODING, "UTF-8");
    xml_parser_set_option($parser, XML_OPTION_CASE_FOLDING, 0);
    xml_parser_set_option($parser, XML_OPTION_SKIP_WHITE, 1);
    xml_parse_into_struct($parser, trim($contents), $xml_values);
    xml_parser_free($parser);

    if (!$xml_values)
        return;

    $xml_array = array();
    $parents = array();
    $opened_tags = array();
    $arr = array();
    $current = & $xml_array;
    $repeated_tag_index = array();

    foreach ($xml_values as $data) {
        unset($attributes, $value);
        extract($data);
        $result = array();
        $attributes_data = array();

        if (isset($value)) {
            if ($priority == 'tag')
                $result = $value;
            else
                $result['value'] = $value;
        }

        if (isset($attributes) and $get_attributes) {
            foreach ($attributes as $attr => $val) {
                if ($priority == 'tag')
                    $attributes_data[$attr] = $val;
                else
                    $result['attr'][$attr] = $val; //Set all the attributes in a array called 'attr'
            }
        }

        if ($type == 'open') {
            $parent[$level - 1] = & $current;

            if (!is_array($current) or ( !in_array($tag, array_keys($current)))) {
                $current[$tag] = $result;

                if ($attributes_data)
                    $current[$tag . '_attr'] = $attributes_data;

                $repeated_tag_index[$tag . '_' . $level] = 1;
                $current = & $current[$tag];
            } else {
                if (isset($current[$tag][0])) {
                    $current[$tag][$repeated_tag_index[$tag . '_' . $level]] = $result;
                    $repeated_tag_index[$tag . '_' . $level] ++;
                } else {
                    $current[$tag] = array($current[$tag], $result);
                    $repeated_tag_index[$tag . '_' . $level] = 2;

                    if (isset($current[$tag . '_attr'])) {
                        $current[$tag]['0_attr'] = $current[$tag . '_attr'];
                        unset($current[$tag . '_attr']);
                    }
                }

                $last_item_index = $repeated_tag_index[$tag . '_' . $level] - 1;
                $current = & $current[$tag][$last_item_index];
            }
        } elseif ($type == 'complete') {
            if (!isset($current[$tag])) {
                $current[$tag] = $result;
                $repeated_tag_index[$tag . '_' . $level] = 1;

                if ($priority == 'tag' and $attributes_data)
                    $current[$tag . '_attr'] = $attributes_data;

            } else {
                if (isset($current[$tag][0]) and is_array($current[$tag])) {
                    $current[$tag][$repeated_tag_index[$tag . '_' . $level]] = $result;

                    if ($priority == 'tag' and $get_attributes and $attributes_data)
                        $current[$tag][$repeated_tag_index[$tag . '_' . $level] . '_attr'] = $attributes_data;
                    
                    $repeated_tag_index[$tag . '_' . $level] ++;
                } else {
                    $current[$tag] = array($current[$tag], $result);
                    $repeated_tag_index[$tag . '_' . $level] = 1;

                    if ($priority == 'tag' and $get_attributes) {
                        if (isset($current[$tag . '_attr'])) {
                            $current[$tag]['0_attr'] = $current[$tag . '_attr'];
                            unset($current[$tag . '_attr']);
                        }

                        if ($attributes_data)
                            $current[$tag][$repeated_tag_index[$tag . '_' . $level] . '_attr'] = $attributes_data;
                    }

                    $repeated_tag_index[$tag . '_' . $level] ++; //0 and 1 index is already taken
                }
            }
        } elseif ($type == 'close')
            $current = & $parent[$level - 1];
    }

    return $xml_array;
}

function curl_post($post, $url, array $options = array()) {
    if (!function_exists('curl_version'))
        return false;

    $defaults = array(
        CURLOPT_URL => $url,
        CURLOPT_POST => 1,
        CURLOPT_POSTFIELDS => $post,
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_FRESH_CONNECT => 1,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 20
    );

    $ch = curl_init();
    curl_setopt_array($ch, ($options + $defaults));
    $result = curl_exec($ch);
    
    if($result === false) {
        $mensaje = 'Curl error: ' . curl_error($ch);
    } else {
        $mensaje = 'Operación completada sin errores';
    }

    return $result;
}

function tipsaPost($xml, $url) {
    $respuesta = curl_post($xml, $url);
    $arrOutput = xml2array($respuesta);
    $body_data = $arrOutput['SOAP-ENV:Envelope']['SOAP-ENV:Body']; //Recibir solo lo necesario
    
    if (!is_array($body_data))
        return $body_data;
    
    $body_numeric = array_values($body_data);

    return $body_numeric[0];
}
