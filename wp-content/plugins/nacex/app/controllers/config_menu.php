<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class ConfigMenu
{

    const TABLE = 'options';

    private $nws;

    private $log;

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/nacex_web_service.php');
        require_once(dirname(__FILE__) . '/../utils/service_factory.php');
        require_once(dirname(__FILE__) . '/../utils/database_manager.php');
        require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');
        require_once(dirname(__FILE__) . '/../utils/notice_handler.php');
        require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
        require_once(dirname(__FILE__) . '/../controllers/nacex_zones_controller.php');

        $this->init();
    }

    /**
     * Initializes the hooks for the configuration menu.
     */
    public function init()
    {
        add_action('admin_post_config_form', array($this, 'save_config'));

        $this->nws = &ServiceFactory::get_instance()->get(NacexWebService::class);
        $this->log = LogWrapper::get_instance();

        /** DANIEL BARREIRO: 27082019 **/

        // Añadimos el icono personalizado al menú

        if (is_admin()) {
            // Register admin styles.
            wp_register_style('nacex_admin_menu_styles', plugins_url() . '/nacex/app/views/public/css/admin.css', array());
            // Add RTL support for admin styles.
            wp_style_add_data('nacex_admin_menu_styles', 'rtl', 'replace');
            // Sitewide menu CSS.
            wp_enqueue_style('nacex_admin_menu_styles');
        }

        /** /DANIEL BARREIRO: 27082019 **/
    }

    /**
     * Renders the configuration form view.
     */
    static public function render()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized user');
        }

        self::maybe_show_notice();

        include_once(dirname(__FILE__) . '/../views/nacex_configuration_page.php');
    }

    private static function maybe_show_notice()
    {
        if (!session_id()) {
            session_start();
            if (isset($_SESSION['nacex_config_result'])) {
                ?>
                <div style="height: 25px"></div><?php // Margin top
                $s = unserialize($_SESSION['nacex_config_result']);
                if ($s[0] === 'ERROR') {
                    echo NoticeHandler::notice($s[1], NoticeHandler::ERROR);
                } else {
                    echo NoticeHandler::notice($s[1]);
                }
                unset($_SESSION['nacex_config_result']);
            }
            session_write_close();
        }
    }

    /**
     * Saves the configuration form from a POST.
     */
    public function save_config()
    {
        /**todo:
         * check $_post use
         */

        $this->log->write_log("ConfigMenu - save_config() - INICIO");

        // Nonce verification
        $nonce = filter_input(INPUT_POST, 'save_config_field',
            FILTER_SANITIZE_SPECIAL_CHARS);
        if (!wp_verify_nonce($nonce, 'save_config_action')) {
            wp_die('Nonce verification failed');
        }

        // DB update
        $this->post_update_options($_POST);

        // NacexWebService URL update
        $url = filter_input(INPUT_POST, 'nacex_url_ws');
        if (!is_null($url)) {
            $this->nws->set_url($url . 'soap');
        }

        $valid_user = $this->validate_user();

        // Set session with the result
        if ($valid_user) {
            $result = array('SUCCESS', __('Module Nacex is configured and online!', 'nacex'));
            update_option('nacex_plugin_configurado', 'SI');
        } else {
            if ($valid_user) {
                $message = __('The exchange service is not available for the indicated subscriber.', 'nacex');
            } else {
                $message = __('Wrong Web Service user', 'nacex');
            }
            $result = array('ERROR', __('Could not configure plugin', 'nacex') . ": $message");
            update_option('nacex_plugin_configurado', 'NO');
        }

        if (!session_id()) {
            session_start();
            $_SESSION['nacex_config_result'] = serialize($result);
            session_write_close();
        }

        // Redirect to Nacex configuration page
        wp_redirect(admin_url('admin.php?page=nacex'));

        $this->log->write_log("ConfigMenu - save_config() - FIN - " . $result[0] . " - " . $result[1]);

        die();
    }

    /**
     * Updates the plugin configuration on the database.
     *
     * @param array $params Params of a POST request.
     */
    private function post_update_options($params)
    {
        foreach (array_keys($params) as $key) {
            if (substr($key, 0, 5) === "nacex" && isset($params[$key])) {
                $value = is_array($params[$key]) ? $params[$key] : filter_input(INPUT_POST, $key, FILTER_SANITIZE_SPECIAL_CHARS);
                update_option($key, $value);
                // If safe roles it will update the permissions
                if ($key == 'nacex_available_roles') {
                    $this->add_nacex_permissions_roles($value);

                    global $wp_roles;
                    $all_roles = $wp_roles->roles;
                    $this->remove_nacex_permissions_roles($all_roles,$value);

                }
            }
        }
    }

    /**
     * lluis.casamajor@nacex.com - 10/09/21
     * Updates Nacex plugin permissions roles.
     *
     * @param array = $roles: roles of options db nacex_available_roles
     */
    private function add_nacex_permissions_roles($roles) {
        foreach ( $roles as $rol){
            if ($rol != "none"){
                $rol = strtr($rol, " ", "_");
                $role = get_role(strtolower($rol));
                if (isset($role)){
                    $role->add_cap('manage_options');
                }
            }
        }
    }
    /**
     * lluis.casamajor@nacex.com - 28/09/21
     * Remove Nacex plugin permissions roles.
     *
     * @param array = $roles_enabled: roles of options db nacex_available_roles
     * @param array = $roles: all roles of wordpress
     */
    private function remove_nacex_permissions_roles($roles,$roles_enabled){
        foreach( $roles as $rol){
            if ( $rol['name'] != 'Super admin' && $rol['name'] != 'Administrator' && $rol['name'] != 'Author' && $rol['name'] != 'Contributor' && $rol['name'] != 'Subscriber' && $rol['name'] != 'Customer'){
                foreach ($roles_enabled as $rol_enabled) {
                    if ($rol['name'] != "none" && $rol_enabled != $rol['name']) {
                        if (isset($rol['capabilities']['manage_options']) && $rol['capabilities']['manage_options'] === true) {
                            $role_n = strtolower($rol['name']);
                            $role_n = strtr($role_n, " ", "_");
                            $role = get_role($role_n);
                            if (array_key_exists('manage_options', $role->capabilities)) {
                                $role->remove_cap('manage_options');
                            }
                        }
                    }
                }
            }
        }
    }
    private function validate_user()
    {
        $user = filter_input(INPUT_POST, 'nacex_wsusername');

        $pass = filter_input(INPUT_POST, 'nacex_wspassword');
        if (!$pass) {
            $pass = get_option('nacex_wspassword', '');
        }
        $valid_user = $this->nws->check_connection($user, $pass);
        return $valid_user;
    }

    /**
     * Initializes the default plugin configuration on the database.
     */
    public function init_default_config()
    {
        if (get_option('nacex_clean_db', 'SI') !== 'SI') {
            return;
        }

        update_option('nacex_serv_back_or_front', 'B');
        update_option('nacex_show_f_expe_state', 'NO');
        update_option('nacex_act_tracking', 'SI');
        update_option('nacex_importe_fijo_val', '0');
        update_option('nacex_importe_min_grat', 'NO');
        update_option('nacexshop_importe_fijo_val', '0');
        update_option('nacexshop_importe_min_grat', 'NO');
        update_option('nacex_tip_cob', 'O');
        update_option('nacex_tip_ree', 'O');
        update_option('nacex_tip_env', '2');
        update_option('nacex_tip_env_int', 'M');
        update_option('nacex_inst_pers', 'NO');
        update_option('nacex_ins_adi_q_r', 'NO');
        update_option('nacex_comentarios_cli_sino', 'NO');
        update_option('nacex_ret', 'NO');
        update_option('nacex_ref_pers', 'NO');
        update_option('nacex_default_tip_seg', 'N');
        update_option('nacex_default_imp_seg', '0');
        update_option('nacex_tip_preal', 'N');
        update_option('nacex_bultos', 'C');
        update_option('nacex_peso', 'C');
        update_option('nacex_gastos_manipulacion', 'NO');
        update_option('nacex_logoservs_width', '38');
        update_option('nacex_show_carrier_desc', 'SI');
        update_option('nacex_logo_pack', 'icons_orange_background|jpg');
        update_option('nacex_carrier_desc_color', '#fc9303');
        update_option('nacex_mostrar_coste0', 'NO');
        update_option('nacex_force_genform', 'SI');
        update_option('nacex_ws_importe', 'SI');
        update_option('nacex_save_log', 'SI');
        update_option('nacex_show_errors', 'NO');
        update_option('nacex_clean_db', 'NO');
        update_option('nacexint_importe_min_grat', 'NO');
        update_option('nacex_inst_adic', 'nacex_instrucciones_adicionales.php');
        //update_option('nacex_folder_ftp', 'nacex_');
        update_option('nacex_feedback_sender', '');
        update_option('nacex_background_syncro', 'SI');

        $this->log->write_log("ConfigMenu - init_default_config() - Configuración por defecto del plugin inicializada");

    }

    /**
     * Deletes the plugin configuration from the database.
     */
    public function delete_config()
    {
        $this->log->write_log("ConfigMenu - delete_config() - INICIO");

        $db = &ServiceFactory::get_instance()->get(DatabaseManager::class);

        $table = $db->table_name(self::TABLE);

        $query = "DELETE FROM $table WHERE option_name LIKE 'nacex%' OR option_name LIKE 'woocommerce_nacex%';";

        $db->query($query);

        $this->delete_shipping_config(ConstantsHolder::getServiciosNacex());
        $this->delete_shipping_config(ConstantsHolder::getServiciosNacexShop());
        $this->delete_shipping_config(ConstantsHolder::getServiciosNacexInt());

        $this->log->write_log("ConfigMenu - delete_config() - FIN");
    }

    public function delete_shipping_config($services)
    {
        foreach ($services as $key => $value) {
            delete_option('woocommerce_' . $key . '_settings');
        }
    }
}