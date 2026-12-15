<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    $ncx_config_serv = filter_input(INPUT_GET, 'ncx_serv');
    if ($ncx_config_serv === 'std' || $ncx_config_serv === 'shop' || $ncx_config_serv === 'int') {
        include_once dirname(__FILE__) . '/rates.php';
    } else {
        include_once dirname(__FILE__) . '/configuration.php';
    }

endif;