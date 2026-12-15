<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class LogWrapper
{

    const INDENTATION = "\n\t\t\t\t\t  ";

    const INFO = 'INFO';
    const ERROR = 'ERROR';
    const WARNING = 'WARNING';

    private static $log_wrapper = null;

    private $dir_path;
    private $dir_url;

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/version.php');

        $this->dir_path = dirname(__FILE__) . '/../../log/';
        $this->dir_url = plugins_url('/../../log/', __FILE__);
    }

    /**
     * Gets an instance of the class.
     *
     * @return LogWrapper
     */
    public static function get_instance()
    {
        if (!self::$log_wrapper instanceof self) {
            self::$log_wrapper = new self;
        }
        return self::$log_wrapper;
    }

    /**
     * Gets the url of the log file.
     *
     * @return string
     */
    public function get_log_url()
    {
        return $this->dir_url . 'nacex_' . current_time("Ymd") . '.log';
    }

    /**
     * Checks if exists a log file for today.
     *
     * @return boolean
     */
    public function exists_today_log()
    {
        return file_exists($this->get_log_path());
    }

    /**
     * Gets the path of the log file.
     *
     * @return string
     */
    public function get_log_path()
    {
        return $this->dir_path . 'nacex_' . current_time("Ymd") . '.log';
    }

    /**
     * Writes a new message to the log file. If the file doesn't exist, it is
     * created.
     *
     * @param string $msg
     * @return boolean
     */
    public function write_log($msg, $type = self::INFO)
    {
        if ($this->enabled() || $type === self::ERROR) {
            file_put_contents($this->get_log_path(), $this->format_log($msg, $type),
                FILE_APPEND);
            return true;
        }
        return false;
    }

    /*
	public function write($class, $method, $msg, $type = self::INFO) {
		if ($this->enabled() || $type === self::ERROR) {
			file_put_contents($this->get_log_path(), $this->format($class, $method, $msg, $type), FILE_APPEND);
			return true;
		}
		return false;
	}
    */

    /**
     * Checks if the debug admin option is enabled.
     *
     * @return boolean
     */
    public function enabled()
    {
        return get_option('nacex_save_log') === 'SI';
    }

    /**
     * Adds additional log information to a message.
     *
     * @param string $msg
     * @return string
     */
    private function format_log($msg, $type = self::INFO)
    {
        $info = '[' . current_time('mysql') .
            '] <WP: ' . Version::get_wp_version() .
            ' - WC: ' . Version::get_wc_version() .
            ' - NCX: ' . Version::get_ncx_version(). '>';
        $ms = '[' . $type . '] ' . print_r($msg,true) . "\n";
        $ms = $info . ' ' . $ms;
        return $ms;
    }

    public function log_db_query($query, $error_msg = null, $type = self::INFO)
    {
        $header = $this->get_log_header($type);
        $query = $this->indent_new_lines($query);

        $log = "$header DATABASE QUERY: $error_msg" . self::INDENTATION . $query;
        return $this->write($log . "\n", $type);
    }


    // AUXILIARY FUNCTIONS

    private function get_log_header($type)
    {
        $timestamp = current_time('mysql');
        $wp_version = Version::get_wp_version();
        $wc_version = Version::get_wc_version();
        $nx_version = Version::get_ncx_version();

        return "[$timestamp] <WP: $wp_version - WC: $wc_version - NCX: $nx_version> [$type]";
    }

    private function indent_new_lines($string)
    {
        return rtrim(preg_replace("/\r|\n/", self::INDENTATION, $string));
    }

    private function write($msg, $type)
    {
        if ($this->enabled() || $type === self::ERROR) {
            file_put_contents($this->get_log_path(), $msg, FILE_APPEND);
            return true;
        }
        return false;
    }

    public function log_db_insert($table, $values, $error_msg = null, $type = self::INFO)
    {
        if (!is_array($values)) {
            return false;
        }

        $header = $this->get_log_header($type);
        $columns = implode(", ", array_keys($values));
        $values = implode(", ", array_values($values));
        $query = "INSERT INTO $table ($columns) VALUES ($values)";

        $log = "$header DATABASE QUERY: $query" . self::INDENTATION . "Error: $error_msg";
        return $this->write($log . "\n", $type);
    }

    public function log_db_get_row($query, $result, $error_msg = null, $type = self::INFO)
    {
        $header = $this->get_log_header($type);
        $query = $this->indent_new_lines($query);
        $result = $this->indent_new_lines($this->make_pretty($result));

        $log = "$header DATABASE QUERY: $error_msg" . self::INDENTATION . "QUERY: $query" . self::INDENTATION . "RESULT: $result";
        return $this->write($log . "\n", $type);
    }

    private function make_pretty($object)
    {
        return json_encode($object, JSON_PRETTY_PRINT);
    }

    public function log_db_update($table, $values, $where, $error_msg = null, $type = self::INFO)
    {
        $header = $this->get_log_header($type);
        $set = $this->db_column_value_format($values);
        $where = $this->db_where_format($where);
        $query = $this->indent_new_lines("UPDATE $table\nSET $set\nWHERE $where;");

        $log = "$header DATABASE QUERY: $error_msg" . self::INDENTATION . $query;
        return $this->write($log . "\n", $type);
    }


    // LOGS

    private function db_column_value_format($array)
    {
        if (!is_array($array)) {
            return '';
        }

        $text = '';
        $i = 0;
        foreach ($array as $column => $value) {
            $value = is_string($value) ? "'$value'" : $value;
            $comma = $i === 0 ? '' : ',';
            $text .= "$comma $column = $value";

            $i++;
        }

        return $text;
    }

    private function db_where_format($array)
    {
        if (!is_array($array)) {
            return '';
        }

        $text = '';
        $i = 0;
        foreach ($array as $column => $value) {
            $value = is_string($value) ? "'$value'" : $value;
            $and = $i === 0 ? '' : ' AND';
            $text .= "$and $column = $value";

            $i++;
        }

        return $text;
    }

    public function log_db_get_results($query, $results, $error_msg = null, $type = self::INFO)
    {
        $header = $this->get_log_header($type);
        $query = $this->indent_new_lines($query);
        $results = $this->indent_new_lines($this->make_pretty($results));

        $log = "$header DATABASE QUERY: $error_msg" . self::INDENTATION . "QUERY: $query";//  . self::INDENTATION . "RESULT: $results";
        return $this->write($log . "\n", $type);
    }

    public function log_db_delete($table, $where, $error_msg = null, $type = self::INFO)
    {
        $header = $this->get_log_header($type);
        $where = $this->db_where_format($where);
        $query = $this->indent_new_lines("DELETE FROM $table\nWHERE $where;");

        $log = "$header DATABASE QUERY: $error_msg" . self::INDENTATION . $query;
        return $this->write($log . "\n", $type);
    }

    public function log_ws_request($xml, $method, $type = self::INFO)
    {
        $header = $this->get_log_header($type);
        $xml = $this->format_xml($xml);

        $log = "$header SOAP REQUEST - $method" . self::INDENTATION . $xml;
        return $this->write($log . "\n", $type);
    }

    public function format_xml($xml)
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->loadXML($xml);
        $dom->formatOutput = true;
        $msg = $dom->saveXML();
        return rtrim(preg_replace("/\r|\n/", "\n\t\t\t\t\t  ", $msg));
    }

    public function log_ws_response($xml, $method, $type = self::INFO)
    {
        $header = $this->get_log_header($type);
        if ($type === self::INFO) {
            $xml = $this->format_xml($xml);
        }

        $log = "$header SOAP RESPONSE - $method" . self::INDENTATION . $xml;
        return $this->write($log . "\n", $type);
    }

    private function format($class, $method, $msg, $type)
    {
        $timestamp = current_time('mysql');
        $wp_version = Version::get_wp_version();
        $wc_version = Version::get_wc_version();
        $nx_version = Version::get_ncx_version();

        return "[$timestamp] <WP: $wp_version - WC: $wc_version - NCX: $nx_version> [$type] $class <$method> -\t$msg";
    }
}