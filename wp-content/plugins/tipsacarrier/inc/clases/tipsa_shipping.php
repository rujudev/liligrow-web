<?php

class WC_Tipsa_Shipping_Method extends WC_Shipping_Method
{
    public function __construct()
    {
        $this->init_settings();
        $this->id = 'tipsa_carrier';
        $this->title = __('Tipsa');
        $this->method_description = __('Metodo de envío del plugin Tipsa Carrier');
        $this->init();
    }

    function init()
    {
        $this->init_form_fields();
        $this->init_settings();
        $this->enabled = $this->settings['active'];

        add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
    }

    function admin_options()
    {
        echo '<h2>' . _e('Settings', 'woocommerce') . '</h2>' .
            '<table class="form-table">' . $this->generate_settings_html() . '</table>' .
            '<p>' . WC()->shipping->load_shipping_methods() . '</p>' .
            '<p>Configurar el plugin</p>';
    }

    function init_form_fields()
    {
        $this->form_fields = array(
            'active' => array(
                'title' => __('Enable', 'woocommerce'),
                'type' => 'checkbox',
                'label' => __('Habilitar envio por Tipsa Carrier', 'woocommerce'),
                'default' => '1'
            )
        );
    }

    public function calculate_shipping($package = array())
    {
        global $e_comm, $woocommerce, $tipsa_carrier_servicios;

        $peso = wc_get_weight($woocommerce->cart->cart_contents_weight, 'kg');
        $total = $woocommerce->cart->subtotal;  // Con IVA
        $numero = $woocommerce->cart->cart_contents_count;
        $pais = $woocommerce->customer->get_shipping_country();
        $cod_postal = $woocommerce->customer->get_shipping_postcode();
        $solo_mas_economico = (bool) obtenerOpcion('mostrar_economico');
        $descuento_cupones = $woocommerce->cart->get_coupon_discount_totals();

        if ($peso == 0) {
            $peso = 1;
        }

        foreach ($descuento_cupones as $descuento_cupon) {
            $total -= $descuento_cupon;
        }

        foreach ($tipsa_carrier_servicios as $servId => $servName) {
            if (obtenerOpcion('servicio_' . $servId)) { // El servicio está activo
                // Comprobamos si es gratis
                $envio_gratis = $e_comm->esGratis($servId, $pais, $total);

                // Saltamos los servicios que no interesan
                if (!$e_comm->servicioValido($servId, $pais)) {
                    continue;
                }

                // Se calcula el precio para este envio
                $coste_envio = $e_comm->calcularCostesEnvio($servId, $pais, $cod_postal, $peso, $total, $numero);

                // Si el envío no puede ser gratuito y el valor es 0  lo descartamos
                if ($coste_envio <= -1) {
                    continue;
                }

                $rate = array(
                    'id' => $servId,
                    'label' => $servName,
                    'cost' => $coste_envio,
                    'taxes' => false, //IVA del envío ya incluído en tarifa de precios por lo que debe ser falso (**)
                    'calc_tax' => 'per_order'
                );

                // Register the rate
                $this->add_rate($rate);

                // Si solo se quiere mostrar el más económico
                if ($solo_mas_economico) {
                    break;
                }
            }
        }
    }
}
