<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class NoticeHandler
{
    const SUCCESS = 'notice notice-success';
    const ERROR = 'notice notice-error';
    const WARNING = 'notice notice-warning';
    const INFO = 'notice notice-info';

    public static function notice($msg, $type = self::SUCCESS, $dismissible = true)
    {
        $dis = $dismissible ? ' is-dismissible' : '';

        $xml = "<div class='$type $dis' style='margin-left: 0; margin-right: 0;'><p>$msg</p></div>";

        return $xml;
    }
}