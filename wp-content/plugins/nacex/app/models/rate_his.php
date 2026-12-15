<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class RateHis
{
    private $id;
    private $zona_id;
    private $peso;
    private $importe;
    private $tip_serv;
    private $fecha;

    public function __construct($rate = null)
    {
        $this->id = $rate->get_id();
        $this->zona_id = $rate->get_zona_id();
        $this->peso = $rate->get_peso();
        $this->importe = $rate->get_importe();
        $this->tip_serv = $rate->get_tip_serv();
    }

    public function get_serialized_data()
    {
        $data = array(
            'nacex_tarifa_his_id' => $this->id,
            'nacex_tarifa_his_zona_id' => $this->zona_id,
            'nacex_tarifa_his_peso' => $this->peso,
            'nacex_tarifa_his_importe' => $this->importe,
            'nacex_tarifa_his_tip_serv' => $this->tip_serv,
            'nacex_tarifa_his_fecha' => current_time('mysql')
        );
        return $data;
    }
}