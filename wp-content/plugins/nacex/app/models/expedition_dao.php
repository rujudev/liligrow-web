<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class ExpeditionDAO
{

    const TABLE = 'nacex_expediciones';
    const TABLE_TMP = 'nacex_expediciones_tmp';
    const TABLE_OLD = 'nacex_expediciones_old';
    const ORDERS_TABLE = 'posts';

    private $db;
    private $nws;

    public function __construct()
    {
        require_once(dirname(__FILE__) . '/../utils/service_factory.php');
        require_once(dirname(__FILE__) . '/../utils/database_manager.php');
        require_once(dirname(__FILE__) . '/../models/expedition.php');
        require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
        require_once(dirname(__FILE__) . '/../controllers/nacex_web_service.php');
        $this->db = &ServiceFactory::get_instance()->get(DatabaseManager::class);
        $this->nws = &ServiceFactory::get_instance()->get(NacexWebService::class);
    }

    /**
     * Drops the expeditions table from the database.
     */
    public function drop_table()
    {
        $table = $this->db->table_name(self::TABLE);
        $exists_table = $this->db->query("SHOW TABLES LIKE '$table';") === 1;
        if ($exists_table) {
            $this->db->drop_table(self::TABLE);
        }

        $table_old = $this->db->table_name(self::TABLE_OLD);
        $exists_table_old = $this->db->query("SHOW TABLES LIKE '$table_old';") === 1;
        if ($exists_table_old) {
            $this->db->drop_table(self::TABLE_OLD);
        }
    }

    /**
     * Inserts an expedition on the expeditions table.
     *
     * @param Expedition $expedition
     * @return boolean
     */
    public function insert($expedition)
    {
        // Comprobamos si la fecha de baja NO es NULL. Estamos insertando una expedición nueva, por lo que no tendría que tener este campo lleno
        if (!is_null($expedition->getFecha_baja())) $expedition->setFecha_baja(null);
        $result = $this->db->insert(self::TABLE, $expedition->get_serialized_data());
        return $result;
    }

    /**
     * Gets an expedition from the table, given an ID. If no expedition found,
     * returns false.
     *
     * @param int $id
     * @return boolean|Expedition
     */
    public function select($id)
    {
        $table_name = $this->db->table_name(self::TABLE);
        $query = "SELECT * FROM $table_name WHERE id = $id;";

        $result = $this->db->select_row($query);

        return is_null($result) ? false : new Expedition($result);
    }

    /**
     * Da de baja una expedición a nivel de BBDD - DANIEL BARREIRO : 03032020
     *
     * @param int $exp_cod
     * @return boolean|Expedition
     */
    public function bajaExp($exp_cod)
    {
        $data = ['fecha_baja' => current_time('mysql')];

        $where = array(
            'exp_cod' => $exp_cod,
            'fecha_baja' => '0000-00-00 00:00:00',
            'fecha_baja' => null
        );

        $this->db->update(self::TABLE, $data, $where);
    }

    /** INFO : ANTONIO FERNANDEZ - 04/09/2019: Seleccionar el pedido por el codigo de expedición PARA NACEX CAMBIO */
    public function select_by_exp_cod($expcod)
    {
        $table_name = $this->db->table_name(self::TABLE);
        $query = "SELECT * FROM $table_name WHERE exp_cod = $expcod;";

        $result = $this->db->select_row($query);

        return is_null($result) ? false : new Expedition($result);
    }

    public function select_by_order($id)
    {
        $table_name = $this->db->table_name(self::TABLE);
        $query = "SELECT * FROM $table_name WHERE id_envio_order = $id;";

        $results = $this->db->get_results($query);

        if (is_null($results)) {
            return false;
        }

        $expeditions = array();
        foreach ($results as $item) {
            $expeditions[] = new Expedition($item);
        }

        return $expeditions;
    }

    public function select_between_dates($ini = null, $end = null, $actives = true)
    {
        $table_name = $this->db->table_name(self::TABLE);

        $where_ini = $ini ? 'fecha_alta >= "' . $ini->format('Y-m-d H:i:s') . '"' : '';
        $where_end = $end ? 'fecha_alta <= "' . $end->format('Y-m-d H:i:s') . '"' : '';

        //$where = "WHERE (fecha_baja IS NULL OR fecha_baja = '0000-00-00 00:00:00') AND fecha_alta IS NOT NULL ";
        $where = "WHERE fecha_alta IS NOT NULL ";
        if ($where_ini) {
            $where .= " AND $where_ini ";
        }
        if ($where_end) {
            $where .= " AND $where_end ";
        }
        if ($actives) {
            $where .= " AND (estado is null or estado not in ( 'ANULADA', 'OK') )";
        }

        $query = "SELECT * FROM $table_name $where";

        $result = $this->db->get_results($query);

        if (is_null($result)) {
            return false;
        }

        $expeditions = array();
        foreach ($result as $item) {
            $expeditions[] = new Expedition($item);
        }

        return $expeditions;
    }

    public function select_all_masivo_albaranes($Desde = NULL, $Hasta = NULL, $reimprimir = NULL)
    {
        $table_name = $this->db->table_name(self::TABLE);

        $reimprimir == NULL ? $text = "IS NULL" : $text = "IS NOT NULL";

        //$reimprimir == NULL?

        $where = "WHERE fecha_baja IS NULL AND fecha_alta " . $text;

        $query = "SELECT * FROM $table_name $where";

        $result = $this->db->get_results($query);

        if (count($result) == 0) {
            $expeditions = array();
            $msg = NoticeHandler::notice(__("No expeditions found", 'nacex'), NoticeHandler::ERROR);
            array_push($expeditions, array(
                'codresponse' => '404',
                'response' => '' . $msg . '',
            ));
            return $expeditions;
        }
        return ($this->prepare_expeditions($result));
    }

    private function prepare_expeditions($result, $std = null, $shop = null, $int = null, $other = null, $unitario = false)
    {
        ($std == "true") ? $tipo_envio = $std = "std" : $std;
        ($shop == "true") ? $tipo_envio = $shop = "shop" : $shop;
        ($int == "true") ? $tipo_envio = $int = "int" : $int;
        ($other == "true") ? $tipo_envio = $other = 'terc' : $other;
        $expeditions = array();
        foreach ($result as $item) {
            $order = wc_get_order($item['id_envio_order']);
            $order_shipping_methods = $order->get_items('shipping');
            $i = 0;
            foreach ($order_shipping_methods as $method) {
                $order_shipping_method_id = $method->get_method_id();
                $i++;
            }
//NO SHIPPING METHOD OR MORE THAN ONE ERROR

            $erroresnum = 1;
            $error = false;

            if ($i > 1 || $i == 0) {
                if ($i == 0) {
                    $m = __("has no shipping method.", 'nacex');
                } else {
                    $m = __("has more than one shipping method.", 'nacex');
                }
                $erroresnum++;
                $url = admin_url() . "post.php?post=" . $item['id_envio_order'] . "&action=edit";
                $url = "'" . $url . "'";
                $msg = NoticeHandler::notice(__("The order", 'nacex') ." ". $item['id_envio_order']  ." ". $m . ' <a style="cursor: pointer;" target="_blank" href='.$url.'>' . __("Go to order", 'nacex') . "</a> " , NoticeHandler::ERROR);
                $msgCabeceraError = NoticeHandler::notice(__("Errors have been found", 'nacex') . " $erroresnum. ". '<a id="verErrores" style="cursor: pointer;">'. __("See errors", 'nacex').'</a>',NoticeHandler::ERROR );

                if ($unitario == true) {
                    unset($expeditions);
                    $expeditions = array();
                    array_push($expeditions, array(
                        'codresponse' => '400',
                        'response' => ''. $msg .'',
                    ));
                    $error = true;
                    return $expeditions;
                }

                array_push($expeditions, array(
                    'codresponse' => '400',
                    'response' => ''. $msg .'',
                    'headerError' => ''.$msgCabeceraError.'',
                ));
                $error = true;
                //return $expeditions;
            }

            $serv_type = NacexCarrier::nacex_carrier_type($order_shipping_method_id);

            /** INFO: ANTONIO FERNANDEZ - 20/11/2019 - Hacemos los transportistas externos o std o int. */
            /** INFO: DANIEL BARREIRO - 22042020 : añadimos que los pedidos de 3os puedan documentar expediciones; si no está habilitada la opción = -1. */
            if ($serv_type == false && in_array($order->get_data()['shipping']['country'], array('ES', 'PT', 'AD')) && $other != -1) {
                $serv_type = 'terc';
            } elseif ($serv_type == false && !in_array($order->get_data()['shipping']['country'], array('ES', 'PT', 'AD'))) {
                $serv_type = 'int';
            }
            //if ($serv_type == false)$serv_type='generico';
            if (get_option('nacex_bultos') == 'F') {
                $_bultos = get_option('nacex_bultos_numero', '');
            } else {
                $_order = wc_get_order($item['id_envio_order']);
                $_order_items = $order->get_items();
                $_bultos = sizeof($_order_items);
            }
            if ($error == false) {
                array_push($expeditions, array('id' => $item['id_envio_order'],
                    'ent_nom' => $item['ent_nom'],
                    'url' => admin_url() . "post.php?post=" . $item['id_envio_order'] . "&action=edit",
                    'id_estado_pedido' => $item['id_estado_pedido'],
                    'estado_pedido' => $item['estado_pedido'],
                    'exp_cod' => $item['exp_cod'],
                    'estado_exp' => $item['estado'],
                    'ag_cod_num_exp' => $item['ag_cod_num_exp'],
                    //'metododeenvio' => $serv_type,
                    'metododeenvio' => $item['servicio_envio'],
                    'idmetododeenvio' => $item['id_servicio_envio'],
                    'tipometododeenvio' => $serv_type,
                    'shop_codigo' => $item['shop_codigo'],
                    'shop_alias' => $item['shop_alias'],
                    'shop_nombre' => $item['shop_nombre'],
                    'shop_direccion' => $item['shop_direccion'],
                    'shop_cp' => $item['shop_cp'],
                    'shop_poblacion' => $item['shop_poblacion'],
                    'shop_provincia' => $item['shop_provincia'],
                    'shop_telefono' => $item['shop_telefono'],
                    'bultos' => $_bultos


                ));
            }
        }
        /** INFO: ANTONIO FERNANDEZ - 11/11/2019: Filtramos por tipo de servicio*/
        if ($std == "false" && $shop == "false" && $int == "false" && $other == "false") {
            return $expeditions;
        } else {
            $exp = array();
            $keyexp = 0;
            foreach ($expeditions as $key => $expedition) {
                if ($expedition['tipometododeenvio'] == $std || $expedition['tipometododeenvio'] == $shop || $expedition['tipometododeenvio'] == $int || $expedition['tipometododeenvio'] == $other) {
                    $exp[$keyexp] = $expedition;
                    $keyexp++;
                }
                if ($unitario == false) {
                    $keyerror = false;
                    $keyerror = array_search('400', $expedition);
                    if ($keyerror != false) {
                        array_push($exp, array(
                            'codresponse' => $expedition['codresponse'],
                            'response' => $expedition['response'],
                            'headerError' => $expedition['headerError'],
                        ));
                        $keyexp++;
                    }
                }
            }
            if ($exp == null) {
                $msg = NoticeHandler::notice(__("No expeditions found", 'nacex'), NoticeHandler::ERROR);
                array_push($exp, array(
                    'codresponse' => '400',
                    'response' => $msg,
                ));
            }
            return $exp;
        }
    }

    public function select_between_masivo_albaranes($id_desde, $id_hasta, $reimprimir, $std, $shop, $int, $other, $orderstatus)
    {

        global $wpdb;

        $compra = $wpdb->get_results("SELECT * FROM $wpdb->posts 
            WHERE post_type = 'shop_order' AND post_date BETWEEN '$id_desde' AND '$id_hasta'
        ");

        $table_name = $this->db->table_name(self::TABLE);
        $chivato = 0;
        $referencia = "";
        /*$tipser="";
        $svst="";*/
        foreach ($compra as $compras) {
            if ($orderstatus == 'all' || $reimprimir == 'true' || $compras->post_status == $orderstatus) {
                $chivato == 0 ? $referencia .= 'ref = "' . $compras->ID . '"' : $referencia .= ' OR ref = "' . $compras->ID . '"';
                $chivato++;
            }
        }

        //$reimprimir == "false" ? $where = 'WHERE (' . $referencia . ') AND fecha_alta IS NULL' : $where = 'WHERE (' . $referencia . ') AND fecha_alta IS NOT NULL AND (estado != "ANULADA" OR (exp_cod IS NOT NULL AND estado IS NULL))';
        $reimprimir == "false" ? $where = 'WHERE (' . $referencia . ') AND (fecha_alta IS NULL OR estado = "ANULADA")' : $where = 'WHERE (' . $referencia . ') AND fecha_alta IS NOT NULL AND (estado != "ANULADA" OR (exp_cod IS NOT NULL AND estado IS NULL))';
        $query = "SELECT * FROM $table_name $where";

        $result = $this->db->get_results($query);

        // Cuando es de terceros, las columnas SERV y SERV_COD están a NULL

        if (count($result) == 0) {
            $expeditions = array();
            $msg = NoticeHandler::notice(__("No expeditions found", 'nacex'), NoticeHandler::ERROR);
            array_push($expeditions, array(
                'codresponse' => '404',
                'response' => '' . $msg . '',
            ));
            return $expeditions;
        }

        // Miramos de mostrar el/los pedidos cuando no hay resultados

        $id_result = 0;
        // Actualizar estado de las expediciones
        foreach ($result as $exp) {
            // Comprobamos el estado de la expedición antes de actualizarla
            if (!is_null($exp['estado']) && in_array($exp['estado'], ConstantsHolder::ESTADOS_EXP)) {
                $info_exp = $this->nws->get_info_envio($exp['exp_cod']);
                if ($info_exp['status'] === 'success') {
                    if ($info_exp['content'][0][0] == 'ERROR') $this->bajaExp($exp['exp_cod']);
                    else {
                        $expedition = new Expedition($info_exp);
                        $this->update($expedition);
                    }
                }
            }

            /** DANIEL BARREIRO - 21042020 : Añadir columna a los masivos */
            /* Recuperamos el estado del pedido para mostrarlo */
            $id_array_pedido = array_search($exp['id_envio_order'], array_column($compra, 'ID'));
            $id_estado_pedido = $compra[$id_array_pedido]->post_status;
            $estado_pedido = wc_get_order_status_name($id_estado_pedido);

            // Añadimos el estilo a la etiqueta
            $id_estado_pedido = str_replace('wc-', '', $id_estado_pedido);

            $result[$id_result]['id_estado_pedido'] = $id_estado_pedido;
            $result[$id_result]['estado_pedido'] = $estado_pedido;

            // Añadimos el método de envío seleccionado por el cliente
            $items = wc_get_order($compra[$id_array_pedido]->ID)->get_items('shipping');

            if (!empty($items)) {
                $envio_cliente = reset($items);
                $result[$id_result]['servicio_envio'] = $envio_cliente->get_method_title();
                $result[$id_result]['id_servicio_envio'] = $envio_cliente->get_method_id();
            }

            // Añado el valor de reimprimir para mostrar cualquier tipo de servicio
            $result[$id_result]['reimprimir'] = $reimprimir;

            $id_result++;
        }

        return $this->prepare_expeditions($result, $std, $shop, $int, $other);

    }

    public function select_unitario_albaranes($id_pedido, $reimprimir = NULL)
    {
        global $wpdb;
        $compra = $wpdb->get_results("SELECT * FROM $wpdb->posts WHERE post_type = 'shop_order' AND ID = $id_pedido");

        $chivato = 0;
        $referencia = "";
        foreach ($compra as $compras) {
            $chivato == 0 ? $referencia .= 'ref = "' . $compras->ID . '"' : $referencia .= ' OR ref = "' . $compras->ID . '"';
            $chivato++;
        }

        $table_name = $this->db->table_name(self::TABLE);
        //$reimprimir == NULL ? $text = "IS NULL" : $text = "IS NOT NULL AND (estado != 'ANULADA' OR (exp_cod IS NOT NULL AND estado IS NULL))";
        $reimprimir == NULL ? $text = 'AND (fecha_alta IS NULL OR estado = "ANULADA")' : $text = "AND fecha_alta IS NOT NULL AND (estado != 'ANULADA' OR (exp_cod IS NOT NULL AND estado IS NULL))";

        $where = "WHERE id_envio_order = " . $id_pedido . ' ' . $text;

        $query = "SELECT * FROM $table_name $where";

        $result = $this->db->get_results($query);

        if (count($result) == 0) {
            $expeditions = array();
            $msg = NoticeHandler::notice(__("No expeditions found", 'nacex'), NoticeHandler::ERROR);
            array_push($expeditions, array(
                'codresponse' => '404',
                'response' => '' . $msg . '',
            ));
            return $expeditions;
        }

        /** DANIEL BARREIRO - 29042020 : Añadir columna a los masivos */
        $id_result = 0;
        // Actualizar estado de las expediciones
        foreach ($result as $exp) {
            $info_exp = $this->nws->get_info_envio($exp['exp_cod']);
            if ($info_exp['status'] === 'success') {
                if ($info_exp['content'][0][0] == 'ERROR') $this->bajaExp($exp['exp_cod']);
                else {
                    $expedition = new Expedition($info_exp);
                    $this->update($expedition);
                }
            }

            /* Recuperamos el estado del pedido para mostrarlo */
            $id_array_pedido = array_search($exp['id_envio_order'], array_column($compra, 'ID'));
            $id_estado_pedido = $compra[$id_array_pedido]->post_status;
            $estado_pedido = wc_get_order_status_name($id_estado_pedido);

            // Añadimos el estilo a la etiqueta
            $id_estado_pedido = str_replace('wc-', '', $id_estado_pedido);

            $result[$id_result]['id_estado_pedido'] = $id_estado_pedido;
            $result[$id_result]['estado_pedido'] = $estado_pedido;

            // Añadimos el método de envío seleccionado por el cliente
            $metodo_envio = wc_get_order($compra[$id_array_pedido]->ID)->get_items('shipping');
            $envio_cliente = reset($metodo_envio);
            if ($envio_cliente == false){
                $expeditions = array();
                $msg = NoticeHandler::notice(__("The shipment", 'nacex') ." ". __("has no shipping method.", 'nacex'), NoticeHandler::ERROR);
                array_push($expeditions, array(
                    'codresponse' => '400',
                    'response' => '' . $msg . '',
                ));
                return $expeditions;
            }
            $result[$id_result]['servicio_envio'] = $envio_cliente->get_method_title();
            $result[$id_result]['id_servicio_envio'] = $envio_cliente->get_method_id();

            // Añado el valor de reimprimir para mostrar cualquier tipo de servicio
            $result[$id_result]['reimprimir'] = $reimprimir;

            $id_result++;
        }

        return ($this->prepare_expeditions($result, $std = 'false', $shop = 'false', $int = 'false', $other = 'false',true));
    }

    /**
     * Gets all the expeditions from the table. If no expedition found,
     * returns false.
     *
     * @return boolean|array
     */
    public function select_all()
    {
        $table_name = $this->db->table_name(self::TABLE);
        $query = "SELECT * FROM $table_name;";

        $result = $this->db->get_results($query);

        if (is_null($result)) {
            return false;
        }

        $expeditions = array();
        foreach ($result as $item) {
            $expeditions[] = new Expedition($item);
        }

        return $expeditions;
    }

    /**
     * Deletes an expedition from the table given an ID.
     *
     * @param int $id
     * @return boolean
     */
    public function delete($id)
    {
        return $this->db->delete(self::TABLE,
            array('id_envio_order' => $id), array('%d'));
    }

    public function update($expedition)
    {
        $values = $expedition->get_serialized_data();

        $where = array(
            'id' => $expedition->getId()
        );

        $result = $this->db->update(self::TABLE, $values, $where);

        return $result;
    }

    public function migrate_table()
    {
        $table = $this->db->table_name(self::TABLE);
        $table_tmp = $this->db->table_name(self::TABLE_TMP);
        $table_old = $this->db->table_name(self::TABLE_OLD);

        $create = $this->create_table(self::TABLE_TMP);

        $inserts = $this->db->query(
            "INSERT INTO $table_tmp (
					id_envio_order, agcli, fecha_alta, fecha_baja, ref, exp_cod, ag_cod_num_exp, color, ent_ruta, 
					ent_cod, ent_nom, ent_tlf, serv_cod, serv, hora_entrega, barcode, fecha_objetivo, cambios, bultos,
            		shop_codigo, shop_alias, shop_nombre, shop_direccion, shop_cp, shop_poblacion, shop_provincia,
            		shop_telefono, ret, estado, fecha_estado, imp_ree
            ) SELECT * FROM $table;"
        );
        $rename = $this->db->query("RENAME TABLE $table TO $table_old;");
        $rename_tmp = $this->db->query("RENAME TABLE $table_tmp TO $table");

        return $create && $rename_tmp !== false;
    }

    /**
     * Creates the expeditions table on the database.
     */
    public function create_table($name)
    {
        $attributes =
            'id             int                     NOT NULL AUTO_INCREMENT,
            id_envio_order  bigint(20) unsigned     NOT NULL,
            agcli           varchar(10)             DEFAULT NULL,
            fecha_alta      datetime                DEFAULT NULL,
            fecha_baja      datetime                DEFAULT NULL,
            ref             varchar(20)             DEFAULT NULL,
            exp_cod         varchar(255)            DEFAULT NULL,
            ag_cod_num_exp  varchar(255)            DEFAULT NULL,
            color           varchar(255)            DEFAULT NULL,
            ent_ruta        varchar(255)            DEFAULT NULL,
            ent_cod         varchar(255)            DEFAULT NULL,
            ent_nom         varchar(255)            DEFAULT NULL,
            ent_tlf         varchar(255)            DEFAULT NULL,
            serv_cod        varchar(2)              DEFAULT NULL,
            serv            varchar(255)            DEFAULT NULL,
            hora_entrega    varchar(255)            DEFAULT NULL,
            barcode         varchar(255)            DEFAULT NULL,
            fecha_objetivo  varchar(255)            DEFAULT NULL,
            cambios         varchar(255)            DEFAULT NULL,
            bultos          varchar(3)              DEFAULT NULL,
            shop_codigo     varchar(6)              DEFAULT NULL,
            shop_alias      varchar(20)             DEFAULT NULL,
            shop_nombre     varchar(60)             DEFAULT NULL,
            shop_direccion  varchar(60)             DEFAULT NULL,
            shop_cp         varchar(7)              DEFAULT NULL,
            shop_poblacion  varchar(60)             DEFAULT NULL,
            shop_provincia  varchar(60)             DEFAULT NULL,
            shop_telefono   varchar(60)             DEFAULT NULL,
            ret             varchar(2)              DEFAULT NULL,
            estado          varchar(20)             DEFAULT NULL,
            fecha_estado    datetime                DEFAULT NULL,
            imp_ree         decimal(8,3)            DEFAULT NULL';

        $constraints = "PRIMARY KEY (id)";

        /*
        $foreign_key = "FOREIGN KEY (id_envio_order)
				                    REFERENCES $orders_table (ID)
				                    ON DELETE CASCADE";
		*/

        $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8';

        $result = $this->db->create_table($name, $attributes, $constraints, $options);
        $result_alter = $this->db->add_foreign_key($name, 'id_envio_order', self::ORDERS_TABLE, 'ID', 'ON DELETE CASCADE');

        return $result !== false;
    }

    public function needs_migration()
    {
        $table = $this->db->table_name(self::TABLE);
        if ($this->exists_table()) {
            $exists_id_column = $this->db->query("SHOW COLUMNS FROM $table LIKE 'id';") === 1;
            return !$exists_id_column;
        } else {
            return false;
        }
        //$needs_migration = $this->db->query("SELECT * FROM $table WHERE id = 0;") === false;
        //return $needs_migration;
    }

    public function exists_table()
    {
        $table = $this->db->table_name(self::TABLE);
        $exists_table = $this->db->query("SHOW TABLES LIKE '$table';") === 1;
        return $exists_table;
    }
}