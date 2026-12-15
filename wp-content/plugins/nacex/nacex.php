<?php
/**
 * Plugin Name: Nacex
 * Plugin URI:
 * Description: Plugin Shippments Nacex
 * Author: Nacex development
 * Version: 2.7.6.1
 * Author URI: https://www.nacex.es/
 * Text Domain: nacex
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

register_activation_hook(__FILE__, 'nacex_activate');
register_deactivation_hook(__FILE__, 'nacex_deactivate');
register_uninstall_hook(__FILE__, 'nacex_uninstall');

/*add_filter( 'plugin_action_links', 'disable_plugin_deactivation', 10, 4 );

function disable_plugin_deactivation( $actions, $plugin_file, $plugin_data, $context ) {

    if ( array_key_exists( 'deactivate', $actions ) && in_array( $plugin_file, array(
            'nacex/nacex.php'
        ))) {
        unset($actions['deactivate']);
        $_url = esc_url(admin_url('admin.php?page=nacex'));
        $_url = "<a href=" . $_url . ">Configuración</a>";
        $actions = array(
            'Configuracion' => $_url
        );
    }
    return $actions;
}*/

/* Iniciamos plugin para cargar las traducciones */
function nacex_init()
{
    load_plugin_textdomain('nacex', false, 'nacex/languages');
}

add_action('init', 'nacex_init');

function nacex_check_woocommerce_active()
{
    if (is_multisite()) {
        //if (!in_array('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) {
        if (!array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins')) &&
            !in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
            deactivate_plugins(__FILE__);

            $error_message = __("Nacex plugin requires <b>WooCommerce</b> to be enabled.", 'nacex');
            die($error_message);
        }
    } else {
        if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
            deactivate_plugins(__FILE__);

            $error_message = __("Nacex plugin requires <b>WooCommerce</b> to be enabled.", 'nacex');
            die($error_message);
        }
    }
}

function nacex_activate($networkwide)
{
    nacex_check_woocommerce_active();

    global $wp_rewrite, $wpdb;
    require_once dirname(__FILE__) . '/nacex_loader.php';
    $loader = NacexLoader::get_instance();

    // check if it is a multisite network
    if (is_multisite()) {

        if ($networkwide) {
            $old_blog = $wpdb->blogid;
            // Get all blog ids
            $blogids = $wpdb->get_col("SELECT blog_id FROM $wpdb->blogs");
            foreach ($blogids as $blog_id) {
                switch_to_blog($blog_id);
                if (!$loader->activate()) {
                    die(__("Error during the creation of tables in database.", 'nacex'));
                }
            }
            switch_to_blog($old_blog);
            return;
        }
    }

    // Para habilitar el módulo en un rol determinado
    $roleName = 'shop_manager';
    $role = get_role($roleName);
    $role->add_cap('manage_options');

    if (!$loader->activate()) {
        die(__("Error during the creation of tables in database.", 'nacex'));
    }
    $wp_rewrite->flush_rules(true);
}

function nacex_deactivate($networkwide)
{
    global $wp_rewrite, $wpdb;
    require_once dirname(__FILE__) . '/nacex_loader.php';
    $loader = NacexLoader::get_instance();

    if (is_multisite()) {

        if ($networkwide) {
            $old_blog = $wpdb->blogid;
            // Get all blog ids
            $blogids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->blogs}");
            foreach ($blogids as $blog_id) {
                switch_to_blog($blog_id);
                $loader->deactivate();
            }
            switch_to_blog($old_blog);
            return;
        }
    }

    $loader->deactivate();
    $wp_rewrite->flush_rules(true);
}

function nacex_uninstall()
{
    global $wp_rewrite;
    require_once dirname(__FILE__) . '/nacex_loader.php';
    $loader = NacexLoader::get_instance();
    $loader->uninstall();
    $wp_rewrite->flush_rules(true);
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    require_once(dirname(__FILE__) . '/app/controllers/menu_controller.php');
    require_once(dirname(__FILE__) . '/app/utils/service_factory.php');
    require(dirname(__FILE__) . '/app/utils/file_includer.php');

    /**
     * Load configuration menu
     */

    add_action('plugins_loaded', 'add_config_menu');

    function add_config_menu()
    {
        $menu_controller = &ServiceFactory::get_instance()->get(MenuController::class);
        $menu_controller->init();

        require_once('app/controllers/rates_controller.php');
        new RatesController();
    }

    /**
     * Load Nacex logs
     */

    add_action('plugins_loaded', 'include_logs');

    function include_logs()
    {
        include_once('app/controllers/logs_controller.php');
        ServiceFactory::get_instance()->get(NacexLogsController::class);
    }

    /** DANIEL BARREIRO 03/10/2019 - Añadimos nuestra acción ajax tanto para logueados como externos y ejecutamos función*/
    function nacex_shop_list_callback_function()
    {
        include_once('app/controllers/shop_list_controller.php');
        $list = new ShoplistController();
        //$list->agenciasshop($_POST['cp']);
        $list->agenciasshop($_POST['cp'], $_POST['addr']);
    }

    add_action('wp_ajax_nacex_shop_list', 'nacex_shop_list_callback_function');    // If called from admin panel
    add_action('wp_ajax_nopriv_nacex_shop_list', 'nacex_shop_list_callback_function');    // If called from front end
    /**
     * /DANIEL BARREIRO 03/10/2019
     */

    /** ANTONIO FERNANDEZ  25/10/2019 - Añadimos nuestra acción ajax tanto para logueados como externos y ejecutamos función*/
    function nacex_shop_maps_callback_function()
    {
        include_once('app/controllers/shop_list_controller.php');
        $list = new ShoplistController();
        //$list->agenciasshopmaps($_POST['cp']);
        $add = isset($_POST['addr']) ? $_POST['addr'] : null;
        $list->agenciasshopmaps($_POST['cp'], $add);
    }

    add_action('wp_ajax_nacex_shop_maps', 'nacex_shop_maps_callback_function');    // If called from admin panel
    add_action('wp_ajax_nopriv_nacex_shop_maps', 'nacex_shop_maps_callback_function');    // If called from front end


    function save_nacex_shop_spot()
    {
        $spot = new NacexShopSpot();

        $spot->set_codigo(filter_input(INPUT_POST, 'codigo'));
        $spot->set_alias(filter_input(INPUT_POST, 'alias'));
        $spot->set_nombre(filter_input(INPUT_POST, 'nombre'));
        $spot->set_direccion(filter_input(INPUT_POST, 'direccion'));
        $spot->set_cp(filter_input(INPUT_POST, 'cp'));
        $spot->set_poblacion(filter_input(INPUT_POST, 'poblacion'));
        $spot->set_provincia(filter_input(INPUT_POST, 'provincia'));
        $spot->set_telefono(filter_input(INPUT_POST, 'telefono'));

        NacexShopSpot::set_session_data($spot);

        wp_die();
    }
    add_action('wp_ajax_nopriv_save_nacex_shop_spot', 'save_nacex_shop_spot');
    /**
     * /DANIEL BARREIRO 03/10/2019
     */

    add_action('plugins_loaded', 'include_carriers');

    function include_carriers()
    {
        include_once('app/models/nacex_carrier_standard.php');
        include_once('app/models/nacex_carrier_shop.php');
        include_once('app/models/nacex_carrier_international.php');
    }

    /**
     * Load expedition generation meta boxes
     */

    add_action('plugins_loaded', 'include_expedition_controllers');

    function include_expedition_controllers()
    {
        require_once('app/controllers/expedition_standard_controller.php');
        require_once('app/controllers/expedition_shop_controller.php');
        require_once('app/controllers/expedition_international_controller.php');
        require_once('app/controllers/nacex_masivos_controller.php');
        require_once('app/controllers/nacex_unitario_controller.php');

        $expStdCtrl = new ExpeditionStandardController();
        $expShpCtrl = new ExpeditionShopController();
        $expIntCtrl = new ExpeditionInternationalController();
        $expMsvCtrl = new NacexMasivosController();
        $expUntCtrl = new NacexUnitarioController();

        ServiceFactory::get_instance()->add(ExpeditionStandardController::class, $expStdCtrl);
        ServiceFactory::get_instance()->add(ExpeditionShopController::class, $expShpCtrl);
        ServiceFactory::get_instance()->add(ExpeditionInternationalController::class, $expIntCtrl);
        ServiceFactory::get_instance()->add(NacexMasivosController::class, $expMsvCtrl);
        ServiceFactory::get_instance()->add(NacexUnitarioController::class, $expUntCtrl);
    }

    add_action('plugins_loaded', 'include_expedition_meta_boxes');

    function include_expedition_meta_boxes()
    {
        require_once('app/controllers/expedition_meta_box_standard.php');
        require_once('app/controllers/expedition_meta_box_shop.php');
        require_once('app/controllers/expedition_meta_box_international.php');

        $expStd = new ExpeditionMetaBoxStandard();
        $expShp = new ExpeditionMetaBoxShop();
        $expInt = new ExpeditionMetaBoxInternational();

        ServiceFactory::get_instance()->add(ExpeditionMetaBoxStandard::class, $expStd);
        ServiceFactory::get_instance()->add(ExpeditionMetaBoxShop::class, $expShp);
        ServiceFactory::get_instance()->add(ExpeditionMetaBoxInternational::class, $expInt);
    }

    /**
     * File Includer initialization
     */

    add_action('admin_init', 'file_includer_init');

    function file_includer_init()
    {
        FileIncluder::get_instance()->init();
    }

    /**
     * Init checkout controller
     */

    add_action('plugins_loaded', 'init_checkout_controller');

    function init_checkout_controller()
    {
        require_once(dirname(__FILE__) . '/app/controllers/checkout_controller.php');
        ServiceFactory::get_instance()->get(CheckoutController::class);
    }

    /**
     * Init nacex web service
     */

    add_action('plugins_loaded', 'init_nacex_web_service');

    function init_nacex_web_service()
    {
        require_once(dirname(__FILE__) . '/app/controllers/nacex_web_service.php');
        $nws = new NacexWebService();
        $nws->set_url(get_option('nacex_url_ws') . 'soap');
        ServiceFactory::get_instance()->add(NacexWebService::class, $nws);
    }


    /** DANIEL BARREIRO: 17102019 - Modificado: 19122019 **/
    /**
     * Init nacex download new version
     */
    add_action('wp_ajax_download_nacex_new_version', 'nacex_new_version');
    function nacex_new_version()
    {
        $nsu = new Nacex_Shipping_Utilities();
        $uploadedVersion = isset($_POST['version']) ? $_POST['version'] : '';

        $filename = $nsu->get_new_version($uploadedVersion);
        $filePath = wp_get_upload_dir()['baseurl'] . '/';

        wp_send_json(array('url' => $filePath . $filename));
    }

    function enviar_email_feedback()
    {
        require_once(dirname(__FILE__) . '/app/models/nacex_feedback.php');
        $fb = new NacexFeedback();

        $filename = isset($_POST['filename']) ? $_POST['filename'] : '';
        if ($filename) {
            $fb->deleteEmlFile($filename);
        }

        if (isset($_POST['tipo']) && isset($_POST['nombre']) && isset($_POST['email'])) {
            $tipo = $_POST['tipo'];
            $tipoId = $_POST['tipoId'];
            $nombre = $_POST['nombre'];
            $company = $_POST['company'];
            $email = sanitize_email($_POST['email']);
            $telf = $_POST['telf'];
            $consulta = nl2br($_POST['consulta']);    // El nl2br es para que mantenga los saltos de línea
            $copia = isset($_POST['copia']) ? $_POST['copia'] : null;


            $fb->createEmlFile($tipo, $tipoId, $nombre, $company, $telf, $consulta, $copia, $email);

            $receiverInfo = $fb->getReceiverDetail($tipoId);

            $to = $receiverInfo;
            $subject = 'Feedback Ecommerce | ' . $tipo . ' de la tienda ' . get_bloginfo('name');
            $body = $fb->getBody($tipo, $nombre, $company, $telf, $consulta, $email);
            $headers = array('Content-Type: text/html; charset=UTF-8');

            if (!is_null($copia)) {
                $headers[] = 'Bcc: ' . $email;
            }

            $success = wp_mail($to, $subject, $body, $headers);

            // Si se ejecuta el mensaje de éxito es que se ha enviado el mail
            if ($success) {
                $fb->deleteEmlFile();
            }

            wp_send_json(array('success' => $success));
        }
    }

    add_action('wp_ajax_enviar_mail_feedback', 'enviar_email_feedback');
    /** /DANIEL BARREIRO: 17102019 - Modificado: 19122019 **/

    /** Fix update_otrder_review */
    function custom_updater()
    {
        if (is_checkout()) {
            wp_enqueue_script('jquery');
            ?>
            <script type="text/javascript">
                jQuery(document).ready(function (e) {
                    var $ = jQuery;
                    if (typeof wc_checkout_params === 'undefined')
                        return false;

                    var updateTimer, dirtyInput = false, xhr;

                    //debugger;
                    function update_order_review_table(billingstate, billingcountry) {
                        if (xhr) xhr.abort();
                        $('#order_methods, #order_review').block({
                            message: null,
                            overlayCSS: {
                                background: '#fff url(' + wc_checkout_params.ajax_loader_url + ') no-repeat center',
                                backgroundSize: '16px 16px',
                                opacity: 0.6
                            }
                        });
                        var data = {
                            action: 'woocommerce_update_order_review',
                            security: wc_checkout_params.update_order_review_nonce,
                            billing_state: billingstate,
                            billing_country: billingcountry,
                            post_data: $('form.checkout').serialize()
                        };
                        xhr = $.ajax({
                            type: 'POST',
                            url: wc_checkout_params.ajax_url,
                            data: data,
                            success: function (response) {
                                var order_output = $(response);
                                // Posibles problemas con algunos checkouts, donde se mostrarían 2 elementos por culpa del response['fragments']['.woocommerce-checkout-payment']
                                $('#order_review').html(response['fragments']['.woocommerce-checkout-review-order-table'] + response['fragments']['.woocommerce-checkout-payment']);
                                $('body').trigger('update_checkout');
                            },
                            error: function () {
                                console.log('ERROR');
                            }
                        });
                    }

                    jQuery('.state_select').change(function (e, params) {
                        update_order_review_table(jQuery(this).val(), jQuery('#billing_country').val());
                    });
                });
            </script>
            <?php
        }
    }
   // add_action('wp_footer', 'custom_updater', 50);

    function ajax_init_zones()
    {
        require_once(dirname(__FILE__) . '/app/controllers/nacex_zones_controller.php');
        require_once(dirname(__FILE__) . '/app/utils/log_wrapper.php');
        $zones = new NacexZonesController();
        $log = new LogWrapper();

        $log->write_log('Nacex - Instalando e inicializando zonas');

        $zones->init_zones();
        ?>
        <div class="updated notice">
        <p><?php echo __('Zones installed and initialized successfully!', 'nacex') ?></p>
        </div><?php
        $log->write_log('Nacex - Zonas instaladas');
        die();
    }

    add_action('wp_ajax_init_zones', 'ajax_init_zones');


    /** Llamada a Cron de WP para poder ejecutar las actualizaciones de pedidos por detrás **/
    // add a 15 minutes cron schedule
    add_filter('cron_schedules', 'add_nacex_cron_interval');
    function add_nacex_cron_interval($schedules)
    {
        $schedules['fifteen_munutes'] = array(
            'interval' => 900,
            'display' => esc_html__('Every 15 minutes'),
        );

        $schedules['half_hour'] = array(
            'interval' => 1800,
            'display' => esc_html__('Every 30 minutes'),
        );

        $schedules['every_hour'] = array(
            'interval' => 3600,
            'display' => esc_html__('Every hour'),
        );

        // Opción por defecto
        $schedules['four_hours'] = array(
            'interval' => 14400,
            'display' => esc_html__('Every 4 hours'),
        );

        $schedules['eight_hours'] = array(
            'interval' => 28800,
            'display' => esc_html__('Every 8 hours'),
        );

        return $schedules;
    }

    // register your cronjob
    add_action('wp', function () {
        // Si la opción de la configuración está seleccionada añade el cron
        if (get_option('nacex_background_syncro') === 'SI' && !wp_next_scheduled('nacex_update_statuses_sync_cronjob'))
            wp_schedule_event(time(), 'four_hours', 'nacex_update_statuses_sync_cronjob');
    });

    // the registered cron hook, that'll fire your function
    add_action('nacex_update_statuses_sync_cronjob', 'update_DDBB_statuses');

    function update_DDBB_statuses()
    {
        if (get_option('nacex_background_syncro') === 'SI') {

            require_once(dirname(__FILE__) . '/app/controllers/nacex_update_order_statuses.php');
            require_once(dirname(__FILE__) . '/app/utils/log_wrapper.php');
            $statuses = new NacexUpdateOrderStatuses();
            $log = new LogWrapper();

            $log->write_log('Nacex Cron - Iniciar Acualización de estados por BBDD...');
            $statuses->updateOrderStatusDataBase();
            $log->write_log('Nacex Cron - ¡Actualización de estados completada!');
        }
    }


    /* Controlamos el error de CORS */
    add_action('rest_api_init', function () {

        /* unhook default function */
        remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');

        /* then add your own filter */
        add_filter('rest_pre_serve_request', function ($value) {
            $origin = get_http_origin();
            if ($origin) {
                header('Access-Control-Allow-Origin: ' . esc_url_raw($origin));
            } else {
                header('Access-Control-Allow-Origin: ' . esc_url_raw(site_url()));
            }
            header('Access-Control-Allow-Methods: GET');

            return $value;
        });
    }, 15);

    /* Añadimos configuración en la página de plugins */
    add_filter('plugin_action_links_nacex/nacex.php', 'ncx_settings_link');
    function ncx_settings_link($links)
    {
        // Build and escape the URL.
        $url = esc_url(add_query_arg(
            'page',
            'nacex',
            get_admin_url() . 'admin.php'
        ));
        // Create the link.
        $settings_link = "<a href='$url'>" . __('Settings', 'nacex') . '</a>';
        /*
        // Adds the link to the end of the array.
        //array_push(
        */
        //Añade el enlace al inicio del array
        array_unshift(
            $links,
            $settings_link
        );
        return $links;
    }

    /** Añadimos función para registrar los JS y poder traducirlos **/
    function nacex_enqueue_admin_scripts()
    {
        // Sin traducciones
        wp_register_script('config_form_event_handlers', plugins_url('/nacex/app/views/public/js/config_form_event_handlers.js'));
        wp_register_script('Nacex_Constants', plugins_url('/nacex/app/views/public/js/Nacex_Constants.js'));
        wp_register_script('nacex_masivos_generate', plugins_url('/nacex/app/views/public/js/nacex_masivos_generate.js'));
        wp_register_script('nacex_masivos_search', plugins_url('/nacex/app/views/public/js/nacex_masivos_search.js'));
        wp_register_script('Nacex_MessagesandLogs', plugins_url('/nacex/app/views/public/js/Nacex_MessagesandLogs.js'));
        wp_register_script('nacex_unitario_generate', plugins_url('/nacex/app/views/public/js/nacex_unitario_generate.js'));
        wp_register_script('nacex_unitario_search', plugins_url('/nacex/app/views/public/js/nacex_unitario_search.js'));
        wp_register_script('jquery_validate', plugins_url('/nacex/lib/jquery-validate/jquery.validate.min.js'));
        wp_register_script('additional-methods', plugins_url('/nacex/lib/jquery-validate/additional-methods.min.js'));
        wp_register_script('Nacex_MiscLibrary', plugins_url('/nacex/app/views/public/js/Nacex_MiscLibrary.js'));

        // Con traducciones
        wp_enqueue_script('config_form_validation', plugins_url('/nacex/app/views/public/js/config_form_validation.js'), array('jquery_validate'));
        wp_enqueue_script('delivery_notes_event_handlers', plugins_url('/nacex/app/views/public/js/delivery_notes_event_handlers.js'));
        wp_enqueue_script('nacex_expedition_info_event_handlers', plugins_url('/nacex/app/views/public/js/nacex_expedition_info_event_handlers.js'));
        wp_enqueue_script('nacex_international_generate_expedition_event_handlers', plugins_url('/nacex/app/views/public/js/nacex_international_generate_expedition_event_handlers.js'));
        //wp_enqueue_script('Nacex_MiscLibrary', plugins_url('/nacex/app/views/public/js/Nacex_MiscLibrary.js'));
        wp_enqueue_script('nacex_masivo_event_handlers', plugins_url('/nacex/app/views/public/js/nacex_masivo_event_handlers.js'));
        wp_enqueue_script('nacex_shop_generate_expedition_event_handlers', plugins_url('/nacex/app/views/public/js/nacex_shop_generate_expedition_event_handlers.js'));
        wp_enqueue_script('nacex_standard_generate_expedition_event_handlers', plugins_url('/nacex/app/views/public/js/nacex_standard_generate_expedition_event_handlers.js'));
        wp_enqueue_script('nacex_unitario_event_handlers', plugins_url('/nacex/app/views/public/js/nacex_unitario_event_handlers.js'));

        // Asignamos textos para variables
        cargar_traducciones_cfv('config_form_validation', 'conf_form_val');
        cargar_traducciones_dneh('delivery_notes_event_handlers', 'dneh');
        cargar_traducciones_neieh('nacex_expedition_info_event_handlers', 'neieh');
        cargar_traducciones_nigeeh('nacex_international_generate_expedition_event_handlers', 'nigeeh');
        cargar_traducciones_mass_ev_hand('nacex_masivo_event_handlers', 'mass_ev_hand');
        cargar_traducciones_nml('Nacex_MiscLibrary', 'nml');
        cargar_traducciones_nsgeeh('nacex_shop_generate_expedition_event_handlers', 'nsgeeh');
        cargar_traducciones_nsgeeh('nacex_standard_generate_expedition_event_handlers', 'nsgeeh'); // Me ahorro la función porque es igual que la shop
        cargar_traducciones_mass_ev_hand('nacex_unitario_event_handlers', 'mass_ev_hand'); // Me ahorro la función porque es igual que la shop

        // Cargamos scripts de admin
        if (is_admin()) {
            // Añadimos el icono personalizado al menú

            // Register admin styles.
            wp_register_style('nacex_admin_menu_styles', plugins_url() . '/nacex/app/views/public/css/admin.css', array());
            // Add RTL support for admin styles.
            wp_style_add_data('nacex_admin_menu_styles', 'rtl', 'replace');
            // Sitewide menu CSS.
            wp_enqueue_style('nacex_admin_menu_styles');

            // Cargamos los estilos de woocommerce para que se muestren las etiquetas igual que en el listado de pedidos
            wp_enqueue_style('admin_css', plugins_url('woocommerce') . '/assets/css/admin.css');
        }
    }

    // Admin area
    add_action('admin_enqueue_scripts', 'nacex_enqueue_admin_scripts');
    // Frontend
    //add_action('wp_enqueue_scripts', 'nacex_enqueue_admin_scripts');

    function cargar_traducciones_cfv($handle, $name)
    {
        $trans = array(
            'text1' => __("No blank spaces allowed", 'nacex'),
            'text2' => __("Wrong zip code", 'nacex'),
            'text3' => __("Is not one of the selected", 'nacex'),
            'text4' => __("You must select at least one service Nacex standard or NacexShop", 'nacex'),
            'text5' => __("Invalid characters", 'nacex'),
            'text6' => __("Username must be made up by alphanumeric characters or valid email address", 'nacex'),
            'text7' => __("Wrong Agency/Customer id/s", 'nacex'),
            'text8' => __("Wrong departments id/s", 'nacex')
        );
        wp_localize_script($handle, $name, $trans);
    }

    function cargar_traducciones_dneh($handle, $name)
    {
        $trans = array(
            'text1' => __("Nacex list", 'nacex'),
            'text2' => __("Insert a valid date", 'nacex')
        );
        wp_localize_script($handle, $name, $trans);
    }

    function cargar_traducciones_neieh($handle, $name)
    {
        $trans = array(
            'text1' => __('Error connecting IONA to print delivery note', 'nacex'),
            'text2' => __('Error', 'nacex')
        );
        wp_localize_script($handle, $name, $trans);
    }

    function cargar_traducciones_nigeeh($handle, $name)
    {
        $trans = array(
            'text1' => __("Observations field must not exceed 76 chars. Please, modify the value", 'nacex'),
            'text2' => __("Shipment content field cannot be NONE", 'nacex'),
            'text3' => __("Content description field is mandatory", 'nacex'),
            'text4' => __("Phone", 'nacex'),
            'text5' => __("Email", 'nacex')
        );
        wp_localize_script($handle, $name, $trans);
    }

    function cargar_traducciones_mass_ev_hand($handle, $name)
    {
        $trans = array(
            'cce1' => __('No expedition selected to create', 'nacex'),
            'cce2' => __('No service type selected', 'nacex'),
            'plce1' => __("Order Cannot be processed", 'nacex'),
            'plce2' => __("ERROR description", 'nacex'),
            'plce3' => __("The order", 'nacex'),
            'plce4' => __("it has been created successfully with delivery note number", 'nacex'),
            'plcetot1' => __("Total Delivery notes to create", 'nacex'),
            'plcetot2' => __("Total delivery notes with error", 'nacex'),
            'plcetot3' => __("Total Delivery notes created", 'nacex'),
            'csc1' => __("You cannot choose more than one service at a time", 'nacex'),
            'pac1' => __("Phone", 'nacex'),
            'pac2' => __("Email", 'nacex'),
            'ctm1' => __("Edit order", 'nacex'),
            'ctm2' => __("Order", 'nacex'),
            'ctm3' => __("Order status", 'nacex'),
            'ctm4' => __("Customer", 'nacex'),
            'ctm5' => __("Delivery note number", 'nacex'),
            'ctm6' => __("Shipping method", 'nacex'),
            'ctm7' => __("Generate pending", 'nacex'),
            'ctm8' => __("Go to order", 'nacex'),
            'ctm9' => __("Shipments to reprint", 'nacex'),
            'ctm10' => __("Shipments to generate", 'nacex'),
            'be1' => __("Insert a valid date", 'nacex'),
            'be2' => __('You have to choose at least one service type in order to show you the related orders', 'nacex')
        );
        wp_localize_script($handle, $name, $trans);
    }

    function cargar_traducciones_nml($handle, $name)
    {
        $trans = array(
            'text1' => __("No expedition selected to print", 'nacex'),
            'text2' => __("Shipment content field cannot be NONE", 'nacex'),
            'text3' => __("Content description field is mandatory", 'nacex')
        );
        wp_localize_script($handle, $name, $trans);
    }

    function cargar_traducciones_nsgeeh($handle, $name)
    {
        $trans = array(
            'text1' => __("Observations field must not exceed 76 chars. Please, modify the value", 'nacex')
        );
        wp_localize_script($handle, $name, $trans);
    }

    /* Funcionalidad añadir nuevos servicios */
    /**
     * Init nacex newService
     */

    add_action('plugins_loaded', 'init_nacex_newService');

    function init_nacex_newService()
    {
        require_once(dirname(__FILE__) . '/app/controllers/newServices.php');
        ServiceFactory::get_instance()->get(newServicesController::class);
    }

endif;