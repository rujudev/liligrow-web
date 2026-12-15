<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    $ncx_logo100url = plugins_url('/../../images/nacex_200.png', __FILE__);
//$ruta_log = plugin_dir_path("/../../log/", __FILE__);
    $ruta_log = ABSPATH . 'wp-content/plugins/nacex/log/';
    ?>

    <?php include_once(dirname(__FILE__) . '/logs_nacex.php'); ?>
    <?php include_once(dirname(__FILE__) . '/logs_event_handlers.php'); ?>

    <html>
    <head>
        <title><?php echo __('Nacex Logs', 'nacex') ?></title>

        <!-- Stylesheet -->
        <link rel="stylesheet" type="text/css"
              href="<?php echo plugins_url('/public/css/nacex_logs.css', __FILE__); ?>"/>

        <!-- Validation scripts -->
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

        <script src="https://cdn.jsdelivr.net/npm/gasparesganga-jquery-loading-overlay@2.1.6/dist/loadingoverlay.min.js"></script>
    </head>
    <body>

    <div id="ncx_logs_container">

        <table id="ncx_logs_title_table">
            <tr>
                <td align="center">
                    <a target="_blank" title="<?php echo __('Go to Nacex web', 'nacex') ?>" href="https://www.nacex.es">
                        <img src="<?php echo $ncx_logo100url ?>" alt="<?php echo __('Nacex logo', 'nacex') ?>"/>
                    </a>
                </td>
            </tr>
            <tr>
                <td align="center"><h1><?php echo __('See Nacex logs', 'nacex') ?></h1></td>
            </tr>

        </table>


        <div class="botonborrartodo">

            <input type="button" id="deleteall" class="button button-primary button-nacex deletetodo"
                   value="<?php echo __('Remove all', 'nacex') ?>" onclick="javascript:deleteall()">

        </div>


    </div>

    <div class="filelogs">

        <?php
        $prueba = new NacexLogs ();
        $prueba->obtener_estructura_directorios();
        ?>

    </div>

    </body>
    </html>

<?php endif; ?>