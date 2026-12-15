<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class FileIncluder
    {

        const CONTROLLER = 'app/controllers/';
        const MODEL = 'app/models/';
        const VIEW = 'app/views/';
        const UTIL = 'app/utils/';

        private static $file_includer = null;
        private $plugin_url;
        private $plugin_path;

        public function init()
        {
            $this->plugin_url = plugins_url('/../../', __FILE__);
            $this->plugin_path = dirname(__FILE__) . '/../../';
        }

        public static function get_instance()
        {
            if (!self::$file_includer instanceof self) {
                self::$file_includer = new self;
            }
            return self::$file_includer;
        }

        public function get_plugin_url()
        {
            return $this->plugin_url;
        }

        public function get_plugin_path()
        {
            return $this->plugin_path;
        }

        public function require_file($type, $filename)
        {
            $this->require_filepath($this->get_plugin_path() . $type . $filename);
        }

        public function get_php_files_in_directory($directory, $options = array())
        {
            $filenames = array();
            if (is_dir($directory)) {
                if (isset($options['recursive'])) {
                    $filenames = $this->scandir_recursive($directory);
                } else {
                    $filenames = scandir($directory);
                }
                $filenames = array_filter($filenames, array($this, 'is_php_file'));
            }

            return $filenames;
        }

        public function include_php_files_in_directory_starting_with($directory,
                                                                     $start)
        {
            $filenames = $this->get_php_files_in_directory($directory);

            foreach ($filenames as $filename) {
                $length = strlen($start);
                if (substr($filename, 0, $length) == $start) {
                    $file = $directory . $filename;
                    include_once($file);
                }
            }
        }

        public function require_php_files_in_directory($directory)
        {
            $filenames = $this->get_php_files_in_directory($directory);
            $filepaths = array();

            foreach ($filenames as $filename) {
                $filepath = $directory . $filename;
                $filepaths[] = $filepath;
                $this->require_filepath($filepath);
            }
            return $filenames;
        }

        private function is_php_file($filename)
        {
            return preg_match('/.+\.php$/', $filename);
        }

        private function require_filepath($filepath)
        {
            require_once $filepath;
            return true;
        }
    }

endif;