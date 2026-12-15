<?php 

//if uninstall not called from WordPress exit
if (!defined('WP_UNINSTALL_PLUGIN') || !current_user_can('activate_plugins'))
    exit();

global $wpdb;
require_once dirname(__FILE__) . '/conex.php';

function uninstallTipsa($settings) {
    global $wpdb;

    if (get_option('eliminar_datos', $defaults['eliminar_datos'])) {
        $tabla = $wpdb->prefix . TIPSA_PLUGIN_TABLE;
        $tabla2 = $wpdb->prefix . TIPSA_PICKUP_TABLE;
        $wpdb->query("DROP TABLE IF EXISTS $tabla, $tabla2");
		$file = __DIR__ . '/datos.txt';
		file_put_contents($file, 'Esta borrando la tabla?: ' . PHP_EOL);

        if (is_dir(TIPSA_UPLOADS))
            rmdir(TIPSA_UPLOADS);

        foreach ($tipsa_carrier_settings as $name)
            unregister_setting(TIPSA_PLUGIN_OPTIONS, $name);

        $term = get_term_by('name', 'sended', 'shop_order_status');
        if ($term)
            wp_delete_term($term->term_id, 'shop_order_status');
    }
}

if (is_multisite()) {

    $blog_ids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->blogs}");
    $original_blog_id = get_current_blog_id();

    foreach ($blog_ids as $blog_id) {
        switch_to_blog($blog_id);
        uninstallTipsa($settings);
    }

    switch_to_blog($original_blog_id);
} else
    uninstallTipsa($settings);

/* FIN DE DESINSTALACI�N */