<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Expedition
{
    protected $data = array(
        'id' => null,
        'id_envio_order' => null,
        'agcli' => null,
        'fecha_alta' => null,
        'fecha_baja' => null,
        'ref' => null,
        'exp_cod' => null,    // WS
        'ag_cod_num_exp' => null,    // WS
        'color' => null,    // WS
        'ent_ruta' => null,    // WS
        'ent_cod' => null,    // WS
        'ent_nom' => null,    // WS
        'ent_tlf' => null,    // WS
        'serv_cod' => null,
        'serv' => null,    // WS???
        'hora_entrega' => null,    // WS
        'barcode' => null,    // WS
        'fecha_objetivo' => null,    // WS
        'cambios' => null,    // WS
        'bultos' => null,
        'shop_codigo' => null,
        'shop_alias' => null,
        'shop_nombre' => null,
        'shop_direccion' => null,
        'shop_cp' => null,
        'shop_poblacion' => null,
        'shop_provincia' => null,
        'shop_telefono' => null,
        'ret' => null,
        'estado' => null,
        'fecha_estado' => null,
        'imp_ree' => null
    );

    protected $fecha_exp;

    public function __construct($data = array())
    {
        $this->set_data($data);
    }

    public static function calculate_order_weight($order)
    {
        $items = $order->get_items();
        $total_weight = 0;
        foreach ($items as $item) {
            $quantity = $item->get_quantity();
            // Si no hay peso damos por supuesto que son 0 Kg
            $weight = !is_numeric($item->get_product()->get_weight()) ? 0 : $item->get_product()->get_weight();
            $total_weight += $weight * $quantity;
        }
        return $total_weight;
    }

    public function get_data()
    {
        return $this->data;
    }

    public function set_data($data)
    {
        $data_keys = array_keys($this->data);
        $data_filtered = array_filter($data, function ($v, $k) {
            return !is_null($v);
        }, ARRAY_FILTER_USE_BOTH);
        foreach ($data_filtered as $key => $value) {
            if (in_array($key, $data_keys)) {
                $this->data[$key] = $value;
            }
        }
    }

    public function get_serialized_data()
    {
        $data = array_filter($this->data, function ($v, $k) {
            return !is_null($v);
        }, ARRAY_FILTER_USE_BOTH);
        unset($data['id']);
        return $data;
    }

    public function set($key, $value)
    {
        if (!in_array($key, array_keys($this->data))) {
            return false;
        }

        $this->data[$key] = $value;
        return true;
    }

    function getId()
    {
        return $this->data['id'];
    }

    function getId_envio_order()
    {
        return $this->data['id_envio_order'];
    }

    function getAgcli()
    {
        return $this->data['agcli'];
    }

    function getFecha_alta()
    {
        return $this->data['fecha_alta'];
    }

    function getFecha_baja()
    {
        return $this->data['fecha_baja'];
    }

    public function getRef()
    {
        if (empty(get_option('nacex_ref_pers_prefijo', ''))) {
            return $this->data['ref'];
        }
        return get_option('nacex_ref_pers_prefijo') . '#' . $this->data['ref'];
    }

    // ANTONIO FERNANDEZ - 20/08/2019 : Añadimos IF para comprobar que si el prefijo está configurado de añada al principio de la llamada webservice, sino, solo pone la referencia

    function getExp_cod()
    {
        return $this->data['exp_cod'];
    }

    function getAg_cod_num_exp()
    {
        return $this->data['ag_cod_num_exp'];
    }

    function getColor()
    {
        return $this->data['color'];
    }

    function getEnt_ruta()
    {
        return $this->data['ent_ruta'];
    }

    function getEnt_cod()
    {
        return $this->data['ent_cod'];
    }

    function getEnt_nom()
    {
        return $this->data['ent_nom'];
    }

    function getEnt_tlf()
    {
        return $this->data['ent_tlf'];
    }

    function getServ_cod()
    {
        return $this->data['serv_cod'];
    }

    function getServ()
    {
        return $this->data['serv'];
    }

    function getHora_entrega()
    {
        return $this->data['hora_entrega'];
    }

    function getBarcode()
    {
        return $this->data['barcode'];
    }

    function getFecha_objetivo()
    {
        return $this->data['fecha_objetivo'];
    }

    function getCambios()
    {
        return $this->data['cambios'];
    }

    function getBultos()
    {
        return $this->data['bultos'];
    }

    function getShop_codigo()
    {
        return $this->data['shop_codigo'];
    }

    function getShop_alias()
    {
        return $this->data['shop_alias'];
    }

    function getShop_nombre()
    {
        return $this->data['shop_nombre'];
    }

    function getShop_direccion()
    {
        return $this->data['shop_direccion'];
    }

    function getShop_cp()
    {
        return $this->data['shop_cp'];
    }

    function getShop_poblacion()
    {
        return $this->data['shop_poblacion'];
    }

    function getShop_provincia()
    {
        return $this->data['shop_provincia'];
    }

    function getShop_telefono()
    {
        return $this->data['shop_telefono'];
    }

    function getRet()
    {
        return $this->data['ret'];
    }

    function getEstado()
    {
        return $this->data['estado'];
    }

    function getFecha_estado()
    {
        return $this->data['fecha_estado'];
    }

    function getImp_ree()
    {
        return $this->data['imp_ree'];
    }

    function getFecha_exp()
    {
        return $this->fecha_exp;
    }

    function setId($id)
    {
        $this->set_if_valid('id', $id);
    }

    protected function set_if_valid($key, $value)
    {
        if (isset($value)) {
            $this->data[$key] = $value;
        }
    }

    function setId_envio_order($id_envio_order)
    {
        $this->set_if_valid('id_envio_order', $id_envio_order);
    }

    function setAgcli($agcli)
    {
        $this->set_if_valid('agcli', $agcli);
    }

    function setFecha_alta($fecha_alta)
    {
        $this->set_if_valid('fecha_alta', $fecha_alta);
    }

    function setFecha_baja($fecha_baja)
    {
        //$this->set_if_valid('fecha_baja', $fecha_baja);
        // De esta manera permitimos que tenga valor NULL para expediciones que no estén dadas de baja
        $this->data['fecha_baja'] = $fecha_baja;
    }

    function setRef($ref)
    {
        $this->set_if_valid('ref', $ref);
    }

    function setExp_cod($exp_cod)
    {
        $this->set_if_valid('exp_cod', $exp_cod);
    }

    function setAg_cod_num_exp($ag_cod_num_exp)
    {
        $this->set_if_valid('ag_cod_num_exp', $ag_cod_num_exp);
    }

    function setColor($color)
    {
        $this->set_if_valid('color', $color);
    }

    function setEnt_ruta($ent_ruta)
    {
        $this->set_if_valid('ent_ruta', $ent_ruta);
    }

    function setEnt_cod($ent_cod)
    {
        $this->set_if_valid('ent_cod', $ent_cod);
    }

    function setEnt_nom($ent_nom)
    {
        $this->set_if_valid('ent_nom', $ent_nom);
    }

    function setEnt_tlf($ent_tlf)
    {
        $this->set_if_valid('ent_tlf', $ent_tlf);
    }

    function setServ_cod($serv_cod)
    {
        $this->set_if_valid('serv_cod', $serv_cod);
    }

    function setServ($serv)
    {
        $this->set_if_valid('serv', $serv);
    }

    function setHora_entrega($hora_entrega)
    {
        $this->set_if_valid('hora_entrega', $hora_entrega);
    }

    function setBarcode($barcode)
    {
        $this->set_if_valid('barcode', $barcode);
    }

    function setFecha_objetivo($fecha_objetivo)
    {
        $this->set_if_valid('fecha_objetivo', $fecha_objetivo);
    }

    function setCambios($cambios)
    {
        $this->set_if_valid('cambios', $cambios);
    }

    function setBultos($bultos)
    {
        $this->set_if_valid('bultos', $bultos);
    }

    function setShop_codigo($shop_codigo)
    {
        $this->set_if_valid('shop_codigo', $shop_codigo);
    }

    function setShop_alias($shop_alias)
    {
        $this->set_if_valid('shop_alias', $shop_alias);
    }

    function setShop_nombre($shop_nombre)
    {
        $this->set_if_valid('shop_nombre', $shop_nombre);
    }

    function setShop_direccion($shop_direccion)
    {
        $this->set_if_valid('shop_direccion', $shop_direccion);
    }

    function setShop_cp($shop_cp)
    {
        $this->set_if_valid('shop_cp', $shop_cp);
    }

    function setShop_poblacion($shop_poblacion)
    {
        $this->set_if_valid('shop_poblacion', $shop_poblacion);
    }

    function setShop_provincia($shop_provincia)
    {
        $this->set_if_valid('shop_provincia', $shop_provincia);
    }

    function setShop_telefono($shop_telefono)
    {
        $this->set_if_valid('shop_telefono', $shop_telefono);
    }

    function setRet($ret)
    {
        $this->set_if_valid('ret', $ret);
    }

    function setEstado($estado)
    {
        $this->set_if_valid('estado', $estado);
    }

    function setFecha_estado($fecha_estado)
    {
        $this->set_if_valid('fecha_estado', $fecha_estado);
    }

    function setImp_ree($imp_ree)
    {
        $this->set_if_valid('imp_ree', $imp_ree);
    }

    function setFecha_exp($fecha_exp)
    {
        $this->fecha_exp = $fecha_exp;
    }
}