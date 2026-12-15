<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    abstract class ExpeditionMetaBox
    {

        protected static $session_key_gen_exp = 'notice_gen_exp';
        protected static $session_key_cancel_exp = 'notice_cancel_exp';
        protected static $session_key_change_exp = 'notice_change_exp';

        private $expDAO;

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../models/expedition_dao.php');
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');

            $this->expDAO = &ServiceFactory::get_instance()->get(ExpeditionDAO::class);

            add_action('add_meta_boxes', array($this, 'add_expedition_meta_box'), 10, 2);
        }

        /**
         * Adds the generate expedition meta-box to the edit order admin view.
         */
        public function add_expedition_meta_box($post_type, $post)
        {
            if ($post_type !== 'shop_order') {
                return;
            }

            $order = wc_get_order($post->ID);
            $methods = $order->get_shipping_methods();

            $method_id = null;

            if (reset($methods) != null) {
                $method_id = reset($methods)->get_method_id();
            }

            /** INFO: ANTONIO FERNANDEZ: Añadimos la segunda condición para comporbar si es transportista externo */
            if (!$this->valid_shipping_method_type($method_id) && get_option('nacex_force_genform') == "NO") {
                return;
            }

            $expeditions = $this->expDAO->select_by_order($post->ID);
            //       if (!$expeditions) {
            //           return;
            //       }
            $this->maybe_show_notice(static::$session_key_change_exp, __('Change successfully issued!', 'nacex'));
            $this->maybe_show_notice(static::$session_key_gen_exp, __('Expedition generated successfully!', 'nacex'));
            $this->maybe_show_notice(static::$session_key_cancel_exp, __('Expedition cancelled successfully!', 'nacex'));

            //if (in_array('nacex/nacex.php', apply_filters('active_plugins', get_option('active_plugins')))) {
            /** Para que aparezcan en la multitienda **/
            if (is_plugin_active('nacex/nacex.php') || is_plugin_active_for_network('nacex/nacex.php')) {
                //if (get_option('nacex_plugin_configurado', 'NO') === 'NO') {
                if (get_option('nacex_plugin_configurado') === 'NO') {
                    $this->add_plugin_not_configured_meta_box();
                } else {
                    //check if Expeditions is Empty
                    if (!(empty($expeditions))) {
                        foreach ($expeditions as $expedition) {
                            if (!is_null($expedition->getExp_cod())) {
                                $this->add_expedition_status_meta_box($method_id, $post->ID, $expedition->getId());
                            }
                        }
                    }
                    $this->add_generate_expedition_meta_box($method_id, $post->ID);
                }
            } else {
                if (!(empty($expeditions))) {
                    foreach ($expeditions as $expedition) {
                        if (!is_null($expedition->getExp_cod())) {
                            $this->add_expedition_status_meta_box($method_id, $post->ID, $expedition->getId());
                        }
                    }
                }
            }
        }

        private function add_plugin_not_configured_meta_box()
        {
            add_meta_box('nacex_plugin_not_configured',
                'Nacex',
                array($this, 'plugin_not_configured_view'),
                'shop_order');
        }

        public function plugin_not_configured_view()
        {
            ?><h3>El Plugin de Nacex no está configurado.</h3><?php
        }

        protected abstract function add_generate_expedition_meta_box($carrier_id, $order_id);

        protected abstract function add_expedition_status_meta_box($carrier_id, $order_id, $exp_id);

        public abstract function nacex_gen_exp_meta_box();

        public abstract function nacex_info_exp_meta_box($post, $args);

        private function maybe_show_notice($session_key, $success_msg)
        {
            if (!session_id()) {
                session_start();
            }

            if (isset($_SESSION[$session_key])) {
                $s = unserialize($_SESSION[$session_key]);
                LogWrapper::get_instance()->write_log($s);
                if ($s['error']) {
                    echo NoticeHandler::notice($s['error_msg'], NoticeHandler::ERROR);
                } else {
                    echo NoticeHandler::notice($success_msg);
                }
                unset($_SESSION[$session_key]);
                session_write_close();
                session_unset();

            }
        }

        protected abstract function valid_shipping_method_type($method_id);


    }

endif;