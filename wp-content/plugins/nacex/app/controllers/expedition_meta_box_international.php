<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/expedition_meta_box.php');
    require_once(dirname(__FILE__) . '/../utils/Nacex_Shipping_Utilities.php');

    class ExpeditionMetaBoxInternational extends ExpeditionMetaBox
    {

        public static $session_key_gen_exp = 'notice_gen_exp_international';
        public static $session_key_cancel_exp = 'notice_cancel_exp_international';

        protected function valid_shipping_method_type($id)
        {
            return NacexCarrier::is_nacex_international($id);
        }

        public function nacex_gen_exp_meta_box()
        {
            include_once(dirname(__FILE__) . '/../views/nacex_international_generate_expedition.php');
        }

        /** INFO: ANTONIO FERNANDEZ: modificamos el if  para comporbar si es transportista externo */
        protected function add_generate_expedition_meta_box($carrier_id, $order_id)
        {
            $order = wc_get_order($order_id);
            if ((get_option('nacex_force_genform') == "SI") &&
                (($order->get_shipping_country() != "ES") && ($order->get_shipping_country() != "PT") && ($order->get_shipping_country() != "AD")) &&
                (!NacexCarrier::is_nacex_shop($carrier_id))) {
                add_meta_box("nacex_international_generate_expedition", __('Generate expedition', 'nacex') . " - " . __('Order', 'nacex') . " #$order_id",
                    array($this, 'nacex_gen_exp_meta_box'), 'shop_order', 'advanced', 'low');
            } elseif ((NacexCarrier::is_nacex_international($carrier_id))) {       // || (!NacexCarrier::is_nacex_carrier($carrier_id))
                add_meta_box("nacex_international_generate_expedition", __('Generate expedition', 'nacex') . " - " . __('Order', 'nacex') . " #$order_id",
                    array($this, 'nacex_gen_exp_meta_box'), 'shop_order', 'advanced', 'low');
            }
        }

        protected function add_expedition_status_meta_box($carrier_id, $order_id, $exp_id)
        {
            if (NacexCarrier::is_nacex_international($carrier_id)) {
                add_meta_box("nacex_expedition_status_$exp_id", __('Expedition information', 'nacex') . " - " . __('Order', 'nacex') . " #$order_id",
                    [$this, 'nacex_info_exp_meta_box'], 'shop_order', 'advanced', 'high', $exp_id);
            } elseif (!NacexCarrier::is_nacex_carrier($carrier_id) && get_option('nacex_force_genform') === 'SI') {
                add_meta_box("nacex_expedition_status_$exp_id", __('Expedition information', 'nacex') . " - " . __('Order', 'nacex') . " #$order_id",
                    [$this, 'nacex_info_exp_meta_box'], 'shop_order', 'advanced', 'high', $exp_id);
            }
        }

        public function nacex_info_exp_meta_box($post, $args)
        {

            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
            require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
            require_once(dirname(__FILE__) . '/../utils/constants_holder.php');

            $expDAO = ServiceFactory::get_instance()->get(ExpeditionDAO::class);

            $order_id = $post->ID;
            $exp = $expDAO->select($args['args']);

            // Estado expedición
            $nws = ServiceFactory::get_instance()->get(NacexWebService::class);

            // Comprobamos el estado de la expedición
            $info_exp = $nws->get_info_envio($exp->getExp_cod());
            if ($info_exp['status'] === 'success') {
                if ($info_exp['content'][0][0] == 'ERROR') $expDAO->bajaExp($exp->getExp_cod());
                else {
                    $expedition = new Expedition($info_exp);
                    $expDAO->update($expedition);
                }
            }

            // Revisamos si el estado de la expedición NO es anulado o completado para hacer la llamada a WS
            if (in_array($exp->getEstado(), ConstantsHolder::ESTADOS_EXP)) {
                $nws->set_url(get_option('nacex_url_ws') . 'soap'); /* TODO: fix */
                $response = $nws->get_estado_expedicion($exp->getExp_cod());
                if ($response[0] !== '500ERROR') {
                    if ($response[0] !== 'ERROR') {
                        $estado = $response;

                        $status = (string)$estado[4];
                        $exp->setEstado($status);
                        $estado_cod = $estado[5];

                        $fecha = $estado[1];
                        $hora = $estado[2];
                        $date = date("Y-m-d", strtotime(str_replace('/', '-', $fecha)));
                        $exp->setFecha_estado($date . ' ' . $hora);
                        //$status = $exp->getEstado();

                        $expDAO->update($exp);
                    }
                } else {
                    // Recuperamos los datos de la BBDD
                    $fecha = $exp->getFecha_estado();
                    $fecha = explode(' ', $fecha);
                    $date = date("Y-m-d", strtotime(str_replace('/', '-', $fecha[0])));
                    $hora = $fecha[1];
                    $status = $exp->getEstado();
                }
            } else {// Cogemos el estado del pedido y lo comprobamos con el código que hay en las constantes
                $estado_cod = array_search($exp->getEstado(), ConstantsHolder::ESTADOS_EXPEDICION);

                // Miramos, además, que si la expedición es ANULADA o OK y el estado del pedido no ha cambiado, lo he de cambiar
                $order = wc_get_order($exp->getId_envio_order());
                $estado_pedido = $order->get_status();
                $estado_expedicion = $exp->getEstado();
                $est = strtolower($estado_expedicion);
                if ($est == 'anulada' || $est == 'baja') $est = 'cancelar';
                $option_status = 'nacex_cambiar_estado_' . $est;
                $estado_pedido_config = get_option($option_status);

                // Si estado del pedido != configurado para el estado de la expedición:
                if ($estado_pedido !== $estado_pedido_config) {
                    // Llamo a cambiar_estado de Nacex_Shipping_Utilities.php siendo $parametros['accion'] (cancelar o OK) e 'id_order'
                    $nsu = new Nacex_Shipping_Utilities();

                    $parametros = [
                        'accion' => $est,
                        'id_order' => $order_id
                    ];
                    $nsu->cambiar_estado($parametros);
                }
            }

            //$print_method = get_option('nacex_impresion');

            ?>
            <html>
            <head>
                <title><?php echo __('Nacex expedition information', 'nacex') ?></title>

                <!-- Stylesheet -->
                <link rel="stylesheet" type="text/css"
                      href="<?php echo plugins_url('/../views/public/css/nacex_expedition_info.css', __FILE__); ?>">

                <!-- Event handlers checking scripts -->
                <script src="<?php echo plugins_url('/../views/public/js/nacex_expedition_info_event_handlers.js', __FILE__); ?>"></script>

            </head>

            <body>

            <div id="ncx_ei_container" class="ei_container">
                <p style="text-align: center;">
                    <img src="<?php echo plugins_url('/../../images/nacex_200.png', __FILE__) ?>" alt=""/>
                </p>

                <div class="info_container">

                    <div class="section_container">
                        <h3><?php echo __('Expedition', 'nacex') ?></h3>

                        <strong><?php echo __('Reference', 'nacex') ?>:</strong>
                        <span><?php
                            $referencia = new Expedition();
                            $referencia->setRef($order_id);
                            echo $referencia->getRef();
                            ?></span>

                        <br/>

                        <strong><?php echo __('Agency/Number', 'nacex') ?>:</strong>
                        <span><a href="https://www.nacex.es/seguimientoFormularioExterno.do?intcli=<?php echo $exp->getAg_cod_num_exp() ?>&intcliv=c"
                                 target="_blank"><?php echo $exp->getAg_cod_num_exp() ?></a></span>

                        <br/>

                        <strong><?php echo __('Register expedition', 'nacex') ?>:</strong>
                        <span><?php echo $exp->getFecha_alta() ?></span>
                    </div>

                    <div class="section_container">
                        <h3><?php echo __('Service', 'nacex') ?></h3>

                        <strong><?php echo __('Service', 'nacex') ?>:</strong>
                        <span class="section_value">
		                    <?php echo $exp->getServ() . ' (' . $exp->getHora_entrega() . ')' ?>
		                </span>

                        <br/>

                        <strong><?php echo __('Delivery target date', 'nacex') ?>:</strong>
                        <span class="section_value"><?php echo $exp->getFecha_objetivo() ?></span>

                        <br/>

                        <strong><?php echo __('Return', 'nacex') ?>:</strong>
                        <span class="section_value"><?php echo $exp->getRet() === 'N' ? __('No', 'nacex') : __('Yes', 'nacex') ?></span>
                    </div>

                    <div class="section_container">
                        <h3><?php echo __('Agency details', 'nacex') ?></h3>

                        <strong><?php echo __('Code', 'nacex') ?> - <?php echo __('Name', 'nacex') ?>:</strong>
                        <span><?php echo $exp->getEnt_cod() . ' - ' . $exp->getEnt_nom() ?></span>

                        <br/>

                        <strong><?php echo __('Phone', 'nacex') ?>:</strong>
                        <span><?php echo $exp->getEnt_tlf() ?></span>
                    </div>

                    <div class="section_container">
                        <h3><?php echo __('Status', 'nacex') ?></h3>

                        <strong><?php echo __('Date', 'nacex') ?>:</strong>
                        <span>
		                    <?php if (isset($date)) {
                                echo $date;
                            } else {
                                echo explode(' ', $exp->getFecha_estado())[0];
                            } ?>
		                </span>

                        <br/>

                        <strong><?php echo __('Hour', 'nacex') ?>:</strong>
                        <span>
		                    <?php if (isset($hora)) {
                                echo $hora;
                            } else {
                                echo explode(' ', $exp->getFecha_estado())[1];
                            } ?>
		                </span>

                        <br/>

                        <strong><?php echo __('Obs.', 'nacex') ?>:</strong>
                        <span>
		                    <?php if (isset($estado) && $response[0] !== '500ERROR') {
                                echo $estado[3];
                            } else echo '-'; ?>
		                </span>

                        <br/>

                        <strong><?php echo __('Status', 'nacex') ?>:</strong>
                        <span>
		                    <?php if (isset($status)) {
                                echo $status;
                            } else {
                                echo $exp->getEstado();
                            } ?>
		                </span>
                    </div>

                </div>

                <?php if (!in_array($estado_cod, ConstantsHolder::CODIGOS_ESTADO_GESTION_AGENCIA)) : ?>

                    <input type="button" class="button button-secondary"
                           id="ncx_ei_cancel_expedition"
                           value="<?php echo __('Cancel', 'nacex') ?>"
                           onclick="javascript:cancelExpedition(
                                   '<?php echo esc_url(admin_url('admin-ajax.php')) ?>',
                                   '<?php echo $exp->getExp_cod() ?>',
                                   '<?php echo $order_id ?>')"/>

                    <?php if ($nws->checkGetEtiqueta(get_option('nacex_modelo_etiquetadora'), $exp->getExp_cod()) != null &&
                        $nws->checkGetEtiqueta(get_option('nacex_modelo_etiquetadora'), $exp->getExp_cod())) { ?>
                        <input type="button" class="button button-primary"
                               id="ncx_ei_print"
                               value="<?php echo __('Print label', 'nacex') ?>"
                            <?php
                            /** INFO: ANTONIO FERNANDEZ - 03/09/2019: Deshabilitamos el IF para que el boton imprimir esté activo */
                            /*if (!$print_method) {
                                 echo 'disabled';
                             }*/
                            ?>
                               onclick="javascript:procesar_imprimir_pedido_iona(
                                       '<?php echo $exp->getExp_cod() ?>',
                                       '<?php echo $order_id ?>',
                                       '<?php echo $exp->getAg_cod_num_exp() ?>',
                                       '<?php echo get_option('nacex_url_ws') ?>',
                                       '<?php echo get_option('nacex_wsusername') ?>',
                                       '<?php echo get_option('nacex_wspassword') ?>',
                                       '<?php echo get_option('nacex_modelo_etiquetadora') ?>',
                                       '<?php echo get_option('nacex_impresora') ?>',
                                       '<?php echo get_option('nacex_print_tray') ?>',
                                       '<?php echo get_option('nacex_etiqueta_laser_a6') ?>',
                                   '<?php echo get_option('nacex_url_print') ?>',
                                   '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',)"/>
                <?php }

            endif ?>
            </div>

            </body>
            </html>
            <?php
        }

    }

endif;