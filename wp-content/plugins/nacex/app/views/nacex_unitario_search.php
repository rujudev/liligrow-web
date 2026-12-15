<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
$nws = new NacexWebService();
?>

<html>
<head>
    <title><?php echo __('Unitary search', 'nacex') ?></title>

    <!-- Validation scripts -->
    <script src="<?php echo plugins_url('/../../lib/jquery-validate/jquery.validate.min.js', __FILE__); ?>"></script>
    <script src="<?php echo plugins_url('/../../lib/jquery-validate/additional-methods.min.js', __FILE__); ?>"></script>
    <script src="<?php echo plugins_url('/../../lib/jquery-validate/localization/messages_es.min.js', __FILE__); ?>"></script>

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

        async function procesar_imprimir_unitario_iona(_name) {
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
                    const _result_nacex_unitario_change_status = await nacex_unitario_change_status(_result_procesar_elementos_imprimir_iona[_total].pedido, '<?php echo esc_url(admin_url('admin-ajax.php')) ?>', 'imprimiendo');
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

        /** INFO: ANTONIO FERNANDEZ - 25/09/2019: La funcion para comprobar si recibe el GET de la pantalla de pedidos y ejecutar
         directamente buscar envios.*/
        jQuery(document).ready(function () {
            if (jQuery('#id_pedido').val() !== '') {
                buscar_envio(
                    '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                    id_pedido.value,
                    reimprimir.checked);
            }
            /** INFO: 04/10/2019 - Al pulsar intro  */
            jQuery("#id_pedido").keydown(function (e) {
                var code = (e.keyCode ? e.keyCode : e.which);
                if (code === 13) {
                    buscar_envio(
                        '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                        id_pedido.value,
                        reimprimir.checked);
                    /** INFO: 04/10/2019 - Evitar callback  */
                    return false;
                }
            });
        });
    </script>
</head>
<body>
<div id="query_parameters" align="center">
    <form>
        <!-- INFO: ANTONIO FERNANDEZ - 25/09/2019: Comprobamos si en el GET viene la referencia del envio y si está marcado la opcion de imprimir-->
        <?php echo __('Order number', 'nacex') ?>:<input id="id_pedido" name="id_pedido" type="number" min="0"
                                                         value="<?php if (isset($_GET['ref'])) echo $_GET['ref']; ?>"/>
        <?php echo __('Reprint labels', 'nacex') ?>:<input id="reimprimir" name="reimprimir"
                                                           type="checkbox" <?php if ((isset($_GET['checked'])) && ($_GET['checked'] == 1)) {
            echo "checked=true";
        } ?> />
    </form>
</div>
<div id="notice_container"></div>
<?php if ($nws->check_connection($nws->get_username(), $nws->get_password())): ?>
    <div id="ncx_masivos_filtros_buttons_container" align="center">
        <input class="button button-primary" id="ncx_ge_submit"
               type="button"
               value="<?php echo __('Search', 'nacex') ?>"
               onclick="javascript:buscar_envio(
                       '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                       id_pedido.value,
                       reimprimir.checked)"/>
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
           onclick="javascript: procesar_imprimir_unitario_iona('check')"/>
    <input type="button" class="button button-secondary" value="Cancelar"
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_unitario')) ?>';"/>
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
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_unitario')) ?>';"/>
    <?php
    include_once(dirname(__FILE__) . '/nacex_unitario_generate.php');
    ?>
    <input class="button button-primary" id="ncx_ge_submit" value="<?php echo __('Create expeditions', 'nacex') ?>"
           type="button"
           onclick="javascript:procesar_lista_crear_expedicion(
                   '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                   'check')"/>
    <input type="button" class="button button-secondary" value="<?php echo __('Cancel', 'nacex') ?>"
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_unitario')) ?>';"/>
</div>
<div id="botonreimprimir2" hidden align="left">
    <input class="button button-primary" id="ncx_ge_submit"
           type="button"
           value="<?php echo __('Print expeditions', 'nacex') ?>"
           onclick="javascript: procesar_imprimir_unitario_iona('check')"/>
    <input type="button" class="button button-secondary" value="<?php echo __('Cancel', 'nacex') ?>"
           onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=nacex_unitario')) ?>';"/>
</div>
</body>
</html>