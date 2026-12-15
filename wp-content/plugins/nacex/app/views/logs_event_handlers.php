<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/../utils/service_factory.php');
    require_once(dirname(__FILE__) . '/../controllers/logs_controller.php');

    $nacex_logs_controller = &ServiceFactory::get_instance()->get(NacexLogsController::class);
    ?>

    <script type="text/javascript">
        function verlog(id) {
            var _url = "<?php echo plugins_url('/nacex/log/'); ?>" + id;
            window.open(_url, '_blank');
        }

        function deletelog(id) {
            var _url = '<?php echo esc_url(admin_url('admin-ajax.php')) ?>';
            if (confirm("<?php echo __('Are you sure you want to delete the file', 'nacex') ?> " + id + "?")) {
                jQuery.ajax({
                    type: "POST",
                    url: _url,
                    data: {
                        action: 'nacex_delete_log',
                        fichero: id
                    },
                    beforeSend: function () {
                        console.log('Sending nacex_delete_log');
                    },
                    success: function () {
                        alert("<?php echo __('File', 'nacex') ?> " + id + " <?php echo __('deteted successfully', 'nacex') ?>");
                        location.reload();
                    },
                    fail: function () {
                        console.log('Fail nacex_delete_log');
                        window.location.reload(false);

                    }
                });
            }
            //location.reload();
        }

        function deleteall() {
            var _url = '<?php echo esc_url(admin_url('admin-ajax.php')) ?>';
            if (confirm("<?php echo __('Are you sure you want to delete all log files?', 'nacex') ?>")) {
                jQuery.ajax({
                    type: "POST",
                    url: _url,
                    data: {
                        action: 'nacex_delete_all'
                    },
                    beforeSend: function () {
                        console.log('Sending nacex_delete_log');
                    },
                    success: function () {
                        alert("<?php echo __('Files removed successfully', 'nacex') ?>.");
                        location.reload();
                    }
                });
            }
            //location.reload();
        }

        jQuery(document).ready(function () {
            //setBulkActionButton();
        });
    </script>

<?php endif; ?>