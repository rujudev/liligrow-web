<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class RateDAO
{

    const MAIN_TABLE = 'nacex_tarifas';
    const HIS_TABLE = 'nacex_tarifas_his';
    const ZONES_TABLE = 'woocommerce_shipping_zones';

    private $db;

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/../utils/service_factory.php');
        require_once(dirname(__FILE__) . '/../utils/database_manager.php');
        require_once(dirname(__FILE__) . '/rate.php');
        require_once(dirname(__FILE__) . '/rate_his.php');

        $this->db = &ServiceFactory::get_instance()->get(DatabaseManager::class);
    }

    public function create_all_tables()
    {
        return $this->create_main_table() && $this->create_his_table();
    }

    /** INFO: ANTONIO FERNANDEZ - 06/09/2019: Cambiamos nacex_tarifa_tip_serv a VARCHAR(20)
     * para que en vez de coger std, shop o int, coja el metodo de envio*/
    private function create_main_table()
    {
        $table = self::MAIN_TABLE;
        $attributes =
            'nacex_tarifa_id        INT NOT NULL AUTO_INCREMENT,
                nacex_tarifa_zona_id    VARCHAR(35) NOT NULL,
                nacex_tarifa_peso       INT NOT NULL,
                nacex_tarifa_importe    DECIMAL(6,2) NOT NULL,
                nacex_tarifa_tip_serv   VARCHAR(20) NOT NULL';
        $constraints =
            'PRIMARY KEY (nacex_tarifa_id),
                UNIQUE(nacex_tarifa_zona_id, nacex_tarifa_peso, nacex_tarifa_tip_serv)';
        $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8';

        $result = $this->db->create_table($table, $attributes, $constraints, $options);
        $result_alter = $this->db->add_foreign_key(self::MAIN_TABLE, 'nacex_tarifa_zona_id', self::ZONES_TABLE, 'zone_id', 'ON DELETE CASCADE');
        return $result;
    }

    /** INFO: ANTONIO FERNANDEZ - 06/09/2019: Cambiamos nacex_tarifa_his_tip_serv a VARCHAR(20)
     * para que en vez de coger std, shop o int, coja el metodo de envio*/

    private function create_his_table()
    {
        $table = self::HIS_TABLE;
        $attributes =
            'nacex_tarifa_his_id        INT,
                nacex_tarifa_his_zona_id    VARCHAR(35) NOT NULL,
                nacex_tarifa_his_peso       INT NOT NULL,
                nacex_tarifa_his_importe    DECIMAL(6,2) NOT NULL,
                nacex_tarifa_his_fecha      DATETIME NOT NULL,
                nacex_tarifa_his_tip_serv   VARCHAR(20) NOT NULL';
        $constraints =
            'PRIMARY KEY (nacex_tarifa_his_zona_id, nacex_tarifa_his_peso, nacex_tarifa_his_tip_serv, nacex_tarifa_his_fecha)';
        $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8';

        $result = $this->db->create_table($table, $attributes, $constraints, $options);
        $result_alter1 = $this->db->add_foreign_key(self::HIS_TABLE, 'nacex_tarifa_his_id', self::MAIN_TABLE, 'nacex_tarifa_id', 'ON DELETE SET NULL');
        $result_alter2 = $this->db->add_foreign_key(self::HIS_TABLE, 'nacex_tarifa_his_zona_id', self::ZONES_TABLE, 'zone_id', 'ON DELETE CASCADE');
        return $result;
    }

    public function drop_all_tables()
    {
        $this->drop_his_table();
        $this->drop_main_table();
    }

    private function drop_his_table()
    {
        $this->db->drop_table(self::HIS_TABLE);
    }

    private function drop_main_table()
    {
        $this->db->drop_table(self::MAIN_TABLE);
    }

    public function select_rate_for_package($zone_id, $weight, $id)
    {
        $table_name = $this->db->table_name(self::MAIN_TABLE);

        $peso = intval(ceil($weight));


        /** INFO: ANTONIO FERNANDEZ - 06/09/2019: Modificamos la query para que devuelva la tarifa rate correcta
         * teniendo en cuenta el metodo del servicio*/

        $query = "SELECT * FROM $table_name WHERE nacex_tarifa_zona_id = '$zone_id' AND nacex_tarifa_tip_serv = '$id' AND nacex_tarifa_peso >= $peso ORDER BY nacex_tarifa_peso ASC;";

        $result = $this->db->get_results($query);

        return (is_null($result) || !(is_array($result) && count($result) > 0)) ? false : new Rate($result[0]);
    }

    public function select_all($tip_serv = '')
    {
        /*$where = $tip_serv === '' ? '' :
                "WHERE nacex_tarifa_tip_serv = '$tip_serv'";*/

        $table_name = $this->db->table_name(self::MAIN_TABLE);

        /** INFO: ANTONIO FERNANDEZ - 06/09/2019: ordena la vista por zona, metodo y peso */
        $query = "SELECT * FROM $table_name ORDER BY nacex_tarifa_zona_id,nacex_tarifa_tip_serv,nacex_tarifa_peso ASC;";

        $result = $this->db->get_results($query);

        if (is_null($result)) {
            return false;
        }

        $rates = array();
        foreach ($result as $item) {
            $rates[] = new Rate($item);
        }

        return $rates;
    }

    public function insert($rate)
    {
        $result = $this->db->insert(self::MAIN_TABLE, $rate->get_serialized_data());

        if ($result) {
            $rate_db = $this->select_by_zone_and_weight($rate->get_zona_id(), $rate->get_peso(), $rate->get_tip_serv());
            if ($rate_db) {
                $rate_his = new RateHis($rate_db);
                $this->db->insert(self::HIS_TABLE, $rate_his->get_serialized_data());
            }
        }

        return $result;
    }

    private function select_by_zone_and_weight($zone, $weight, $tip_serv)
    {
        $table_name = $this->db->table_name(self::MAIN_TABLE);

        $query = "SELECT * FROM $table_name
                WHERE nacex_tarifa_zona_id = $zone AND nacex_tarifa_tip_serv = '$tip_serv' AND nacex_tarifa_peso = $weight;";

        $result = $this->db->get_results($query);

        return (is_null($result) || !(is_array($result) && count($result) > 0)) ? false : new Rate($result[0]);
    }

    public function delete($id)
    {
        $rate = $this->select($id);
        if ($rate) {
            $rate_his = new RateHis($rate);
        }

        $result = $this->db->delete(self::MAIN_TABLE,
            array('nacex_tarifa_id' => $id), array('%d'));

        if ($result && isset($rate_his)) {
            $data = $rate_his->get_serialized_data();
            $data['nacex_tarifa_his_id'] = null;
            $this->db->insert(self::HIS_TABLE, $data);
        }

        return $result;
    }

    public function select($id)
    {
        $query = 'SELECT * FROM '
            . $this->db->table_name(self::MAIN_TABLE)
            . ' WHERE nacex_tarifa_id = ' . $id . ';';

        $result = $this->db->select_row($query);

        return is_null($result) ? false : new Rate($result);
    }

    public function update($rate)
    {
        $values = $rate->get_serialized_data();

        $where = array(
            'nacex_tarifa_id' => $rate->get_id()
        );

        $result = $this->db->update(self::MAIN_TABLE, $values, $where);

        if ($result) {
            $rate_db = $this->select($rate->get_id());
            if ($rate_db) {
                $rate_his = new RateHis($rate_db);
                $this->db->insert(self::HIS_TABLE, $rate_his->get_serialized_data());
            }
        }

        return $result;
    }

    // Shipping zones methods

    public function get_zone_name($zone_id)
    {
        $table_name = $this->db->table_name(self::ZONES_TABLE);
        $query = "SELECT zone_name FROM $table_name WHERE zone_id = $zone_id;";

        $result = $this->db->select_row($query);

        return is_null($result) ? false : $result['zone_name'];
    }

    public function get_all_zones()
    {
        $table_name = $this->db->table_name(self::ZONES_TABLE);
        $query = "SELECT zone_id, zone_name FROM $table_name;";

        $result = $this->db->get_results($query);
        return $result;
    }

    public function exists_rates_table()
    {
        $table = $this->db->table_name(self::MAIN_TABLE);
        $exists_table = $this->db->query("SHOW TABLES LIKE '$table';") === 1;
        return $exists_table;
    }
}