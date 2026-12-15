<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">

	<link rel="profile" href="http://gmpg.org/xfn/11">
	<link rel="icon" type="image/png" href="https://www.liligrow.es/wp-content/uploads/2023/08/favicon-liligrow.png">

	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Roboto:ital@0;1&family=Ubuntu:wght@300&display=swap" rel="stylesheet">

	<?php wp_head(); ?>

	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/line-awesome/1.3.0/font-awesome-line-awesome/css/all.min.css">

	<?php
	$custom_styles = get_stylesheet_directory() . '/assets/css/custom-styles.css';

	if ( file_exists( $custom_styles ) ) :
		$custom_styles_version = filemtime( $custom_styles );
	?>
		<link
			href="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/css/custom-styles.css?v=' . $custom_styles_version ); ?>"
			rel="stylesheet"
		>
	<?php endif; ?>

	<script>
	document.addEventListener('DOMContentLoaded', function() {
		if (
			document.body.childNodes.length > 1 &&
			document.body.childNodes[1].nodeName === '#text'
		) {
			document.body.childNodes[1].remove();
		}
	});
	</script>
</head>

<body id="blog" <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div class="page-wrap">

	<?php do_action( 'altr_top_bar' ); ?>

	<div class="site-header title-header container-fluid">
		<div class="container">
			<div class="heading-row row">
				<?php do_action( 'altr_header' ); ?>
			</div>
		</div>
	</div>

	<div class="site-menu menu-header container-fluid">
		<div class="<?php echo esc_attr( get_theme_mod( 'header_content_width', 'container' ) ); ?>">
			<div class="heading-row row">
				<?php do_action( 'entr_header' ); ?>
			</div>
		</div>
	</div>

	<div id="site-content" class="container main-container" role="main">
		<div class="page-area">