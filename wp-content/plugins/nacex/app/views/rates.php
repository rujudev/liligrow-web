<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :
    ?>

    <?php include_once(dirname(__FILE__) . '/rates_event_handlers.php'); ?>

    <div style="margin-top: 20px; margin-right: 20px;">

        <script src="https://cdn.jsdelivr.net/npm/gasparesganga-jquery-loading-overlay@2.1.6/dist/loadingoverlay.min.js"></script>

        <div>
            <h1 style="display: inline-block"><?php echo __('Rates by zone and weight', 'nacex') ?></h1>
            <a style="display: inline-block; float: right"
               href="<?php echo esc_url(admin_url('admin.php?page=nacex')) ?>"><?php echo __('Return to Nacex module configuration', 'nacex') ?></a>
        </div>

        <?php
        if (empty(WC_Shipping_Zones::get_zones())) { ?>
            <p><?php echo __('No shipping zone exist. You can create one', 'nacex') ?> <a
                        href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=shipping')) ?>"><?php echo __('here', 'nacex') ?></a>.
            </p>
            <?php
        } else {
            include_once(dirname(__FILE__) . '/rates_nacex.php');
        }
        ?>

    </div>

<?php endif; ?>