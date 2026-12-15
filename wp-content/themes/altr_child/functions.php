<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function liligrow_enqueue_styles() {
	wp_enqueue_style(
		'entr-parent-style',
		get_template_directory_uri() . '/style.css',
		array(),
		wp_get_theme( get_template() )->get( 'Version' )
	);

	wp_enqueue_style(
		'altr-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'entr-parent-style' ),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'liligrow_enqueue_styles' );


function liligrow_header_setup() {

	remove_action( 'entr_header', 'entr_title_logo', 10 );
	remove_action( 'entr_header', 'entr_menu', 20 );
	remove_action( 'entr_header', 'entr_head_start', 25 );
	remove_action( 'entr_header', 'entr_head_end', 80 );
	remove_action( 'entr_header', 'entr_menu_button', 28 );

	remove_action( 'entr_header', 'entr_header_cart', 30 );
	remove_action( 'wp_footer', 'entr_cart_content', 30 );
	remove_action( 'entr_header', 'entr_my_account', 40 );
	remove_action( 'entr_header', 'entr_head_wishlist', 50 );
	remove_action( 'entr_header', 'entr_head_compare', 60 );

	add_action( 'altr_header', 'liligrow_menu_button', 10 );
	add_action( 'altr_header', 'liligrow_logo', 11 );
	add_action( 'altr_header', 'liligrow_search', 20 );
	add_action( 'altr_header', 'liligrow_head_start', 25 );
	add_action( 'altr_header', 'liligrow_cart', 30 );
	add_action( 'altr_header', 'liligrow_account', 40 );
	add_action( 'altr_header', 'liligrow_head_end', 80 );

	add_action( 'entr_header', 'liligrow_menu', 20 );
}
add_action( 'after_setup_theme', 'liligrow_header_setup', 99 );


function liligrow_logo() { ?>
	<div class="site-heading">
		<div class="site-branding-logo">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<picture>
					<source media="(max-width: 767px)" srcset="https://www.liligrow.es/wp-content/uploads/2025/02/Diseno_sin_titulo_51_-removebg-preview.png">
					<img src="https://www.liligrow.es/wp-content/uploads/2025/02/logo-negro.png" alt="Logo LiliGrow" class="custom-logo">
				</picture>
			</a>
		</div>
	</div>
<?php }


function liligrow_menu() { ?>
	<div class="menu-heading">
		<nav id="site-navigation" class="navbar navbar-default">
			<?php
			wp_nav_menu( array(
				'theme_location'  => 'main_menu',
				'depth'           => 5,
				'container_id'    => 'theme-menu',
				'container'       => 'div',
				'container_class' => 'menu-container',
				'menu_class'      => 'nav navbar-nav navbar-left',
				'fallback_cb'     => false,
			) );
			?>
		</nav>
	</div>
<?php }


function liligrow_menu_button() { ?>
	<div class="menu-button visible-xs">
		<div class="navbar-header">
			<a href="#" id="main-menu-panel" class="toggle menu-panel" data-panel="main-menu-panel" aria-label="Abrir menú">
				<span></span>
			</a>
		</div>
	</div>
<?php }


function liligrow_search() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	?>
	<div class="menu-search-widget liligrow-search-box">
		<form role="search" method="get" class="liligrow-product-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<input type="search"
				   class="search-field"
				   placeholder="Buscar productos..."
				   value="<?php echo get_search_query(); ?>"
				   name="s" />
			<button type="submit" aria-label="Buscar">
				<i class="las la-search"></i>
			</button>
			<input type="hidden" name="post_type" value="product" />
		</form>
	</div>
	<?php
}


function liligrow_head_start() { ?>
	<div class="header-right">
		<div class="settings">
<?php }


function liligrow_head_end() { ?>
		</div>
	</div>
<?php }


function liligrow_cart() {

	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$cart_count = 0;
	$cart_total = '0,00 €';

	if ( WC()->cart ) {
		$cart_count = WC()->cart->get_cart_contents_count();
		$cart_total = number_format( WC()->cart->get_subtotal(), 2, ',', '.' ) . ' €';
	}
	?>

	<div class="header-cart">

		<a class="mini-cart-contents" href="<?php echo esc_url( wc_get_cart_url() ); ?>" title="Carrito">

			<img class="liligrow-cart-img"
				 src="https://www.liligrow.es/wp-content/uploads/2026/05/ChatGPT-Image-26-may-2026-20_25_00.png"
				 alt="Carrito">

			<span class="count">
				<?php echo esc_html( $cart_count ); ?>
			</span>

			<span class="amount-cart hidden-xs">
				<?php echo esc_html( $cart_total ); ?>
			</span>

		</a>

	</div>

<?php }


function liligrow_account() {
	$account_url = class_exists( 'WooCommerce' )
		? get_permalink( get_option( 'woocommerce_myaccount_page_id' ) )
		: wp_login_url();
	?>
	<div class="header-my-account">
		<a href="<?php echo esc_url( $account_url ); ?>" title="Mi cuenta">
			<i class="la la-user"></i>
		</a>
	</div>
<?php }


function liligrow_widgets_init() {
	register_sidebar( array(
		'name'          => 'Header Section',
		'id'            => 'altr-header-area',
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<div class="widget-title"><h3>',
		'after_title'   => '</h3></div>',
	) );
}
add_action( 'widgets_init', 'liligrow_widgets_init' );
/**
 * Slider principal LiliGrow
 */
function liligrow_home_slider_scripts() {

	if ( ! is_front_page() ) {
		return;
	}

	wp_enqueue_style(
		'liligrow-swiper',
		'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
		array(),
		'11'
	);

	wp_enqueue_script(
		'liligrow-swiper',
		'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
		array(),
		'11',
		true
	);

	$slider_js = "
	document.addEventListener('DOMContentLoaded', function () {

		const slider = document.querySelector('.home-top-slider');

		if (!slider || typeof Swiper === 'undefined') {
			return;
		}

		new Swiper('.home-top-slider', {
			loop: true,
			speed: 700,

			autoplay: {
				delay: 4500,
				disableOnInteraction: false,
				pauseOnMouseEnter: true
			},

			navigation: {
				nextEl: '.home-top-slider .swiper-button-next',
				prevEl: '.home-top-slider .swiper-button-prev'
			}
		});

	});
	";

	wp_add_inline_script(
		'liligrow-swiper',
		$slider_js,
		'after'
	);
}
add_action( 'wp_enqueue_scripts', 'liligrow_home_slider_scripts', 20 );
/**
 * Usar imagen original en las categorías de la portada
 * en lugar de la miniatura cuadrada 200x200 de WooCommerce.
 */
function liligrow_home_category_image_size( $size ) {

	if ( is_front_page() ) {
		return 'full';
	}

	return $size;
}

add_filter( 'subcategory_archive_thumbnail_size', 'liligrow_home_category_image_size' );