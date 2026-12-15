<?php
if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class TIPSA_List_Table extends WP_List_Table
{
    private $prop_e_comm;
    private $prop_wpdb;
    private $prop_tipsa_carrier_servicios;

    private $users_data;
    private $bulk_action_singular = 'tipsa_gestor_registro';
    private $bulk_action_plural = 'tipsa_gestor_registros';

    function __construct()
    {
        global $e_comm, $wpdb, $tipsa_carrier_servicios;
        $this->prop_e_comm = $e_comm;
        $this->prop_wpdb = $wpdb;
        $this->prop_tipsa_carrier_servicios = $tipsa_carrier_servicios;

        $this->peticionesExternas();
        $this->rowButtons();

        parent::__construct(array(
            'singular'  => $this->bulk_action_singular,
            'plural'    => $this->bulk_action_plural,
            'ajax'      => true
        ));
    }

    // Para el submit de los botones de la fila
    function rowButtons()
    {
       if (isset($_POST['borrar_envio']) && is_numeric($_POST['borrar_envio'])) {
            $this->prop_e_comm->borrarPedidoTipsa($_POST['borrar_envio']);
            return;
        }

        if (isset($_POST['borrar_etiqueta']) && is_numeric($_POST['borrar_etiqueta'])) {
            $this->prop_e_comm->borrarEtiquetaTipsa($_POST['borrar_etiqueta']);
            return;
        }
    }

    // Esto es por si llega a esta página por get alguna acción
    function peticionesExternas()
    {
        $tipo_accion = $_GET['action'] ?? '';
        $id_order = $_GET['order_id'] ?? '';

        if ($tipo_accion == 'send') {
            if ($this->prop_e_comm->isSended($id_order)) {
                return;
            }

            $sql = "SELECT `order_item_id`, `order_item_name` FROM {$this->prop_wpdb->prefix}woocommerce_order_items WHERE order_item_type = '%s' AND order_id = '%d'";
            $sql = $this->prop_wpdb->prepare($sql, array(
                'shipping',
                $id_order
            ));

            $results = $this->prop_wpdb->get_results($sql);
            $shipment_number = $results[0]->order_item_id;
            $shipping_meth = $results[0]->order_item_name;
            $instance_id = $this->prop_wpdb->get_var("SELECT meta_value FROM {$this->prop_wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = 'instance_id' AND order_item_id = '$shipment_number'");
            $servicio_activo = $this->prop_e_comm->servicio_tipsa($instance_id, $shipping_meth);

            if (!empty($servicio_activo) && array_key_exists($servicio_activo, $this->prop_tipsa_carrier_servicios)) {
                $this->prop_e_comm->realizaEnvio($id_order, $servicio_activo);
            }
        }
    }

    function column_default($item, $column_name)
    {
        switch ($column_name) {
            case 'id_envio_order':
            case 'bultos':
            case 'post_date':
            case 'fecha':
            case 'metodo_pago':
            case 'num_envio':
                return ucfirst($item[$column_name] ?? '');
            default:
                return print_r($item, true);
        }
    }

    function column_end_date($item)
    {
        return date('F jS, Y h:i a', strtotime($item['fecha']));
    }

    function column_cb($item)
    {
        return sprintf(
            '<input type="checkbox" name="%1$s[]" value="%2$s" />',
            $this->_args['singular'],
            $item['ID']
        );
    }

    function column_codigo_barras($item)
    {
        if (!empty($item['codigo_barras'])) {
            return sprintf(
                '<a>
                    <svg class="btnA6Eti" version="1.0" xmlns="http://www.w3.org/2000/svg" width="50px" viewBox="0 0 512.000000 512.000000" preserveAspectRatio="xMidYMid meet" >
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
                            815 0 0 -575z"></path>
                            <path d="M1176 3099 c-36 -28 -36 -80 0 -108 26 -20 39 -21 299 -21 252 0 275
                            1 296 19 17 13 23 29 23 56 0 27 -6 43 -23 56 -21 18 -44 19 -296 19 -260 0
                            -273 -1 -299 -21z"></path>
                            <path d="M1176 2799 c-36 -28 -36 -80 0 -108 26 -21 36 -21 568 -21 532 0 543
                            0 564 20 30 28 30 82 0 110 -21 20 -32 20 -564 20 -532 0 -542 0 -568 -21z"></path>
                            <path d="M1176 4649 c-36 -28 -36 -80 0 -108 25 -19 40 -21 199 -21 154 0 175
                            2 196 19 32 26 32 86 0 112 -21 17 -42 19 -196 19 -159 0 -174 -2 -199 -21z"></path>
                            <path d="M1776 4649 c-19 -15 -26 -30 -26 -54 0 -24 7 -39 26 -54 27 -21 29
                            -21 1084 -21 1055 0 1057 0 1084 21 36 28 36 80 0 108 -27 21 -29 21 -1084 21
                            -1055 0 -1057 0 -1084 -21z"></path>
                            <path d="M1776 4349 c-19 -15 -26 -30 -26 -54 0 -24 7 -39 26 -54 27 -21 29
                            -21 1084 -21 1055 0 1057 0 1084 21 36 28 36 80 0 108 -27 21 -29 21 -1084 21
                            -1055 0 -1057 0 -1084 -21z"></path>
                            <path d="M1776 4049 c-19 -15 -26 -30 -26 -54 0 -24 7 -39 26 -54 26 -21 34
                            -21 684 -21 650 0 658 0 684 21 36 28 36 80 0 108 -26 21 -34 21 -684 21 -650
                            0 -658 0 -684 -21z"></path>
                            <path d="M2812 3100 c-30 -28 -30 -82 0 -110 21 -19 34 -20 298 -20 264 0 277
                            1 298 20 14 14 22 33 22 55 0 22 -8 41 -22 55 -21 19 -34 20 -298 20 -264 0
                            -277 -1 -298 -20z"></path>
                            <path d="M2812 2800 c-30 -28 -30 -82 0 -110 21 -20 32 -20 564 -20 532 0 542
                            0 568 21 36 28 36 80 0 108 -26 21 -36 21 -568 21 -532 0 -543 0 -564 -20z"></path>
                            <path d="M1317 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                            117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z"></path>
                            <path d="M1617 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                            117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z"></path>
                            <path d="M2067 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 16 -57
                            27 -60 220 -60 193 0 204 3 220 60 13 45 13 883 0 928 -16 57 -27 60 -220 60
                            -132 0 -179 -3 -193 -13z m263 -511 l0 -375 -70 0 -70 0 0 375 0 375 70 0 70
                            0 0 -375z"></path>
                            <path d="M2667 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                            117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z"></path>
                            <path d="M3117 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                            117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z"></path>
                            <path d="M3417 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                            117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z"></path>
                            <path d="M3717 1856 c-10 -8 -22 -29 -27 -47 -13 -45 -13 -883 0 -928 23 -82
                            117 -82 140 0 13 45 13 883 0 928 -16 56 -71 79 -113 47z"></path>
                            <path d="M1612 650 c-14 -14 -22 -33 -22 -55 0 -22 8 -41 22 -55 22 -20 30
                            -20 948 -20 918 0 926 0 948 20 30 28 30 82 0 110 -22 20 -30 20 -948 20 -918
                            0 -926 0 -948 -20z"></path>
                        </g>
                    </svg>
                    <svg class="btnA4Eti" xmlns="http://www.w3.org/2000/svg" width="50px" fill="currentColor" class="bi bi-file-earmark-text" viewBox="0 0 16 16">
                        <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1h-5zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5z"></path>
                        <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5L9.5 0zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5z"></path>
                    </svg>
                </a>',
                $item['codigo_barras']
            );
        } else {
            return '-';
        }
    }

    function column_url_track($item)
    {
        if (!empty($item['url_track'])) {
            return sprintf(
                '<a href="%s" target="_blank" class="aSeguimiento">
                    <img  class="btnSeguimiento" src="../wp-content/plugins/tipsacarrier/img/iconSeguimiento.svg">
                </a>',
                $item['url_track']
            );
        } else {
            return '-';
        }
    }

    function column_id($item)
    {
        //Lo de order_number es por si usan el plugin de sequential order number
        return sprintf(
            '<a href="' . admin_url('post.php?post=%s&action=edit') . '">%s</a>',
            $item['ID'],
            $item['order_number'] ?? $item['ID']
        );
    }

    function column_borrar_envio($item)
    {
        if ($item['estado_envio'] == 'true') {
            return sprintf(
                '<button type="submit" name="borrar_envio" value="%s" class="boton eliminar btn btn-warning">%s</button>',
                $item['id_envio_order'],
                '<i class="fas fa-recycle"></i>'
            );
        } else {
            return '-';
        }
    }

    function column_borrar_etiqueta($item)
    {
        if ($item['estado_envio'] == 'true') {
            return sprintf(
                '<button type="submit" name="borrar_etiqueta" value="%s" class="boton eliminar btn btn-danger" onclick="console.log(click)">%s</button>',
                $item['id_envio_order'],
                '<i class="fas fa-trash-alt"></i>'
            );
        } else {
            return '-';
        }
    }

    function get_columns()
    {
        $columns = array(
            'cb'                => '<input type="checkbox">',
            'ID'                => 'Pedido',
            'metodo_pago'       => 'Método de pago',
            'post_date'         => 'Fecha pedido',
            'fecha'             => 'Fecha envío',
            'num_envio'         => 'Estado envío',
            //'bultos'            => 'Bultos',
            'codigo_barras'     => 'Etiqueta A6 y A4',
            'url_track'         => 'Seguimiento',
            //'borrar_envio'      => 'Borrar envío',
            'borrar_etiqueta'   => 'Borrar etiqueta',
            //'algo' => 'algo',
        );

        return $columns;
    }

    function get_sortable_columns()
    {
        $sortable_columns = array(
            'ID'            => array('ID', false),
            'bultos'        => array('bultos', false),
            'post_date'     => array('post_date', false),
            'fecha'         => array('fecha', false),
            'num_envio'     => array('num_envio', false),
            'metodo_pago'   => array('metodo_pago', false),
        );

        return $sortable_columns;
    }

    function get_bulk_actions()
    {
        $actions = array(
            //'generar_envio'                 => 'Generar etiquetas',
            //'borrar_envio_bulk'             => 'Borrar envíos',
            'borrar_etiqueta_bulk'          => 'Borrar etiquetas',
            'descargar_etiqueta_bulk'       => 'Descargar etiquetas A6',
            'descargar_etiqueta_a4_bulk'    => 'Descargar etiquetas A4',
        );

        return $actions;
    }

    function process_bulk_action()
    {
        if (!isset($_POST[$this->bulk_action_singular])) {
            return;
        }

        if ('descargar_etiqueta_bulk' === $this->current_action()) {
            $result = descargar_etiqueta_masiva($_POST['tipsa_gestor_registro'], TIPSA_CODIGO_ETIQUETA);
            echo ($result);
        }

        if ('descargar_etiqueta_a4_bulk' === $this->current_action()) {
            $result = descargar_etiqueta_masiva($_POST['tipsa_gestor_registro'], TIPSA_CODIGO_ETIQUETA_A4);
        }

        if ('borrar_envio_bulk' === $this->current_action()) {
            foreach ($_POST['tipsa_gestor_registro'] as $item) {
                $result = $this->prop_e_comm->borrarPedidoTipsa($item);
            }
        }

        if ('borrar_etiqueta_bulk' === $this->current_action()) {
            foreach ($_POST['tipsa_gestor_registro'] as $item) {
                $this->prop_e_comm->borrarEtiquetaTipsa($item);
            }
        }
    }

    function custom_bulk_admin_notices()
    {
        echo 'Hello.';
    }

    function prepare_items($busqueda = '')
    {
        $table_name = $this->prop_wpdb->prefix . 'tipsa_carrier';
        $columns = $this->get_columns();
        $hidden = array();
        $sortable = $this->get_sortable_columns();
        $this->_column_headers = array($columns, $hidden, $sortable);
        $this->process_bulk_action();

        $paged = isset($_REQUEST['paged']) ? max(0, intval($_REQUEST['paged']) - 1) : 0;
        $orderby = (isset($_REQUEST['orderby']) && in_array($_REQUEST['orderby'], array_keys($this->get_sortable_columns()))) ? $_REQUEST['orderby'] : 'ID';
        $order = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('ASC', 'DESC'))) ? $_REQUEST['order'] : 'DESC';

        $sql = "SELECT * "
            . "FROM ( "
            . "SELECT p.ID, t.*, IF(t.`estado_envio` = 'true', CONCAT(t.`codage_cargo`,' ',t.`codage_ori`,' ',t.`num_albaran`), t.`num_albaran`)  AS `num_envio`, "
            . "max( CASE WHEN pm.meta_key = '_payment_method_title' and p.`ID` = pm.post_id THEN pm.meta_value END ) AS `metodo_pago`, "
            . "max( CASE WHEN pm.meta_key = '_order_number' and p.`ID` = pm.post_id THEN pm.meta_value END ) AS `order_number`, "
            . "p.`post_date` "
            . "FROM $table_name AS t "
            . "RIGHT JOIN `" . $this->prop_wpdb->prefix . "posts` AS p ON p.`ID` = t.`id_envio_order` AND p.`post_type` = 'shop_order' "
            . "LEFT JOIN `" . $this->prop_wpdb->prefix . "postmeta` pm ON pm.post_id = p.ID "
            . "WHERE ( p.`post_status` != 'auto-draft' AND p.`post_type` = 'shop_order' AND p.`post_type` = 'shop_order' )  "
            . "GROUP BY p.ID "
            . ") AS dataset "
            . "WHERE dataset.`metodo_pago` LIKE '%$busqueda%' "
            . "OR dataset.`ID` like '%$busqueda%' "
            . "OR dataset.`id_envio` like '%$busqueda%' "
            . "OR dataset.`id_envio_order` like '%$busqueda%' "
            . "OR dataset.`num_albaran` like '%$busqueda%' "
            . "OR dataset.`fecha` like '%$busqueda%' "
            . "OR dataset.`metodo_pago` like '%$busqueda%' "
            . "OR dataset.`num_envio` like '%$busqueda%' "
            . "ORDER BY dataset.`$orderby` $order "
            . "LIMIT %d OFFSET %d";

        $per_page = $this->get_items_per_page('tipsa_orders_per_page', 10);
        $this->users_data = $this->prop_wpdb->get_results($this->prop_wpdb->prepare($sql, $per_page, $paged), ARRAY_A);
        $current_page = $this->get_pagenum();
        $total_items = count($this->users_data);
        $this->users_data = array_slice($this->users_data, (($current_page - 1) * $per_page), $per_page);
        $this->set_pagination_args(array(
            'total_items' => $total_items, // total number of items
            'per_page'    => $per_page // items to show on a page
        ));

        $this->set_pagination_args(array(
            'total_items'   => $total_items,
            'per_page'      => $per_page,
            'total_pages'   => ceil($total_items / $per_page),
        ));

        $this->items = $this->users_data;
    }
}
