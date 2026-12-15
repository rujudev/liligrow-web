<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class MenuController
    {

        private $configuration;

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../utils/notice_handler.php');
            require_once(dirname(__FILE__) . '/config_menu.php');
            require_once(dirname(__FILE__) . '/delivery_notes_controller.php');
            /** INFO: ANTONIO FERNANDEZ - 11/09/2019: Añadir menu logs */
            require_once(dirname(__FILE__) . '/../views/logs_nacex.php');
            require_once(dirname(__FILE__) . '/nacex_masivos_controller.php');
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/nacex_masivos_list_table.php');
            require_once(dirname(__FILE__) . '/nacex_web_service.php');

            /** DANIEL BARREIRO: 16102019 **/
            require_once(dirname(__FILE__) . '/feedback_controller.php');
            /** /DANIEL BARREIRO: 16102019 **/

            $this->configuration = &ServiceFactory::get_instance()->get(ConfigMenu::class);

            add_filter('set-screen-option', array($this, 'table_set_option'), 10, 3);
        }

        public function init()
        {
            add_action('admin_menu', array($this, 'add_menus'));

            $this->configuration->init();
        }


        public function add_menus()
        {
            add_menu_page(
                'Nacex',
                'Nacex V' . Version::get_ncx_version(),
                'manage_options',
                'nacex',
                array('ConfigMenu', 'render'),
                '', // icon url
                56
            );

            add_submenu_page(
                'nacex',
                __('Nacex plugin settings', 'nacex'),
                __('Settings', 'nacex'),
                'manage_options',
                'nacex',
                array('ConfigMenu', 'render')
            );

            /** DANIEL BARREIRO: 16102019 **/
            add_submenu_page(
                'nacex',
                __('Nacex customer support form', 'nacex'),
                __('Customer support', 'nacex'),
                'manage_options',
                'nacex_feedback',
                array('FeedbackController', 'render')
            );
            /** /DANIEL BARREIRO: 16102019 **/

            add_submenu_page(
                'nacex',
                __('Delivery notes listing', 'nacex'),
                __('Delivery notes listing', 'nacex'),
                'manage_options',
                'nacex_list_albaranes',
                array('DeliveryNotesController', 'render')
            );

            $masivos_hook = add_submenu_page(
                'nacex',
                __('Massive expeditions', 'nacex'),
                __('Massive expeditions', 'nacex'),
                'manage_options',
                'nacex_masivos',
                array('NacexMasivosController', 'render')
            );

            /** DANIEL BARREIRO: 27082019 **/

            add_submenu_page(
                'nacex',
                __('Unitary search', 'nacex'),
                __('Unitary search', 'nacex'),
                'manage_options',
                'nacex_unitario',
                array('NacexUnitarioController', 'render')
            );

            /** INFO: ANTONIO FERNANDEZ - 11/09/2019: Añadir menu logs */

            add_submenu_page(
                'nacex',
                __('See logs', 'nacex'),
                __('See logs', 'nacex'),
                'manage_options',
                'nacex_logs',
                array('NacexLogs', 'render')
            );

            add_submenu_page(
                'nacex',
                __('Zone management', 'nacex'),
                __('Zone management', 'nacex'),
                'manage_options',
                admin_url('admin.php?page=wc-settings&tab=shipping')
            );

            add_submenu_page(
                'nacex',
                __('Table rate management', 'nacex'),
                __('Table rate management', 'nacex'),
                'manage_options',
                admin_url('admin.php?page=nacex&ncx_serv=std')
            );
        }

        public function add_options_masivos()
        {
            $option = 'per_page';
            $args = array(
                'label' => __('Orders per page', 'nacex'),
                'default' => 10,
                'option' => 'orders_per_page'
            );

            add_screen_option($option, $args);

            $masivos_list_table = new NacexMasivosListTable();
            ServiceFactory::get_instance()->add(NacexMasivosListTable::class, $masivos_list_table);
        }

        public function table_set_option($status, $option, $value)
        {
            if ($option === 'orders_per_page') {
                return $value;
            }

            return $status;
        }
    }

endif;