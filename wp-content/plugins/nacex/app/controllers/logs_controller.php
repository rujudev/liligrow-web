<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class NacexLogsController
    {

        private $path = ABSPATH . 'wp-content' . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . 'nacex' . DIRECTORY_SEPARATOR . 'log';

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/../controllers/rates_controller.php');
            $this->init();
        }

        public function init()
        {
            add_action('wp_ajax_nacex_delete_log', array($this, 'delete_log'));
            add_action('wp_ajax_nacex_delete_all', array($this, 'delete_all'));
        }

        public function obtener_estructura_directorios()
        {
            // Se comprueba que realmente sea la ruta de un directorio
            $_url = plugins_url('/nacex/log/');
            if (is_dir($this->path)) {
                // Abre un gestor de directorios para la ruta indicada
                $gestor = opendir($this->path);
                echo "<ul>";

                // Recorre todos los elementos del directorio
                while (($archivo = readdir($gestor)) !== false) {

                    $ruta_completa = $this->path . "/" . $archivo;

                    // Se muestran todos los archivos y carpetas excepto "." y ".."
                    if ($archivo != "." && $archivo != "..") {
                        // Si es un directorio se recorre recursivamente
                        if (is_dir($ruta_completa)) {
                            echo "<li>" . $archivo . "</li>";
                            obtener_estructura_directorios($ruta_completa);
                        } else {
                            echo "<div class = logs>";
                            echo "<p>$archivo</p>";
                            echo "<input type='button' class='button button-primary button-nacex' id='" . $archivo . "' value='" . __('Watch', 'nacex') . "' onclick=javascript:verlog(this.id)>";
                            echo "<input type='button' class='button button-primary button-nacex' id='" . $archivo . "' value='" . __('Delete', 'nacex') . "' onclick=javascript:deletelog(this.id)>";
                            echo "</div>";
                        }
                    }
                }
                closedir($gestor);
                echo "</ul>";
            } else {
                echo __('Wrong file path', 'nacex') . "<br/>";
            }
        }

        public function delete_log()
        {
            //$this->path .= chr(92);
            $this->path .= DIRECTORY_SEPARATOR . $_POST['fichero'];
            unlink($this->path);
        }

        public function delete_all()
        {
            //$_files = glob($this->path . chr(92) . "*");
            $_files = glob($this->path . DIRECTORY_SEPARATOR . "*");
            foreach ($_files as $_file) { // iterate files
                if (is_file($_file))
                    unlink($_file); // delete file
            }

        }

        static public function render()
        {
            include_once(dirname(__FILE__) . '/../views/logs.php');
        }
    }

endif;