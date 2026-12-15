<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class NacexFeedback
{

    public $fileurl;
    public $filepath;
    //public $removepath;
    protected $filename;

    public function __construct()
    {
        $this->fileurl = plugins_url('nacex/files/');
        $this->filepath = ABSPATH . 'wp-content' . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . 'nacex' . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR;
        //$this->removepath = get_plugins( 'nacex' ) . DIRECTORY_SEPARATOR .'files' . DIRECTORY_SEPARATOR;
        $this->filename = $this->filepath . 'sendEmail_' . date('dmY_His') . '.eml';
    }

    public function getFileUrl()
    {
        return $this->fileurl;
    }

    public function getFilePath()
    {
        return $this->filepath;
    }

    public function getBody($tipo, $nombre, $company, $telf, $consulta, $email)
    {
        require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
        $nws = new NacexWebService();

        $usuario = get_option('nacex_wsusername');
        $abonado = get_option('nacex_agcli');

        $html = '<p>' . __('Correo de Atención al cliente de', 'nacex') . ' ' . get_bloginfo("name") . '</p>
        <p>' . __('Información del sistema:', 'nacex') . ' ' . $nws->getSystemInfo() . '</p>';
        $html .= "<ul>
            <li><strong>" . __('Usuario de WS:', 'nacex') . "</strong> $usuario</li>
            <li><strong>" . __('URL Tienda:', 'nacex') . "</strong> " . get_site_url() . "</li>
            <li><strong>" . __('Abonado:', 'nacex') . "</strong> $abonado</li>
            <li><strong>" . __('Tipo de consulta:', 'nacex') . "</strong> $tipo</li>
            <li><strong>" . __('Nombre y apellidos:', 'nacex') . "</strong> $nombre</li>
            <li><strong>" . __('Empresa:', 'nacex') . "</strong> $company</li>
            <li><strong>" . __('Email:', 'nacex') . "</strong> $email</li>
            <li><strong>" . __('Teléfono:', 'nacex') . "</strong> $telf</li>
        </ul>
        <p><strong>" . __('Consulta:', 'nacex') . "</strong></p><p>$consulta</p>";
        return $html;
    }

    /** EML FILE **/
    public function createEmlFile($tipo, $tipoId, $nombre, $company, $telf, $consulta, $copia, $email)
    {

        require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
        $nws = new NacexWebService();

        $wsUser = get_option('nacex_wsusername');
        $abonado = get_option('nacex_agcli');
        $sender = get_option('nacex_feedback_sender');

        $eml = "From: " . $sender . "
To: " . $this->getReceiverDetail($tipoId) . "
";
        if ($copia)
            $eml .= "Bcc: $email
";
        $eml .= "MIME-Version: 1.0
Content-Type: text/html; charset=\"utf-8\"
Content-Transfer-Encoding: 8bit
Subject:=?utf-8?Q?Feedback Ecommerce | $tipo desde " . get_bloginfo("name") . "?=

<p>" . __('Correo de Atención al cliente de', 'nacex') . ' ' . get_bloginfo("name") . "</p>
<p>" . __('Información del sistema:', 'nacex') . ' ' . $nws->getSystemInfo() . "</p>
<ul>
    <li><strong>" . __('Usuario de WS:', 'nacex') . "</strong> $wsUser</li>
    <li><strong>" . __('URL Tienda:', 'nacex') . "</strong> " . get_site_url() . "</li>
    <li><strong>" . __('Abonado:', 'nacex') . "</strong> $abonado</li>
    <li><strong>" . __('Tipo de consulta:', 'nacex') . "</strong> $tipo</li>
    <li><strong>" . __('Nombre y apellidos:', 'nacex') . "</strong> $nombre</li>
    <li><strong>" . __('Empresa:', 'nacex') . "</strong> $company</li>
    <li><strong>" . __('Email:', 'nacex') . "</strong> $email</li>
    <li><strong>" . __('Teléfono:', 'nacex') . "</strong> $telf</li>
</ul>
<p><strong>" . __('Consulta:', 'nacex') . "</strong></p><p>$consulta</p>";

        file_put_contents($this->filename, $eml);
    }

    public function getReceiverDetail($tipoId)
    {
        /* Receiver Detail */
        $receiverEmail = [
            0 => [
                //'email' => 'daniel.barreiro@nacex.com',
                'email' => 'atencion.informatica@nacex.com',
                'opciones' => ['imm2', 'dim', 'dcm', 'dg']
            ],
            1 => [
                'email' => $this->getOperativaEmail(),
                'opciones' => ['co', 'ca', 'ien', 'iex']
            ],
            2 => [
                'email' => $this->getComercialEmail(),
                'opciones' => ['cc']
            ]/*,
            3 => [
                'email' => $this->_helper->getDelegadoEmail(),
                'opciones' => 'ca,ien,iex'
            ]*/
        ];

        // Con un array_column miro si la opción existe en opciones y me devuelva el email
        $column = array_column($receiverEmail, 'opciones');
        $key = '';
        foreach ($column as $k => $value) {
            if (array_search($tipoId, $value) !== false) {
                $key = $k;
                break;
            }
        }

        return $receiverEmail[$key]['email'];
    }

    public function getOperativaEmail()
    {
        $datos = $this->formEmail();
        $dir = $datos[1] == 'es' ? 'operativa' : 'operativo';

        $email = $datos[0] . $dir . '@nacex.' . $datos[1];
        return $email;
    }

    /*** ASIGNACIÓN DE CORREOS DE ENVÍO DE FEEDBACK ***/
    public function formEmail()
    {
        $abo = get_option('nacex_agcli');
        $agencia = explode('/', $abo)[0];

        $datos = [$agencia . '.'];

        if (substr($agencia, 0, 1) == '7')  //Clientes Portugal
            $datos[] = 'pt';
        else
            $datos[] = 'es';

        return $datos;
    }

    public function getComercialEmail()
    {
        $datos = $this->formEmail();
        $dir = $datos[1] == 'es' ? 'comercial' : 'comercial';

        $email = $datos[0] . $dir . '@nacex.' . $datos[1];
        return $email;
    }

    public function deleteEmlFile($file = null)
    {
        if ($file)
            wp_delete_file($this->filepath . $file);
        else
            wp_delete_file($this->filename);
    }

    public function filesExist()
    {
        if ($files = glob($this->filepath . 'sendEmail_*.eml'))
            return $files;
        else
            return false;
    }

    public function getInfoFile($file)
    {
        $datosEmail = $this->readFile($file);

        $text = $datosEmail['from'] . '?' . $datosEmail['to'];
        isset($datosEmail['bcc']) ? $text .= '&' . $datosEmail['bcc'] : $text .= '';
        $text .= '&subject=' . $datosEmail['subject'] . '&body=' . $datosEmail['body'];

        return $text;
    }

    public function readFile($file)
    {
        $datosEmail = array();
        $lines = file($file);
        $subj = 0;

        $datosEmail['from'] = trim(explode(': ', $lines[0])[1]);
        $datosEmail['to'] = trim(explode(': ', $lines[1])[1]);
        // Si hay bcc
        if (strpos($lines[2], 'Bcc:') !== false) {
            $datosEmail['bcc'] = trim(explode(': ', $lines[2])[1]);
            $subj = 6;
        } else
            $subj = 5;

        $datosEmail['subject'] = substr(trim(explode(':', $lines[$subj])[1]), 10, -2);
        $datosEmail['body'] = '';

        for ($i = $subj + 1; $i < sizeof($lines); $i++) {
            if (strpos($lines[$i], '<li>') !== false) {
                $datosEmail['body'] .= '    - ' . trim(strip_tags($lines[$i])) . '%0D%0A';
            } elseif (strpos($lines[$i], 'ul>') !== false) {  // <ul> & </ul>
                $datosEmail['body'] .= '';
            } else {
                if ($i == $subj + 1) $datosEmail['body'] .= trim(strip_tags($lines[$i]));
                else $datosEmail['body'] .= trim(strip_tags($lines[$i])) . '%0D%0A%0D%0A';
            }
        }

        return $datosEmail;
    }

    /*public function getDelegadoEmail() {
        $datos = $this->formEmail();
        $dir = $datos[1] == 'es' ? 'delegado' : 'delecao';

        $email = $datos[0] . $dir . '@nacex.' . $datos[1];
        return $email;
    }*/
}