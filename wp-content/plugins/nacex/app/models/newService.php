<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class newService
    {
        protected $file, $c_h, $log;

        //protected $tracking_url = 'https://www.nacex.es/seguimientoFormularioExterno.do?intcli=';

        public function __construct()
        {
            require_once(dirname(__FILE__) . '/expedition_dao.php');
            require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
            require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');

            $this->file = ConstantsHolder::_path_new_services . ConstantsHolder::_new_services_filename;
            $this->c_h = new ConstantsHolder();
            $this->log = LogWrapper::get_instance();
        }

        // Retornamos todos los transportistas iniciales
        public function getAllServices()
        {
            $codesStd = ConstantsHolder::getServiciosNacex();
            $codesShp = ConstantsHolder::getServiciosNacexShop();
            $codesInt = ConstantsHolder::getServiciosNacexInt();

            return $codesStd + $codesShp + $codesInt;
        }

        /** Operaciones con fichero CSV **/
        public function manageCSV()
        {
            // Loop through the array containing our CSV data.
            $rowfile = 'NACEX_';

            // Creamos esta variable para quitarle el action
            $rows = $_POST;
            unset($rows['action']);

            foreach ($rows as $row) {
                $rowfile .= $row . ';';
            }
            // Cambiamos el último ; por un \n para comenzar en la siguiente línea
            $rowfile = substr_replace($rowfile, "\n", -1);

            // Guardamos/creamos el archivo
            // Con el FILE_APPEND lo que hago es sobreescribir el archivo si ya existe
            file_put_contents($this->file, $rowfile, FILE_APPEND);

            // Instalamos transportistas en BBDD
            //$this->installNewService(substr_replace($rowfile, "", -1));
        }

        /** Replicamos las operaciones anteriores en BBDD **/
        private function installNewService($servicio)
        {
            $this->log->write_log("----");
            $this->log->write_log("INI installNewService");

            $transportista = explode(';', $servicio);
            //wp-content/plugins/nacex/app/models/nacex_carrier_standard.php
        }

        public function removeServicesCSV($toRemoveServices)
        {
            // De file a array: cada fila del archivo se almacena en una posición del array
            $file_out = file($this->file);
            $servicio = '';

            foreach ($toRemoveServices as $toRemove) {
                foreach ($file_out as $key => $value) {
                    if (false !== stripos($value, $toRemove . ';')) {
                        //Delete the recorded line
                        unset($file_out[$key]);
                        break;
                    }
                }
            }

            //Recorded in a file
            file_put_contents($this->file, implode("", $file_out));
        }

        public function editServiceCSV()
        {
            // De file a array: cada fila del archivo se almacena en una posición del array
            $file_out = file($this->file);

            // Guardamos los datos del servicio modificado
            $servicio = '';

            // Tengo que buscar el código y reemplazar el nombre por el nuevo
            foreach ($file_out as $key => $value) {
                if (false !== stripos($value, $_POST['code'] . ';')) {
                    // Creo la nueva línea
                    $servicio = $_POST['code'] . ';' . $_POST['editName'] . ';' . $_POST['newServiceType'];
                    $file_out[$key] = $servicio . "\n";
                    break;
                }
            }

            //Recorded in a file
            file_put_contents($this->file, implode("", $file_out));
        }

    }
endif;