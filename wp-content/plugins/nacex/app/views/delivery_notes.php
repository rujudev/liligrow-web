<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
    require_once(dirname(__FILE__) . '/../models/expedition.php');
    require_once(dirname(__FILE__) . '/../utils/service_factory.php');
    $expDAO = &ServiceFactory::get_instance()->get(ExpeditionDAO::class);

    $ncx_logo200url = plugins_url('/../../images/nacex_200.png', __FILE__);

// TODAY
    $ncx_today_ini = current_time('Y-m-d\T') . '00:00:00';
    $ncx_today_end = current_time('Y-m-d\T') . '23:59:59';

// YESTERDAY
    $ncx_yesterday = strtotime('-1 day', current_time('timestamp'));
    $ncx_yesterday_ini = date('Y-m-d\T', $ncx_yesterday) . '00:00:00';
    $ncx_yesterday_end = date('Y-m-d\T', $ncx_yesterday) . '23:59:59';

// THIS WEEK
    $ncx_this_week = current_time('timestamp');
    $ncx_this_week_ini = strtotime("last sunday midnight", $ncx_this_week);
    $ncx_this_week_ini = strtotime("+1 day", $ncx_this_week_ini);
    $ncx_this_week_end = strtotime("next sunday", $ncx_this_week_ini);

    $ncx_this_week_ini = date("Y-m-d\T", $ncx_this_week_ini) . '00:00:00';
    $ncx_this_week_end = date('Y-m-d\T', $ncx_this_week_end) . '23:59:59';

// LAST WEEK
    $ncx_last_week = strtotime("-1 week", current_time('timestamp'));
    $ncx_last_week_ini = strtotime("last sunday midnight", $ncx_last_week);
    $ncx_last_week_ini = strtotime("+1 day", $ncx_last_week_ini);
    $ncx_last_week_end = strtotime("next sunday", $ncx_last_week_ini);

    $ncx_last_week_ini = date("Y-m-d\T", $ncx_last_week_ini) . '00:00:00';
    $ncx_last_week_end = date('Y-m-d\T', $ncx_last_week_end) . '23:59:59';

// THIS MONTH
    $ncx_this_month = current_time('timestamp');
    $ncx_this_month_ini = strtotime("first day of this month", $ncx_this_month);
    $ncx_this_month_end = strtotime("last day of this month", $ncx_this_month_ini);

    $ncx_this_month_ini = date("Y-m-d\T", $ncx_this_month_ini) . '00:00:00';
    $ncx_this_month_end = date('Y-m-d\T', $ncx_this_month_end) . '23:59:59';

// Expeditions filtering
    $ncx_req_date_from = filter_input(INPUT_GET, 'ncx_date_from');
    $ncx_req_date_to = filter_input(INPUT_GET, 'ncx_date_to');

    // Problema que hacía que aparecieran expediciones fantasma
    if ($ncx_req_date_from != null) {
        // Cuando el tiempo es 00, no se guarda como 00:00:00 sino como 00:00 y puede que esté generando los problemas de retorno de expediciones
        $ncx_req_date_from = substr_count($ncx_req_date_from, ':') < 2 ? $ncx_req_date_from . ':00' : $ncx_req_date_from;
    } else {
        // Cogemos la fecha de hoy
        $ncx_req_date_from = $ncx_today_ini;
    }

    if ($ncx_req_date_to != null) {
        // Cuando el tiempo es 00, no se guarda como 00:00:00 sino como 00:00 y puede que esté generando los problemas de retorno de expediciones
        $ncx_req_date_to = substr_count($ncx_req_date_to, ':') < 2 ? $ncx_req_date_to . ':00' : $ncx_req_date_to;
    } else {
        // Cogemos la fecha de hoy
        $ncx_req_date_from = $ncx_today_end;
    }


    $ncx_filter_date_from = DateTime::createFromFormat("Y-m-d\TH:i:s", $ncx_req_date_from);
    $ncx_filter_date_to = DateTime::createFromFormat("Y-m-d\TH:i:s", $ncx_req_date_to);
    $ncx_today_desde = DateTime::createFromFormat("Y-m-d\TH:i:s", $ncx_today_ini);
    $ncx_today_hasta = DateTime::createFromFormat("Y-m-d\TH:i:s", $ncx_today_end);

    if ($ncx_req_date_from == null) {
        $ncx_expeditions = $expDAO->select_between_dates($ncx_today_desde, $ncx_today_hasta);
    } else {
        $ncx_expeditions = $expDAO->select_between_dates($ncx_filter_date_from, $ncx_filter_date_to);
    }

// Barcode
//$ncx_barcode_url = "http://www.nacex.es/impCodBarras.do?x=150&y=60&fontsizeB=10&codebar=";
    ?>

    <html>
    <head>
        <title><?php echo __('Documented orders to Nacex', 'nacex') ?></title>

        <!-- Validation scripts -->
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
        <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

        <!-- Event Handlers -->
        <script src="<?php echo plugins_url('/public/js/delivery_notes_event_handlers.js', __FILE__); ?>"></script>

        <!-- Stylesheet -->
        <link rel="stylesheet" type="text/css"
              href="<?php echo plugins_url('/public/css/delivery_notes.css', __FILE__); ?>">

        <!-- barCode library -->
        <script src="<?php echo plugins_url('/../../lib/jquery-barcode/jquery-barcode.js', __FILE__); ?>"></script>
        <!-- Print library -->
        <script src="<?php echo plugins_url('/../../lib/jquery-printelement/jquery.printelement.min.js', __FILE__); ?>"></script>
    </head>
    <body>
    <div class="ncx_delivery_notes_container">
        <div class="ncx_delivery_notes_form_container">
            <form id="fechalist">
                <div class="ncx_delivery_notes_form_line" align="center">
                    <a target="_blank" title="<?php echo __('Go to Nacex web', 'nacex') ?>" href="https://www.nacex.es">
                        <img src="<?php echo $ncx_logo200url ?>" alt="<?php echo __('Nacex logo', 'nacex') ?>"/>
                    </a>
                </div><?php
                $iniFecha = $ncx_req_date_from ? $ncx_req_date_from : $ncx_today_ini;
                $finFeha = $ncx_req_date_to ? $ncx_req_date_to : $ncx_today_end;
                ?>
                <div class="ncx_delivery_notes_form_line" align="center">
                    <label for="ncx_date_from"><b><?php echo __('From', 'nacex') ?>: </b></label>
                    <input id="ncx_date_from" name="ncx_date_from" type="datetime-local" step="1"
                           value="<?php echo $iniFecha; ?>"/>
                    <label for="ncx_date_to"><b><?php echo __('To', 'nacex') ?>: </b></label>
                    <input id="ncx_date_to" name="ncx_date_to" type="datetime-local" step="1"
                           value="<?php echo $finFeha; ?>"/>
                </div>
                <div class="ncx_delivery_notes_form_line" align='center'>
                    <a href="javascript:setDateRange('<?php echo $ncx_today_ini ?>', '<?php echo $ncx_today_end ?>')"><?php echo __('Today', 'nacex') ?></a>
                    |
                    <a href="javascript:setDateRange('<?php echo $ncx_yesterday_ini ?>', '<?php echo $ncx_yesterday_end ?>')"><?php echo __('Yesterday', 'nacex') ?></a>
                    |
                    <a href="javascript:setDateRange('<?php echo $ncx_this_week_ini ?>', '<?php echo $ncx_this_week_end ?>')"><?php echo __('This week', 'nacex') ?></a>
                    |
                    <a href="javascript:setDateRange('<?php echo $ncx_last_week_ini ?>', '<?php echo $ncx_last_week_end ?>')"><?php echo __('Last week', 'nacex') ?></a>
                    |
                    <a href="javascript:setDateRange('<?php echo $ncx_this_month_ini ?>', '<?php echo $ncx_this_month_end ?>')"><?php echo __('This month', 'nacex') ?></a>
                </div>
                <div class="ncx_delivery_notes_form_line" align="center">
                    <input type="hidden" id="page" name="page" value="nacex_list_albaranes"/>
                    <input type="button" class="button button-primary"
                           value="<?php echo __('Generate list', 'nacex') ?>"
                           onclick="javascript:compfec()"/>
                    <input type="button" class="button button-secondary" value="<?php echo __('Print list', 'nacex') ?>"
                           onclick="javascript:printDeliveryNotesTable()"/>
                </div>
            </form>
        </div>
        <div id="ncx_delivery_notes_table_container">

            <h2 id="ncx_delivery_notes_table_title">
                <?php
                if ($ncx_filter_date_from && $ncx_filter_date_to) {
                    echo __('Delivery notes list from', 'nacex') . ' (' . $ncx_filter_date_from->format('Y-m-d H:i:s') . ') ' . __('to', 'nacex') . ' (' . $ncx_filter_date_to->format('Y-m-d H:i:s') . ')';
                } else if ($ncx_filter_date_from) {
                    echo __('Delivery notes list from', 'nacex') . ' (' . $ncx_filter_date_from->format('Y-m-d H:i:s') . ')';
                } else if ($ncx_filter_date_to) {
                    echo __('Delivery notes list to', 'nacex') . ' (' . $ncx_filter_date_to->format('Y-m-d H:i:s') . ')';
                } else {
                    echo __('Pending delivery notes list to process', 'nacex');
                }
                ?>
            </h2>
            <?php if (empty($ncx_expeditions)) { ?>
                <div style="padding-top: 15px" align="center">
                    <i><?php echo __('No delivery notes found on date range', 'nacex') ?></i>
                </div>
            <?php } else { ?>
                <table style="width: 100%">
                    <tr>
                        <th><p>Id</p></th>
                        <th><p><?php echo __('Barcode', 'nacex') ?></p></th>
                        <th><p><?php echo __('Delivery Note', 'nacex') ?></p></th>
                        <th><p><?php echo __('Recipient\'s name', 'nacex') ?></p></th>
                        <th><p><?php echo __('Delivery Region postcode', 'nacex') ?></p></th>
                        <th>
                            <p><?php echo __('Service', 'nacex') ?></p>
                            <p><?php echo __('Refund amount', 'nacex') ?></p>
                        </th>
                        <th><p><?php echo __('Packages', 'nacex') ?></p></th>
                        <th><p><?php echo __('Kilos', 'nacex') ?></p></th>
                    </tr>
                    <?php
                    $cont = 1;
                    $numexp = 0;
                    $bultos = 0;
                    $kilos = 0;
                    foreach ($ncx_expeditions as $ncx_e) {
                        $imgbarcodePrint = preg_replace("/\//", "", $ncx_e->getAg_cod_num_exp()) . "00";
                        $ncx_order = wc_get_order($ncx_e->getId_envio_order());
                        $ncx_weight = Expedition::calculate_order_weight($ncx_order);
                        $ncx_bultos = $ncx_e->getBultos();
                        ?>
                        <tr class="ncx_delivery_notes_row">
                            <td><p><?php echo $ncx_e->getId_envio_order() ?></p></td>
                            <td style='padding: 5px 5px 0 5px;' id='td_cb'>
                                <div class='noprint screen' id='<?php echo $imgbarcodePrint; ?>'
                                     style='max-width:130px !important;width: auto;height: auto;'></div>
                                <div class='noscreen print' id='<?php echo $imgbarcodePrint; ?>_2'
                                     style='max-width:380px !important;width: auto;height: auto;'></div>
                                <script>
                                    jQuery(document).ready(function () {
                                        jQuery('#<?php  echo $imgbarcodePrint; ?>').barcode({
                                            code: '<?php  echo $imgbarcodePrint; ?>',
                                            crc: false
                                        }, 'int25', {barWidth: 1, barHeight: 40, fontSize: 10});
                                        /** INFO: ANTONIO FERNANDEZ - 31/10/2019: Cambiamos el temaño de impresión del codigo de barras*/
                                        jQuery('#<?php  echo $imgbarcodePrint; ?>_2').barcode({
                                            code: '<?php  echo $imgbarcodePrint; ?>',
                                            crc: false
                                        }, 'int25', {barWidth: 1, barHeight: 60, fontSize: 10});
                                    });
                                </script>
                            </td>
                            <td>
                                <p><font size="0"><?php echo $ncx_e->getAg_cod_num_exp() ?></font></p>
                            </td>
                            <td>
                                <?php
                                if ($ncx_e->getShop_codigo()) { // is NacexShop
                                    ?>
                                    <p>
                                        <font size="1"><?php echo $ncx_e->getShop_alias() . ' ' . $ncx_e->getShop_nombre() ?></font>
                                    </p>
                                    <p>
                                        <font size="1">Att: <?php echo $ncx_order->get_shipping_first_name() . ' ' . $ncx_order->get_shipping_last_name() ?></font>
                                    </p>
                                    <?php
                                } else {
                                    ?>
                                    <p>
                                        <font size="1"><?php echo $ncx_order->get_shipping_first_name() . ' ' . $ncx_order->get_shipping_last_name() ?></font>
                                    </p>
                                    <?php
                                }
                                ?>
                            </td>
                            <td>
                                <p><font size="1"></font><?php //echo $ncx_e->getRef() ?></p>
                                <p>
                                    <font size="1"><?php echo $ncx_e->getShop_codigo() ? $ncx_e->getShop_direccion() : $ncx_order->get_shipping_address_1() ?></font>
                                </p>
                                <p>
                                    <font size="1"><?php echo $ncx_e->getShop_codigo() ? $ncx_e->getShop_cp() . ' ' . $ncx_e->getShop_poblacion() : $ncx_order->get_shipping_postcode() . ' ' . $ncx_order->get_shipping_city() ?></font>
                                </p>
                            </td>
                            <td>
                                <p><font size="1"><?php echo $ncx_e->getServ() ?></font></p>
                                <p><font size="1"><?php echo $ncx_e->getImp_ree() ?></font></p>
                            </td>
                            <td><p><font size="1"><?php echo $ncx_bultos ?></p></font></td>
                            <td><p><font size="1"><?php echo $ncx_weight ?></font></p>
                            </td>
                        </tr>
                        <?php
                        $numexp++;
                        $bultos = $bultos + $ncx_bultos;
                        $kilos = $kilos + $ncx_weight;
                    }
                    ?>
                </table>
                <table style="width: 100%">
                    <tr>
                        <th><p style="color:orange"><?php echo __('Total Expeditions', 'nacex') ?></p></th>
                        <th><p style="color:orange"><?php echo __('Total packages', 'nacex') ?></p></th>
                        <th><p style="color:orange"><?php echo __('Total Kilos', 'nacex') ?></p></th>
                    </tr>
                    <tr class="ncx_delivery_notes_row">
                        <td>
                            <?php echo $numexp; ?>
                        </td>
                        <td>
                            <?php echo $bultos; ?>
                        </td>
                        <td>
                            <?php echo $kilos; ?>
                        </td>
                    </tr>
                </table>
            <?php } ?>
        </div>
    </div>
    </body>
    </html>

<?php endif; ?>