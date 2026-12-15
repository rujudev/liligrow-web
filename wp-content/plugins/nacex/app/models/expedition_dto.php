<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 **/
if ((is_multisite() && array_key_exists('woocommerce/woocommerce.php', get_site_option('active_sitewide_plugins'))) ||
    in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) :

    /**
     * Class used to transfer expedition data to the WS.
     */
    class ExpeditionDTO
    {

        const OBS_NUM_PARAMS = 4;
        const INS_NUM_PARAMS = 15;

        private $order;
        private $items = array();
        private $expedition;
        private $meta_data;

        private $aoi_ctrl;

        public function __construct(&$expedition)
        {
            require_once(dirname(__FILE__) . '/expedition.php');
            require_once(dirname(__FILE__) . '/nacex_carrier.php');
            require_once(dirname(__FILE__) . '/../utils/service_factory.php');
            require_once(dirname(__FILE__) . '/../controllers/additional_order_information_controller.php');
            require_once(dirname(__FILE__) . '/../utils/sanitize.php');

            $this->init_info($expedition);
            $this->aoi_ctrl = &ServiceFactory::get_instance()->get(AdditionalOrderInformationController::class);
        }

        private function init_info(&$expedition)
        {
            $this->expedition = $expedition;

            $o = wc_get_order($expedition->getId_envio_order());
            if ($o) {
                $this->order = $o;
                $this->items = $o->get_items();
            }

            /** INFO: ANTONIO FERNANDEZ - 29/08/2019: Añado las siguientes 3 lineas para que tenga en cuenta los kilos fijos configurados en nuestro modulo */

            $kilos = get_option('nacex_peso');
            $kilos_fijo = get_option('nacex_peso_numero', '');
            //($kilos === 'C' ? $this->set_peso($this->calculate_order_weight()) : $this->set_peso($kilos_fijo));
            if ($kilos == 'C') $this->set_peso($this->calculate_order_weight());
            else $this->set_peso($kilos_fijo);

            //$this->set_peso($this->calculate_order_weight());
        }

        /*
        |--------------------------------------------------------------------------
        | XML getters
        |--------------------------------------------------------------------------
        |
        | Methods to obtain an XML string with the information of the expedition
        | used to call the WS.
        |
        */

        public function get_xml()
        {
            $ag_cli = explode('/', $this->expedition->getAgcli());

            // Cogemos el valor de peso con las unidades convertidas a KG
            $kil = ConstantsHolder::convertWeight($this->get_peso());

            // Cogemos las observaciones del campo
            $obs = $_POST['obs_ent'];

            $result = '
        <arrayOfString_3>del_cli=' . $ag_cli[0] . '</arrayOfString_3>
        <arrayOfString_3>num_cli=' . $ag_cli[1] . '</arrayOfString_3>
        <arrayOfString_3>fec=' . $this->expedition->getFecha_exp() . '</arrayOfString_3>
        ' . $this->get_dept_xml() . '
        <arrayOfString_3>tip_ser=' . $this->expedition->getServ_cod() . '</arrayOfString_3>
        <arrayOfString_3>tip_cob=' . $this->get_tip_cobro() . '</arrayOfString_3>
        <arrayOfString_3>tip_env=' . $this->get_tip_envio() . '</arrayOfString_3>
        ' . $this->get_ree_xml() . '
        ' . $this->get_preal_xml() . '
        ' . $this->get_per_ent_xml() . '
        ' . $this->get_cont_xml() . '
        <arrayOfString_3>ref_cli=' . $this->expedition->getRef() . '</arrayOfString_3>
        <arrayOfString_3>bul=' . $this->expedition->getBultos() . '</arrayOfString_3>
        <arrayOfString_3>kil=' . $kil . '</arrayOfString_3>
        <arrayOfString_3>ret=' . $this->expedition->getRet() . '</arrayOfString_3>
        ' . $this->get_delivery_xml() . '
        ' . $this->get_seg_xml() . '
        ' . $this->get_shop_xml() . '
        ' . $this->get_obs_xml($obs) . '
        ' . $this->get_inst_adic_xml();

            return $result;
        }

        private function get_delivery_xml()
        {
            $is_nxshop = NacexCarrier::is_nacex_shop($this->expedition->getServ_cod());
            $nombreEntrega = trim($this->expedition->getEnt_nom()) != '' ? $this->expedition->getEnt_nom() : $_POST['atencion'];

            $nom_ent = Sanitize::caracteresOK($is_nxshop ? $this->expedition->getShop_nombre()
                : substr($nombreEntrega, 0, 50));
            $dir_ent = Sanitize::caracteresOK($is_nxshop ? $this->expedition->getShop_direccion()
                : substr($this->order->get_shipping_address_1() . ' ' . $this->order->get_shipping_address_2(), 0, 60));
            $pais_ent = $is_nxshop ? 'ES'
                : $this->order->get_shipping_country();
            /*$cp_ent = Sanitize::caracteresOK($is_nxshop ? $this->expedition->getShop_cp()
                    : substr($this->order->get_shipping_postcode(), 0, 15));*/
            $pob_ent = Sanitize::caracteresOK($is_nxshop ? $this->expedition->getShop_poblacion()
                : substr($this->order->get_shipping_city(), 0, 40));
            $tel_ent = Sanitize::caracteresOK($is_nxshop ? $this->expedition->getShop_telefono()
                : substr($this->expedition->getEnt_tlf(), 0, 20));
            // Añadimos el str-replace para quitar los - del CP, por ejemplo, de Portugal.
            $cp_ent = str_replace('-', '', $is_nxshop ? $this->expedition->getShop_cp() : substr($this->order->get_shipping_postcode(), 0, 15));

            return "<arrayOfString_3><![CDATA[nom_ent=$nom_ent]]></arrayOfString_3>
                <arrayOfString_3><![CDATA[dir_ent=$dir_ent]]></arrayOfString_3>
                <arrayOfString_3>pais_ent=$pais_ent</arrayOfString_3>
                <arrayOfString_3>cp_ent=$cp_ent</arrayOfString_3>
                <arrayOfString_3>pob_ent=$pob_ent</arrayOfString_3>
                <arrayOfString_3>tel_ent=$tel_ent</arrayOfString_3>";

            // Si es cambio, ponemos la recogida
            /*if($this->expedition->getServ_cod() == '33') {
            }

            return $xml;*/
        }

        private function get_dept_xml()
        {
            return is_null($this->get_departamento()) ? '' :
                '<arrayOfString_3>dep_cli=' . $this->get_departamento() . '</arrayOfString_3>';
        }

        private function get_ree_xml()
        {
            /**INFO: ANTONIO FERNANDEZ - 08/10/2019: Reestructuro funcion para que envio reembolso en masivo y unitario*/
            $order = new WC_Order($_POST['id_envio_order']);
            $tipcob = null;
            foreach (get_option('nacex_modulos_reembolso') as $tipcobnx) {
                ($tipcobnx == $order->get_payment_method()) ? $tipcob = $order->get_payment_method() : $tipcob = null;
            }
            if ($tipcob != null) {
                if ($this->get_ree() == "" || $this->get_ree() == "0") {
                    /** INFO: ANTONIO FERNANDEZ - 14/09/2020: Quitamos qee se reste el importe del envío cuando es reembolso */
                    $ree = $order->get_total();
                    return '<arrayOfString_3>tip_ree=' . $this->get_tip_ree() . '</arrayOfString_3>
                <arrayOfString_3>ree=' . $ree . '</arrayOfString_3>';
                } else {
                    return '<arrayOfString_3>tip_ree=' . $this->get_tip_ree() . '</arrayOfString_3>
                <arrayOfString_3>ree=' . $this->get_ree() . '</arrayOfString_3>';
                }
            } else {
                if ($this->get_ree() == "" || $this->get_ree() == "0") {
                    return '<arrayOfString_3>tip_ree=N</arrayOfString_3>
                    <arrayOfString_3>ree=0</arrayOfString_3>';
                } else {
                    return '<arrayOfString_3>tip_ree=' . $this->get_tip_ree() . '</arrayOfString_3>
                    <arrayOfString_3>ree=' . $this->get_ree() . '</arrayOfString_3>';
                }
            }
        }


        private function get_preal_xml()
        {
            $tip_pre = is_null($this->get_tip_pre()) ? '' :
                '<arrayOfString_3>tip_pre1=' . $this->get_tip_pre() . '</arrayOfString_3>';

            $mod_pre = $pre = $msg = '';

            if ($this->get_tip_pre() != 'N') {
                $mod_pre = is_null($this->get_mod_pre()) ? '' :
                    '<arrayOfString_3>mod_pre1=' . $this->get_mod_pre() . '</arrayOfString_3>';
                $pre = is_null($this->get_pre()) ? '' :
                    '<arrayOfString_3>pre1=' . $this->get_pre() . '</arrayOfString_3>';

                if ($this->get_mod_pre() != 'S' && $this->get_mod_pre() != 'R') {
                    $msg = is_null($this->get_msg()) ? '' :
                        '<arrayOfString_3>msg1=' . $this->get_msg() . '</arrayOfString_3>';
                }
            }

            return $tip_pre . $mod_pre . $pre . $msg;
        }

        private function get_seg_xml()
        {
            $tip_seg = is_null($this->get_tip_seg()) ? '' :
                '<arrayOfString_3>tip_seg=' . $this->get_tip_seg() . '</arrayOfString_3>';
            $seg = is_null($this->get_seg()) ? '' :
                '<arrayOfString_3>seg=' . $this->get_seg() . '</arrayOfString_3>';

            return $tip_seg . $seg;
        }

        private function get_per_ent_xml()
        {
            return is_null($this->get_per_ent()) ? '' :
                '<arrayOfString_3>per_ent=' . $this->get_per_ent() . '</arrayOfString_3>';
        }

        private function get_cont_xml()
        {
            //Control para la declaración de contenido
            if (is_null($this->get_con())) {

                $cont = "";

            } else {

                if (($this->meta_data['con'] == "OTROS")) {

                    $cont = '<arrayOfString_3><![CDATA[con=' . $_POST['cont'] . ']]></arrayOfString_3>';

                } else {

                    $cont = '<arrayOfString_3>con=' . $this->get_con() . '</arrayOfString_3>';
                }
                $cont = $cont . '<arrayOfString_3>val_dec=' . $this->get_val_dec() . '</arrayOfString_3>';
            }
            return $cont;
        }

        private function get_shop_xml()
        {
            return is_null($this->get_expedition()->getShop_codigo()) ? '' :
                '<arrayOfString_3>shop_codigo=' . $this->get_expedition()->getShop_codigo() . '</arrayOfString_3>';
        }

        private function get_obs_xml($obs)
        {
            $split = str_split($this->get_obs($obs), 38);
            $xml = '';

            foreach (array_slice($split, 0, self::OBS_NUM_PARAMS) as $id => $item) {
                $item = Sanitize::caracteresOK($item);
                $n = $id + 1;
                $xml_item = "<arrayOfString_3><![CDATA[obs$n=$item]]></arrayOfString_3>\n";
                $xml .= $xml_item;
            }
            return $xml;
        }

        private function get_inst_adic_xml()
        {
            $texto_ins_adi = $_POST['inst_adi'];
            $text = $this->aoi_ctrl->get_additional_instructions($this->order->get_id(), $texto_ins_adi);
            $inst_adi_pers = (get_option("NACEX_INST_PERS") == "SI");
            if ($inst_adi_pers && $text) {
                $xml = "<arrayOfString_3>ins_adi=S</arrayOfString_3>\n";
                $inst = str_split($text, 40);
                foreach (array_slice($inst, 0, self::INS_NUM_PARAMS) as $id => $item) {
                    $item = Sanitize::caracteresOK($item);
                    $n = $id + 1;
                    $xml_item = "<arrayOfString_3><![CDATA[ins_adi$n=$item]]></arrayOfString_3>\n";
                    $xml .= $xml_item;
                }
            } else {
                $xml = "<arrayOfString_3>ins_adi=N</arrayOfString_3>\n";
            }

            return $xml;
        }

        /*
        |--------------------------------------------------------------------------
        | Getters and setters
        |--------------------------------------------------------------------------
        |
        | Methods for getting and setting expedition data.
        |
        */

        public function &get_expedition()
        {
            return $this->expedition;
        }


        public function get_departamento()
        {
            return $this->meta_data['departamento'];
        }

        public function set_departamento($departamento)
        {
            if (isset($departamento)) {
                $this->meta_data['departamento'] = $departamento;
            }
        }

        public function get_tip_cobro()
        {
            return $this->meta_data['tip_cobro'];
        }

        public function set_tip_cobro($tip_cobro)
        {
            if (isset($tip_cobro)) {
                $this->meta_data['tip_cobro'] = $tip_cobro;
            }
        }

        public function get_tip_ree()
        {
            return $this->meta_data['tip_ree'];
        }

        public function set_tip_ree($tip_ree)
        {
            if (isset($tip_ree)) {
                $this->meta_data['tip_ree'] = $tip_ree;
            }
        }

        public function get_ree()
        {
            return $this->meta_data['ree'];
        }

        public function set_ree($ree)
        {
            if (isset($ree)) {
                $this->meta_data['ree'] = $ree;
            }
        }

        public function get_tip_envio()
        {
            return $this->meta_data['tip_envio'];
        }

        public function set_tip_envio($tip_envio)
        {
            if (isset($tip_envio)) {
                $this->meta_data['tip_envio'] = $tip_envio;
            }
        }

        public function set_peso($peso)
        {
            $this->meta_data['peso'] = $peso;
        }

        public function get_peso()
        {
            return $this->meta_data['peso'];
        }

        public function set_obs($obs)
        {
            $this->meta_data['obs'] = $obs;
        }

        public function get_obs($obs)
        {
            /**INFO: ANTONIO FERNANDEZ - 08/10/2019: Reestructuro funcion para que tenga en cuenta las observaciones en masivo y unitario*/
            /*if ($this->meta_data['obs'] == null){
                return $this->order->data[customer_note] . " / " . get_option('nacex_obs');
            }else{
                return $this->meta_data['obs'];
            }
            return $obs;*/
            if ($obs == null) {
                if ($this->meta_data['obs'] == null) {
                    return $this->order->data['customer_note'] . " / " . get_option('nacex_obs');
                } else {
                    return $this->meta_data['obs'];
                }
            } else return $obs;
        }

        public function set_tip_pre($tip_pre)
        {
            if (isset($tip_pre)) {
                $this->meta_data['tip_pre'] = $tip_pre;
            }
        }

        public function get_tip_pre()
        {
            return $this->meta_data['tip_pre'];
        }

        public function set_pre($pre)
        {
            if (isset($pre)) {
                $this->meta_data['pre'] = $pre;
            }
        }

        public function get_pre()
        {
            return Sanitize::caracteresOK($this->meta_data['pre']);
        }

        public function set_mod_pre($mod_pre)
        {
            if (isset($mod_pre)) {
                    $this->meta_data['mod_pre'] = $mod_pre;
            }
        }

        public function get_mod_pre()
        {
                return $this->meta_data['mod_pre'];
        }

        public function set_msg($msg)
        {
            if (isset($msg)) {
                $this->meta_data['msg'] = $msg;
            }
        }

        public function get_msg()
        {
            return $this->meta_data['msg'];
        }

        public function set_tip_seg($tip_seg)
        {
            if (isset($tip_seg)) {
                $this->meta_data['tip_seg'] = $tip_seg;
            }
        }

        public function get_tip_seg()
        {
            return $this->meta_data['tip_seg'];
        }

        public function set_seg($seg)
        {
            if (isset($seg)) {
                $this->meta_data['seg'] = $seg;
            }
        }

        public function get_seg()
        {
            return $this->meta_data['seg'];
        }

        public function set_per_ent($att)
        {
            if (isset($att)) {
                $this->meta_data['per_ent'] = $att;
            }
        }

        public function get_per_ent()
        {
            return Sanitize::caracteresOK($this->meta_data['per_ent']);
        }

        public function set_con($con)
        {
            if (isset($con)) {
                    $this->meta_data['con'] = $con;
            }
        }

        public function get_con()
        {
                return $this->meta_data['con'];
        }

        public function set_val_dec($val_dec)
        {
            if (isset($val_dec)) {
                $this->meta_data['val_dec'] = $val_dec;
            }
        }

        public function get_val_dec()
        {
            return $this->meta_data['val_dec'];
        }


        /*
        |--------------------------------------------------------------------------
        | Other Methods
        |--------------------------------------------------------------------------
        */

        private function calculate_order_weight()
        {
            $total_weight = 0;
            foreach ($this->items as $item_id => $product_item) {
                $quantity = $product_item->get_quantity();
                // Para cuando no ponen el peso de los productos que no dé un error 500
                $weight = (empty($product_item->get_product()->get_weight())) ? 1 : $product_item->get_product()->get_weight();
                $total_weight += floatval($weight * $quantity);
            }
            return $total_weight;
        }
    }

endif;