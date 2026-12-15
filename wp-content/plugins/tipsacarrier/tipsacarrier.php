<?php
/*
  Plugin Name: Tipsa Carrier
  Plugin URI: http://www.tip-sa.com
  Description: Una herramienta ideal para gestionar tus envíos con TIPSA en Woocommerce.
  Version: 2.1
  Author: Tipsa Integraciones
  Author URI: http://www.tip-sa.com
  License: GPL2
 */

use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;

// Salir si se accede directamente
    if (!defined('ABSPATH')) {
        exit;
    }

    $e_comm = null;

// Importar las definiciones que se van a utilizar durante todo el uso del plugin
    require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'conex.php';

// Importar las clases necesarias para que funcione el plugin
    require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'inc/clases/tipsa_gestor.php';
    require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'inc/clases/tipsa.php';

// Importar todas las funciones que se llaman por Ajax desde la tienda
    require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'inc/recursos/ajax.php';

// Importar las funciones que se van a utilizar durante todo el uso del plugin
    require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'inc/recursos/funciones.php';

// Declaracion de las llamadas ajax
    add_action('wp_ajax_consultarEtiqueta', 'wc_consultarEtiqueta');
    add_action('wp_ajax_nopriv_grabarBultos', 'wc_grabarBultos');
    add_action('wp_ajax_consultarEstado', 'wc_consultarEstado');
    add_action('wp_ajax_testConnection', 'wc_testConnection');
    add_action('wp_ajax_apiEcommerce', 'wc_apiEcommerce');
    add_action('wp_ajax_grabarBultos', 'wc_grabarBultos');
    add_action('wp_ajax_udpate_servForzado', 'wc_udpate_servForzado');

////////////////////////////////////////////////////////////////////////////
// Esta funcion añade en los js y los css para todas las páginas del plugin
    function imports_JsCss($hook_suffix)
    {
        if ($hook_suffix === 'toplevel_page_tipsa-carrier-manager' || $hook_suffix === 'gestor-tipsa_page_tipsa-carrier-options') {
            //Import CSS
            wp_register_style('tipsa-carrier', TIPSA_PLUGIN_URI . '/css/carrier.min.css');
            wp_register_style('tipsa-librerias', TIPSA_PLUGIN_URI . '/css/librerias.min.css');
            wp_register_style('tipsa-font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css');

            wp_enqueue_style('tipsa-carrier');
            wp_enqueue_style('tipsa-librerias');
            wp_enqueue_style('tipsa-font-awesome');

            //Import JS
            wp_register_script('tipsa-librerias', TIPSA_PLUGIN_URI . '/js/librerias.min.js');
            if ($hook_suffix === 'gestor-tipsa_page_tipsa-carrier-options') {
                wp_register_script('tipsa-script', TIPSA_PLUGIN_URI . '/js/configuracion.min.js');
            } else {
                wp_register_script('tipsa-script', TIPSA_PLUGIN_URI . '/js/gestor.min.js');
            }
            wp_enqueue_script("tipsa-librerias");
            wp_enqueue_script("tipsa-script");
        }
    }

   add_action('admin_enqueue_scripts', 'imports_JsCss');
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// Añade los hooks en el Escritorio de Wordpress
    function tipsaAdminHooks()
    {
        tipsaCarrierMenu();
        tipsaCarrierSettings();

        // ****** Añade nota en el detalle del pedido ******
        add_action('woocommerce_order_actions', 'generar_label_menu');
        add_filter('woocommerce_order_action_wc_custom_order_action', 'generar_label_action', 10, 1);

        // ****** add new button for woocommerce ******
        add_action('add_meta_boxes', 'mi_order_meta_boxes');
        add_action('woocommerce_order_item_add_action_buttons', 'action_woocommerce_order_item_add_action_buttons', 10, 1);
    }

    //Con esta funcion configura los diferentes elementos que tendrá el menu de plugin
    function tipsaCarrierMenu()
    {
        add_menu_page('Gestor TIPSA', 'Gestor TIPSA', 'publish_pages', 'tipsa-carrier-manager', 'tipsaCarrierManager', TIPSA_PLUGIN_URI . '/img/tipsa.webp', 35);
        $hook = add_submenu_page('tipsa-carrier-manager', 'Gestor', 'Gestor', 'publish_pages', 'tipsa-carrier-manager', 'tipsaCarrierManager');
        add_submenu_page('tipsa-carrier-manager', 'Configuracion', 'Configuracion', 'manage_options', 'tipsa-carrier-options', 'tipsaCarrierConfiguration');

        add_action("load-$hook", 'add_options_tipsa');
    }

    // Actualizar estado pedido - Detalles Woocommerce
    function tipsaCarrierSettings()
    {
        global $tipsa_carrier_settings;
        foreach ($tipsa_carrier_settings as $name)
            register_setting(TIPSA_PLUGIN_OPTIONS, $name);
    }

    // Esta funcion añade el boton de opciones de pantalla
    function add_options_tipsa()
    {
        global $tipsaListTable;
        $option = 'per_page';
        $args = array(
            'label' => 'Pedidos',
            'default' => 10,
            'option' => 'tipsa_orders_per_page'
        );
        add_screen_option($option, $args);
        $tipsaListTable = new TIPSA_List_Table();
    }

    // Esta funcion añade la vista de configuracion
    function tipsaCarrierConfiguration()
    {
        global $tipsa_carrier_servicios;
        require dirname(__FILE__) . DIRECTORY_SEPARATOR . "inc/recursos/viewConfiguracion.php";
    }

    // Esta funcion prepara todo lo que se va a mostrar en el gestor TIPSA
    function tipsaCarrierManager()
    {
        global $tipsaListTable;

        echo '<div id="gestor-tipsa" class="wrap">'
            . '<div class="containerTituloGestor"><img src="' . TIPSA_PLUGIN_URI . '/img/logo.webp" alt="Tipsa Logo" class="tipsaLogo" /><h2>Gestor Tipsa</h2></div>'
            . '<div class="modal fade" id="modalImprimirA4" tabindex="-1" role="dialog" aria-labelledby="modalImprimirA4Label">
                                <div class="modal-dialog-lg modalImpA4" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close closePos" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                            <h4 class="modal-title" id="modalEliminarLabel">Selecciona una orientación</h4>
                                        </div>

                                        <div class="modal-body containerImprimirA4">
                                            <input type="hidden" id="albaranEnvio" value="">
                                            <input type="hidden" id="origenenvio" value="">
                                            <div class="containerImgPos" data-op="1">
                                                <img src="' . TIPSA_PLUGIN_URI . '/img/posicion1.webp">
                                            </div>
                                            <div class="containerImgPos" data-op="2">
                                                <img src="' . TIPSA_PLUGIN_URI . '/img/posicion2.webp">
                                            </div>
                                            <div class="containerImgPos" data-op="3">
                                                <img src="' . TIPSA_PLUGIN_URI . '/img/posicion3.webp">
                                            </div>
                                            <div class="containerImgPos" data-op="4">
                                                <img src="' . TIPSA_PLUGIN_URI . '/img/posicion4.webp">
                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button type="button" id="imprimir-envio-A4" class="btn btn-primary" data-dismiss="modal">Aceptar</button>
                                            <button type="button" class="btn btn-default closePos" data-dismiss="modal">Cancelar</button>
                                        </div>
                                    </div>
                                </div>
                            </div>';

        echo '<form method="post">
                        <input type="hidden" name="page" value=' . $_REQUEST['page'] . '>';

        if (isset($_POST['s'])) {
            $tipsaListTable->prepare_items($_POST['s']);
        } else {
            $tipsaListTable->prepare_items();
        }


        $tipsaListTable->search_box('Buscar', 'search_id'); //Needs To be called after $myRequestTable->prepare_items()
        $tipsaListTable->display();
        echo '</form></div>';
    }

    // Esta funcion añade la opcion de generar el envio dentro del pedido
    function generar_label_menu($actions)
    {
        global $theorder, $e_comm, $wpdb;

        $id = $_GET['post'] ?? '';
        $id2 = $_GET['id'] ?? '';
        if ($id === '' && $id2 === '') {
            return;
        }

        $order_num = $theorder->get_id();
        $is_sended = $e_comm->isSended($order_num);
        $results = $wpdb->get_results("SELECT `order_item_id`, `order_item_name` FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_type = 'shipping' AND order_id = '$order_num'");
        $shipment_number = $results[0]->order_item_id;
        $shipping_meth = $results[0]->order_item_name;

        $servicio_activo = $wpdb->get_var("SELECT meta_value FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = 'method_id' AND order_item_id = '$shipment_number'");
        $instance_id = $wpdb->get_var("SELECT meta_value FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = 'instance_id' AND order_item_id = '$shipment_number'");
        $pais = $theorder->get_shipping_country();
        $es_servicio_tipsa = $e_comm->servicioValido($servicio_activo, $pais, $instance_id, $shipping_meth);

        if (!$is_sended && $es_servicio_tipsa) {
            $actions['wc_custom_order_action'] = __('GENERAR ENVÍO TIPSA', 'generar_label_action');
        }

        return $actions;
    }

    // Esta funcion es para pintar el contenido de modificar bultos
    function action_woocommerce_order_item_add_action_buttons($order)
    {
        wp_register_style('tipsa_orders', TIPSA_PLUGIN_URI . '/css/editar_pedido.min.css');
        wp_enqueue_style('tipsa_orders');

        wp_register_script('tipsa-librerias-js', TIPSA_PLUGIN_URI . '/js/librerias.min.js');
        wp_register_script('tipsa-editar_pedido', TIPSA_PLUGIN_URI . '/js/editar_pedido.min.js');
        wp_register_script('tipsa-jquery-ui', 'https://code.jquery.com/ui/1.13.2/jquery-ui.js');
        wp_enqueue_script("tipsa-librerias-js");
        wp_enqueue_script("tipsa-editar_pedido");
        wp_enqueue_script("tipsa-jquery-ui");

        global $wpdb;
        $id_order = $order->get_id();
        $orden = '_#' . $id_order;
        $tabla  = $wpdb->prefix . TIPSA_OPTIONS_TABLE;
        $num_bultosBD = $wpdb->get_var("SELECT option_value FROM $tabla WHERE option_name = '$orden'");
        $num_bultosBD = isset($num_bultosBD) ? $num_bultosBD : 1;
        $servForzado = $wpdb->get_var("SELECT option_value FROM $tabla WHERE option_name = '" . $orden . "servForzado'");
        $servForzado = isset($servForzado) ? $servForzado : 0;

        $servicios = ['48', '49', '14', '24', '06', '96', '25', '15', '20', '19', 'MV', '90', '91', '92']; 
        for ($i=0; $i < count($servicios); $i++) { 
            if ($servForzado != $servicios[$i]) {
                $servicios[$i] = "";
            } else {
                $servicios[$i] = "selected";
            }
        }

        ?>
        <div class="containerBultos">
            <input type="hidden" id="orden" name="orden" value="<?php echo $orden ?>" />
            <p>Configuración extra de TIPSA</p>
            <div class="containerOpsBultos">
                <span>Forzar el Nº de bultos:</span>
                <input id="bultos" name="bultos" size="2" pattern="[0-9]{1,2}" type="text" value="<?= ($num_bultosBD == 1) ? 1 : $num_bultosBD ?>">
                <input id="btn2" type="button" value="Actualizar">
                <div class="containerDivLoadingBultos">
                    <div class="containerLoadingBultos dNone">
                        <div class="lds-ringTIPSA">
                            <div></div>
                            <div></div>
                            <div></div>
                            <div></div>
                        </div>
                    </div>
                    <div class="containerMsgBultos dNone">
                    </div>
                </div>
            </div>
            <div class="containerOpsBultos">
                <span>Forzar el servicio:</span>
                <select class="select-text" id="servForzado">
                    <option value="0">Seleccionar</option>
                    <option value="48" <?= $servicios[0] ?>>48 - Economy</option>
                    <option value="49" <?= $servicios[1] ?>>49 - Estandar</option>
                    <option value="14" <?= $servicios[2] ?>>14 - 14 Horas</option>
                    <option value="24" <?= $servicios[3] ?>>24 - Premium</option>
                    <option value="06" <?= $servicios[4] ?>>06 - Carga aérea</option>
                    <option value="96" <?= $servicios[5] ?>>96 - Marítimo</option>
                    <option value="25" <?= $servicios[6] ?>>25 - Farma 25</option>
                    <option value="15" <?= $servicios[7] ?>>15 - Farma 15</option>
                    <option value="20" <?= $servicios[8] ?>>20 - En delegación</option>
                    <option value="19" <?= $servicios[9] ?>>19 - 19 Horas</option>
                    <option value="MV" <?= $servicios[10] ?>>MV - Masivo</option>
                    <option value="90" <?= $servicios[11] ?>>90 - Int. Express</option>
                    <option value="91" <?= $servicios[12] ?>>91 - Int. Exconomy</option>
                    <option value="92" <?= $servicios[13] ?>>92 - DPD Classic</option>
                </select>
                <!----<input id="select" name="bultos" size="2" pattern="[0-9]{1,2}" type="text" value="<?= ($num_bultosBD == 1) ? 1 : $num_bultosBD ?>"> ---->
                <input id="btnServicio" type="button" value="Actualizar" onclick="grabarBultos();" >
                <div class="containerDivLoadingBultos">
                    <div class="containerLoadingBultos dNone">
                        <div class="lds-ringTIPSA">
                            <div></div>
                            <div></div>
                            <div></div>
                            <div></div>
                        </div>
                    </div>
                    <div class="containerMsgBultos dNone">
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    // Esta funcion configura lo que se va a mostrar en la vista de editar pedido
    function mi_order_meta_boxes($order)
    {
        global $wpdb;
        $id = $_GET['post'] ?? '';
        $id2 = $_GET['id'] ?? '';

        //mira si el envío ha sido generado
        
        if ($id == '' || $id == null){
            $sql = "SELECT id_envio_order FROM {$wpdb->prefix}tipsa_carrier WHERE id_envio_order = '$id2'";
        }else{
            $sql = "SELECT id_envio_order FROM {$wpdb->prefix}tipsa_carrier WHERE id_envio_order = '$id'";
        }

        $existeServicio = $wpdb->get_var($sql);

        if (!is_null($existeServicio)) {
            add_meta_box(
                'woocommerce-order-TIPSA-DETALLES',
                __('<img src="' . TIPSA_PLUGIN_URI . ' /img/logo_editar_pedido.webp " alt="" />Detalles Tipsa'),
                'order_meta_box',
                wc_get_container()->get(
                    CustomOrdersTableController::class
                )->custom_orders_table_usage_is_enabled()
                    ? wc_get_page_screen_id( 'shop-order' )
                    : 'shop_order',
                'side',
                'default',
                $order
            );
        }
    }

    // Esta funcion construye los detalles del envio de TIPSA
    function order_meta_box($order)
    {
        global $wpdb, $e_comm;

        $is_sended = $e_comm->isSended($order->ID);
        $tabla  = $wpdb->prefix . TIPSA_PLUGIN_TABLE;
        $id     = $order->ID;
        $sql = "SELECT *, DATE_FORMAT(fecha,'%d/%m/%Y %H:%i:%s') AS fechaEsp, COUNT(*) AS contador FROM $tabla WHERE ID_ENVIO_ORDER=$id ";
        $select = $wpdb->get_results($sql);

        $registros = $select[0]->contador;

        if ($registros > 0 && $is_sended == 1) {
            foreach ($select as $result) {
                $estado_orden     = $e_comm->obtenerEstado($result->num_albaran);
                $rute             = TIPSA_UPLOADS . $result->num_albaran . '.pdf';

                $claseSpan = [
                    'estadoDocumentado', 'estadoTransito', 'estadoReparto', 'estadoEntregado', 'estadoIncidencia', 'estadoDefault', 'estadoDefault',
                    'estadoDefault', '', 'estadoDefault', 'estadoDefault', '', '', '', 'estadoEntregado', 'estadoDefault'
                ];

                $txtSpan = [
                    'Documentado', 'Transito', 'Reparto', 'Entregado', 'Incidencia', 'Devuelto', 'Falta',
                    'Recanalizado', '', 'Falta', 'Destruido', '', '', '', 'Disponible', 'Parcial'
                ];

                $claseincidencia = $claseSpan[intval($estado_orden)];
                $textoEstado = $txtSpan[intval($estado_orden)];

                echo '<div class="row_tipsa">
                            <span class="bannerTitleOrder">Información del Envío</span>
                        </div>

                        <div class="row_tipsa">
                            <div class="col_tipsa1">Estado:</div>
                            <div class="col_tipsa2">
                                <span class="containerEstado ' . $claseincidencia . '">
                                    ' . $textoEstado . '
                                </span>
                            </div>
                        </div>

                        <div class="row_tipsa">
                            <div class="col_tipsa1">Fecha:</div>
                            <div class="col_tipsa2">' . substr($result->fechaEsp, 0, 10) . '</div>
                        </div>

                        <div class="row_tipsa">
                            <div class="col_tipsa1">Nº Pedido:</div>
                            <div class="col_tipsa2">' . $result->id_envio_order . '</div>
                        </div>

                        <div class="row_tipsa">
                            <div class="col_tipsa1">Nº Bultos:</div>
                            <div class="col_tipsa2">' . $result->bultos . '</div>
                        </div>

                        <div class="row_tipsa">
                            <div class="col_tipsa1">Etiqueta A6:</div>
                            <div class="col_tipsa3">
                                <svg id="etiquetaA6" data-origen="'.$result->codage_ori.'" data-albaran="'.$result->num_albaran.'" version="1.0" xmlns="http://www.w3.org/2000/svg" width="30px" viewBox="0 0 512.000000 512.000000" preserveAspectRatio="xMidYMid meet">
                                    <g transform="translate(0.000000,512.000000) scale(0.100000,-0.100000)" stroke="none">
                                        <path d="M856 5110 c-53 -16 -105 -61 -131 -113 l-25 -51 0 -1592 0 -1593 26
                                                -20 c33 -26 65 -27 95 -2 24 19 24 23 27 225 l3 206 1318 0 c1312 0 1317 0
                                                1339 20 30 28 30 82 0 110 -21 19 -33 20 -445 20 l-423 0 0 575 0 575 815 0
                                                815 0 0 -575 0 -575 -268 0 c-256 0 -269 -1 -290 -20 -30 -28 -30 -82 0 -110
                                                21 -19 34 -20 292 -20 l269 0 -6 -437 c-4 -240 -7 -683 -7 -985 l0 -549 -25
                                                -24 -24 -25 -1654 0 c-1654 0 -1654 0 -1680 21 l-27 20 -2 670 -3 671 -24 19
                                                c-30 25 -62 24 -95 -2 l-26 -20 0 -678 0 -677 25 -51 c27 -54 78 -97 136 -113
                                                49 -14 3341 -13 3392 1 50 13 115 73 138 125 17 38 19 138 25 1961 l7 1921
                                                -26 26 c-33 33 -71 33 -102 1 -25 -24 -25 -25 -25 -225 l0 -200 -1710 0 -1710
                                                0 0 654 0 655 26 20 27 21 1657 0 1657 0 27 -21 26 -20 0 -330 0 -330 25 -24
                                                c31 -32 69 -32 100 0 l25 24 0 339 0 338 -25 51 c-27 54 -78 97 -136 113 -43
                                                13 -3362 12 -3403 0z m1624 -2215 l0 -575 -815 0 -815 0 0 575 0 575 815 0
                                                815 0 0 -575z" />
                                        <path d="M1176 3099 c-36 -28 -36 -80 0 -108 26 -20 39 -21 299 -21 252 0 275
                                                1 296 19 17 13 23 29 23 56 0 27 -6 43 -23 56 -21 18 -44 19 -296 19 -260 0
                                                -273 -1 -299 -21z" />
                                        <path d="M1176 2799 c-36 -28 -36 -80 0 -108 26 -21 36 -21 568 -21 532 0 543
                                                0 564 20 30 28 30 82 0 110 -21 20 -32 20 -564 20 -532 0 -542 0 -568 -21z" />
                                        <path d="M1176 4649 c-36 -28 -36 -80 0 -108 25 -19 40 -21 199 -21 154 0 175
                                                2 196 19 32 26 32 86 0 112 -21 17 -42 19 -196 19 -159 0 -174 -2 -199 -21z" />
                                        <path d="M1776 4649 c-19 -15 -26 -30 -26 -54 0 -24 7 -39 26 -54 27 -21 29
                                                -21 1084 -21 1055 0 1057 0 1084 21 36 28 36 80 0 108 -27 21 -29 21 -1084 21
                                                -1055 0 -1057 0 -1084 -21z" />
                                        <path d="M1776 4349 c-19 -15 -26 -30 -26 -54 0 -24 7 -39 26 -54 27 -21 29
                                                -21 1084 -21 1055 0 1057 0 1084 21 36 28 36 80 0 108 -27 21 -29 21 -1084 21
                                                -1055 0 -1057 0 -1084 -21z" />
                                        <path d="M1776 4049 c-19 -15 -26 -30 -26 -54 0 -24 7 -39 26 -54 26 -21 34
                                                -21 684 -21 650 0 658 0 684 21 36 28 36 80 0 108 -26 21 -34 21 -684 21 -650
                                                0 -658 0 -684 -21z" />
                                        <path d="M2812 3100 c-30 -28 -30 -82 0 -110 21 -19 34 -20 298 -20 264 0 277
                                                1 298 20 14 14 22 33 22 55 0 22 -8 41 -22 55 -21 19 -34 20 -298 20 -264 0
                                                -277 -1 -298 -20z" />
                                        <path d="M2812 2800 c-30 -28 -30 -82 0 -110 21 -20 32 -20 564 -20 532 0 542
                                                0 568 21 36 28 36 80 0 108 -26 21 -36 21 -568 21 -532 0 -543 0 -564 -20z" />
                                        <path d="M1317 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                                                117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z" />
                                        <path d="M1617 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                                                117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z" />
                                        <path d="M2067 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 16 -57
                                                27 -60 220 -60 193 0 204 3 220 60 13 45 13 883 0 928 -16 57 -27 60 -220 60
                                                -132 0 -179 -3 -193 -13z m263 -511 l0 -375 -70 0 -70 0 0 375 0 375 70 0 70
                                                0 0 -375z" />
                                        <path d="M2667 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                                                117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z" />
                                        <path d="M3117 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                                                117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z" />
                                        <path d="M3417 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                                                117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z" />
                                        <path d="M3717 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                                                117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z" />
                                        <path d="M1612 650 c-14 -14 -22 -33 -22 -55 0 -22 8 -41 22 -55 22 -20 30
                                                -20 948 -20 918 0 926 0 948 20 30 28 30 82 0 110 -22 20 -30 20 -948 20 -918
                                                0 -926 0 -948 -20z" />
                                    </g>
                                </svg>
                            </div>
                        </div>

                        <div class="row_tipsa">
                            <div class="col_tipsa1">Etiqueta A4:</div>
                            <div class="col_tipsa3">
                                <svg id="etiquetaA4" data-origen="'.$result->codage_ori.'" data-albaran="' . $result->num_albaran . '" xmlns="http://www.w3.org/2000/svg" width="30px" fill="currentColor" class="bi bi-file-earmark-text" viewBox="0 0 16 16">
                                    <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1h-5zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5z" />
                                    <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5L9.5 0zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5z" />
                                </svg>
                            </div>  
                        </div>

                        <div class="row_tipsa">
                            <div class="col_tipsa1">Seguimiento:</div>
                            <div class="col_tipsa3">
                                <a href="' . $result->url_track . '" target="_blank">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="30px" fill="currentColor" class="bi bi-link-45deg" viewBox="0 0 16 16">
                                        <path d="M4.715 6.542 3.343 7.914a3 3 0 1 0 4.243 4.243l1.828-1.829A3 3 0 0 0 8.586 5.5L8 6.086a1.002 1.002 0 0 0-.154.199 2 2 0 0 1 .861 3.337L6.88 11.45a2 2 0 1 1-2.83-2.83l.793-.792a4.018 4.018 0 0 1-.128-1.287z" />
                                        <path d="M6.586 4.672A3 3 0 0 0 7.414 9.5l.775-.776a2 2 0 0 1-.896-3.346L9.12 3.55a2 2 0 1 1 2.83 2.83l-.793.792c.112.42.155.855.128 1.287l1.372-1.372a3 3 0 1 0-4.243-4.243L6.586 4.672z" />
                                    </svg>
                                </a>
                            </div>
                        </div>

                        <!-- Modal para seleccionar la orientacion de la etiqueta -->
                        <div class="modal fade" id="modalImprimirA4" tabindex="-1" role="dialog" aria-labelledby="modalImprimirA4Label">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close closePos" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                        <h4 class="modal-title" id="modalEliminarLabel">Selecciona una orientación</h4>
                                    </div>

                                    <div class="modal-body containerImprimirA4">
                                        <input type="hidden" id="albaranEnvio" value="">
                                        <input type="hidden" id="origenenvio" value="">
                                        <div class="containerImgPos" data-op="1">
                                            <img src="' . TIPSA_PLUGIN_URI . '/img/posicion1.webp">
                                        </div>
                                        <div class="containerImgPos" data-op="2">
                                            <img src="' . TIPSA_PLUGIN_URI . '/img/posicion2.webp">
                                        </div>
                                        <div class="containerImgPos" data-op="3">
                                            <img src="' . TIPSA_PLUGIN_URI . '/img/posicion3.webp">
                                        </div>
                                        <div class="containerImgPos" data-op="4">
                                            <img src="' . TIPSA_PLUGIN_URI . '/img/posicion4.webp">
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" id="imprimir-envio-A4" class="btn btn-primary" data-dismiss="modal">Aceptar</button>
                                        <button type="button" class="btn btn-default closePos" data-dismiss="modal">Cancelar</button>
                                    </div>
                                </div>
                            </div>
                        </div>';
            }
        }
    }

    add_action('admin_menu', 'tipsaAdminHooks');
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// Lanzar el plugin 
    function tipsaCarrierInit()
    {
        global $e_comm;
        $e_comm = new tipsa();
    }

    add_action('admin_init', 'tipsaCarrierInit');
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// Esta funcion añade todos los recursos necesarios para usar los puntos PickUp
    function tipsaPickupHooks()
    {
        global $ecomm;

        $hay_metodo = obtenerOpcion('servicio_50');

        if ($hay_metodo == '' || $hay_metodo[0] == 'ninguno') {
            return;
        }

        add_action('woocommerce_review_order_after_shipping', 'action_woocommerce_review_order_after_shipping'); //Esta la uso para pickup
        add_action('woocommerce_checkout_process', 'action_woocommerce_checkout_process'); //Este funciona pero no existe el pedido todavía y no te da el order id
        add_action('woocommerce_checkout_order_processed', 'action_woocommerce_checkout_order_processed'); //Este salta cuando ha entrado el pedido
        add_action('wp_enqueue_scripts', 'action_wp_enqueue_scripts');

        add_action('wp_ajax_consultarPuntoPickup', 'wc_consultarPuntoPickup'); // Para consultar pickup
        add_action('wp_ajax_nopriv_consultarPuntoPickup', 'wc_consultarPuntoPickup'); // Para consultar pickup
        add_action('wp_ajax_getOptions', 'wc_getOptions'); // Para consultar las opciones
        add_action('wp_ajax_nopriv_getOptions', 'wc_getOptions'); // Para consultar las opciones

        //Esto es para filtrar los datos antes de hacer el envío, por pickup
        add_filter('woocommerce_checkout_create_order', 'alter_shipping', 10, 2);
    }

    // Modificar la direccion de envio por la seleccionada en el mapa
    function alter_shipping($order)
    {
        if (!isset($_POST['form_es_envio_pickup'])) {
           return;
        }

        $_POST['billing_phone'] ?? $_POST['shipping_phone'];

        $address = array(
            'company'    => $_POST['form_yupick_alias'],
            'email'      => $_POST['form_yupick_email'],
            'phone'      => $_POST['form_yupick_phone'],
            'address_1'  => $_POST['form_yupick_address'],
            'address_2'  => $_POST['form_yupick_point'],
            'city'       => $_POST['form_yupick_town'],
            'postcode'   => $_POST['form_yupick_cp']
        );

        $order->set_address($address, 'shipping');
        return $order;
    }

    // Esta funcion sirve para pintar en el proceso de finalizacion de compra
    // los puntos PickUp en funcion de la ubicacion
    function action_woocommerce_review_order_after_shipping()
    {
        global $e_comm, $wpdb;
        // Chosen Shipping Method
        $chosen_shipping_method_id = WC()->session->get('chosen_shipping_methods')[0];

        //Tengo que instanciarlo porque por algún motivo no lo coge solo.
        $e_comm = new tipsa();

        $boServicioPickup = $e_comm->esServicioPickup($chosen_shipping_method_id);

        if ($boServicioPickup) {
            add_filter('woocommerce_available_payment_gateways', 'action_gateway_disable_for_shipping_rate');
            //Tiene 2 td simplemente porque este hook, para funcionar bien y poner el contenido ahi (y no duplicarse...) lo necesita
            $tipsa_url = plugins_url('tipsacarrier');
            echo '<tr>
                    <td colspan="2" class="containerAllPickUp">
                        <div id="pickup_container">
                            <div id="yupick_loadingmask">
                                <img alt="" src="' . $tipsa_url . '/img/opc-ajax-loader.gif"/>
                                Cargando, puntos...
                            </div>
                        </div>

                        <div class="containerInfoMapa dNone">
                            <div class="containerIndicaciones">
                                <span>Puntos de Entrega TIPSA</span>
                                <p><strong>Selecciona</strong> uno de los puntos como <strong>dirección de entrega</strong>:</p>
                            </div>
                            <div class="containerInputsBuscar">
                                <input type="text" id="inputCP" placeholder="Código Postal">
                                <input type="text" id="inputPobl" placeholder="Población">
                                <input type="button" id="btnBuscarPunto" value="Buscar">
                            </div>
                            <div class="containerMapa">
                                <div class="containerMapa" id="mapTIPSA">
                                </div>
                            </div>

                            <div class="containerHorario">
                                <table id="infoHorario">
                                    <tr>
                                        <td colspan="2" class="titleHorario">
                                            Datos del establecimiento
                                            <div class="containerArrow containerArrowData">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-caret-down-fill" viewBox="0 0 16 16">
                                                    <path d="M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z"/>
                                                </svg>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr style="display:none;">
                                        <td class="leftHoras">ID punto:</td>
                                        <td class="rightHoras" id="idpunto">IS123456</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Nombre:</td>
                                        <td class="rightHoras" id="nombrePunto">MATURANA DECORHOGAR</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Dirección:</td>
                                        <td class="rightHoras" id="dirPunto">PALOMERAS 129</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">C.Postal:</td>
                                        <td class="rightHoras" id="codPunto">28018</td>
                                    </tr>
                                    <tr class="dNone" style="margin-bottom: 3%;">
                                        <td class="leftHoras">Población:</td>
                                        <td class="rightHoras" id="poblPunto">MADRID</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" class="titleHorario">
                                            Horario del establecimiento
                                            <div class="containerArrow containerArrowHorario">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-caret-down-fill" viewBox="0 0 16 16">
                                                    <path d="M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z"/>
                                                </svg>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="dNone">
                                        <td colspan="2" class="titleDay">Lunes</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Mañana:</td>
                                        <td class="rightHoras" id="lunAM">9:00 - 13:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Tarde:</td>
                                        <td class="rightHoras" id="lunPM">14:00 - 20:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td colspan="2" class="titleDay">Martes</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Mañana:</td>
                                        <td class="rightHoras" id="marAM">9:00 - 13:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Tarde:</td>
                                        <td class="rightHoras" id="marPM">14:00 - 20:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td colspan="2" class="titleDay">Miércoles</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Mañana:</td>
                                        <td class="rightHoras" id="mieAM">9:00 - 13:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Tarde:</td>
                                        <td class="rightHoras" id="miePM">14:00 - 20:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td colspan="2" class="titleDay">Jueves</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Mañana:</td>
                                        <td class="rightHoras" id="jueAM">9:00 - 13:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Tarde:</td>
                                        <td class="rightHoras" id="juePM">14:00 - 20:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td colspan="2" class="titleDay">Viernes</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Mañana:</td>
                                        <td class="rightHoras" id="vieAM">9:00 - 13:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Tarde:</td>
                                        <td class="rightHoras" id="viePM">14:00 - 20:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td colspan="2" class="titleDay">Sábado</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Mañana:</td>
                                        <td class="rightHoras" id="sabAM">9:00 - 13:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Tarde:</td>
                                        <td class="rightHoras" id="sabPM">14:00 - 20:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td colspan="2" class="titleDay">Domingo</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Mañana:</td>
                                        <td class="rightHoras" id="domAM">9:00 - 13:30</td>
                                    </tr>
                                    <tr class="dNone">
                                        <td class="leftHoras">Tarde:</td>
                                        <td class="rightHoras" id="domPM">14:00 - 20:30</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </td>
                </tr>';

        echo '<tr style="display:none;">
                <td><input type="hidden" class="input-hidden" name="form_yupick_point" id="form_yupick_point" value=" " /></td>'
                . '<td><input type="hidden" class="input-hidden" name="form_yupick_address" id="form_yupick_address" value=" " /></td>'
                . '<td><input type="hidden" class="input-hidden" name="form_yupick_alias" id="form_yupick_alias" value=" " /></td>'
                . '<td><input type="hidden" class="input-hidden" name="form_yupick_town" id="form_yupick_town" value=" " /></td>'
                . '<td><input type="hidden" class="input-hidden" name="form_yupick_cp" id="form_yupick_cp" value=" " /></td>'
                . '<td><input type="hidden" class="input-hidden" name="form_yupick_phone" id="form_yupick_phone" value=" " /></td>'
                . '<td><input type="hidden" class="input-hidden" name="form_yupick_email" id="form_yupick_email" value=" " /></td>'
                . '<td><input type="hidden" class="input-hidden" name="form_es_envio_pickup" id="form_es_envio_pickup" value=" " /></td></tr>';
        }
    }

    function action_gateway_disable_for_shipping_rate($available_gateways)
    {
        unset($available_gateways['cod']);
        return $available_gateways;
    }

    // Lo uso para mostrar alertas antes de terminar el pedido
    function action_woocommerce_checkout_process()
    {
        if (isset($_POST['form_es_envio_pickup']) && $_POST['form_es_envio_pickup'] == '1') {
            $domain = 'woocommerce';

            if ($_POST['form_yupick_phone'] == '' && $_POST['form_yupick_email'] == '') {
                wc_add_notice(__('Debe introducir un número de teléfono y/o email para completar el pedido.', $domain), 'error');
            }

            if ($_POST['form_yupick_phone'] == '' && !filter_var($_POST['form_yupick_email'], FILTER_VALIDATE_EMAIL)) {
                wc_add_notice(__('No es una dirección de email válida.', $domain), 'error');
            }

            if ($_POST['form_yupick_point'] == '') {
                wc_add_notice(__('Debe seleccionar un punto para completar el pedido.', $domain), 'error');
            }
        }
    }

    // Custom checkout field validation
    // Creo que este ya no sirve para nada
    function action_woocommerce_checkout_order_processed($id_order)
    {
        global $wpdb;

        if (!isset($_POST['form_es_envio_pickup'])) {
            return;
        }

        extract($_POST);
        $order = wc_get_order($id_order);
        $tabla_pickup  = $wpdb->prefix . TIPSA_PICKUP_TABLE;

        $result = $wpdb->insert($tabla_pickup, array(
            "codageyp" => $form_yupick_point,
            "id_order" => $id_order,
            "id_instance_carrier" => explode(':', $shipping_method[0])[1],
            "carrier_wc_name" => explode(':', $shipping_method[0])[0],
            "alias" => $form_yupick_alias,
            "company" => $shipping_company,
            "lastname" => $shipping_last_name,
            "firstname" => $shipping_first_name,
            "address" => $form_yupick_address,
            "postcode" => $form_yupick_cp,
            "city" => $form_yupick_town,
            "phone" => $form_yupick_phone,
            "email" => $form_yupick_email
        ));
    }

    // En esta funcion se declaran los CSS y los JS que se 
    // van a utilizar en la vista de finalizar-compra
    function action_wp_enqueue_scripts()
    {
        //Esto es para saber si estoy en la pagina de checkout
        if (is_checkout()) {
            tipsaCarrierInit();

            wp_register_script('tipsa-jquery', TIPSA_PLUGIN_URI . '/js/librerias.min.js');
            wp_register_script('tipsa-leaflet', TIPSA_PLUGIN_URI . '/js/librerias/leaflet.min.js');
            wp_register_script('tipsa-finalizar_compra', TIPSA_PLUGIN_URI . '/js/finalizar_compra.min.js');

            wp_localize_script("tipsa-finalizar_compra", "metodos_pickup", obtenerOpcion('servicio_50'));

            wp_enqueue_script('tipsa-jquery');
            wp_enqueue_script('tipsa-leaflet');
            wp_enqueue_script('tipsa-finalizar_compra');

            wp_register_style('tipsa-leaftet', TIPSA_PLUGIN_URI . '/css/librerias/leaflet.min.css');
            wp_register_style('tipsa-finalizar_compra', TIPSA_PLUGIN_URI . '/css/finalizar_compra.min.css');

            wp_enqueue_style('tipsa-leaftet');
            wp_enqueue_style('tipsa-finalizar_compra');
        }
    }

    tipsaPickupHooks();
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// Instalar el Plugin
    register_activation_hook(__FILE__, 'installTipsaCarrier');

    function installTipsaCarrier()
    {
        global $wpdb;

        $tipsa_carrier_defaults = unserialize(tipsa_carrier_defaults_array);

        foreach ($tipsa_carrier_defaults as $key => $value) {
            add_option($key, $value);
        }

        if (!current_user_can('activate_plugins'))
            return;

        $tabla = $wpdb->prefix . TIPSA_PLUGIN_TABLE;
        $tabla_pickup = $wpdb->prefix . TIPSA_PICKUP_TABLE;

        if ($wpdb->get_var("show tables like '$tabla'")) { //show tables like  -- SHOW COLUMNS FROM
            //Update tabla de envíos
            //file_put_contents($file, 'ha entrado en if' . PHP_EOL);
        } else {
            //Crear tabla de envíos
            $sql = $wpdb->query("CREATE TABLE $tabla (
                        id_envio int(11) NOT NULL AUTO_INCREMENT,
                        id_envio_order int(11) NOT NULL,
                        codigo_envio varchar(50) NOT NULL,
                        url_track varchar(255) NOT NULL,
                        codage_cargo char(6) NOT NULL,
                        codage_ori char(6) NOT NULL,
                        num_albaran varchar(100) NOT NULL,
                        codigo_barras varchar(255) NULL,
                        fecha datetime NOT NULL,
                        bultos int(11) NOT NULL,
                        estado_envio varchar(50) NOT NULL,
                        PRIMARY KEY (id_envio)
                        )");
        }

        if ($wpdb->get_var("show tables like '$tabla_pickup'")) { //show tables like  -- SHOW COLUMNS FROM
            //Update tabla de envíos
            //file_put_contents($file, 'ha entrado en if' . PHP_EOL);
        } else {
            $sql = $wpdb->query("CREATE TABLE `$tabla_pickup` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `codageyp` varchar(10) NOT NULL,
                    `id_order` int unsigned NOT NULL,
                    `id_instance_carrier` int unsigned DEFAULT NULL,
                    `carrier_wc_name` varchar(255) NOT NULL,
                    `alias` varchar(64) NOT NULL,
                    `company` varchar(255) DEFAULT NULL,
                    `lastname` varchar(64) NOT NULL,
                    `firstname` varchar(64) NOT NULL,
                    `address` varchar(255) NOT NULL,
                    `postcode` varchar(12) DEFAULT NULL,
                    `city` varchar(64) NOT NULL,
                    `phone` varchar(32) DEFAULT NULL,
                    `email` varchar(64) DEFAULT NULL,
                    `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                    )");
        }

        // Crear directorio de uploads
        if (!is_dir(TIPSA_UPLOADS))
            mkdir(TIPSA_UPLOADS);

        // Crear estado de enviado (obsoleto desde WC 2.1)
        if (!term_exists('sended', 'shop_order_status')) {
            wp_insert_term('sended', 'shop_order_status');
        }
    }
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// obtener el valor meta de la pantalla guardada
    add_filter('set-screen-option', 'my_table_set_option', 10, 3);

    function my_table_set_option($status, $option, $value)
    {
        return $value;
    }
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// Añadir nuevo acción - Detalles Woocommerce
    add_filter('bulk_actions-edit-shop_order', 'downloads_bulk_actions_edit_product', 20, 1);
    add_filter('bulk_actions-edit-shop_order', 'downloads_bulk_actions_download_label', 20, 1);
    add_filter('bulk_actions-edit-shop_order', 'downloads_bulk_actions_download_label_a4', 20, 1);

    function downloads_bulk_actions_edit_product($actions)
    {
        $actions['write_downloads'] = __('TIPSA Generar envío', 'woocommerce');
        return $actions;
    }

    function downloads_bulk_actions_download_label($actions)
    {
        $actions['descargar_etiqueta_tipsa'] = __('TIPSA Descargar etiquetas A6', 'woocommerce');
        return $actions;
    }

    function downloads_bulk_actions_download_label_a4($actions)
    {
        $actions['descargar_etiqueta_tipsa_a4'] = __('TIPSA Descargar etiquetas A4', 'woocommerce');
        return $actions;
    }
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// Funciones del boton de acciones masivas
    add_filter('handle_bulk_actions-edit-shop_order', 'downloads_handle_bulk_action_edit_shop_order', 10, 3);
    function downloads_handle_bulk_action_edit_shop_order($redirect_to, $action, $post_ids)
    {
        switch ($action) {
            case 'write_downloads':
                $redirect_to = generar_envio_masivo($redirect_to, $post_ids);
                return $redirect_to;
                break;

            case 'descargar_etiqueta_tipsa':
                $descargar_etiqueta_masiva = descargar_etiqueta_masiva($post_ids, TIPSA_CODIGO_ETIQUETA);
                return $descargar_etiqueta_masiva;
                break;

            case 'descargar_etiqueta_tipsa_a4':
                $descargar_etiqueta_masiva = descargar_etiqueta_masiva($post_ids, TIPSA_CODIGO_ETIQUETA_A4);
                return $descargar_etiqueta_masiva;
                break;

            default:
                return $redirect_to;
                break;
        }
    }

    function generar_envio_masivo($redirect_to, $post_ids)
    {
        $processed_ids = array();
        $processed_ids_bad = [];

        global $attach_download_dir, $attach_download_file;

        foreach ($post_ids as $post_id) {
            $order = wc_get_order($post_id);
            $order_data = $order->get_data();
            $generacion_envio = generar_label_action($order);

            if ($generacion_envio === true) {
                $processed_ids[] = $post_id;
            } elseif ($generacion_envio === false) {
                $processed_ids_bad[] = $post_id;
            } else {
                $processed_ids_bad[] = $post_id;
            }
        }

        return $redirect_to = add_query_arg(
            [
                'origen' => 'tipsa',
                'write_downloads' => '1',
                'processed_count' => count($processed_ids),
                'processed_ids' => implode(',', $processed_ids),
                'processed_count_bad' => count($processed_ids_bad),
                'processed_ids_bad' => implode(',', $processed_ids_bad)
            ],
            $redirect_to
        );
    }

    function descargar_etiqueta_masiva($post_ids, $intidrepdet)
    {
        // return "esto es de prueba";
        global $wpdb, $e_comm;
        $arrayEnvios = [];

        $tabla  = $wpdb->prefix . TIPSA_OPTIONS_TABLE;
        $logo = $wpdb->get_var("SELECT option_value FROM $tabla WHERE option_name = 'logo_etiqueta'");
    
        if ($logo == '1') {

            if ($intidrepdet == '233') {
                $intidrepdet = '317';
            } else {
                $intidrepdet = '332';
            }
        }

        foreach ($post_ids as $post_id) {
            $order = wc_get_order($post_id);
            $order_data = $order->get_data();

            $sql = "SELECT id_envio_order, codage_cargo, codage_ori, num_albaran, estado_envio FROM {$wpdb->prefix}tipsa_carrier WHERE id_envio_order = '%d'";
            $results = $wpdb->get_results($wpdb->prepare($sql, $order->get_id()));

            //De los envíos seleccionados, ninguno está en la tabla de generados
            if (!$results) {
                //hago el continue para que me siga iterando
                continue;

                $option = 'ningun_envio_generado';
                $mensaje = 'Tipsa: de los pedidos seleccionados, ninguno ha sido generado todavía. Antes de descargar la etiqueta, es necesario generar el envío';
                add_action('admin_notices', 'algo', 10, 2);
                return;
            }

            $codage_ori = $results[0]->codage_ori;
            $num_albaran = $results[0]->num_albaran;
            $envio_generado = $results[0]->estado_envio;

            if ($envio_generado == true) {
                $arrayEnvios[] = array_merge($arrayEnvios, array("codage_ori" => "$codage_ori", "num_albaran" => "$num_albaran"));
            }
        }

        if (!empty($arrayEnvios)) {
            $strEnvios = '&lt;Envios&gt;';

            for ($i = 0; $i < count($arrayEnvios); ++$i) {
                $strEnvios .= '&lt;Envio strCodAgeOri = &quot;' . $arrayEnvios[$i]['codage_ori'] . '&quot; strAlbaran = &quot;' . $arrayEnvios[$i]['num_albaran'] . '&quot; /&gt;';
            }

            $strEnvios .= '&lt;/Envios&gt;';

            $ruta = $e_comm->descargarEtiquetaMasivo($strEnvios, $intidrepdet);
            // return $ruta;
            if ($ruta != false) {
                echo '<script>
                        let fecha = new Date();
                        fecha = fecha.toISOString();
                        fecha = fecha.substring(0, 10);
                        const linkSource = `data:application/pdf;base64,${"' . $ruta . '"}`;
                        const downloadLink = document.createElement("a");
                        const fileName = "etiquetas_" + fecha + ".pdf";
                        downloadLink.href = linkSource;
                        downloadLink.download = fileName;
                        downloadLink.click();
                        window.history.back();
                    </script>';

                return;
            } else {
                echo "<script> alert('No se han podido descargar las etiquetas, intentelo de nuevo'); </script>";
                return;
            }
        } else {
            $option = 'sin_envios_seleccionados';
            downloads_bulk_action_admin_notice_tipsa($option);
        }

        return;
    }
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
// The results notice from bulk action on orders
    add_action('admin_notices', 'downloads_bulk_action_admin_notice_tipsa', 10, 2);

    function downloads_bulk_action_admin_notice_tipsa($option = false, $mensaje = 0)
    {
        switch ($option) {
            case 'borrar_ko':
                printf('<div class="%1$s"><p>%2$s</p></div>', 'notice notice-warning is-dismissible', $mensaje);
                break;

            case 'sin_envios_seleccionados':
                printf('<div class="%1$s"><p>%2$s</p></div>', 'notice notice-warning is-dismissible', 'Los pedidos seleccionados no han sido todavía generados o no disponen de etiqueta');
                break;

            case 'ningun_envio_generado':
                printf('<div class="%1$s"><p>%2$s</p></div>', 'notice notice-warning is-dismissible', $mensaje);
                break;

            default:
                if (empty($_REQUEST['write_downloads'])) return;

                $count = array();
                $count[0] = $_REQUEST['processed_count'];
                $count[1] = $_REQUEST['processed_count_bad'];

                if ($count[0] != 0) {
                    printf('<div id="message" class="updated fade"><p>' .
                        _n(
                            'TIPSA: se ha generado el envío.',
                            'TIPSA: se han generado los envíos.',
                            $count[0],
                            'write_downloads'
                        ) . '</p></div>', $count[0]);
                }

                if ($count[1] != 0) {
                    printf('<div id="message" class="updated woocommerce-message"><p>' .
                        _n(
                            'TIPSA: ha habido un problema al generar ' . $count[1] . ' envío. Puedes acceder a las notas del pedido para ver el motivo.',
                            'TIPSA: ha habido un problema al generar ' . $count[1] . ' envíos. Puedes acceder a las notas de los pedidos para ver los motivos.',
                            $count[1],
                            'write_downloads'
                        ) . '</p></div>', $count[1]);
                }
                break;
        }
    }
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////
//Esto es para permitir añadir defer o await a los hooks
    add_filter('script_loader_tag', 'mg_add_async_defer_attributes', 10, 2);

    function mg_add_async_defer_attributes($tag, $handle)
    {
        // Busco el valor "async"
        if (strpos($handle, "async")) {
            $tag = str_replace(' src', ' async="async" src', $tag);
        }

        // Busco el valor "defer"
        if (strpos($handle, "defer")) {
            $tag = str_replace(' src', ' defer="defer" src', $tag);
        }

        return $tag;
    }
////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////
//Genera la etiqueta del envío
    function generar_label_action($order, $action = '')
    {
        global $wpdb, $e_comm;

        $tabla = $wpdb->prefix . TIPSA_PLUGIN_TABLE;

        $order_num = $order->get_id();
        $results = $wpdb->get_results("SELECT `order_item_id`, `order_item_name` FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_type = 'shipping' AND order_id = '$order_num'");
        $shipment_number = $results[0]->order_item_id;
        $shipping_meth = $results[0]->order_item_name;

        $instance_id = $wpdb->get_var("SELECT meta_value FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = 'instance_id' AND order_item_id = '$shipment_number'");
        $servicio_activo = $e_comm->servicio_tipsa($instance_id, $shipping_meth);

        if (($servicio_activo !== false) && (get_post_meta($order->get_id(), '_sended') == 0 || empty(get_post_meta($order->get_id(), '_sended')))) {
            $e_comm->realizaEnvio($order->get_id(), $servicio_activo);
            $is_sended = $e_comm->isSended($order->get_id());

            if ($is_sended) {
                $order->add_order_note('Envío grabado en TIPSA');
                return true;
            } else {
                $order_num = $order->get_id();
                $error_envio = $wpdb->get_var("SELECT num_albaran FROM $tabla WHERE id_envio_order = '$order_num'");
                $order->add_order_note('Tipsa: ' . $error_envio);
                return false;
            }
        } else {
            return 'no es servicio activo';
        }
    }
////////////////////////////////////////////////////////////////////////////
