<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Version
{

    public static function get_wp_version()
    {
        global $wp_version;
        return $wp_version;
    }

    public static function get_wc_version()
    {
        global $woocommerce;
        return $woocommerce->version;
    }

    public static function get_ncx_version()
    {
        $ncx = get_plugin_data(dirname(__FILE__) . '/../../nacex.php', false);
        return $ncx['Version'];
    }

}
