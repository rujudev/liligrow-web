<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    class NacexUpdateOrderStatuses
    {

        const TABLE_EXPEDICIONES = 'nacex_expediciones';
        const TABLE_ORDER_STATUS = 'wc_order_stats';
        const TABLE_POSTS = 'posts';

        const CODIGOS_EXPEDS = array(
            '1' => 'RECOGIDO',
            '2' => 'TRANSITO',
            '3' => 'REPARTO',
            '4' => 'OK',
            '5' => 'SOL SIN OK',
            '9' => 'ANULADA'
        );

        private $table_exped, $table_order_stats, $table_posts;
        private $log, $db, $messages;
        private $expedicionesDatabase;
        private $estadosConfigurados, $ignorarEstado, $lastIdPedido;

        /**
         * La intención es recuperar el estado del pedido (slug) y asignárselo directamente a la BBDD
         */

        public function __construct()
        {
            //require_once(dirname(__FILE__) . '/../utils/constants_holder.php');
            require_once(dirname(__FILE__) . '/../utils/database_manager.php');
            //require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../utils/log_wrapper.php');

            $this->db = &ServiceFactory::get_instance()->get(DatabaseManager::class);
            $this->table_exped = $this->db->table_name(self::TABLE_EXPEDICIONES);
            $this->table_order_stats = $this->db->table_name(self::TABLE_ORDER_STATUS);
            $this->table_posts = $this->db->table_name(self::TABLE_POSTS);
            $this->log = LogWrapper::get_instance();

            //$this->lastIdPedido = $_POST['last_id_pedido'];

            $this->messages = "<p><ul>";

            // Recupero todos los datos de las tablas para poder trabajar con arrays
            //$this->expedicionesDatabase = $this->getDatabaseExpediciones($this->lastIdPedido);

            // Cogemos los valores de los estados de la configuración de Nacex
            $this->estadosConfigurados = [
                $this->getStatusSlug(get_option('nacex_cambiar_estado_cancelar')),
                $this->getStatusSlug(get_option('nacex_cambiar_estado_ok'))
            ]; // 0 - Cancelar, 1 - OK
            //$this->ignorarEstado = $this->getStatusSlug(($_POST['nacex_ignorar_cambiar_estado']));

            $this->messages .= "</ul></p>";
            return $this->messages;
        }

        public function updateOrderStatusDataBase($expeCod = null)
        {
            // Actualizamos una a una las expediciones restantes
            //foreach ($expediciones as $exp) {

            $this->log->write_log('Nacex - updateOrderStatusDataBase INI');

            // Recupero todos los datos de las tablas para poder trabajar con arrays
            $this->expedicionesDatabase = $this->getDatabaseExpediciones();

            /*$cangedToOk = false;

            // Si no hay ID es que miramos todas
            if ($expeCod == null) {
                $this->expedicionesDatabase = $this->getDatabaseExpediciones($this->lastIdPedido);
                foreach ($this->expedicionesDatabase as $exp) {
                    $this->updateExpedicionesIndividuales($exp);
                }
            } else {
                // Creamos la consulta para la expedicion concreta
                $cangedToOk = $this->updateExpedicionesIndividuales($expeCod);
            }
            return $cangedToOk;*/

            foreach ($this->expedicionesDatabase as $exp) {
                $this->log->write_log('Mirando expe de pedido::' . $exp["id_envio_order"]);
                $this->updateExpedicionesIndividuales($exp);
            }

            //return $this->updateExpedicionesIndividuales($expeCod);

        }

        /**
         * Función que actualiza el estado de las expediciones comparando estado en BBDD con el que devuelve WS
         * @return void
         */
        private function updateExpedicionesHistorico()
        {

            // Para las de la última semana:
            // https://pda.nacex.com/nacex_ws/ws?method=getListadoExpediciones&data=fecha_ini=05/09/2019|fecha_fin=12/09/2019&user=[Su usuario]&pass=[Su MD5(password)]
            // |campos=estado;estado_desc;fecha_estado;referencia son los campos que puedo pedir

            $now = date("d/m/Y");
            $week = date('d/m/Y', strtotime('-7 days'));

            $uri = "https://pda.nacex.com/nacex_ws/ws?method=getListadoExpediciones&data=fecha_ini=$week|fecha_fin=$now|campos=estado;estado_desc;fecha_estado;referencia&user=" . get_option('nacex_wsusername') . '&pass=' . get_option('nacex_wspassword');
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $uri);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);

            $historico = curl_exec($ch);
            curl_close($ch);

            $historicoArr = explode('|', $historico);
            $this->updateExpeditionStatusDatabase($historicoArr);

            // Cogemos última expedición en el historico y la retornamos
            return $historicoArr[sizeof($historicoArr) - 1];
        }

        private function updateExpedicionesIndividuales($exp)
        {

            // Para individuales:
            // https://pda.nacex.com/nacex_ws/ws?method=getEstadoExpedicion&data=expe_codigo=38114920&user=[Su usuario]&pass=[Su MD5(password)]

            $expCode = is_array($exp) ? $exp['exp_cod'] : $exp;

            $uri = "https://pda.nacex.com/nacex_ws/ws?method=getEstadoExpedicion&data=expe_codigo=" . $expCode . "&user=" . get_option('nacex_wsusername') . '&pass=' . get_option('nacex_wspassword');
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $uri);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);

            $expe = curl_exec($ch);
            curl_close($ch);

            return $this->updateExpeditionStatusDatabase($expe);
        }

        private function getDatabaseExpediciones()
        {
            // Tiene que ser diferente de Cancelada y de OK
            $where = " WHERE estado != 'ANULADA' AND estado != 'OK' AND estado != 'DISP.P.E.' AND  estado IS NOT NULL";

            // Además no tiene que ser del día de hoy (Ej de fecha -> 2022-08-05 07:43:04)
            $hoyWP = wp_date("Y-m-d", null, wp_timezone());
            $where .= " AND fecha_alta > $hoyWP 23:59:59";

            $query = "SELECT * FROM $this->table_exped" . $where . " ORDER BY id DESC";
            $result = $this->db->get_results($query);
            return $result;
        }

        private function getDatabaseExpedicion($expe_cod)
        {

            $where = " WHERE exp_cod = " . $expe_cod;

            $query = "SELECT * FROM $this->table_exped" . $where;
            $result = $this->db->get_results($query);
            return $result;
        }

        private function updateExpeditionStatusDatabase($expedicion)
        {

            global $wpdb;
            $this->log->write_log('Nacex - updateExpeditionStatusDatabase INI');
            $cangedToOk = false;

            if (is_array($expedicion)) {
                /*foreach ($expedicion as $exp) {
                    // Genero el array
                    $exp = explode('~', $exp);

                    //$expDBid = array_search($exp[0] . '/' . $exp[1], array_column($this->expedicionesDatabase, 'ag_cod_num_exp'));

                    // Consultamos sólo la expedición que miramos
                    $expDBid = $this->getDatabaseExpedicion($exp['exp_cod']);
                    if ($expDBid) {
                        $expDB = $this->expedicionesDatabase[$expDBid];
                        // Compruebo si los estados son diferentes: de ser así, actualizo los datos
                        if ($this->getEstadoExpedicionByCode($exp[3]) != $expDB['estado']) {
                            $set = "estado = " . $this->getEstadoExpedicionByCode($exp[3]);
                            $set .= isset($exp[5]) ? ", fecha_estado = " . $exp[5] : '';
                            $result = $wpdb->query($wpdb->prepare(
                                "UPDATE $this->table_exped SET " . $set . "  WHERE ag_cod_num_exp = " . $exp[0] . "'/'" . $exp[1])
                            );
                            $this->messages .= "<li>Se ha actualizado el estado de la EXPEDICIÓN <strong>$exp[0] / $exp[1]</strong> a <em>" . $this->getEstadoExpedicionByCode($exp[3]) . "</em></li>";
                            $this->log->write_log = "<li>Se ha actualizado el estado de la EXPEDICIÓN <strong>$exp[0] / $exp[1]</strong> a <em>" . $this->getEstadoExpedicionByCode($exp[3]) . "</em></li>";

                            // Miraremos el estado del pedido asociado para comprobar que es correcto y si no modificarlo
                            $this->checkCorrectStatusesOrders($expDB['id_envio_order'], $this->getEstadoExpedicionByCode($exp[3]));
                        }
                        // Como son varia no hace falta el $cangedToOk = true;
                    }
                }*/
            } else {
                // Genero el array
                $exp = explode('|', $expedicion);

                // Comprobamos si en la BBDD tiene el mismo estado
                //$expDBid = array_search($exp[0], array_column($this->expedicionesDatabase, 'exp_cod'));

                // Consultamos sólo la expedición que miramos
                $expDB = $this->getDatabaseExpedicion($exp[0])[0];

                // Compruebo si los estados son diferentes: de ser así, actualizo los datos
                if ($exp[4] != $expDB['estado']) {
                    $set = "estado = '" . $exp[4] . "'";
                    $set .= isset($exp[1]) ? ", fecha_estado = '" . $exp[1] . "'" : '';

                    $query = "UPDATE $this->table_exped SET " . $set . " WHERE exp_cod = '" . $exp[0] . "'";
                    $result = $wpdb->query($wpdb->prepare($query));
                    $this->messages .= "<li>Se ha actualizado el estado de la EXPEDICIÓN <strong>$exp[0] / $exp[1]</strong> a <em>" . $this->getEstadoExpedicionByCode($exp[3]) . "</em></li>";
                    $this->log->write_log = "<li>Se ha actualizado el estado de la EXPEDICIÓN <strong>$exp[0] / $exp[1]</strong> a <em>" . $this->getEstadoExpedicionByCode($exp[3]) . "</em></li>";

                    // Miraremos el estado del pedido asociado para comprobar que es correcto y si no modificarlo
                    // Si es OK, cambiaremos el estado del pedido
                    if ($exp[4] == 'OK' || $exp[4] == 'DISP.P.E.') {
                        $this->checkCorrectStatusesOrders($expDB['id_envio_order'], $exp[4]);
                        $cangedToOk = true;
                    } elseif ($exp[4] == 'ANULADA') {
                        $this->checkCorrectStatusesOrders($expDB['id_envio_order'], $exp[4]);
                    }
                }
            }
            $this->log->write_log('Nacex - updateExpeditionStatusDatabase FIN');
            return $cangedToOk;
        }

        private function updateDatabaseOrderStatus($idOrder, $estadoExp)
        {

            $this->log->write_log('Nacex - updateExpeditionStatusDatabase INI');

            // Cogemos el pedido indicado de la expedición y comprobamos el estado:
            $order = wc_get_order($idOrder);
            $orderCurrentStatus = $order->get_status();

            // completed frente a wc-completed de estadosConfigruados
            // Si el estado es diferente, se cambia en BBDD.
            if (!in_array($orderCurrentStatus, $this->estadosConfigurados)) {

                // Tenemos en cuenta que no sea igual que el indicado a saltar
                /*if($this->ignorarEstado != "" && $this->ignorarEstado != "NONE" && $this->ignorarEstado != null && $this->ignorarEstado != $orderCurrentStatus) {
                    $this->updateOrderAction($estadoExp, $idOrder, $orderCurrentStatus);
                }*/
                $this->updateOrderAction($estadoExp, $idOrder, $orderCurrentStatus);
            }
            $this->log->write_log('Nacex - updateExpeditionStatusDatabase FIN');
        }

        private function updateOrderAction($estadoExp, $idOrder, $orderCurrentStatus)
        {

            global $wpdb;

            $orderStatusToBe = null;
            // Revisamos el estado en el que tendría que estar
            if ($estadoExp == 'OK' || $estadoExp == 'DISP.P.E.') $orderStatusToBe = $this->estadosConfigurados[1];
            elseif ($estadoExp == 'ANULADA') $orderStatusToBe = $this->estadosConfigurados[0];

            if (!is_null($orderStatusToBe)) {

                $query = "UPDATE $this->table_order_stats SET status = '" . $orderStatusToBe . "' WHERE order_id = " . $idOrder;
                $result = $wpdb->query($wpdb->prepare($query));
                $query = "UPDATE $this->table_posts SET post_status = '" . $orderStatusToBe . "' WHERE ID = " . $idOrder;
                $result = $wpdb->query($wpdb->prepare($query));
                $this->messages .= "<li>Se ha actualizado el estado del PEDIDO <strong>$idOrder</strong> de $orderCurrentStatus a <em>$orderStatusToBe</em></li>";
                $this->log->write_log = "Se ha actualizado el estado del PEDIDO $idOrder de $orderCurrentStatus a $orderStatusToBe</li>";
            }
        }

        /**
         * Función que comprueba que el estado del pedido y de la expedición concuerdan con lo configurado
         * Tener en cuenta que si no hay estado configurado, cualquiera que esté es correcto.
         * @return void
         */
        public function checkCorrectStatusesOrders($idOrder, $estadoExp)
        {

            if (!is_null($idOrder)) {
                $this->updateDatabaseOrderStatus($idOrder, $estadoExp);
            }
        }

        private function getStatusSlug($status)
        {
            // Si el valor es NONE devuelve un null
            return array_keys(wc_get_order_statuses(), $status)[0];
        }

        private function getEstadoExpedicionByCode($codigo)
        {
            return self::CODIGOS_EXPEDS[$codigo];
        }

        public function updateFechaEstado($exp_cod)
        {
            global $wpdb;
            $fecha = wp_date("Y-m-d H:i:s", null, wp_timezone());
            $query = "UPDATE $this->table_exped SET fecha_estado = '" . $fecha . "' WHERE exp_cod = " . $exp_cod;
            $result = $wpdb->query($wpdb->prepare($query));
        }

    }

endif;