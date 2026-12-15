<?php

// Esta funcion modifica el numero de bultos
function wc_grabarBultos()
{
    global $wpdb;
    $tabla  = $wpdb->prefix . TIPSA_OPTIONS_TABLE;
    $bultos = 1;
    $orden  = $_POST['orden'];
    $registros = $wpdb->get_var("SELECT COUNT(*) AS CONTADOR FROM $tabla WHERE option_name = '$orden'");

    if ($registros > 0) {
        $bultos = $_POST['bultos'][0];

        if (!$wpdb->query("UPDATE $tabla SET option_value = '$bultos' where option_name = '$orden'"))
            $bultos = 0;
    } else {
        $bultos = $_POST['bultos'][0];
        $wpdb->query("INSERT INTO $tabla (option_name, option_value, autoload) VALUES('$orden','$bultos','no')");
        $bultos = 0;
    }

    echo json_encode($bultos);
}

function wc_udpate_servForzado()
{
    global $wpdb;
    $tabla  = $wpdb->prefix . TIPSA_OPTIONS_TABLE;
    $serv = $_POST['serv'];
    $orden  = $_POST['orden'] . 'servForzado';
    $registros = $wpdb->get_var("SELECT COUNT(*) AS CONTADOR FROM $tabla WHERE option_name = '$orden'");

    if ($registros > 0) {
        $wpdb->query("UPDATE $tabla SET option_value = '$serv' where option_name = '$orden'");
        $array['status'] = "udpate";
    } else {
        $wpdb->query("INSERT INTO $tabla (option_name, option_value, autoload) VALUES('$orden','$serv','no')");
        $array['status'] = "insert";
    }

    echo json_encode($array);
    wp_die();
}

//Esta función hace login para probar la conexión
function wc_testConnection()
{
    global $e_comm;
    $comprobacion = $e_comm->login(true);
    echo json_encode($comprobacion);
    wp_die();
}

// Esta funcion sirve para que cuando guardan en produccion se registre en la apiEcommerce
function wc_apiEcommerce()
{
    global $wpdb;

    $tabla  = $wpdb->prefix . TIPSA_OPTIONS_TABLE;
    $registros = $wpdb->get_results('SELECT option_name, option_value
        FROM ' . $tabla . '
        WHERE 
        option_name LIKE "admin_email" OR
        option_name LIKE "woocommerce_default_country"');
    $preCodPais = explode(":", $registros[1]->option_value);
    $codPais = $preCodPais[0];

    if ($_POST['departamento'] == "") {
        $_POST['departamento'] = "null";
    }

    $arrayFields = [];
    $arrayFields['741'] = $_POST['agencia'];
    $arrayFields['b33'] = $_POST['cliente'];
    $arrayFields['f77'] = $_POST['departamento'];
    $arrayFields['961'] = $_SERVER['SERVER_NAME'];
    $arrayFields['8e2'] = $_POST['nombre'];
    $arrayFields['308'] = $registros[0]->option_value;
    $arrayFields['806'] = $_POST['telf'];
    $arrayFields['b39'] = $codPais;
    $arrayFields['ae4'] = phpversion();
    $arrayFields['e10'] = "wp";
    $arrayFields['9c8'] = $_POST['wp_ver'];
    $arrayFields['221'] = date("Y-m-d H:i:s");

    extract($_POST);
    $url = 'https://aplicaciones.tip-sa.com/apiEcommerce/index.php';

    foreach ($arrayFields as $key => $value) {
        $fields_string .= $key . '=' . $value . '&';
    }

    rtrim($fields_string, '&');

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, count($arrayFields));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    curl_close($ch);

    wp_die();
}

// Esta funcion devuelve un PDF en base64 en funcion de si la etiqueta es A6 o A4
function wc_consultarEtiqueta()
{
    global $wpdb, $e_comm;
    $e_comm->login(false);

    $tabla  = $wpdb->prefix . TIPSA_OPTIONS_TABLE;
    $logo = $wpdb->get_var("SELECT option_value FROM $tabla WHERE option_name = 'logo_etiqueta'");
    
    if ($logo == '1') {

        if ($_POST['tipEtiqueta'] == '233') {
            $_POST['tipEtiqueta'] = '317';
        } else {
            $_POST['tipEtiqueta'] = '332';
        }
    }

    $xml = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tem="http://tempuri.org/">
                    <soapenv:Header>
                    <tem:ROClientIDHeader>
                        <!--Optional:-->
                        <tem:ID>' . $_SESSION["tipsa"]["idSesion"] . '</tem:ID>
                    </tem:ROClientIDHeader>
                    </soapenv:Header>
                    <soapenv:Body>
                    <tem:WebServService___ConsEtiquetaEnvio8>
                        <tem:strCodAgeOri>' . $_POST['origen'] . '</tem:strCodAgeOri>
                        <tem:strAlbaran>' . $_POST['albaran'] . '</tem:strAlbaran>
                        <tem:intIdRepDet>' . $_POST['tipEtiqueta'] . '</tem:intIdRepDet>
                        <tem:strFormato>PDF</tem:strFormato>
                        <tem:intPosIni>' . $_POST['posicion'] . '</tem:intPosIni>
                    </tem:WebServService___ConsEtiquetaEnvio8>
                    </soapenv:Body>
                </soapenv:Envelope>';

    writeTipsaLog($xml);
    $respuesta = tipsaPost($xml, $_SESSION["tipsa"]['urlWS']);
    echo $respuesta['v1:strEtiqueta'];
    wp_die();
}

// Esta funcion consulta el Estado de un pedido que tenga generado un envio
function wc_consultarEstado()
{
    global $e_comm;
    $e_comm->login(false);

    $envio = explode(" ", $_POST['envio']);
    $cargo = $envio[0];
    $origen = $envio[1];
    $albaran = $envio[2];

    $xml = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tem="http://tempuri.org/">
                    <soapenv:Header>
                        <tem:ROClientIDHeader>
                            <!--Optional:-->
                            <tem:ID>' . $_SESSION["tipsa"]['idSesion'] . '</tem:ID>
                        </tem:ROClientIDHeader>
                    </soapenv:Header>
                    <soapenv:Body>
                        <tem:WebServService___ConsUltimoEstadoEnvio>
                            <tem:strCodAgeCargo>' . $cargo . '</tem:strCodAgeCargo>
                            <tem:strCodAgeOri>' . $origen . '</tem:strCodAgeOri>
                            <tem:strAlbaran>' . $albaran . '</tem:strAlbaran>
                        </tem:WebServService___ConsUltimoEstadoEnvio>
                    </soapenv:Body>
                </soapenv:Envelope>';

    writeTipsaLog($xml);
    $respuesta = tipsaPost($xml, $_SESSION["tipsa"]['urlWS']);
    $res = $respuesta['v1:strUltimoEstadoEnvio'];

    $preEstado = explode('V_COD_TIPO_EST="', $res);
    $preEstado2 = explode('"', $preEstado[1]);
    $estado = $preEstado2[0];

    echo $estado;

    wp_die();
}

function wc_getOptions()
{
    global $e_comm;

    echo json_encode($e_comm->getOptions());

    wp_die();
}

// Esta funcion devuelve un JSON con todos los puntos que hay en 
// ese codigo postal y poblacion 
function wc_consultarPuntoPickup()
{
    global $e_comm;

    $cp = htmlspecialchars($_POST['cp']);
    $town = htmlspecialchars($_POST['town']);
    $chosen_shipping_method_id = htmlspecialchars($_POST['shipping_method']);
    $boServicioPickup = $e_comm->esServicioPickup($chosen_shipping_method_id);

    if ($boServicioPickup === true) {
        $listado_puntos = $e_comm->getPuntosPickUp($cp, $town);
        echo ($listado_puntos);
    }

    wp_die();
    return;
}
