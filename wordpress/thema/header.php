<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="wkp-overslaan" href="#inhoud">Naar de inhoud</a>
<header class="wkp-kop">
	<div class="wkp-wrap wkp-kop__binnen">
		<a class="wkp-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Welk vakantiepark, naar de homepage">welk vakantiepark<span>?</span></a>
		<nav class="wkp-nav" aria-label="Hoofdmenu">
			<?php
			if ( has_nav_menu( 'hoofd' ) ) {
				wp_nav_menu( array( 'theme_location' => 'hoofd', 'container' => false, 'depth' => 1 ) );
			} else {
				wkp_menu_terugval();
			}
			?>
		</nav>
	</div>
</header>
<main id="inhoud">
