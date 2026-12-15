<?php
/*
Plugin Name: Ocultar Categoría Natural Shop
Description: Oculta la categoría "Natural Shop" en la tienda, listados, menús y widgets, pero permite mostrarla en las búsquedas.
Version: 1.1
Author: Tu Nombre
*/

// 🔹 Ocultar la categoría "Natural Shop" en la tienda y listados, pero permitir en búsquedas
function ocultar_categoria_natural_shop($query) {
    if (!is_admin() && $query->is_main_query()) {
        // Solo ocultamos si NO es una búsqueda
        if (!is_search()) {
            $tax_query = (array) $query->get('tax_query');
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => array('natural-shop'),
                'operator' => 'NOT IN',
            );
            $query->set('tax_query', $tax_query);
        }
    }
}
add_action('pre_get_posts', 'ocultar_categoria_natural_shop');

// 🔹 Redirigir si intentan acceder directamente a la URL de la categoría (pero no desde búsqueda)
function redirigir_categoria_natural_shop() {
    if (is_product_category('natural-shop') && !is_search()) {
        wp_redirect(home_url());
        exit;
    }
}
add_action('template_redirect', 'redirigir_categoria_natural_shop');

// 🔹 Ocultar la categoría "Natural Shop" del menú principal y del menú móvil
function ocultar_categoria_del_menu($items, $args) {
    foreach ($items as $key => $item) {
        if (
            strpos($item->url, 'product-category/natural-shop') !== false || 
            stripos($item->title, 'Natural Shop') !== false
        ) {
            unset($items[$key]); // Elimina la categoría del menú
        }
    }
    return $items;
}
add_filter('wp_get_nav_menu_items', 'ocultar_categoria_del_menu', 10, 2);

// 🔹 Ocultar la categoría "Natural Shop" de los widgets y sidebar
function ocultar_categoria_sidebar($args) {
    // Asegurar que $args sea un array antes de modificarlo
    if (is_array($args)) {
        $args['exclude'] = array(48); // ⚠️ Reemplaza 48 con el ID real de la categoría
    }
    return $args;
}
add_filter('woocommerce_product_categories_widget_args', 'ocultar_categoria_sidebar');

// 🔹 Ocultar la categoría "Natural Shop" del listado de categorías con imágenes
function ocultar_categoria_listado($terms, $taxonomy, $args) {
    if ($taxonomy === 'product_cat' && is_array($terms)) {
        foreach ($terms as $key => $term) {
            if (isset($term->slug) && $term->slug === 'natural-shop') {
                unset($terms[$key]); // Elimina la categoría de la lista
            }
        }
    }
    return $terms;
}
add_filter('get_terms', 'ocultar_categoria_listado', 10, 3);
