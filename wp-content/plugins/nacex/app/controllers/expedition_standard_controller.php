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

    class ExpeditionStandardController extends ExpeditionController
    {

        protected function init_specific_hooks()
        {
            require_once(dirname(__FILE__) . '/expedition_meta_box_standard.php');

            add_action('wp_ajax_generate_expedition_standard', array($this, 'send_expedition'));
            //add_action('wp_ajax_change_status', array($this, 'change_status'));
        }

        /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Añadimos como parametro $order, para que en la funcion pueda jugar con
         * los bultos*/
        protected function set_exp_from_request(&$exp, $callback, $order)
        {
            $exp->setAgcli($callback('agcli'));
            $exp->setServ_cod($callback('serv_cod'));
            if (isset(ConstantsHolder::getServiciosNacex()[$callback('serv_cod')]['nombre'])){
                $exp->setServ(ConstantsHolder::getServiciosNacex()[$callback('serv_cod')]['nombre']);
            }
            /**INFO: ANTONIO FERNANDEZ - 14/09/2020: Añadimos if para que tenga en cuenta los bultos en masivo y unitaria */
            if (isset($_POST['bultos'])) $exp->setBultos($_POST['bultos']);
            elseif (get_option('nacex_bultos') == 'F') $exp->setBultos(get_option('nacex_bultos_numero'));
            else $exp->setBultos($order->get_item_count());

            $exp->setRet($callback('ret'));
            $exp->setImp_ree($callback('imp_reembolso'));

            // Programar fecha de envío de la expedición
            $program_fecha = $callback('fecha_exp');
            $program_fecha = date_format(date_create($program_fecha), "d/m/Y");
            $exp->setFecha_exp($program_fecha);
        }

        /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Añadimos como parametro $order, para que en la funcion pueda jugar con
         * el numero de telefono en el prealerta*/

        protected function set_exp_dto_from_request(&$expDTO, $callback, $order)
        {
            $expDTO->set_departamento($callback('dept'));
            $expDTO->set_tip_cobro($callback('portes'));
            $expDTO->set_tip_ree($callback('reembolso'));
            $expDTO->set_ree($callback('imp_reembolso'));
            $expDTO->set_tip_envio($callback('envio'));
            $expDTO->set_tip_seg($callback('seg'));
            $expDTO->set_seg($callback('imp_aseg'));
            $expDTO->set_tip_pre($callback('tip_preal'));
            /** INFO: ANTONIO FERNANDEZ - 10/09/2019: Si hay prealerta y no viene en el post, lo coge de
             * los datos de billing*/
            if (($callback('tip_preal')) != 'N' && ($callback('preal_sms_email')) == null) {
                $callback('tip_preal') == 'E' ? $expDTO->set_pre($order->data['billing']['email']) : $expDTO->set_pre($order->data['billing']['phone']);
            } else {
                $expDTO->set_pre($callback('preal_sms_email'));
            }
            $expDTO->set_mod_pre($callback('modo_preal'));
            $expDTO->set_msg($callback('preal_msg_plus'));
            //$expDTO->set_obs($callback('obs_ent'));
            $expDTO->set_per_ent($callback('atencion'));

            if (in_array($expDTO->get_expedition()->getServ_cod(), ['24, 48'])) {
                $expDTO->set_con($callback('contenido'));
                $expDTO->set_val_dec($callback('imp_decl'));
            }

            //----------------- OBSERVACIONES DE CLIENTE EN MASIVOS Y UNITARIA -----------------------//

            // INSTRUCCIONES ADICIONALES CUSTOMIZADAS----------------------------------------------------------------------------------------
            $instrucciones = "";
            $inst_adi_pers = (get_option("NACEX_INST_PERS") == "SI");
            $inst_adi_val = get_option("NACEX_CUSTOM_INST_ADI");
            $inst_adi_cantyref = (get_option("NACEX_INS_ADI_Q_R") == "SI");

            // Cogemos también las observaciones
            $obs_def1 = '';
            $obs_def2 = '';
            $observaciones = get_option("NACEX_CUSTOM_OBS");

            // Cogemos los comentarios que ha hecho el cliente en el pedido
            $mensaje = '';
            $comentario_cli_sino = get_option("NACEX_COMENTARIOS_CLI_SINO") == "SI";

            if ($comentario_cli_sino) {
                //$mensaje = utf8_decode($order->customer_message);
                $mensaje = $order->customer_message;
            }   // else implementarlo para módulo específico

            // Rellenamos campo de observaciones con el contenido que le toca
            //if ($inst_adi_pers) {
                if ($observaciones != '') {
                    $obs_def1 = substr($observaciones, 0, 38);
                    $obs_def2 = substr($observaciones, 38, 38);
                } elseif ($comentario_cli_sino) {    // Observaciones vacías y habilitado el coger comentarios de clientes
                    $obs_def1 = substr($mensaje, 0, 38);
                    $obs_def2 = substr($mensaje, 38, 38);
                    $mensaje = substr($mensaje, 76);
                }
            //}

            if ($inst_adi_pers && $inst_adi_cantyref) {
                //Obtenemos más detalles del pedido, como el peso y las referencias
                //$productospedido = Db::getInstance()->ExecuteS('SELECT product_quantity, product_weight, product_reference FROM ' . _DB_PREFIX_ . 'order_detail where id_order = "' . $order_id . '"');
                foreach ($order->get_items() as $producto) {
                    //$prodref = str_replace(";", ",", $producto['product_reference']);
                    $product = wc_get_product($producto->get_product_id());
                    $prodref = $product->get_sku();
                    $instrucciones .= " ** " . $producto->get_quantity() . " # " . $prodref;
                }
                $instrucciones .= " ";
            }
            if ($mensaje != '' && $inst_adi_pers) $instrucciones .= " ** " . $mensaje;
            else {
                $obs_def1 = substr($mensaje, 0, 38);
                $obs_def2 = substr($mensaje, 38, 38);
            }
            //$instrucciones .= " ** " . $inst_adi_val;
            if ($instrucciones != "") $instrucciones .= " ** " . $inst_adi_val;
            elseif ($inst_adi_val) $instrucciones .= $inst_adi_val;

            //$texto_instrucciones = $instrucciones . get_option("nacex_inst_adic");
            $texto_instrucciones = $instrucciones . Sanitize::cleanChars($_POST['inst_adi']);

            $expDTO->set_obs($obs_def1 . $obs_def2);
            $_POST['inst_adi'] = $texto_instrucciones;
        }

        protected function save_cancel_response_in_session($response)
        {
            if (!session_id()) {
                session_start();
            }
            $_SESSION[ExpeditionMetaBoxStandard::$session_key_cancel_exp] = $this->serialize_response_error($response);
            session_write_close();
            //WC()->session->set(ExpeditionMetaBoxStandard::$session_key_cancel_exp, $this->serialize_response_error($response));
        }

        protected function save_send_response_in_session($response)
        {
            if (!session_id()) {
                session_start();
            }
            $_SESSION[ExpeditionMetaBoxStandard::$session_key_gen_exp] = $this->serialize_response_error($response);
            session_write_close();
            //WC()->session->set(ExpeditionMetaBoxStandard::$session_key_gen_exp, $this->serialize_response_error($response));
        }

        protected function save_change_response_in_session($response)
        {
            if (!session_id()) {
                session_start();
            }
            $_SESSION[ExpeditionMetaBoxStandard::$session_key_change_exp] = $this->serialize_response_error($response);
            session_write_close();
            //WC()->session->set(ExpeditionMetaBoxStandard::$session_key_change_exp, $this->serialize_response_error($response));
        }

        protected function save_db_error_in_session($exp_cod)
        {
            if (!session_id()) {
                session_start();
            }
            $_SESSION[ExpeditionMetaBoxStandard::$session_key_gen_exp] = serialize(array(
                "error" => true,
                "error_msg" => __("There has been an error on saving the expedition in Wordpress database. Even so it's been added successfully on Nacex servers with the expedition code", 'nacex') . " $exp_cod"
            ));
            session_write_close();
            /*WC()->session->set(ExpeditionMetaBoxStandard::$session_key_gen_exp, serialize(array(
                "error" => true,
                "error_msg" => "Ha habido un error al guardar la expedición en la base de datos de WordPress. Aun así se ha dado de alta correctamente en los servidores de Nacex con el código de expedición: $exp_cod"
            ))
            );*/
        }

    }

endif;