<?php
/** DANIEL BARREIRO: 27082019 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class CSVReader
    {
        /**
         * Show insert button on backend
         */
        function show_import_notice($type)
        {
            /*if($type == 'std') $type_name = 'estandar';
            elseif($type == 'int') $type_name = 'internacional';
            else $type_name = $type;*/

            echo "<div class='updated notice-nacex'>";
            echo "<p>";
            echo __("In this section you will be able to import rates from a CSV file (comma separated). To update a specific value you can do it directly from the table below.", 'nacex');
            echo "<form action='#' method='post' enctype='multipart/form-data'>";
            echo "<input type='file' name='tarifasCSV' id='tarifasCSV'>";
            echo "<input type='submit' value='" . __('Upload CSV', 'nacex') . "' name='submit' class='button button-primary button-nacex' />";
            echo "<a class='button button-primary button-nacex' style='margin:0.25em 1em' href='" . plugins_url('nacex/app/views/public/sample') . "/tarifas_nacex.csv' target='_blank'>" . __('Download CSV demo', 'nacex') . "</a>";
            echo "</form>";
            echo "</p>";
            echo "</div>";
        }

        /**
         * Create and insert posts from CSV files
         */
        function import_csv_data($type, $tablename)
        {
            global $wpdb;
            $_array_respuesta = array();

            if (isset($_FILES["tarifasCSV"]) && !empty($_FILES["tarifasCSV"]['tmp_name'])) {

                // Cogemos la tabla con el prefijo de wp
                $tableName = $wpdb->prefix . $tablename;

                $tmpName = $_FILES['tarifasCSV']['tmp_name'];
                // Devuelve el CSV como array por [fila0] => [ [0] => valor_col1, [1] => valor_col2...], [fila1] => [...] ...
                $csvAsArray = array_map('str_getcsv', file($tmpName));
                /*$_chivato = 0;
                $_array_item = array();
                foreach ($csvAsArray as $_item ){
                    if ($_chivato != 0 ) {
                        array_push($_array_item,explode(",", $_item[0]));
                    }
                    $_chivato++;
                }*/
                $header = array_shift($csvAsArray);

                // Recorremos todas las filas del array (csv)
                $linea = 2;
                for ($i = 0; $i < sizeof($csvAsArray); $i++) {
                    // Creamos los datos para que coincidan las columnas de la tabla de BBDD con las del array de los datos
                    $data = [
                        $header[0] => utf8_encode($csvAsArray[$i][0]),
                        $header[1] => $csvAsArray[$i][1],
                        $header[2] => $csvAsArray[$i][2],
                        /** INFO: ANTONIO FERNANDEZ - 09/09/2019: Añadimos el campo 4 del fichero csv para que coja el tipo de servicio */
                        $header[3] => $csvAsArray[$i][3]
                        //'nacex_tarifa_tip_serv' => $type
                    ];

                    /** INFO: ANTONIO FERNANDEZ - 25/11/2019: se revisan los errores linea a linea en la inserción de tarifas por csv */
                    switch ($data):
                        case !in_array($data["nacex_tarifa_zona_id"], ConstantsHolder::ZONAS_NACEX):
                            $_array_respuesta['Linea ' . $linea] = 'ZoneError';
                            $linea++;
                            break;
                        case !array_key_exists($data["nacex_tarifa_tip_serv"], ConstantsHolder::getServiciosNacex()):
                            $_array_respuesta['Linea ' . $linea] = 'ServError';
                            $linea++;
                            break;
                        case !is_numeric($data["nacex_tarifa_peso"]):
                            $_array_respuesta['Linea ' . $linea] = 'PesoError';
                            $linea++;
                            break;
                        case !is_numeric($data["nacex_tarifa_importe"]):
                            $_array_respuesta['Linea ' . $linea] = 'ImpError';
                            $linea++;
                            break;
                        default:
                            $formato = array('%s', '%d', '%f', '%s');
                            $wpdb->replace($tableName, $data, $formato);
                            $_array_respuesta['Linea ' . $linea] = 'Correcta';
                            $linea++;
                    endswitch;

                    // Damos formato a los campos que vamos a insertar
                    /*$formato = array('%s','%d','%f','%s');

                    // Importamos los datos. Usamos el replace por si hay alguna fila repetida la actualiza
                    $resultado = $wpdb->replace($tableName, $data, $formato);*/
                }
                //return true;
                return $_array_respuesta;

            } else
                return $_array_respuesta = $_array_respuesta['Vacio'];
        }
    }
endif;