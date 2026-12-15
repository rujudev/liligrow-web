<?php
/** DANIEL BARREIRO: 28082019 */
require_once(dirname(__FILE__) . '/../models/rate_dao.php');
/** /DANIEL BARREIRO: 28082019 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/../controllers/rates_nacex_list_table.php');

    $nacex_std_list_table = new RatesNacexStandardListTable();
    $nacex_std_list_table->prepare_items();

    /** DANIEL BARREIRO: 28082019 Añade la parte de importación CSV*/
    require_once(dirname(__FILE__) . '/../utils/csv_reader.php');
    $csv_reader = new CSVReader();
    /** /DANIEL BARREIRO: 28082019 */
    ?>

    <script type="text/javascript">
        /** INFO: ANTONIO FERNÁNDEZ - 06/09/2019: Modificamos la funcion para que envie el metodo de envio, y comprobamos
         si el peso es 0*/
        function saveRate(row) {
            jQuery.LoadingOverlay("show");

            var zona_sel = jQuery('#nacex_zona_rate_' + row + ' option:selected');
            var metodo_sel = jQuery('#nacex_metodo_rate_' + row + ' option:selected');
            var peso = jQuery('#nacex_peso_rate_' + row);
            var importe = jQuery('#nacex_importe_rate_' + row);

            var url = '<?php echo esc_url(admin_url('admin-ajax.php')) ?>';

            if (peso.val() != 0) {
                jQuery.ajax({
                    type: "POST",
                    url: url,
                    data: {
                        action: 'nacex_save_rate',
                        zona: zona_sel.val(),
                        peso: peso.val(),
                        importe: importe.val(),
                        tip_serv: metodo_sel.val()
                    },
                    beforeSend: function () {
                        console.log('Sending SaveRate');
                    },
                    success: function (data) {
                        if (data.status === 'success') {
                            removeNewRate(row);
                            refreshTable('<?php echo __('Rate created successfully!', 'nacex') ?>', 'SUCCESS');
                        } else if (data.status === 'error') {
                            showNoticeRate('<?php echo __('Error creating rate: already exists a rate with same zone and weight', 'nacex') ?>', 'ERROR')
                            jQuery.LoadingOverlay("hide");
                        }
                    }
                });
            } else {
                showNoticeRate('<?php echo __('Error creating rate: weight cannot be equal 0', 'nacex') ?>', 'ERROR');
                jQuery.LoadingOverlay("hide");
            }
            //jQuery.LoadingOverlay("hide");
        }

        function refreshTable(notice_msg = '', notice_type = '') {
            //jQuery.LoadingOverlay("show");
            var url = '<?php echo esc_url(admin_url('admin-ajax.php')) ?>';

            jQuery.ajax({
                type: "POST",
                url: url,
                data: {
                    action: 'nacex_refresh_rates_table_std'
                },
                beforeSend: function () {
                    console.log('Sending RefreshTable');
                },
                success: function (data) {
                    document.getElementById('list_table_container').innerHTML = data.slice(0, -1);
                    //var valid = data.charAt(data.length - 1);
                    //showNoticeInvalidItems(valid === '0');
                    if (notice_msg !== '') {
                        showNoticeRate(notice_msg, notice_type);
                    }
                    setBulkActionButton();
                }
            });
            //jQuery.LoadingOverlay("hide");
        }
    </script>

    <div id="notice_container" style="margin-left: 0px;"></div>
    <div id="invalid_items_notice_container" style="margin-left: 0px;"></div>

    <?php
    /** DANIEL BARREIRO: 28082019 */
    $csv_reader->show_import_notice('std');
    /** /DANIEL BARREIRO: 28082019 */

    /** INFO: ANTONIO FERNANDEZ - 25/11/2019: Añadimos etiquetas con los informes de inserción de tarifas por csv */
    if (isset($_POST["submit"])) {
        $_array_respuesta = $csv_reader->import_csv_data('std', RateDAO::MAIN_TABLE);
        $ok = 0;
        $error = 0;
        if (empty($_array_respuesta)) {
            echo '<script type="text/javascript">refreshTable(__("File is empty or is not selected"), "ERROR");</script>';
        } else {
            echo '<h2 style="color: #ff5000">' . __("Result per line", 'nacex') . '</h2>';
            foreach ($_array_respuesta as $key => $item) {
                switch ($item):
                    case $item == 'ZoneError':
                        echo '<div id="' . $key . '" class="notice notice-error is-dismissible" style="margin-left: 0px">
                                <p>' . __("Error in", 'nacex') . ' ' . $key . ': ' . __("wrong Nacex zone", 'nacex') . '</p>
                              </div>';
                        $error++;
                        break;
                    case $item == 'ServError':
                        echo '<div id="' . $key . '" class="notice notice-error is-dismissible" style="margin-left: 0px">
                                <p>' . __("Error in", 'nacex') . ' ' . $key . ': ' . __("wrong Nacex service", 'nacex') . '</p>
                              </div>';
                        $error++;
                        break;
                    case $item == 'PesoError':
                        echo '<div id="' . $key . '" class="notice notice-error is-dismissible" style="margin-left: 0px">
                                <p>' . __("Error in", 'nacex') . ' ' . $key . ': ' . __("weight value is not numeric", 'nacex') . '</p>
                              </div>';
                        $error++;
                        break;
                    case $item == 'ImpError':
                        echo '<div id="' . $key . '" class="notice notice-error is-dismissible" style="margin-left: 0px">
                                <p>' . __("Error in", 'nacex') . ' ' . $key . ': ' . __("amount value is not numeric", 'nacex') . '</p>
                              </div>';
                        $error++;
                        break;
                    default:
                        echo '<div id="' . $key . '" class="notice notice-success is-dismissible" style="margin-left: 0px">
                                <p> ' . $key . ' : ' . __("Inserted successfully", 'nacex') . '</p>
                              </div>';
                        $ok++;
                endswitch;
            }
            echo '<h2 style="color: #ff5000">' . __("Total results", 'nacex') . '</h2>';
            echo '<div id="total_ok" class="notice notice-success is-dismissible" style="margin-left: 0px; display: flex; flex-direction: row">
                                <p style="font-weight: bold"> ' . __("OK LINES", 'nacex') . ':  </p><p style="color:green; font-weight: bold ">' . $ok . '</p>
                              </div>';
            echo '<div id="total_error" class="notice notice-error is-dismissible" style="margin-left: 0px; display: flex; flex-direction: row">
                                <p style="font-weight: bold">' . __("ERROR LINES", 'nacex') . ':  </p><p style="color:red; font-weight: bold"> ' . $error . '</p>
                              </div>';
        }
        echo '<script type="text/javascript">refreshTable();</script>';
    }

    ?>

    <h2><?php echo __("Nacex services", 'nacex') ?></h2>

    <input type="button" class="button button-primary" value="<?php echo __('Add', 'nacex') ?>"
           onclick="javascript:showNewRate()"
    />

    <div id='list_table_container'>
        <?php $nacex_std_list_table->display() ?>
    </div>

    <?php
    require_once(dirname(__FILE__) . '/../utils/service_factory.php');
    require_once(dirname(__FILE__) . '/../controllers/rates_controller.php');

//$nacex_std_rates_controller = &ServiceFactory::get_instance()->get(RatesController::class);
    /*if (!$nacex_std_rates_controller->are_rates_valid('std')) {
        ?><script type="text/javascript">showNoticeInvalidItems();</script><?php
    }*/

endif;