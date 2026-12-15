<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class AdditionalOrderInformationController
{

    const INST_LENGTH = 600;
    const OBS_LENGTH = 76;

    const INST_DEFAULT_FILE = 'nacex_instrucciones_adicionales.php';

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');
    }

    public function get_additional_instructions($order_id, $ins_adi)
    {
        //$inst = get_option('nacex_inst_adic', self::INST_DEFAULT_FILE);
        return $this->handle_info($ins_adi, self::INST_LENGTH, $order_id);
    }

    private function handle_info($info, $max_length, $order_id)
    {
        $tipo = $max_length === self::INST_LENGTH ? 'instrucciones adicionales' : 'observaciones';
        if ($this->is_filename($info)) {
            $path = ABSPATH . "wp-content/plugins/nacex/includes/$info";
            if (file_exists($path)) {
                // If exists file and is readable
                $text = '';
                try {
                    include $path; // Set $text with some order data
                } catch (Exception $e) {
                    $msg = $e->getMessage();
                    LogWrapper::get_instance()->write_log("AdditionalOrderInformationController - Excepción capturada en el archivo plantilla: $info ||| Mensaje: $msg", LogWrapper::ERROR);
                    return '';
                }

                if (strlen($text) > $max_length) {
                    $text = substr($text, 0, $max_length);
                    $sanitized_text = preg_replace("/\r|\n/", "", $text);
                    LogWrapper::get_instance()->write_log("AdditionalOrderInformationController - Se ha recortado el texto de las $tipo, ya que supera la longitud máxima ($max_length caracteres). ||| Pedido: $order_id ||| Texto definitivo: $sanitized_text", LogWrapper::WARNING);
                }

                return $text;
            } else {
                LogWrapper::get_instance()->write_log("AdditionalOrderInformationController - El archivo plantilla a incluir no existe: $path ||| No se han incluido las $tipo ||| Pedido: $order_id", LogWrapper::ERROR);
                return '';
            }
        } else {
            // Return the plain text
            return $info;
        }
    }

    private function is_filename($subject)
    {
        return preg_match('/^\w+.php$/', $subject) === 1;
    }

    public function get_observations($order_id)
    {
        $obs = get_option('nacex_obs');

        return $this->handle_info($obs, self::OBS_LENGTH, $order_id);
    }

}