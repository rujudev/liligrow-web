<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/expedition_controller.php');

    class ExpeditionInternationalController extends ExpeditionController
    {

        protected function init_specific_hooks()
        {
            require_once(dirname(__FILE__) . '/expedition_meta_box_international.php');

            add_action('wp_ajax_generate_expedition_international', array($this, 'send_expedition'));
            //add_action('wp_ajax_change_status', array($this, 'change_status'));
        }

        /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Añadimos como parametro $order, para que en la funcion pueda jugar con
         * los bultos*/
        protected function set_exp_from_request(&$exp, $callback, $order)
        {
            $exp->setAgcli($callback('agcli'));
            $exp->setServ_cod($callback('serv_cod'));
            $exp->setServ(ConstantsHolder::getServiciosNacexInt()[$callback('serv_cod')]['nombre']);

            /**INFO: ANTONIO FERNANDEZ - 14/09/2020: Añadimos if para que tenga en cuenta los bultos en masivo y unitaria */
            if (isset($_POST['bultos'])) $exp->setBultos($_POST['bultos']);
            elseif (get_option('nacex_bultos') == 'F') $exp->setBultos(get_option('nacex_bultos_numero'));
            else $exp->setBultos($order->get_item_count());

            // Programar fecha de envío de la expedición
            $program_fecha = $callback('fecha_exp');
            $program_fecha = date_format(date_create($program_fecha), "d/m/Y");
            $exp->setFecha_exp($program_fecha);
        }

        /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Añadimos como parametro $order, para que en la funcion pueda jugar con
         * el numero de telefono en el prealerta, aunque aqui lo dejamos en null porque no hay prealerta para este tipo de
         * servicios*/

        protected function set_exp_dto_from_request(&$expDTO, $callback, $order = null)
        {
            $expDTO->set_tip_cobro($callback('portes'));
            $expDTO->set_tip_envio($callback('envio'));
            $expDTO->set_tip_seg($callback('seg'));
            $expDTO->set_seg($callback('imp_aseg'));
            $expDTO->set_tip_pre($callback('tip_preal'));
            $expDTO->set_pre($callback('preal_sms_email'));
            $expDTO->set_mod_pre($callback('modo_preal'));
            $expDTO->set_msg($callback('preal_msg_plus'));
            $expDTO->set_obs($callback('obs_ent'));
            $expDTO->set_per_ent($callback('atencion'));
            $expDTO->set_con($callback('contenido'));
            $expDTO->set_val_dec($callback('imp_decl'));
        }

        protected function save_cancel_response_in_session($response)
        {
            if (!session_id()) {
                session_start();
            }
            $_SESSION[ExpeditionMetaBoxInternational::$session_key_cancel_exp] = $this->serialize_response_error($response);
            session_write_close();
        }

        protected function save_send_response_in_session($response)
        {
            if (!session_id()) {
                session_start();
            }
            $_SESSION[ExpeditionMetaBoxInternational::$session_key_gen_exp] = $this->serialize_response_error($response);
            session_write_close();
        }

        protected function save_db_error_in_session($exp_cod)
        {
            if (!session_id()) {
                session_start();
            }
            $_SESSION[ExpeditionMetaBoxInternational::$session_key_gen_exp] = serialize(array(
                "error" => true,
                "error_msg" => __("There has been an error on saving the expedition in Wordpress database. Even so it's been added successfully on Nacex servers with the expedition code", 'nacex') . " $exp_cod"
            ));
            session_write_close();
        }

    }

endif;