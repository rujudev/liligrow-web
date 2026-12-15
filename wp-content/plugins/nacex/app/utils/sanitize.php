<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Sanitize
{

    public static function caracteresOK($string)
    {
        $string = addslashes(html_entity_decode($string));
        return $string;
    }

    /*
     * Esta función limpia los caracteres especiales de una cadena, guardando los acentos y otros que se pueden aceptar
     */
    public static function cleanChars($string)
    {
        $string = trim($string);

        $string = str_replace(
            array("\\", "º", "~", "|", "\"", "$", "%", "&", "/", "^", "}", "{", ">", "<"),
            '',
            $string
        );

        return $string;

//        $string = str_replace(
//            array('á', 'à', 'ä', 'â', 'ª', 'Á', 'À', 'Â', 'Ä'),
//            array('a', 'a', 'a', 'a', 'a', 'A', 'A', 'A', 'A'),
//            $string
//        );
//
//        $string = str_replace(
//            array('é', 'è', 'ë', 'ê', 'É', 'È', 'Ê', 'Ë'),
//            array('e', 'e', 'e', 'e', 'E', 'E', 'E', 'E'),
//            $string
//        );
//
//        $string = str_replace(
//            array('í', 'ì', 'ï', 'î', 'Í', 'Ì', 'Ï', 'Î'),
//            array('i', 'i', 'i', 'i', 'I', 'I', 'I', 'I'),
//            $string
//        );
//
//        $string = str_replace(
//            array('ó', 'ò', 'ö', 'ô', 'Ó', 'Ò', 'Ö', 'Ô'),
//            array('o', 'o', 'o', 'o', 'O', 'O', 'O', 'O'),
//            $string
//        );
//
//        $string = str_replace(
//            array('ú', 'ù', 'ü', 'û', 'Ú', 'Ù', 'Û', 'Ü'),
//            array('u', 'u', 'u', 'u', 'U', 'U', 'U', 'U'),
//            $string
//        );
//
//        $string = str_replace(
//            array('ñ', 'Ñ', 'ç', 'Ç'),
//            array('n', 'N', 'c', 'C',),
//            $string
//        );

        //Esta parte se encarga de eliminar cualquier caracter extraño
//        $string = str_replace(
//            array("\\", "¨", "º", "-", "~",
//                "#", "@", "|", "!", "\"",
//                "·", "$", "%", "&", "/",
//                "(", ")", "?", "'", "¡",
//                "¿", "[", "^", "`", "]",
//                "+", "}", "{", "¨", "´",
//                ">", "< ", ";", ",", ":",
//                ".", " "),
//            '',
//            $string
//        );
    }

}



