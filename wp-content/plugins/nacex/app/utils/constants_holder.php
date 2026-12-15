<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class ConstantsHolder
{

    const URL_WS = 'https://pda.nacex.com/nacex_ws/';
    const URL_IONA = 'https://iona.nacex.com:8000/';
    const API_GOOGLE_MAPS1 = 'https://maps.googleapis.com/maps/api/js?key=';
    const API_GOOGLE_MAPS2 = '&callback=initMap&libraries=geometry,place';

    const _new_services_filename = 'addedServicios.csv';
    const _path_new_services = ABSPATH . 'wp-content/plugins/nacex/files/';

    const ZONA_ESP_PEN = 'esp_pen';
    const ZONA_BALEARES = 'bal';
    const ZONA_CANARIAS = 'can';
    const ZONA_PORTUGAL = 'pt';
    const ZONA_INTERNACIONALEE = 'intee';
    const ZONA_INTERNACIONALPE = 'intpe';
    const SERVICIOS = array(
        "NACEX_01" => array(
            "nombre" => "NACEX 10:00H o ISLAS AZORES Y MADEIRA",
            "frontend" => "NACEX 10:00H o ISLAS AZORES Y MADEIRA",
            "descripcion" => "Garantia de entrega antes de las 10:00H del dia siguiente laborable. Tambien, Servicio aereo con garantía de entrega en un plazo de 2 y 5 dias.",
            "imagen" => "nacex_servicio_02",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_02" => array(
            "nombre" => "NACEX 12:00H",
            "frontend" => "NACEX 12:00H",
            "descripcion" => "Garantía de entrega antes de las 12:00H del día siguiente laborable.",
            "imagen" => "nacex_servicio_02",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_04" => array(
            "nombre" => "PLUS BAG",
            "frontend" => "PLUS BAG",
            "descripcion" => "Garantía de entrega en 24/48 horas en poblaciones con agencia NACEX.",
            "imagen" => "nacex_servicio_04",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_08" => array(
            "nombre" => "NACEX 19:00H",
            "frontend" => "NACEX 19:00H",
            "descripcion" => "Garantía de entrega antes de las 19:00h del día siguiente laborable",
            "imagen" => "nacex_servicio_08",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_09" => array(
            "nombre" => "PUENTE URBANO",
            "frontend" => "PUENTE URBANO",
            "descripcion" => "Servicio con garantía de entrega en &Aacute;mbito urbano con varias frecuencias",
            "imagen" => "nacex_servicio_09",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_11" => array(
            "nombre" => "NACEX 08:30H",
            "frontend" => "NACEX 08:30H",
            "descripcion" => "Garantía de entrega antes de las 8:30h en día siguiente laborable",
            "imagen" => "nacex_servicio_11",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_20" => array(
            "nombre" => "NACEX MALLORCA MARÍTIMO",
            "frontend" => "NACEX MALLORCA MARÍTIMO",
            "descripcion" => "Servicio entre Península y Mallorca, garantía de entrega 1-3 días.",
            "imagen" => "nacex_servicio_20",
            "zonas" => array(self::ZONA_BALEARES)),
        "NACEX_21" => array(
            "nombre" => "NACEX SABADO",
            "frontend" => "NACEX SABADO",
            "descripcion" => "Entregas en sábados de 9:00 h. a 13:00 h.",
            "imagen" => "nacex_servicio_21",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_22" => array(
            "nombre" => "CANARIAS MARITIMO",
            "frontend" => "CANARIAS MARITIMO",
            "descripcion" => "Servicio interinsular maritimo entre 24 y 72 h.",
            "imagen" => "nacex_servicio_22",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_24" => array(
            "nombre" => "24 HORAS",
            "frontend" => "24 HORAS",
            "descripcion" => "Canarias 24 Horas",
            "imagen" => "nacex_servicio_24",
            "zonas" => array(self::ZONA_CANARIAS)),
        "NACEX_26" => array(
            "nombre" => "PLUS PACK",
            "frontend" => "PLUS PACK",
            "descripcion" => "Envíos masivos monobulto a destinos peninsulares",
            "imagen" => "nacex_servicio_26",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_27" => array(
            "nombre" => "E-NACEX",
            "frontend" => "E-NACEX",
            "descripcion" => "Entregas de pedidos originados por e-commerce ",
            "imagen" => "nacex_servicio_27",
            "zonas" => array(self::ZONA_ESP_PEN, self::ZONA_PORTUGAL)),
        "NACEX_48" => array(
            "nombre" => "48 HORAS",
            "frontend" => "48 HORAS",
            "descripcion" => "Canarias 48 Horas",
            "imagen" => "nacex_servicio_48",
            "zonas" => array(self::ZONA_CANARIAS))
    );
    const SERVICIOS_INT = array(
        //G
        "NACEX_998" => array(
            "nombre" => "EURONACEX ECONOMY",
            "frontend" => "EURONACEX ECONOMY",
            "descripcion" => "Península con tarifa especial al resto de Europa para envíos monobulto ",
            "imagen" => "nacex_servicio_G",
            "zonas" => array(self::ZONA_INTERNACIONALEE, self::ZONA_INTERNACIONALPE)),
        //H
        "NACEX_999" => array(
            "nombre" => "PLUSPACK EUROPE",
            "frontend" => "PLUSPACK EUROPE",
            "descripcion" => "Monobulto hasta 20 kg desde Península a los principales países europeos",
            "imagen" => "nacex_servicio_H",
            "zonas" => array(self::ZONA_INTERNACIONALPE)),
    );
    const SERVICIOS_NACEX_SHOP = array(
        /*"NACEX_28" => array(
            "nombre"        => "PREMIUM",
            "descripcion"   => "Entrega en puntos Nacex.shop a partir de las 10:00h del día siguiente laborable",
            "imagen"        => "nacexshop_servicio_28",
            "zonas"         => array(self::ZONA_ESP_PEN)),*/
        "NACEX_31" => array(
            "nombre" => "E-NACEXSHOP",
            "frontend" => "E-NACEXSHOP",
            "descripcion" => "Entrega en puntos Nacex.shop para clientes con plataforma e-commerce",
            "imagen" => "nacexshop_servicio_31",
            "zonas" => array(self::ZONA_ESP_PEN))/*,
        "NACEX_90" => array(
            "nombre"        => "NACEX.SHOP",
            "descripcion"   => "NACEX.SHOP",
            "imagen"        => "nacexshop_servicio_90",
            "zonas"         => array(self::ZONA_ESP_PEN))*/
    );
    const CONTENIDOS = array('NONE', 'OTROS', 'ARMAS (DOCUMENTACIÓN NECESARIA)', 'DOCUMENTS/DOCUMENTOS', 'MUESTRAS BIOLOGICAS',
        'ALIMENTOS / PREP. ALIMENTICIOS / PROD. DIETETICOS / VINOS', 'APARATOS MUSICA / VIDEOJUEGOS / DISCOS COMPACTOS',
        'CONFECCIONES / TEXTILES / CALZADO', 'EFECTOS PERSONALES', 'ETILÓMETRO', 'JOYERÍA / BISUTERÍA / RELOJES',
        'MANUF. MADERA / MANUF. ALUMINIO / MANUF. PLÁSTICO', 'MAT. INFORMÁTICO / MAT. ELECTRÓNICO / MAT. TELEFÓNICO',
        'MAT. MEDICO / MAT. ORTOPÉDICO / REACTIVOS', 'MAT. PAPELERIA / BOLIGRAFOS', 'MAT. PUBLICITARIO / CALENDARIOS',
        'MEDICAMENTOS', 'MERCANCÍA PELIGROSA', 'PROD. PARAFARMACIA / COSMÉTICOS / APÓSITOS (VENDAS,GASAS)',
        'REPUESTOS MAQUINARIA / OTROS REPUESTOS', 'TARJETA CON TIRA MAGNÉTICA');
    const SEGUROS = array(
        "N" => array("nombre" => "No insurance",
            "descripcion" => "No insurance"),
        "A" => array("nombre" => "General insurance",
            "descripcion" => "General insurance"),
        "B" => array("nombre" => "Jewelry",
            "descripcion" => "Jewelry"),
        "C" => array("nombre" => "Telephony",
            "descripcion" => "Telephony"),
        "D" => array("nombre" => "Various",
            "descripcion" => "Various"),
        "E" => array("nombre" => "Weapons",
            "descripcion" => "Weapons")
    );
    const PAISES = array(
        "ESPAÑA", "PORTUGAL", "ANDORRA"
    );
    const ETIQUETA_A6 = array(
        "A4", /*"A6",*/
        "ETIQUETA"
    );
    const MODIMP = array(
        "TECSV4_B", "TECEV4_B", "TECFV4_B", "TEC452_B", "TEC472_B", "ZEBRA_B", "PDF_B"
    );
    const ESTADOS_EXPEDICION = array(
        self::COD_ESTADO_RECOGIDO => "RECOGIDO",
        self::COD_ESTADO_TRANSITO => "TRANSITO",
        self::COD_ESTADO_REPARTO => "REPARTO",
        self::COD_ESTADO_OK => "OK",
        self::COD_ESTADO_ANULADA => "ANULADA"
    );
    const CODIGOS_ESTADO_GESTION_AGENCIA = array(
        "16", self::COD_ESTADO_RECOGIDO, self::COD_ESTADO_REPARTO, self::COD_ESTADO_OK, self::COD_ESTADO_ANULADA
    );
    const COD_ESTADO_RECOGIDO = "1";
    const COD_ESTADO_TRANSITO = "2";
    const COD_ESTADO_REPARTO = "3";
    const COD_ESTADO_OK = "4";
    const COD_ESTADO_ANULADA = "9";
    const NACEX_CAMBIO = ["33" => "NACEX C@MBIO"];
    const PROVINCIAS_ES = array(
        "ALAVA/ARABA" => array(
            "Codigo" => "01"),
        "ALBACETE" => array(
            "Codigo" => "02"),
        "ALICANTE/ALACANT" => array(
            "Codigo" => "03"),
        "ALMERIA" => array(
            "Codigo" => "04"),
        "AVILA" => array(
            "Codigo" => "05"),
        "BADAJOZ" => array(
            "Codigo" => "06"),
        "BALEARES" => array(
            "Codigo" => "07"),
        "BARCELONA" => array(
            "Codigo" => "08"),
        "BURGOS" => array(
            "Codigo" => "09"),
        "CACERES" => array(
            "Codigo" => "10"),
        "CADIZ" => array(
            "Codigo" => "11"),
        "CASTELLON" => array(
            "Codigo" => "12"),
        "CIUDAD REAL" => array(
            "Codigo" => "13"),
        "CORDOBA" => array(
            "Codigo" => "14"),
        "A CORUÑA" => array(
            "Codigo" => "15"),
        "CUENCA" => array(
            "Codigo" => "16"),
        "GIRONA" => array(
            "Codigo" => "17"),
        "GRANADA" => array(
            "Codigo" => "18"),
        "GUADALAJARA" => array(
            "Codigo" => "19"),
        "GUIPUZCOA/GIPUZKOA" => array(
            "Codigo" => "20"),
        "HUELVA" => array(
            "Codigo" => "21"),
        "HUESCA" => array(
            "Codigo" => "22"),
        "JAEN" => array(
            "Codigo" => "23"),
        "LEON" => array(
            "Codigo" => "24"),
        "LLEIDA" => array(
            "Codigo" => "25"),
        "RIOJA, LA" => array(
            "Codigo" => "26"),
        "LUGO" => array(
            "Codigo" => "27"),
        "MADRID" => array(
            "Codigo" => "28"),
        "MALAGA" => array(
            "Codigo" => "29"),
        "MURCIA" => array(
            "Codigo" => "30"),
        "NAVARRA" => array(
            "Codigo" => "31"),
        "OURENSE" => array(
            "Codigo" => "32"),
        "ASTURIAS" => array(
            "Codigo" => "33"),
        "PALENCIA" => array(
            "Codigo" => "34"),
        "PALMAS, LAS" => array(
            "Codigo" => "35"),
        "PONTEVEDRA" => array(
            "Codigo" => "36"),
        "SALAMANCA" => array(
            "Codigo" => "37"),
        "SANTA CRUZ DE TENERIFE" => array(
            "Codigo" => "38"),
        "CANTABRIA" => array(
            "Codigo" => "39"),
        "SEGOVIA" => array(
            "Codigo" => "40"),
        "SEVILLA" => array(
            "Codigo" => "41"),
        "SORIA" => array(
            "Codigo" => "42"),
        "TARRAGONA" => array(
            "Codigo" => "43"),
        "TERUEL" => array(
            "Codigo" => "44"),
        "TOLEDO" => array(
            "Codigo" => "45"),
        "VALENCIA" => array(
            "Codigo" => "46"),
        "VALLADOLID" => array(
            "Codigo" => "47"),
        "VIZCAYA/BIZKAIA" => array(
            "Codigo" => "48"),
        "ZAMORA" => array(
            "Codigo" => "49"),
        "ZARAGOZA" => array(
            "Codigo" => "50"),
        "CEUTA" => array(
            "Codigo" => "51"),
        "MELILLA" => array(
            "Codigo" => "52")
    );
    const ZONAS_NACEX = array(
        "NCX - España peninsular", "NCX - Canarias", "NCX - Baleares", "NCX - Portugal", "NCX - Internacional Zona 1 - 2", "NCX - Internacional Zona 3 - 5"
    );
    const ESTADOS_EXP = [
        'TRANSITO',
        'REPARTO',
        'INCIDENCIA EXPEDICION',
        'PENDIENTE'
    ];

    // Desplegable con los nombres de las carpetas del pack de imágenes de iconos del frontend
    const PACKSLOGOS = array(
        'icons_orange|png' => 'Iconos naranja',
        'icons_dark|png' => 'Iconos negros',
        'icons_white|png' => 'Iconos blancos',
        'icons_orange_background|jpg' => 'Corporativo con fondo blanco'
    );
    var $test = 0;
    /** /DANIEL BARREIRO: 17102019 **/


    /*
    |-----------------------------------------------------------------------|
    | Nueva forma de llamar a los servicios                                 |
    |-----------------------------------------------------------------------|
    */
    public static function getServiciosNacex()
    {
        $serviciosNacex = ConstantsHolder::SERVICIOS;
        // Añadiremos los servicios de que hay en el CSV donde los clientes pueden añadir los suyos
        (new self)->addNewServices($serviciosNacex, 'Std');

        return $serviciosNacex;
    }

    private function addNewServices(&$serviciosNacex, $tipo)
    {
        /** probar que el fichero no exista */
        $file = ConstantsHolder::_path_new_services . ConstantsHolder::_new_services_filename;
        if (file_exists($file)) {
            $handle = fopen($file, "r");
            while (!feof($handle) && $handle != false) {
                // codigo;nombre;tipo
                $line = explode(';', fgets($handle));

                // El trim es para eliminar el \n que hay al final
                if (isset($line[2]) && trim($line[2]) == $tipo) {
                    $serviciosNacex[$line[0]] = array(
                        "nombre" => $line[1]
                    );
                }
            }
            fclose($handle);
        }
    }

    public static function getNewServices($tipo)
    {
        /** probar que el fichero no exista */
        $file = ConstantsHolder::_path_new_services . ConstantsHolder::_new_services_filename;
        if (file_exists($file)) {
            $handle = fopen($file, "r");
            $list = array();
            while (!feof($handle)) {
                // codigo;nombre;tipo
                $line = explode(';', fgets($handle));

                // El trim es para eliminar el \n que hay al final
                if (trim($line[2]) == $tipo) {
                    $list[$line[0]] = $line[1];
                }
            }
            fclose($handle);
            return $list;
        } else return false;
    }

    public static function getServiciosNacexInt()
    {
        return ConstantsHolder::SERVICIOS_INT;
    }

    public static function getServiciosNacexShop()
    {
        $serviciosNacex = ConstantsHolder::SERVICIOS_NACEX_SHOP;
        // Añadiremos los servicios de que hay en el CSV donde los clientes pueden añadir los suyos
        (new self)->addNewServices($serviciosNacex, 'Shp');

        return $serviciosNacex;
    }

    // Retornamos todos los transportistas iniciales
    public static function getAllServices()
    {
        $codesStd = self::getServiciosNacex();
        $codesShp = self::getServiciosNacexShop();
        $codesInt = self::getServiciosNacexInt();

        return $codesStd + $codesShp + $codesInt;
    }

    // Retornamos todos los transportistas de un tipo de servicio
    public static function getAllTypeServices($key)
    {
        if (array_key_exists($key, self::getServiciosNacex())) return self::getServiciosNacex();
        elseif (array_key_exists($key, self::getServiciosNacex())) return self::getServiciosNacex();
        elseif (array_key_exists($key, self::getServiciosNacexShop())) return self::getServiciosNacexShop();
    }

    // Hacemos las conversiones de Unidades de peso a KG
    public static function convertWeight($kilos)
    {

        // Miramos unidades configuradas y hacemos las conversiones
        $unidades_peso = get_option('woocommerce_weight_unit');
        if ($unidades_peso == 'g') $kilos /= 1000;
        elseif ($unidades_peso == 'lbs') $kilos /= 2.20462;
        elseif ($unidades_peso == 'oz') $kilos /= 35.274;

        return $kilos;
    }
}