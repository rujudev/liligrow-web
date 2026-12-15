<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class CheckVersion
{

    private $nsu;

    public function __construct()
    {
        $this->nsu = new Nacex_Shipping_Utilities();
        $this->remove_files();
    }

    private function remove_files()
    {
        // Buscaremos si el archivo está en la carpeta de uploads
        $fileZip = glob(wp_get_upload_dir()['basedir'] . '/nacex*.zip'); // Devuelve array con las coincidencias
        if ($fileZip) unlink($fileZip[0]); // Como sólo habrá 1 archivo zip, elimino ese
        $filePdf = glob(wp_get_upload_dir()['basedir'] . '/Manual_NXWoocommerce*.pdf'); // Devuelve array con las coincidencias
        if ($filePdf) unlink($filePdf[0]); // Como sólo habrá 1 archivo pdf, elimino ese
    }

    public function check_new_version()
    {
        $module_version = Version::get_ncx_version();
        //$module_version = '0.9.2'; // Pruebas para que aparezca el mensaje de actualización
        $uploadedVersion = '';
        $html = '';
        $beta = false;

//        $ftp_files = $this->nsu->getFTPContent();
        /*$ftp_files = $this->nsu->FTPCurlConnection('list');

        if ($ftp_files) {
            // Buscamos la última versión por el nombre del archivo
            foreach ($ftp_files as $el) {
                // Busco la carpeta y la version del módulo
                if (strpos($el, 'nacex') !== false) {
                    $file = trim(substr($el, strpos($el, 'nacex')));
                    $uploadedVersion = trim(substr(explode('-', $file)[1], 0, -4));
                }
            }
        } else
            return false;

        // Si hay espacios en blanco es que es una versión BETA
        if (strpos($uploadedVersion, ' ') !== false) {
            $beta = true;
            $uploadedVersion = explode(' ', $uploadedVersion)[0];
        }

        // Versión actual MENOR o INFERIOR que la subida en el FTP (-1)
        if (version_compare($module_version, $uploadedVersion) == -1) {
            $html .= '<div class="new-version">';
            $html .= 'Nueva versión disponible: <strong>' . $uploadedVersion . '</strong>';
            $html .= $beta ? ' BETA ' : ' ';
            $html .= '<a href="javascript:void(0)" id="download-ncx-new-version">Descargar ahora</a>';
            $html .= '</div>';
            $html .= "<div id='loader' style='display: none;'>
                <img src='" . plugins_url('nacex/images/loading.gif') . "'>
            </div>";

            $html .= '<div id="accordion" class="changelog">
                <span id="seeChangelog">Ver lista de cambios</span>
                <div id="contentChangelog">';
            $html .= $this->nsu->getChangeLog($module_version);
            $html .= '</div></div>';

            $html .= $this->get_nacex_file('download-ncx-new-version', $uploadedVersion);
        }

        return $module_version . $html;*/
    }

    public function get_nacex_file($id, $uploadedVersion)
    {
        $html = "<script>
            jQuery( document ).ready(function() {
                
                jQuery('#$id').on('click', function() {

                    jQuery.ajax({
                        type: 'POST',
                        url: '" . admin_url('admin-ajax.php') . "',
                        data: {action: 'download_nacex_new_version' , version: '" . $uploadedVersion . "'},
                        beforeSend: function(){
                            // Show image container
                            jQuery('#loader').show();
                        },
                        success: function(data) {
                            if(data.url) {
                                window.open(data.url);
                                // Añadimos el timeout para que se elimine el archivo descargado recientemente de la carpeta del servidor
                                setTimeout(function(){window.location.reload();},500);
                            }
                        },
                        error: function(error) {
                            console.log('data response error:: ' + JSON.stringify(error));
                            alert('" . __('There has been an error on dowloading the file', 'nacex') . "');
                        },
                        complete:function(data){
                            // Hide image container
                            jQuery('#loader').hide();
                        }
                    });
                });
            })";
        $html .= '</script>';

        return $html;
    }
}