<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
$expDAO = &ServiceFactory::get_instance()->get(ExpeditionDAO::class);
require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
$nws = new NacexWebService();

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

$ncx_filter_date_from = DateTime::createFromFormat("Y-m-d\TH:i:s", $ncx_req_date_from);
$ncx_filter_date_to = DateTime::createFromFormat("Y-m-d\TH:i:s", $ncx_req_date_to);
$ncx_expeditions = $expDAO->select_between_dates($ncx_filter_date_from, $ncx_filter_date_to);

?>

<html>
<head>
    <title><?php echo __('Mass generation of shipments', 'nacex') ?></title>

    <!-- Validation scripts -->
    <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
    <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
    <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

    <script src="<?php echo plugins_url('/public/js/nacex_masivos_search.js', __FILE__); ?>"></script>

    <!-- Event Handlers -->
    <script type="text/javascript">

        function imprimir_iona(_expCod) {
            const _iona = '<?php echo get_option('nacex_url_print') ?>';
            const _wsUrl = '<?php echo get_option('nacex_url_ws') ?>';
            const _user = '<?php echo get_option('nacex_wsusername') ?>';
            const _passws = '<?php echo get_option('nacex_wspassword') ?>';
            var _modeloimp = '<?php echo get_option('nacex_modelo_etiquetadora') ?>';
            var _nombreimp = '<?php echo get_option('nacex_impresora') ?>';
            var _bandeja = '<?php echo get_option('nacex_print_tray') ?>';
            var _papel = '<?php echo get_option('nacex_etiqueta_laser_a6') ?>';

            var _callws = _wsUrl + 'ws?method=getEtiqueta&user=' + _user +
                '&pass=' + _passws +
                '&data=modelo=' + _modeloimp +
                '|codexp=' + _expCod;

            if (_papel === 'A6') {
                _papel = 6;
            } else {
                _papel = 1;
            }

            return new Promise((resolve, reject) => {
                console.log(Nacex_MessagesandLogs.messages(10011) + _iona);

                if (_modeloimp === 'PDF_B') {
                    let p = jQuery.post(_iona + 'print', {
                        url: _callws,
                        impresora: _nombreimp,
                        bandeja: _bandeja,
                        etiquetas: _papel
                    });
                    p.done(function (_data) {
                        resolve('OK');
                    });
                    p.fail(function (_data) {
                        console.error(Nacex_MessagesandLogs.messages(10012) + _data.responseText);
                        reject('error_conectando_con_iona');
                    });

                } else {
                    let p = jQuery.post(_iona + 'print', {
                        //eti: _callws,
                        url: _callws,
                        impresora: _nombreimp
                    });
                    p.done(function (_data) {
                        resolve('OK');
                    });
                    p.fail(function (_data) {
                        console.error(Nacex_MessagesandLogs.messages(10012) + _data.responseText);
                        reject('error_conectando_con_iona');
                    });
                }

            });
        }

        async function procesar_imprimir_iona(_name) {
            /** INFO: ANTONIO FERNANDEZ - 26/11/2019: Chequeamos si se ha marcado una expedición sin generación previa*/
            //****** Con este código los pedidos en 3a NO se pueden imprimir porque dice que no los encuentra ******//
            /*var checkimp = [];
            var checkimp = document.getElementsByName('check');
            var sinalb = 0;
            for (var c = 0; c < checkimp.length; c++) {
                if ((checkimp[c]['checked'] === true) && (checkimp[c]['id'].substr(0, 4) !== '<?php echo explode('/', get_option('nacex_agcli'))[0] ?>')) {
                    sinalb++;
                }
            }
            if (sinalb > 0) {
                alert('Ha seleccionado un pedido pendiente de generar albarán');
                return;
            }*/
            jQuery.LoadingOverlay("show");

            try {
                const _result_check_imprimir_iona = await Nacex_MiscLibrary.check_imprimir_iona(_name);
                console.log(Nacex_MessagesandLogs.messages(10007) + _result_check_imprimir_iona);

                const _result_procesar_elementos_imprimir_iona = await Nacex_MiscLibrary.procesar_elementos_imprimir_iona(_result_check_imprimir_iona);
                console.log(Nacex_MessagesandLogs.messages(10013));

                var _total_con_error = 0;
                var _total_impresos = 0;
                for (var _total = 0; _total < _result_procesar_elementos_imprimir_iona.length; _total++) {

                    Nacex_MiscLibrary.set_session_storage_json_error_data(_result_procesar_elementos_imprimir_iona[_total].codexp, _result_procesar_elementos_imprimir_iona[_total].pedido, _result_procesar_elementos_imprimir_iona[_total].albaran);

                    const _result_imprimir_iona = await imprimir_iona(_result_procesar_elementos_imprimir_iona[_total].codexp);
                    console.log(Nacex_MessagesandLogs.messages(10010) + "CODEXP:  " + _result_procesar_elementos_imprimir_iona[_total].codexp + "    ALBARAN:   " + _result_procesar_elementos_imprimir_iona[_total].albaran + "    PEDIDO:   " + _result_procesar_elementos_imprimir_iona[_total].pedido);

                    message("<?php echo __('Delivery Note', 'nacex') ?>:   " + _result_procesar_elementos_imprimir_iona[_total].albaran + "   <?php echo __('Exp. code', 'nacex') ?>:   " + _result_procesar_elementos_imprimir_iona[_total].codexp + "    <?php echo __('Order', 'nacex') ?>:    " + _result_procesar_elementos_imprimir_iona[_total].pedido + "  <?php echo __('It has been printed', 'nacex') ?>.", "", "'notice notice-success'");
                    _total_impresos++;
//CHANGE STATUS
                    const _result_nacex_masivo_change_status = await nacex_masivo_change_status(_result_procesar_elementos_imprimir_iona[_total].pedido, '<?php echo esc_url(admin_url('admin-ajax.php')) ?>', 'imprimiendo');
                    console.log(Nacex_MessagesandLogs.messages(10028) + _result_procesar_elementos_imprimir_iona[_total].pedido);
                }
//ESTADÍSTICAS
                message("<?php echo __('Total delivery notes sent to print', 'nacex') ?>: ", _total, "'notice notice-info'");
                message("<?php echo __('Total delivery notes with error', 'nacex') ?>: ", _total_con_error, "'notice notice-info'");
                message("<?php echo __('Total delivery notes printed', 'nacex') ?>: ", _total_impresos, "'notice notice-info'");
            } catch (_e) {
                var _data = JSON.parse(sessionStorage.getItem('error_data'));
                if (_e === 'error_conectando_con_iona') {
                    document.getElementById('message').innerHTML = "<div class='notice notice-error  is-dismissible' style='margin-left: 0; margin-right: 0;'><p><?php echo __('Error connecting IONA to print delivery note', 'nacex') ?>:   " + _data.albaran + "   <?php echo __('Exp. code', 'nacex') ?>:   " + _data.codexp + "    <?php echo __('Order', 'nacex') ?>:    " + _data.pedido
                } else {
                    document.getElementById('message').innerHTML = "<div class='notice notice-error  is-dismissible' style='margin-left: 0; margin-right: 0;'><p><?php echo __('Error', 'nacex') ?> :   " + _e
                }
                console.error(_e);
            }
            Nacex_MiscLibrary.showdocumentid("message");
            window.scrollTo(0, 0);
            jQuery.LoadingOverlay("hide");
        }

    </script>
</head>
<body>
<div id="query_parameters" align="center">
    <!--<form>
        Pedido Desde:<input id="id_desde" name="id_desde" type="number" min="0" value=""/>
        Pedido Hasta:<input id="id_hasta" name="id_hasta" type="number" min="0" value=""/>
        Reimprimir Etiquetas:<input id="reimprimir" name="reimprimir" type="checkbox"/>
    </form>-->
    <form method="get">
        <?php
        $iniFecha = $ncx_req_date_from ? $ncx_req_date_from : $ncx_today_ini;
        $finFeha = $ncx_req_date_to ? $ncx_req_date_to : $ncx_today_end;
        ?>
        <div class="ncx_delivery_notes_form_line" align="center">
            <label for="Desde"><b><?php echo __('From', 'nacex') ?>: </b></label>
            <input id="Desde" name="Desde" type="datetime-local" step="1" value="<?php echo $iniFecha; ?>"/>
            <label for="Hasta"><b><?php echo __('To', 'nacex') ?>: </b></label>
            <input id="Hasta" name="Hasta" type="datetime-local" step="1" value="<?php echo $finFeha; ?>"/>
            <?php echo __('Reprint labels', 'nacex') ?>:<input id="reimprimir" name="reimprimir" type="checkbox"/>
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
        <div class="ncx_delivery_notes_form_line" align='center'>
            <br>
            <label for="orderstatus"><?php echo __('Order status', 'nacex') ?>: </label>
            <select id="orderstatus" name="orderstatus">
                <option name="order-status-option" value="all"><?php echo __('All', 'nacex') ?></option>
                <?php foreach (wc_get_order_statuses() as $order_id => $order_stat): ?>
                    <option name="order-status-option"
                            value="<?php echo $order_id; ?>"><?php echo $order_stat; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ncx_delivery_notes_form_line" align='center'>
            <br>
            <div style="color:orange;font-weight:bold" id="nacex_masivos_servicios">
                <?php echo __('Standard', 'nacex') ?>: <input id="enviostd" name="enviostd" type="checkbox"/>
                <?php echo __('NacexShop', 'nacex') ?>: <input id="envioshop" name="envioshop" type="checkbox"/>
                <?php echo __('International', 'nacex') ?>: <input id="envioint" name="envioint" type="checkbox"/>
                <?php echo __('Third-party', 'nacex') ?>: <input id="envioterceros" name="envioterceros"
                                                                 type="checkbox"/>
            </div>
        </div>
    </form>
</div>
<div id="notice_container"></div>
<?php if ($nws->check_connection($nws->get_username(), $nws->get_password())): ?>
    <div id="ncx_masivos_filtros_buttons_container" align="center">
        <input class="button button-primary" id="ncx_ge_submit"
               type="button"
               value="<?php echo __('Search', 'nacex') ?>"
               onclick="javascript:buscar_envios(
                       '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                       Desde.value,
                       Hasta.value,
                       reimprimir.checked,
                       enviostd.checked,
                       envioshop.checked,
                       envioint.checked,
                       envioterceros.checked,
                       orderstatus.value)"/>
    </div>
<?php
else: //Si no hay conexión con el WS
    ?>
    <div class="notice nacex-info">
        <span class="dashicons dashicons-info nacex-info-icon"></span>
        <p>
            <?php echo __('There is a problem with Nacex Web Service connection and some functionality may be affected, as well as <strong>some expedition status</strong>. Please, wait few minutes until connextion will be restored. We apologize for the inconvenients', 'nacex') ?>
        </p>
    </div>
<?php endif; ?>
</form>
<br>
<hr>
<div id="message" hidden></div>
<div id="title" hidden align="center"></div>
<div id="botonreimprimir1" hidden align="left">
    <input class="button button-primary" id="ncx_ge_submit"
           type="button"
           value="<?php echo __('Print expeditions', 'nacex') ?>"
           onclick="javascript: procesar_imprimir_iona('check')"/>
    <input type="button" class="button button-secondary" value="Cancelar"
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_masivos')) ?>';"/>
</div>
<div id="list" align="center">

</div>
<hr>
<div id="botoncrear" hidden align="left">
    <input class="button button-primary" id="ncx_ge_submit" value="<?php echo __('Create expeditions', 'nacex') ?>"
           type="button"
           onclick="javascript:procesar_lista_crear_expedicion(
                   '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                   'check')"/>
    <input type="button" class="button button-secondary" value="<?php echo __('Cancel', 'nacex') ?>"
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_masivos')) ?>';"/>
    <?php
    include_once(dirname(__FILE__) . '/nacex_masivos_generate.php');
    ?>
    <input class="button button-primary" id="ncx_ge_submit" value="<?php echo __('Create expeditions', 'nacex') ?>"
           type="button"
           onclick="javascript:procesar_lista_crear_expedicion(
                   '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                   'check')"/>
    <input type="button" class="button button-secondary" value="<?php echo __('Cancel', 'nacex') ?>"
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_masivos')) ?>';"/>
</div>
<div id="botonreimprimir2" hidden align="left">
    <input class="button button-primary" id="ncx_ge_submit"
           value="<?php echo __('Print expeditions', 'nacex') ?>"
           type="button"
           onclick="javascript: procesar_imprimir_iona('check')"/>
    <input type="button" class="button button-secondary" value="<?php echo __('Cancel', 'nacex') ?>"
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_masivos')) ?>';"/>
</div>
</body>
</html>

