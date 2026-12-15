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

    abstract class RatesListTable extends NCX_List_Table
    {

        protected $dao;

        function __construct()
        {
            global $status, $page;

            //Set parent defaults
            parent::__construct(array(
                'singular' => 'rate',
                'plural' => 'rates',
                'ajax' => true
            ));

            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../models/rate_dao.php');
            require_once(dirname(__FILE__) . '/../models/rate.php');
            require_once(dirname(__FILE__) . '/../utils/constants_holder.php');

            $this->dao = &ServiceFactory::get_instance()->get(RateDAO::class);
        }

        /** INFO: ANTONIO FERNANDEZ - 06/09/2019: Añadimos la columna metodo para que la pinte en la pagina */
        function column_default($item, $column_name)
        {
            switch ($column_name) {
                case 'zona':
                case 'peso':
                case 'importe':
                case 'metodo':
                case 'zona_id':
                    return $item[$column_name];
                default:
                    return print_r($item, true); //Show the whole array for troubleshooting purposes
            }
        }

        /** INFO: ANTONIO FERNANDEZ - 07/09/2019: Añadimos la variable metodo y la añadimos para que la envie en el GET*/

        function column_zona($item)
        {
            $id_row = $item['id_row'];
            $id_db = $item['id'];
            $id_method = $item['metodo'];

            $actions = array(
                'edit' => sprintf('<a id="nacex_edit_rate_%1$s" href="javascript:editRate(%1$s, \'%2$s\', \'%3$s\')">' . __('Edit', 'nacex') . '</a>', $id_row, $item['zona_id'], $id_method),
                'delete' => sprintf('<a id="nacex_delete_rate_%1$s" href="javascript:deleteRate(%1$s)">' . __('Delete', 'nacex') . '</a>', $id_row),
            );

            $zona_name = $item['zona_id'];
            $zona_id = $item['zona_id'];
            $zone_url = esc_url(admin_url("admin.php?page=wc-settings&tab=shipping&zone_id=$zona_id"));
            $content = "<a href='$zone_url' id='nacex_zona_text_rate_$id_row'>$zona_name</a>";

            $hidden = "<input id='nacex_zona_rate_db_$id_row' name='nacex_zona_rate_db_$id_row' type='hidden' value='$id_db' />";

            return sprintf('%1$s %2$s %3$s',
                /*$1%s*/ $hidden,
                /*$2%s*/ $content,
                /*$3%s*/ $this->row_actions($actions)
            );
        }

        /** INFO: ANTONIO FERNANDEZ - 03/09/2019: Pintamos la casilla para insertar el dato metodo y que al mostrar la pagina
         * nos devuelva el servicio y no el ID*/
        function column_metodo($item)
        {
            $id_row = $item['id_row'];
            $metodo = $item['metodo'];
            if (array_key_exists($metodo, ConstantsHolder::getServiciosNacex())) {
                $nombre_metodo = ConstantsHolder::getServiciosNacex()[$metodo]['nombre'];
            }
            if (array_key_exists($metodo, ConstantsHolder::getServiciosNacexShop())) {
                $nombre_metodo = ConstantsHolder::getServiciosNacexShop()[$metodo]['nombre'];
            }
            if (array_key_exists($metodo, ConstantsHolder::getServiciosNacexInt())) {
                $nombre_metodo = ConstantsHolder::getServiciosNacexInt()[$metodo]['nombre'];
            }

            return "<span id='nacex_metodo_text_rate_$id_row'>$nombre_metodo</span>";
        }

        function column_peso($item)
        {
            $id_row = $item['id_row'];
            $peso = $item['peso'];
            return "<span id='nacex_peso_text_rate_$id_row'>$peso</span>";
        }

        function column_importe($item)
        {
            $id_row = $item['id_row'];
            $importe = $item['importe'];
            return "<span id='nacex_importe_text_rate_$id_row'>$importe</span>";
        }

        function column_cb($item)
        {
            return sprintf(
                '<input type="checkbox" name="%1$s[]" value="%2$s" />',
                /*$1%s*/ $this->_args['singular'],
                /*$2%s*/ $item['id_row']
            );
        }

        /** INFO: ANTONIO FERNANDEZ - 03/09/2019: Pintamos la columna metodo */

        function get_columns()
        {
            $columns = array(
                'cb' => '<input type="checkbox" />',
                'zona' => __('Zone', 'nacex'),
                'metodo' => __('Method', 'nacex'),
                'peso' => __('Weight (kg) - To', 'nacex'),
                'importe' => __('Cost', 'nacex') . ' (€)'
            );
            return $columns;
        }

        function get_sortable_columns()
        {
            $sortable_columns = array(
                'zona' => array('zona', false),
                'metodo' => array('metodo', false),
                'peso' => array('peso', false),
                'importe' => array('importe', false)
            );
            return $sortable_columns;
        }

        function get_hidden_columns()
        {
            $hidden_columns = array(
                'zona_id' => 'Zona ID'
            );
            return $hidden_columns;
        }

        function get_bulk_actions()
        {
            $actions = array(
                'delete' => __('Delete', 'nacex')
            );
            return $actions;
        }

        public function prepare_items()
        {
            $columns = $this->get_columns();
            $hidden = $this->get_hidden_columns();
            $sortable = $this->get_sortable_columns();

            $this->_column_headers = array($columns, $hidden, $sortable);

            $db_data = $this->get_db_data();
            $data = $this->parse_db_data($db_data);

            function usort_reorder($a, $b)
            {
                $orderby = (!empty($_REQUEST['orderby'])) ? $_REQUEST['orderby'] : 'zona'; //If no sort, default to title
                $order = (!empty($_REQUEST['order'])) ? $_REQUEST['order'] : 'asc'; //If no order, default to asc
                $result = gettype($a[$orderby]) === 'string' ? strcmp($a[$orderby], $b[$orderby]) : $a[$orderby] - $b[$orderby]; //Determine sort order
                return ($order === 'asc') ? $result : -$result; //Send final sort direction to usort
            }

            usort($data, 'usort_reorder');

            $per_page = $this->get_items_per_page('rates_per_page', 10);
            $current_page = $this->get_pagenum();

            $total_items = count($data);

            $data = array_slice($data, (($current_page - 1) * $per_page), $per_page);

            $this->items = $data;

            $this->set_pagination_args(array(
                'total_items' => $total_items,                  //WE have to calculate the total number of items
                'per_page' => $per_page,                     //WE have to determine how many items to show on a page
                'total_pages' => ceil($total_items / $per_page)   //WE have to calculate the total number of pages
            ));
        }

        function no_items()
        {
            echo __('Could not find any rate', 'nacex');
        }

        private function parse_db_data($db_data)
        {
            $data = array();
            $i = 0;
            foreach ($db_data as $rate) {
                $data[$i] = array(
                    'id' => $rate->get_id(),
                    // Con esta función daba error de BBDD porque coge el nombre de la zona como ID
                    //'zona' => $this->dao->get_zone_name($rate->get_zona_id()),
                    'zona' => $rate->get_zona_id(),
                    'zona_id' => $rate->get_zona_id(),
                    'metodo' => $rate->get_tip_serv(),
                    'peso' => $rate->get_peso(),
                    'importe' => $rate->get_importe(),
                    'id_row' => $i
                );
                $i += 1;
            }
            return $data;
        }

        protected abstract function get_db_data();
    }

endif;