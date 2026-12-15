<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    if (!class_exists('NCX_List_Table')) {
        require_once(dirname(__FILE__) . '/ncx_list_table.php');
    }

    class NacexMasivosListTable extends NCX_List_Table
    {

        const SENT = 'sent';
        const NOT_SENT = 'not_sent';
        const CANCELLED = 'cancelled';

        private $dao;
        private $nws;

        function __construct()
        {
            global $status, $page;

            //Set parent defaults
            parent::__construct(array(
                'singular' => 'expedition',
                'plural' => 'expeditions',
                'ajax' => true
            ));

            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
            require_once(dirname(__FILE__) . '/../models/expedition.php');

            $this->dao = &ServiceFactory::get_instance()->get(ExpeditionDAO::class);
            $this->nws = &ServiceFactory::get_instance()->get(NacexWebService::class);
        }

        function column_default($item, $column_name)
        {
            switch ($column_name) {
                case 'id':
                case 'estado':
                case 'fecha':
                case 'customer':
                case 'email':
                case 'telf':
                case 'ref':
                case 'ag_num':
                case 'trans':
                case 'serv':
                case 'estado_exp':
                    return $item[$column_name];
                default:
                    return print_r($item, true); //Show the whole array for troubleshooting purposes
            }
        }

        function column_cb($item)
        {
            return $item['estado_exp'] === self::CANCELLED ? '' :
                sprintf(
                    '<input type="checkbox" name="%1$s[]" value="%2$s" />',
                    /*$1%s*/ $this->_args['singular'],
                    /*$2%s*/ $item['id']);
        }

        function column_fecha($item)
        {
            return wc_format_datetime($item['fecha'], 'd-m-Y H:i:s');
        }

        function column_estado($item)
        {
            $status_title = $item['estado_title'];
            $status = $item['estado'];
            return "<span class='ncx_marker ncx_$status'>$status_title</span>";
        }

        function column_serv($item)
        {
            $serv = $item['serv'];
            $serv_name = $item['serv_name'];
            return $serv ? "<span class='ncx_marker ncx_$serv'>$serv_name</span>" : "";
        }

        function column_id($item)
        {
            $id = $item['id'];
            $url = esc_url(admin_url("post.php?post=$id&action=edit"));
            return "<a href='$url'>$id</a>";
        }

        function column_trans($item)
        {
            if ($item['serv'] === 'std' || $item['serv'] === 'shop' || $item['serv'] === 'int') {
                $trans = $item['trans'];
                $serv_id = $item['serv_id'];
                $url = esc_url(admin_url("admin.php?page=wc-settings&tab=shipping&section=$serv_id"));
                return "<a href='$url'>$trans</a>";
            } else {
                return $item['trans'];
            }
        }

        function column_estado_exp($item)
        {
            $estado_exp = $item['estado_exp'];

            switch ($estado_exp) {
                case self::SENT:
                    $url_sent_img = plugins_url('/../../images/sent.png', __FILE__);
                    break;
                case self::CANCELLED:
                    $url_sent_img = plugins_url('/../../images/cancelled.png', __FILE__);
                    break;
                default:
                    $url_sent_img = plugins_url('/../../images/nosent.png', __FILE__);
                    break;
            }
            return "<img src='$url_sent_img'/>";
        }

        function get_columns()
        {
            $columns = array(
                'cb' => '<input type="checkbox" />',
                'id' => 'ID',
                'estado' => __('Status', 'nacex'),
                'fecha' => __('Date', 'nacex'),
                'customer' => __('Customer', 'nacex'),
                'email' => __('Email', 'nacex'),
                'telf' => __('Phone', 'nacex'),
                'ref' => __('Nacex Ref.', 'nacex'),
                'ag_num' => __('Agency/Number', 'nacex'),
                'trans' => __('Carrier', 'nacex'),
                'serv' => __('Service', 'nacex'),
                'estado_exp' => __('Exp. status', 'nacex')
            );
            return $columns;
        }

        function get_bulk_actions()
        {
            $actions = array(
                'generate' => __('Generate Expeditions', 'nacex'),
                'print' => __('Print labels', 'nacex')
            );
            return $actions;
        }

        function get_sortable_columns()
        {
            $sortable_columns = array(
                'id' => array('id', false),
                'estado' => array('estado', false),
                'fecha' => array('fecha', false),
                'customer' => array('customer', false),
                'email' => array('email', false),
                'telf' => array('telf', false),
                'ref' => array('ref', false),
                'ag_num' => array('ag_num', false),
                'trans' => array('trans', false),
                'serv' => array('serv', false),
                'estado_exp' => array('estado_exp', false)
            );
            return $sortable_columns;
        }

        function prepare_items($date_ini = null, $date_end = null, $status = null,
                               $shipping_methods = null)
        {

            // check if a search was performed.
            $user_search_key = isset($_REQUEST['s']) ? wp_unslash(trim($_REQUEST['s'])) : '';

            $this->_column_headers = $this->get_column_info();

            $db_data = $this->get_db_data();

            $orders = wc_get_orders(array('posts_per_page' => -1));
            $this->filter_orders($orders, $date_ini, $date_end, $status, $shipping_methods);

            $ncx_exp = $this->parse_db_nacex_data($db_data);
            $data = $this->parse_orders_data($orders, $ncx_exp);

            // Sorting
            usort($data, array(&$this, 'sort_data'));

            // Paging
            $per_page = $this->get_items_per_page('orders_per_page', 10);
            $current_page = $this->get_pagenum();
            $total_items = count($data);
            $this->set_pagination_args(array(
                    'total_items' => $total_items,
                    'per_page' => $per_page,
                    'total_pages' => ceil($total_items / $per_page)
                )
            );

            $data = array_slice($data, (($current_page - 1) * $per_page), $per_page);

            $this->items = $data;
        }

        public function sort_data($a, $b)
        {
            // If no sort, default to title
            $orderby = (!empty($_GET['orderby'])) ? $_GET['orderby'] : 'id';
            // If no order, default to asc
            $order = (!empty($_GET['order'])) ? $_GET['order'] : 'desc';
            // Determine sort order
            $result = $this->compare_columns($orderby, $a, $b);
            // Send final sort direction to usort
            return ($order === 'asc') ? $result : -$result;
        }

        private function compare_columns($column_name, $a, $b)
        {
            switch ($column_name) {
                case 'id':
                    return intval($a[$column_name]) - intval($b[$column_name]);
                case 'fecha':
                    if ($a[$column_name] < $b[$column_name]) {
                        return -1;
                    } else if ($a[$column_name] > $b[$column_name]) {
                        return 1;
                    }
                    return 0;
                case 'estado':
                    return strcmp($a['estado_title'], $b['estado_title']);
                case 'serv':
                    return strcmp($a['serv_name'], $b['serv_name']);
                case 'customer':
                case 'email':
                case 'telf':
                case 'ref':
                case 'ag_num':
                case 'trans':
                case 'estado_exp':
                    return strcmp($a[$column_name], $b[$column_name]);
                default:
                    return 0;
            }
        }

        private function filter_orders(&$o, $di, $de, $st, $sm)
        {
            $o = array_filter($o, function ($order) use ($di, $de, $st, $sm) {
                $order_shipping_method = $order->get_items('shipping');
                foreach ($order_shipping_method as $item) {
                    if (strpos($item->get_method_id(), ':')) {
                        $order_shipping_method_id = explode(":", $item->get_method_id(), 2)[0];
                    } else {
                        $order_shipping_method_id = $item->get_method_id();
                    }
                }

                $st = str_replace('wc-', '', $st);

                $filter_date_ini = $di ? $order->get_date_created() >= $di : true;
                $filter_date_end = $de ? $order->get_date_created() <= $de : true;
                $filter_status = ($st && $st !== 'cualquiera') ? $order->get_status() === $st : true;
                $filter_shipping_methods = is_array($sm) ? in_array($order_shipping_method_id, $sm) : false;

                return $filter_date_ini && $filter_date_end && $filter_status
                    && $filter_shipping_methods;
            });
        }

        private function get_db_data()
        {
            $db_data = $this->dao->select_all();
            return $db_data;
        }

        private function parse_db_nacex_data($db_data)
        {
            $data = array();
            foreach ($db_data as $exp) {
                $data[$exp->getId_envio_order()] = array(
                    'ag_num' => $exp->getAg_cod_num_exp(),
                    'ref' => $exp->getRef(),
                    'exp_cod' => $exp->getExp_cod()
                );
            }
            return $data;
        }

        private function parse_orders_data(&$orders, $expeditions)
        {
            $data = array();
            foreach ($orders as $order) {
                $order_shipping_method = $order->get_items('shipping');
                foreach ($order_shipping_method as $item) {
                    $order_shipping_method_id = $item->get_method_id();
                }

                $serv = NacexCarrier::nacex_carrier_type($order_shipping_method_id);
                $serv_name = '';
                if ($serv === 'std') {
                    $serv_name = __('Standard', 'nacex');
                } else if ($serv === 'shop') {
                    $serv_name = 'NacexShop';
                } else if ($serv === 'int') {
                    $serv_name = __('International', 'nacex');
                }

                $exp = $expeditions[$order->get_id()];
                $tipo_estado = self::NOT_SENT;
                if ($exp) {
                    if ($exp['exp_cod']) {
                        $response = $this->nws->get_estado_expedicion($exp['exp_cod']);
                        if ($response[0]->__toString() !== 'ERROR') {
                            $estado_cod = $response[5]->__toString();
                            if ($estado_cod === '9') {
                                $tipo_estado = self::CANCELLED;
                            } else {
                                $tipo_estado = self::SENT;
                            }
                        }
                    }
                }

                $data[] = array(
                    'id' => $order->get_id(),
                    'estado' => $order->get_status(),
                    'estado_title' => wc_get_order_status_name($order->get_status()),
                    'fecha' => $order->get_date_created(),
                    'customer' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                    'email' => $order->get_billing_email(),
                    'telf' => $order->get_billing_phone(),
                    'ref' => $exp ? $exp['ref'] : null,
                    'ag_num' => $exp ? $exp['ag_num'] : null,
                    'trans' => $order->get_shipping_method(),
                    'serv' => $serv,
                    'serv_name' => $serv_name,
                    'serv_id' => $order_shipping_method_id,
                    'estado_exp' => $tipo_estado,
                    'exp_cod' => $exp ? $exp['exp_cod'] : null
                );
            }
            return $data;
        }

        function no_items()
        {
            echo __('No expeditions found', 'nacex');
        }
    }

endif;