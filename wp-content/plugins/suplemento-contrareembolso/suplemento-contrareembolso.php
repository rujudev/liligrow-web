<?php
/*
Plugin Name: Suplemento Contrareembolso LiliGrow
Description: Añade un suplemento de 2 € al método Contrareembolso en checkout.
Version: 6.0
Author: LiliGrow
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'LILIGROW_SUPLEMENTO_COD', 2.00 );

add_action( 'woocommerce_cart_calculate_fees', function( $cart ) {

	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
	if ( ! WC()->session ) return;

	$chosen_payment_method = WC()->session->get( 'chosen_payment_method' );

	if ( $chosen_payment_method === 'cod' ) {
		$cart->add_fee( 'Suplemento Contrareembolso', LILIGROW_SUPLEMENTO_COD, false );
	}

}, 20 );

add_action( 'woocommerce_checkout_update_order_review', function( $post_data ) {
	parse_str( $post_data, $data );

	if ( isset( $data['payment_method'] ) ) {
		WC()->session->set( 'chosen_payment_method', sanitize_text_field( $data['payment_method'] ) );
	}
});

add_action( 'wp_footer', function() {
	if ( ! is_checkout() ) return;
	?>
	<script>
	jQuery(function($){
		$('form.checkout').on('change', 'input[name="payment_method"]', function(){
			$('body').trigger('update_checkout');
		});
	});
	</script>
	<?php
});