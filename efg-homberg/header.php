<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#inhalt">Zum Inhalt springen</a>
<header class="site-header">
	<div class="container site-header__inner">
		<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			$efg_logo = (int) get_theme_mod( 'custom_logo' );
			echo $efg_logo ? wp_get_attachment_image( $efg_logo, 'medium_large', false, array( 'alt' => get_bloginfo( 'name' ), 'sizes' => '190px', 'loading' => 'eager' ) ) : esc_html( get_bloginfo( 'name' ) );
			?>
		</a>
		<button type="button" class="nav-toggle" aria-expanded="false" aria-controls="hauptmenue"><?php echo efg_icon( 'menu' ); // phpcs:ignore ?><span>Menü</span></button>
		<nav class="site-nav" id="hauptmenue" aria-label="Hauptmenü">
			<?php
			wp_nav_menu( array( 'theme_location' => 'primary-menu', 'container' => false, 'menu_class' => 'menu', 'menu_id' => 'menu-haupt', 'depth' => 2, 'fallback_cb' => 'wp_page_menu' ) );
			?>
			<details class="site-search">
				<summary aria-label="Suche"><?php echo efg_icon( 'search' ); // phpcs:ignore ?></summary>
				<?php get_search_form(); ?>
			</details>
		</nav>
	</div>
</header>
<?php efg_hero(); ?>
<main id="inhalt" class="site-main">
	<div class="container">
