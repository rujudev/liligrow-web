<?php

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

require_once('check_version.php');

class UserGuide
{
    //const USER_GUIDE_FILENAME = 'Manual_NXWoocommerce_';
    const USER_GUIDE_FILENAME = 'Manual_NXWoocommerce';
    protected $_version;

    public function __construct()
    {
        $this->_version = new CheckVersion();
    }

    /*public function getUserGuideURL()
    {
        //$html = $this->_version->get_nacex_file('download-ncx-user-guide',self::USER_GUIDE_FILENAME.$this->getLocale().'.pdf');
        $html = $this->_version->get_nacex_file('download-ncx-user-guide', self::USER_GUIDE_FILENAME . '.pdf');
        $html .= "<div id='loader' style='display: none;'>
                <img src='" . plugins_url('nacex/images/loading.gif') . "'>
            </div>";

        return $html;
    }*/

    private function getLocale()
    {
        $lang = get_locale();
        return explode('_', $lang)[0] == 'es' ? 'ES' : 'EN';
    }
}