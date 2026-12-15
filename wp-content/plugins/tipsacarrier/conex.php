<?php
$uploads = wp_upload_dir();

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

define('TIPSA_PLUGIN_TABLE', 'tipsa_carrier');
define('TIPSA_OPTIONS_TABLE', 'options');
define('TIPSA_PICKUP_TABLE', 'tipsa_address');
define('TIPSA_PLUGIN_URI', plugins_url('tipsacarrier'));
define('TIPSA_LOGS_URL', plugins_url('tipsacarrier') . '/logs/');
define('TIPSA_LOGS_URI', __DIR__ . '/logs/');
define('TIPSA_PLUGIN_ID', 'tipsacarrier');
define('TIPSA_UPLOADS', $uploads['basedir'] . '/tipsacarrier/');
define('TIPSA_UPLOADS_URL', $uploads['baseurl'] . '/tipsacarrier/');
define('TIPSA_PLUGIN_OPTIONS', 'tipsa_carrier_settings');
define('TIPSA_TRANSITO',    2);
define('TIPSA_ENTREGADO',   3);
define('TIPSA_INCIDENCIA',  4);
define('TIPSA_SIN_ESTADO',  1);
define('TIPSA_SERVICIO_GRATUITO', 0);  // 0-> servicio gratuito id_serv-> servicio de pago (*.csv)
define('TIPSA_CASH_ON_DELIVERY', 'cod');
define('TIPSA_NUM_MAX_BULTOS',  100);
define('TIPSA_GOOGLE_API',  'AIzaSyC-uJjDm6ZsmmCftFZWJgR72IPtGg5G7Hw');
define('TIPSA_CODIGO_ETIQUETA',  '233'); //317 PARA QUE SALGA CON LOGO
define('TIPSA_CODIGO_ETIQUETA_A4',  '263');
define('TIPSA_URL', 'https://ws.tipsa-dinapaq.com/SOAP?service=LoginWSservice');
define('TIPSA_URLwb', 'https://ws.tipsa-dinapaq.com/SOAP?service=WebServService');

//Sin este array no se actualiza la tabla wp-content con nuestros datos
$tipsa_carrier_settings = array(
    'url',
    'tipsa_modo_ws',
    'tipsa_codigo_agencia',
    'tipsa_codigo_cliente',
    'tipsa_codigo_departamento',
    'tipsa_password_cliente',
    'tipsa_url',
    'tipsa_urlwb',
    'tipsa_codigo_agencia_test',
    'tipsa_codigo_cliente_test',
    'tipsa_codigo_departamento_test',
    'tipsa_password_cliente_test',
    'tipsa_url_test',
    'tipsa_urlwb_test',
    'cli_nombre',
    'cli_direccion',
    'cli_poblacion',
    'cli_codpostal',
    'cli_provincia',
    'cli_telefono',
    'servicio_10',
    'servicio_14',
    'servicio_24',
    'servicio_48',
    'servicio_49',
    'servicio_06',
    'servicio_96',
    'servicio_MV',
    'servicio_25',
    'servicio_15',
    'servicio_50',
    'servicio_19',
    'servicio_20',
    'servicio_90',
    'servicio_91',
    'servicio_92',
    'serviciomanual_10',
    'serviciomanual_14',
    'serviciomanual_24',
    'serviciomanual_48',
    'serviciomanual_49',
    'serviciomanual_06',
    'serviciomanual_96',
    'serviciomanual_MV',
    'serviciomanual_25',
    'serviciomanual_15',
    'serviciomanual_19',
    'serviciomanual_20',
    'serviciomanual_90',
    'serviciomanual_91',
    'serviciomanual_92',
    'precio_fijo',
    'calcular_precio',
    'avisar_email',
    'avisar_sms',
    'logo_etiqueta',
    'tipsa_dropshipping',
    'tipsa_guardar_logs',
    'tipsa_actualizar_estado',
    'impuesto',
    'coste_fijo',
    'paises_iva',
    'ruta_tarifas',
    'mostrar_datos_pedido',
    'eliminar_datos',
    'importe_minimo_gratuito',
    'tipsa_codigo_prueba'
);

//array inicial para cargar en la tabla.
$servicio = array(0 => 'ninguno');

//////     SERVICIOS TIPSA     //////
$tipsa_carrier_defaults = array(
    'servicio_10' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_14' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_24' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_48' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_49' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_06' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_96' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_MV' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_25' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_15' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_50' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_19' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_20' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_90' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_91' => 'a:1:{i:0;s:7:"ninguno";}',
    'servicio_92' => 'a:1:{i:0;s:7:"ninguno";}',
    'serviciomanual_10' => '',
    'serviciomanual_14' => '',
    'serviciomanual_24' => '',
    'serviciomanual_48' => '',
    'serviciomanual_49' => '',
    'serviciomanual_06' => '',
    'serviciomanual_96' => '',
    'serviciomanual_MV' => '',
    'serviciomanual_25' => '',
    'serviciomanual_15' => '',
    'serviciomanual_50' => '',
    'serviciomanual_19' => '',
    'serviciomanual_20' => '',
    'serviciomanual_90' => '',
    'serviciomanual_91' => '',
    'serviciomanual_92' => '',
    'mostrar_economico' => 0,
    'calcular_precio' => 0, // 0 peso | 1 importe
    'avisar_email' => 1,
    'tipsa_modo_ws' => 0,
    'tipsa_url' => 'https://ws.tipsa-dinapaq.com/SOAP?service=LoginWSService',
    'tipsa_urlwb' => 'https://ws.tipsa-dinapaq.com/SOAP?service=WebServService',
    'tipsa_url_test' => 'https://testapps.tipsa-dinapaq.com/SOAP?service=LoginWSService',
    'tipsa_urlwb_test' => 'https://testapps.tipsa-dinapaq.com/SOAP?service=WebServService',
    'tipsa_codigo_agencia_test' => '000000',
    'tipsa_codigo_cliente_test' => '33333',
    'tipsa_password_cliente_test' => 'Pr%20#23%',
    'avisar_sms' => 0,
    'tipsa_dropshipping' => 0,
    'mostrar_datos_pedido' => 1,
    'tipsa_actualizar_estado' => '',
    'eliminar_datos' => 1
);

define('tipsa_carrier_defaults_array', serialize($tipsa_carrier_defaults));

$tipsa_carrier_servicios = array(
    '10' => __('10 Horas', 'tipsaservice'),  //Aquí se cambia el nombre de las etiquetas del carrito
    '14' => __('14 Horas', 'tipsaservice'),
    '24' => __('PREMIUM', 'tipsaservice'),
    '48' => __('ECONOMY 48h', 'tipsaservice'),
    '49' => __('STANDARD', 'tipsaservice'),
    '06' => __('CARGA AEREA/MARITIMA', 'tipsaservice'),
    '96' => __('MARITIMA', 'tipsaservice'),
    'MV' => __('MASIVO', 'tipsaservice'),
    '25' => __('FARMA', 'tipsaservice'),
    '15' => __('FARMA antes 10 Horas', 'tipsaservice'),
    '50' => __('PICKUP', 'tipsaservice'),
    '19' => __('19 Horas', 'tipsaservice'),
    '20' => __('DELEGACION', 'tipsaservice'),
    '90' => __('INTERNACIONAL EXPRESS', 'tipsaservice'),
    '91' => __('INTERNACIONAL ECONOMY', 'tipsaservice'),
    '92' => __('INTERNACIONAL - DPD', 'tipsaservice')
);
	

/* FIN */