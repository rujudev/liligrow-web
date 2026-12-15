<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class NacexLogs
    {

        private $path = ABSPATH . 'wp-content/plugins/nacex/log/';

        public function obtener_estructura_directorios()
        {
            // Se comprueba que realmente sea la ruta de un directorio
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

        static public function render()
        {
            include_once(dirname(__FILE__) . '/../views/logs.php');
        }
    }

endif;