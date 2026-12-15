<?php

class ViewlistShop
{

    static function cabecera()
    {
        $css = plugins_url('/public/css/shop_list.css', __FILE__);
        echo '<html>
                <head>
                <link rel="stylesheet" type="text/css" href="' . $css . '?ver=' . rand(111, 999) . '">
                <link href="https://fonts.googleapis.com/css?family=Oswald&display=swap" rel="stylesheet">
                </head>
                <body>
                
                <h1 id="cabecerashop">' . __('NacexShop delivery points', 'nacex') . '</h1>';
        //<div class="divlistado">';
    }

    static function boton()
    {
        echo "<div class='ncx_shop_filtros_buttons_container' align='center' style='clear: both;'>";
        /** INFO: ANTONIO FERNANDEZ 18/10/2019: El boton de seleccionar tienda manda el mismo string que cuando tirabamos del api de google NACEX */
        echo "<input type='button' class= 'ncx_shop_list' id='ncx_shop_list' value='" . __('Select point', 'nacex') . "' onclick=javascript:seleccionadoNacexShop('E',txt=jQuery('input[name=shop_item]:checked').attr('shopcodigo')+'|'+jQuery('input[name=shop_item]:checked').attr('shopalias')+'|'+jQuery('input[name=shop_item]:checked').attr('shopnombre')+'|'+jQuery('input[name=shop_item]:checked').attr('shopdireccion')+'|'+jQuery('input[name=shop_item]:checked').attr('puebcp')+'|'+jQuery('input[name=shop_item]:checked').attr('puebnombre')+'|'+jQuery('input[name=shop_item]:checked').attr('provnombre')+'|','L')>";
        echo "</div>";
    }

    static function footer()
    {
        echo '  </body>
                </html>';
    }
}
