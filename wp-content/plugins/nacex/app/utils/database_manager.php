<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class DatabaseManager
{

    private $log;

    public function __construct()
    {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');

        $this->log = LogWrapper::get_instance();
    }

    /**
     * Creates a table in the database.
     *
     * @param string $table
     * @param string $attr
     * @param string $constr
     * @param string $opt
     */
    public function create_table($table, $attr, $constr = '', $opt = '')
    {
        $constr_str = $constr === '' ? '' : ", $constr";
        $table_name = $this->table_name($table);

        $query = "CREATE TABLE IF NOT EXISTS $table_name (
                $attr
                $constr_str) $opt;";

        $result = $this->query($query);
        /*
        if (!$result) {
            $this->log->write_log("DatabaseManager - (CREATE TABLE) Error al crear tabla ||| QUERY: ".$this->log->indent_new_lines($query), LogWrapper::ERROR);
        } else {
            $this->log->write_log("DatabaseManager - (CREATE TABLE) Tabla creada ||| QUERY: ".$this->log->indent_new_lines($query));
        }
		*/
        return $result !== false;
    }

    /**
     * Returns the complete name of a table.
     *
     * @param string $name
     * @return string
     * @global $wpdb
     */
    public function table_name($name)
    {
        global $wpdb;

        return $wpdb->prefix . $name;
    }

    public function query($query)
    {
        global $wpdb;

        $result = $wpdb->query($query);

        $this->log->log_db_query($query, $wpdb->last_error, $wpdb->last_error ? LogWrapper::ERROR : LogWrapper::INFO);

        /*
        if ($result === false) {
            $this->log->write_log("DatabaseManager - (QUERY) QUERY: ".$this->log->indent_new_lines($query), LogWrapper::ERROR);
        } else {
            $this->log->write_log("DatabaseManager - (QUERY) QUERY: ".$this->log->indent_new_lines($query));
        }
        */

        return $result;
    }

    /**
     * Drops a table.
     *
     * @param string $table
     */
    public function drop_table($table)
    {
        $table_name = $this->table_name($table);
        $query = "DROP TABLE $table_name;";

        $result = $this->query($query);
        /*
        if (!$result) {
            $this->log->write_log("DatabaseManager - (DROP TABLE) Error al borrar tabla ||| QUERY: ".$query, LogWrapper::ERROR);
        } else {
            $this->log->write_log("DatabaseManager - (DROP TABLE) Tabla borrada ||| QUERY: ".$query);
        }
        */
    }

    /**
     * Performs an insert on the database.
     *
     * @param string $table
     * @param array $values
     * @return boolean
     * @global $wpdb
     */
    public function insert($table, $values)
    {
        global $wpdb;

        $table_name = $this->table_name($table);
        $result = $wpdb->insert($table_name, $values);

        $this->log->log_db_insert($table_name, $values, $wpdb->last_error, $wpdb->last_error ? LogWrapper::ERROR : LogWrapper::INFO);

        /*
        if (!$result) {
            $this->log->write_log("DatabaseManager - (INSERT) Error al insertar tupla ||| TABLE: $table_name - VALUES: \n".$this->log->make_pretty($values), LogWrapper::ERROR);
        } else {
            $this->log->write_log("DatabaseManager - (INSERT) Tupla insertada ||| TABLE: $table_name - VALUES: \n".$this->log->make_pretty($values));
        }
        */

        return $result === 1 ? true : false;
    }

    public function select_row($query, $output_type = ARRAY_A)
    {
        global $wpdb;

        $result = $wpdb->get_row($query, $output_type);

        $this->log->log_db_get_row($query, $result, $wpdb->last_error, $wpdb->last_error ? LogWrapper::ERROR : LogWrapper::INFO);

        /*
        if (is_null($result)) {
            $this->log->write_log("DatabaseManager - (SELECT) Error al seleccionar tupla ||| QUERY: $query", LogWrapper::ERROR);
        } else {
            $this->log->write_log("DatabaseManager - (SELECT) Tupla seleccionada ||| QUERY: $query - RESULT: \n".$this->log->make_pretty($result));
        }
        */

        return $result;
    }

    public function update($table, $values, $where, $format = null, $where_format = null)
    {
        global $wpdb;

        $table_name = $this->table_name($table);
        $result = $wpdb->update($table_name, $values, $where, $format, $where_format);

        $this->log->log_db_update($table_name, $values, $where, $wpdb->last_error, $wpdb->last_error ? LogWrapper::ERROR : LogWrapper::INFO);

        /*
        $values_str = json_encode($values);
        $where_str = json_encode($where);
        if ($result === false) {
            $this->log->write_log("DatabaseManager - (UPDATE) Error al modificar tupla ||| TABLE: $table_name - VALUES: $values_str - WHERE: $where_str", LogWrapper::ERROR);
        } else if ($result === 0) {
            $this->log->write_log("DatabaseManager - (UPDATE) Ningún campo de la tupla se ha modificado ||| TABLE: $table_name - VALUES: $values_str - WHERE: $where_str", LogWrapper::WARNING);
        } else {
            $this->log->write_log("DatabaseManager - (UPDATE) Tupla modificada ||| TABLE: $table_name - VALUES: $values_str - WHERE: $where_str");
        }
        */

        return $result;
    }

    public function get_results($query)
    {
        global $wpdb;

        $result = $wpdb->get_results($query, ARRAY_A);

        $this->log->log_db_get_results($query, $result, $wpdb->last_error, $wpdb->last_error ? LogWrapper::ERROR : LogWrapper::INFO);

        /*
        if (is_null($result)) {
            $this->log->write_log("DatabaseManager - (SELECT) Error al seleccionar tuplas ||| ".$this->log->indent_new_lines("QUERY: $query"), LogWrapper::ERROR);
        } else {
            $this->log->write_log("DatabaseManager - (SELECT) Tuplas seleccionadas ||| ".$this->log->indent_new_lines("QUERY: $query \nRESULT: " . $this->log->make_pretty($result)));
        }
        */

        return $result;
    }

    public function delete($table, $where, $where_format)
    {
        global $wpdb;

        $table_name = $this->table_name($table);
        $result = $wpdb->delete($table_name, $where, $where_format);

        $this->log->log_db_delete($table_name, $where, $wpdb->last_error, $wpdb->last_error ? LogWrapper::ERROR : LogWrapper::INFO);

        /*
        $where_str = json_encode($where);
        if (!$result) {
            $this->log->write_log("DatabaseManager - (DELETE) Error al eliminar tupla ||| TABLE: $table_name - WHERE: $where_str", LogWrapper::ERROR);
        } else {
            $this->log->write_log("DatabaseManager - (DELETE) Tupla eliminada ||| TABLE: $table_name - WHERE: $where_str");
        }
        */

        return $result;
    }

    public function add_foreign_key($from_table, $from_attr, $to_table, $to_attr, $options = null)
    {
        $from_table = $this->table_name($from_table);
        $to_table = $this->table_name($to_table);

        $alter_engine = "ALTER TABLE `$to_table` ENGINE=InnoDB;";
        $result_alter_engine = $this->query($alter_engine);

        //$query = "ALTER TABLE `$from_table` ADD FOREIGN KEY (`$from_attr`) REFERENCES `$to_table` (`$to_attr`) $options;";
        $query = "ALTER TABLE `$from_table` REFERENCES `$to_table` (`$to_attr`) $options;";

        $result = $this->query($query);

        return $result;
    }
}