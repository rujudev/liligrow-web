<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Rate
{
    const ID = 'nacex_tarifa_id';
    const ZONA_ID = 'nacex_tarifa_zona_id';
    const PESO = 'nacex_tarifa_peso';
    const IMPORTE = 'nacex_tarifa_importe';
    const TIP_SERV = 'nacex_tarifa_tip_serv';

    private $id;
    private $zona_id;
    private $peso;
    private $importe;
    private $tip_serv;

    public function __construct($data = array())
    {
        $this->set_id($data['nacex_tarifa_id']);
        $this->set_zona_id($data['nacex_tarifa_zona_id']);
        $this->set_peso(intval($data['nacex_tarifa_peso']));
        $this->set_importe(floatval($data['nacex_tarifa_importe']));
        $this->set_tip_serv($data['nacex_tarifa_tip_serv']);
    }

    public function get_serialized_data()
    {
        $data = array(
            'nacex_tarifa_zona_id' => $this->get_zona_id(),
            'nacex_tarifa_peso' => $this->get_peso(),
            'nacex_tarifa_importe' => $this->get_importe(),
            'nacex_tarifa_tip_serv' => $this->get_tip_serv()
        );

        if ($this->id) {
            $data['nacex_tarifa_id'] = $this->id;
        }

        return $data;
    }

    public function get_zona_id()
    {
        return $this->zona_id;
    }

    public function set_zona_id($zona_id)
    {
        $this->zona_id = $zona_id;
    }

    public function get_peso()
    {
        return $this->peso;
    }

    public function set_peso($peso)
    {
        $this->peso = $peso;
    }

    public function get_importe()
    {
        return $this->importe;
    }

    public function set_importe($importe)
    {
        $this->importe = $importe;
    }

    public function get_tip_serv()
    {
        return $this->tip_serv;
    }

    public function set_tip_serv($tip_serv)
    {
        $this->tip_serv = $tip_serv;
    }

    public function set_attr($attr, $value)
    {
        switch ($attr) {
            case self::ID:
                $this->set_id($value);
                break;
            case self::ZONA_ID:
                $this->set_zona_id($value);
                break;
            case self::PESO:
                $this->set_peso($value);
                break;
            case self::IMPORTE:
                $this->set_importe($value);
                break;
            case self::TIP_SERV:
                $this->set_tip_serv($value);
                break;
            default:
                break;
        }
    }

    public function get_id()
    {
        return $this->id;
    }

    public function set_id($id)
    {
        $this->id = $id;
    }
}