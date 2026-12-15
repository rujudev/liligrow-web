<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/rates_list_table.php');

    class RatesNacexStandardListTable extends RatesListTable
    {

        protected function get_db_data()
        {
            $db_data = $this->dao->select_all();
            return $db_data;
        }

    }

endif;