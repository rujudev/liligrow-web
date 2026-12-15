<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    $ncx_action = filter_input(INPUT_GET, 'action');
    $ncx_action2 = filter_input(INPUT_GET, 'action2');

    require_once(dirname(__FILE__) . '/../models/nacex_carrier.php');

    $ncx_generate_exp_page = $ncx_action === 'generate' || $ncx_action2 === 'generate';

    $ncx_logo100url = plugins_url('/../../images/nacex_200.png', __FILE__);

    ?>

    <html>
    <head>
        <title><?php echo __('Unitary search', 'nacex') ?></title>

        <!-- Validation scripts -->
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

        <!-- Stylesheet -->
        <link rel="stylesheet" type="text/css"
              href="<?php echo plugins_url('/public/css/nacex_masivos.css', __FILE__); ?>"/>
        <script src="<?php echo plugins_url('/public/js/nacex_unitario_event_handlers.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/public/js/Nacex_Constants.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/public/js/Nacex_MiscLibrary.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/public/js/Nacex_MessagesandLogs.js', __FILE__); ?>"></script>
        <script src="https://cdn.jsdelivr.net/npm/gasparesganga-jquery-loading-overlay@2.1.6/dist/loadingoverlay.min.js"></script>
    </head>
    <body>

    <div id="ncx_masivos_container">

        <table id="ncx_masivos_title_table">
            <tr>
                <td align="center">
                    <a target="_blank" title="<?php echo __('Go to Nacex web', 'nacex') ?>" href="https://www.nacex.es">
                        <img src="<?php echo $ncx_logo100url ?>" alt="<?php echo __('Nacex logo', 'nacex') ?>"/>
                    </a>
                </td>
            </tr>
            <tr>
                <td align="center"><h1><?php echo __('Unitary generation of shipments', 'nacex') ?></h1></td>
            </tr>

        </table>

        <?php
        include_once(dirname(__FILE__) . '/nacex_unitario_search.php');
        ?>

    </div>

    </body>
    </html>

<?php endif; ?>