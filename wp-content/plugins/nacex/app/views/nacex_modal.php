<?php
/**
 * DANIEL BARREIRO 04/10/2019 - Creamos el loader para el ajax, declaramos thickbox y creamos contenedor del popup (thickbox)
 */
?>
<div id='loader' style='display: none;'>
    <img src='<?php echo plugins_url('nacex/images/loading.gif'); ?>'>
</div>

<?php add_thickbox(); ?>
<div id="nacex-shop-popup" style="display:none;"></div>

<style>
    #loader {
        position: relative; /* Sit on top of the page content */
        width: auto; /* Full width (cover the whole page) */
        height: 100px; /* Full height (cover the whole page) */
        top: -85px;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(239, 239, 239, 0.7); /* Black background with opacity */
        z-index: 2; /* Specify a stack order in case you're using a different order for other elements */
        cursor: pointer; /* Add a pointer on hover */
        margin-bottom: -100px;
    }

    #loader img {
        padding: 7% 40%;
    }
</style>