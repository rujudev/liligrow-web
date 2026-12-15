<?php
/**
 * Plugin Name: Traducciones LiliGrow (v3.0 total mejorada)
 * Description: Traduce WooCommerce (frontend, móvil y panel de administración) completamente al español, incluyendo frases dinámicas mezcladas.
 * Version: 3.0
 * Author: LiliGrow
 */

function liligrow_traducciones_personalizadas($translated_text, $text, $domain) {

    $traducciones = array(
        // 🛒 Checkout / Facturación
        'Billing details' => 'Detalles de facturación',
        'First name' => 'Nombre',
        'Last name' => 'Apellidos',
        'Country / Region' => 'País / Región',
        'Street address' => 'Dirección',
        'Apartment, suite, unit, etc. (optional)' => 'Apartamento, piso, unidad, etc. (opcional)',
        'Postcode / ZIP' => 'Código postal',
        'Town / City' => 'Ciudad / Pueblo',
        'Province' => 'Provincia',
        'Phone' => 'Teléfono',
        'Email address' => 'Correo electrónico',
        'Ship to a different address?' => '¿Enviar a una dirección diferente?',
        'Order notes (optional)' => 'Notas del pedido (opcional)',
        'Notes about your order, e.g. special notes for delivery.' => 'Notas sobre tu pedido, por ejemplo, instrucciones especiales de entrega.',
        'Your order' => 'Tu pedido',
        'Product' => 'Producto',
        'Subtotal' => 'Subtotal',
        'Total' => 'Total',
        'includes' => 'incluye',
        'VAT' => 'IVA',
        'Place order' => 'Realizar pedido',
        'Shipping' => 'Envío',
        'Payment' => 'Método de pago',
        'Order' => 'Pedido',
        'Order details' => 'Detalles del pedido',

        // 💳 Métodos de pago
        'Cash on delivery' => 'Contrareembolso',
        'Direct bank transfer' => 'Transferencia bancaria directa',
        'Pay with cash upon delivery.' => 'Paga en efectivo al recibir tu pedido.',
        'Pay with Bizum' => 'Pago por Bizum',

        // 🧾 Mini carrito y botones
        'View cart' => 'Ver carrito',
        'Checkout' => 'Finalizar compra',
        'Return to shop' => 'Volver a la tienda',
        'Coupon code' => 'Código de cupón',
        'Apply coupon' => 'Aplicar cupón',
        'Update cart' => 'Actualizar carrito',
        'Cart totals' => 'Totales del carrito',
        'Search products…' => 'Buscar productos…',
        'Search products' => 'Buscar productos',
        'Search' => 'Buscar',

        // 👤 Mi cuenta
        'My account' => 'Mi cuenta',
        'Orders' => 'Pedidos',
        'Downloads' => 'Descargas',
        'Addresses' => 'Direcciones',
        'Account details' => 'Detalles de la cuenta',
        'Log out' => 'Cerrar sesión',
        'Hello' => 'Hola',
        'not' => 'no es',
        'Billing address' => 'Dirección de facturación',
        'Shipping address' => 'Dirección de envío',
        'Change address' => 'Cambiar dirección',
        'Display name' => 'Nombre público',
        'This will be how your name will be displayed in the account section and in reviews' => 'Así se mostrará tu nombre en la sección de cuenta y en las reseñas',
        'Password change' => 'Cambio de contraseña',
        'Current password (leave blank to leave unchanged)' => 'Contraseña actual (déjala en blanco para no cambiarla)',
        'New password (leave blank to leave unchanged)' => 'Nueva contraseña (déjala en blanco para no cambiarla)',
        'Confirm new password' => 'Confirmar nueva contraseña',
        'Save changes' => 'Guardar cambios',
        'Lost your password?' => '¿Has olvidado tu contraseña?',
        'Login' => 'Iniciar sesión',
        'Remember me' => 'Recuérdame',
        'Username or email address' => 'Nombre de usuario o correo electrónico',
        'Password' => 'Contraseña',

        // ⚙️ Dashboard / Admin
        'Dashboard' => 'Escritorio',
        'Products' => 'Productos',
        'Categories' => 'Categorías',
        'Tags' => 'Etiquetas',
        'Attributes' => 'Atributos',
        'Analytics' => 'Analítica',
        'Marketing' => 'Marketing',
        'Customers' => 'Clientes',
        'Settings' => 'Ajustes',
        'Reports' => 'Informes',
        'Add New' => 'Añadir nuevo',
        'Stock' => 'Inventario',
        'Coupons' => 'Cupones',
        'Plugins' => 'Plugins',
        'Themes' => 'Temas',
        'Tools' => 'Herramientas',
        'Users' => 'Usuarios',
        'Profile' => 'Perfil',
    );

    if (isset($traducciones[$text])) {
        return $traducciones[$text];
    }

    // 🔸 Traducciones parciales / dinámicas
    if (stripos($text, 'I have read and agree to the website terms and conditions') !== false) {
        return 'He leído y acepto los términos y condiciones del sitio web *';
    }

    if (stripos($text, 'The following addresses will be used on the checkout page by default') !== false
        || stripos($text, 'The following addresses will be used on the Finalizar compra page by default') !== false) {
        return 'Las siguientes direcciones se usarán por defecto en la página de Finalizar compra.';
    }

    if (stripos($text, 'From your account dashboard') !== false) {
        return 'Desde tu panel de cuenta puedes ver tus pedidos recientes, gestionar tus direcciones de envío y facturación, y editar tu contraseña y detalles de cuenta.';
    }

    // Traducción "Hello X (not X? Log out)"
    if (stripos($text, 'Hello') !== false && stripos($text, 'Log out') !== false) {
        $text = str_replace('Hello', 'Hola', $text);
        $text = str_replace('Log out', 'Cerrar sesión', $text);
        $text = str_replace('not', 'no es', $text);
        return $text;
    }

    return $translated_text;
}
add_filter('gettext', 'liligrow_traducciones_personalizadas', 999, 3);
add_filter('ngettext', 'liligrow_traducciones_personalizadas', 999, 3);

// 🔹 Traducciones JS (para móvil, AJAX, y textos dinámicos)
function liligrow_js_traducciones_dinamicas() { ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const traducciones = {
        'Shipping': 'Envío',
        'shipping': 'Envío',
        'View cart': 'Ver carrito',
        'Checkout': 'Finalizar compra',
        'Change address': 'Cambiar dirección',
        'Billing address': 'Dirección de facturación',
        'Shipping address': 'Dirección de envío',
        'Save changes': 'Guardar cambios',
        'Log out': 'Cerrar sesión',
        'I have read and agree to the website terms and conditions': 'He leído y acepto los términos y condiciones del sitio web',
        'Coupon code': 'Código de cupón',
        'Search products': 'Buscar productos',
        'Search': 'Buscar',
        'The following addresses will be used on the Checkout page by default': 'Las siguientes direcciones se usarán por defecto en la página de Finalizar compra',
        'From your account dashboard': 'Desde tu panel de cuenta puedes ver tus pedidos recientes, gestionar tus direcciones de envío y facturación, y editar tu contraseña y detalles de cuenta.'
    };

    const traducirNodo = node => {
        if (node.nodeType === Node.TEXT_NODE) {
            let texto = node.nodeValue.trim();
            for (const [en, es] of Object.entries(traducciones)) {
                if (texto.includes(en)) node.nodeValue = texto.replace(new RegExp(en, 'gi'), es);
            }
        } else if (node.nodeType === Node.ELEMENT_NODE) {
            node.childNodes.forEach(traducirNodo);
        }
    };

    traducirNodo(document.body);
    const observer = new MutationObserver(muts => muts.forEach(m => m.addedNodes.forEach(traducirNodo)));
    observer.observe(document.body, { childList: true, subtree: true });
});
</script>
<?php }
add_action('wp_footer', 'liligrow_js_traducciones_dinamicas', 999);
add_action('admin_footer', 'liligrow_js_traducciones_dinamicas', 999);
