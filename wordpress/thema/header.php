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
		<a class="wkp-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Welk vakantiepark, naar de homepage"><svg viewBox="104 56 304 404" aria-hidden="true" focusable="false"><path d="M256 452C256 452 112 300 112 206a144 144 0 0 1 288 0c0 94-144 246-144 246z" fill="#E8664A"/><path d="M180 236l76-68 76 68v64H180z" fill="#F6F3EE"/><path d="M164 240l92-82 92 82" fill="none" stroke="#14232B" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/><rect x="238" y="252" width="36" height="48" rx="5" fill="#0F6E74"/></svg><span class="wkp-logo__tekst">welk vakantiepark<span>?</span></span></a>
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
