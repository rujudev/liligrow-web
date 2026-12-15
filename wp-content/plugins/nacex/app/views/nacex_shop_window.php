<?php

class NacexShopWindow
{

    static function cabecera()
    {
        echo '<style>
                    /* Set the size of the div element that contains the map */
                    #map {
                        height: 100%;  /* The height is 400 pixels */
                        width: 100%;  /* The width is the width of the web page */
                    }
                    
                    /* Añadimos los estilos del popup */
                    #ncx_shop_filtros_buttons_container {
                        margin-top: 15px;
                    }
                    
                    #cabecerashop {
                        color: darkorange;
                        display: flex;
                        flex-direction: row;
                        justify-content: center;
                    }
                    
                    .ncxshp-image img {
                         height: 90px;
                         float: left;
                         margin-bottom: 20px;
                         margin-right: 20px;
                    }
                    
                    .nompop{
                         color: #E68800 !important;
                         text-decoration-line: underline !important;
                         font-weight: bold !important;
                     }
                     
                    .horarios {
                        white-space: pre;
                        font-family: monospace;
                        margin-right: 20px;
                        margin-bottom: 20px;
                    }
                    
                    #contenedor-pop {
                        width: 475px;
                    }          
                    
                    #contenedor-pop {
                        width: 475px;
                    }          
                    
                    #botonshop {
                        color: #fff;
                        background-color: #E68800;
                        border: 1px solid #E68800;
                    }
                    
                    #botonshop:hover {
                        color: #E68800;
                        background-color: #fff;
                    }
                    
                    /*infowindow*/
                    .gm-style-iw {
                        width: auto; 
                    }
                    
                </style>
                <!--The div element for the map -->
                <div id="map"></div>';
    }

    static function footer($icon, $tienda, $prov)
    {
        $tiendas = json_encode($tienda);
        echo '<script>
                function initMap() {
                    var puntos = ' . $tiendas . ';
                    var prov = ' . '"' . $prov . '"' . ';
                    var bounds = new google.maps.LatLngBounds();
                    var infowindow = new google.maps.InfoWindow({maxWidth: 700});
                    var map = new google.maps.Map(document.getElementById("map"));
                    var iconBase = ' . '"' . $icon . '"' . ';
                    var contentshop = [];
                    
                    for(var i = 0; i < puntos.length; i++) {
                        var punto = puntos[i];
                        
                        var lunes = "' . __('Monday', 'nacex') . ': " + (punto[5] !== "") ? punto[5].replace("/-", "") : "' . __('closed', 'nacex') . '";
                        var martes = "' . __('Tuesday', 'nacex') . ': " + (punto[6] !== "") ? punto[6].replace("/-", "") : "' . __('closed', 'nacex') . '";
                        var miercoles = "' . __('Wednesday', 'nacex') . ': " + (punto[7] !== "") ? punto[7].replace("/-", "") : "' . __('closed', 'nacex') . '";
                        var jueves = "' . __('Thursday', 'nacex') . ': " + (punto[8] !== "") ? punto[8].replace("/-", "") : "' . __('closed', 'nacex') . '";
                        var viernes = "' . __('Friday', 'nacex') . ': " + (punto[9] !== "") ? punto[9].replace("/-", "") : "' . __('closed', 'nacex') . '";
                        var sabado = "' . __('Saturday', 'nacex') . ': " + (punto[10] !== "" && punto[10] !== "null") ? punto[10].replace("/-", "") : "' . __('closed', 'nacex') . '";
                        var domingo = "' . __('Sunday', 'nacex') . ': " + (punto[11] !== "" && punto[11] !== "null") ? punto[11].replace("/-", "") : "' . __('closed', 'nacex') . '";
                        
                        punto[15] = punto[15];
                        punto[1] = punto[1];
                        punto[3] = punto[3];
                        punto[2] = punto[2];
                        punto[13] = punto[13].replace(",", ".");
                        punto[14] = punto[14].replace(",", ".");
                        var str = "E";
                        var selectshop = punto[0]+"|"+punto[12]+"|"+punto[15]+"|"+punto[1]+"|"+punto[3]+"|"+punto[2]+"|" + prov + "|";
                        var selec = selectshop.replace(/ /g, "~");  //Usando la expresión regular nos reemplaza todos los espacios en blanco
                        
                        var fiesta = "";
                        // Días festivos
                        var festivos = punto[16].split(",");
                        if (festivos.length > 0) {
                            for (var j = 0; j < festivos.length; j++) {
                                fiesta += festivos[j] + ", ";
                            }
                            // Quitamos el "," final
                            fiesta = fiesta.substr(0, -2);
                        }
                    
                        var marker = new google.maps.Marker({position: new google.maps.LatLng(punto[13],punto[14]), map: map});
                        marker.setIcon(iconBase + "shopIcons/_punto_NACEXshop_50.png");
                        bounds.extend(marker.position);
                        
                        contentshop[i] = printInfoNcxShp(punto,lunes,martes,miercoles,jueves,viernes,sabado,domingo,str,selec,fiesta);
                        google.maps.event.addListener(marker, "click", (function(marker, i) {
                            return function() {
                                infowindow.setContent(contentshop[i]);
                                infowindow.open(map,marker);    
                            }
                        })(marker, i));
                    }
                    
                    // Ajustamos el zoom hasta que se vean todos los puntos
                    map.fitBounds(bounds);
                }
                
                function printInfoNcxShp(punto,lunes,martes,miercoles,jueves,viernes,sabado,domingo,str,selec,fiesta) {
                    var html = "<div id=contenedor-pop>";
                    html += "<h3 class=nompop>" + punto[15] + "</h3>";
                    html += "<h4 class=dirpop><b>" + punto[1] + " (" + punto[3] + ") - " + punto[2] + "</b></h4>";
                    html += "<div class=\'ncxshp-image\'><img src=\'https://www.nacex.es/fotoNacexShop.do?codigo=" + punto[0] + "\' /></div>";
                    html += "<div class=horarios>";
                    html += lunes + "<br/>";
                    html += martes + "<br/>";
                    html += miercoles + "<br/>";
                    html += jueves + "<br/>";
                    html += viernes + "<br/>";
                    html += sabado + "<br/>";
                    html += domingo + "<br/>";
                    html += fiesta + "<br/>";
                    html += "</div></div>";
                    html += "<div align=right>";
                    html += "<input type=button id=botonshop value=Seleccionar onclick=seleccionadoNacexShop(\'" + str + "\',\'" + selec + "\',true)>";
                    html += "</div>";
                    
                    return html;
                }
            </script>';
        echo sprintf("<script async defer src='https://maps.googleapis.com/maps/api/js?key=%s&callback=initMap&libraries=geometry' />", get_option('nacex_google_api'));
    }

//    static function footer($lat, $long, $icon, $tienda, $prov)
//    {
//        echo '  <script>
//                   function initMap() {
//                        var uluru = {lat: ' . $lat . ', lng: ' . $long . '};
//                        var bounds = new google.maps.LatLngBounds();
//                        // The map, centered at Uluru
//                        var map = new google.maps.Map(document.getElementById("map"), {center: uluru});
//                        var iconBase = ' . '"' . $icon . '"' . ';';
//        $chivatomarker = 1;
//        foreach ($tienda as $punto) {
//            for ($p = 9; $p <= 15; $p++) {
//                if (substr($punto[$p], 12, 1) == '-') {
//                    $punto[$p] = substr($punto[$p], 0, 11);
//                }
//            }
//            $lunes = ($punto[9] != '') ? 'Lunes: ' . $punto[9] : 'Lunes: cerrado';
//            $martes = ($punto[10] != '') ? 'Martes: ' . $punto[10] : 'Martes: cerrado';
//            $miercoles = ($punto[11] != '') ? 'Miércoles: ' . $punto[11] : 'Miércoles: cerrado';
//            $jueves = ($punto[12] != '') ? 'Jueves: ' . $punto[12] : 'Jueves: cerrado';
//            $viernes = ($punto[13] != '') ? 'Viernes: ' . $punto[13] : 'Viernes: cerrado';
//            $sabado = ($punto[14] != '') ? 'Sábado: ' . $punto[14] : 'Sábado: cerrado';
//            $domingo = ($punto[15] != '') ? 'Domingo: ' . $punto[15] : 'Domingo: cerrado';
//            $punto[2] = utf8_encode($punto[2]);
//            $punto[3] = utf8_encode($punto[3]);
//            $punto[4] = utf8_encode($punto[4]);
//            $punto[5] = utf8_encode($punto[5]);
//            $punto[7] = str_replace(',', '.', $punto[7]);
//            $punto[8] = str_replace(',', '.', $punto[8]);
//            $str = "'E'";
//            //$paco = "shopcodigo=".$punto[0]."|shopalias=".$punto[1]."|shopnombre=".$punto[2];
//            $selectshop = str_replace(" ", "~", "$punto[0]|$punto[1]|$punto[2]|$punto[3]|$punto[4]|$punto[5]|$prov|");
//            $selec = "'$selectshop'";
//
//            $fiesta = '';
//            // Días festivos
//            $festivos = explode(',', $punto[16]);
//            if (sizeof($festivos) > 0) {
//                for ($i = 0; $i < sizeof($festivos); $i++) {
//                    $fiesta .= $festivos[$i] . ', ';
//                }
//                // Quitamos el ', ' final
//                $fiesta = substr($fiesta, 0, -2);
//            }
//
//            $html = '<div id=contenedor-pop>';
//            $html .= '<h3 class=nompop>' . $punto[2] . '</h3>';
//            $html .= '<h4 class=dirpop><b>' . $punto[3] . ' (' . $punto[4] . ') - ' . $punto[5] . '</b></h4>';
//            $html .= '<div class=\"ncxshp-image\"><img src=http://www.nacex.es/fotoNacexShop.do?codigo=' . $punto[0] . ' /></div>';
//            $html .= '<div class=horarios>';
//            $html .= $lunes . '<br/>';
//            $html .= $martes . '<br/>';
//            $html .= $miercoles . '<br/>';
//            $html .= $jueves . '<br/>';
//            $html .= $viernes . '<br/>';
//            $html .= $sabado . '<br/>';
//            $html .= $domingo . '<br/>';
//            $html .= $fiesta . '<br/>';
//            $html .= '</div></div>';
//            $html .= '<div align=right>';
//            $html .= '<input type=button id=botonshop value=Seleccionar onclick=seleccionadoNacexShop(' . $str . ',' . $selec . ')>';
//            $html .= '</div>';
//
//            echo sprintf('var contentshop = "' . $html . '";
//                        var marker' . $chivatomarker . '= new google.maps.Marker({position: {lat: ' . $punto[7] . ', lng: ' . $punto[8] . '}, map: map});
//                        marker' . $chivatomarker . '.setIcon(iconBase + "shopIcons/_punto_NACEXshop_50.png");
//
//                        infowindow' . $chivatomarker . ' = new google.maps.InfoWindow({
//                            content: contentshop,
//                        });
//                        google.maps.event.addListener(marker' . $chivatomarker . ', "click", function() {
//                            infowindow' . $chivatomarker . '.open(map,marker' . $chivatomarker . ');
//                        });
//
//                        // Añadimos el punto a los "límites" para calcular el zoom posteriormente
//                        var point = new google.maps.LatLng(' . $punto[7] . ',' . $punto[8] . ');
//                        bounds.extend(point);'
//            );
//            $chivatomarker++;
//        }
//
//        echo sprintf("
//                    // Ajustamos el zoom hasta que se vean todos los puntos
//                    map.fitBounds(bounds);
//                }
//
//                </script>
//
//               <script async defer src=\"https://maps.googleapis.com/maps/api/js?key=%s&callback=initMap\" />", get_option('nacex_google_api')
//        );
//    }
}

