<?php
//phpinfo(INFO_MODULES);

// Obtenemos un array de todas las extensiones php usadas.
$extensions_php = get_loaded_extensions();

// Ordenamos de la A a la Z las extensiones.
sort($extensions_php);

$html = '<h4>PHP: ' . phpversion() . '</h4><p>';

foreach ($extensions_php as $extension){
    $html .= $extension . ' | ';
}

$html .= '</p>';

// Eliminamos la última ocurrencia del separador
$html = substr($html, 0, strrpos($html, ' | '));

echo $html;



