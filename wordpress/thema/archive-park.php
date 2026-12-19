<?php
/**
 * Lijst met parken: alle parken of één regio. Filteren en sorteren gebeurt in de browser.
 */

get_header();

$regio     = is_tax( 'regio' ) ? get_queried_object() : null;
$regio_s   = $regio ? $regio->slug : '';
$naam      = $regio ? $regio->name : '';
$parken    = wkp_parken( $regio_s );
$aantal    = count( $parken );
$volledig  = 0;
$zwembad   = 0;
foreach ( $parken as $r ) {
	if ( 'volledig' === wkp_park_status( $r['p'] ) ) {
		$volledig++;
		if ( true === wkp_past( $r['p'], 'zwembad' ) ) {
			$zwembad++;
		}
	}
}
$in    = $regio ? wkp_regio_in( $regio_s ) : '';
$titel = $regio ? 'Vakantieparken ' . $in : 'Alle vakantieparken in Nederland';
?>
<div class="wkp-wrap">
	<header class="wkp-lijstkop">
		<h1><?php echo esc_html( $titel ); ?><span class="wkp-sr" data-titel-wensen></span></h1>
		<p class="wkp-kort"><mark>Kort antwoord</mark>
			<?php
			if ( $aantal ) {
				printf(
					/* Zinnen met getallen uit het parkenbestand. */
					esc_html( '%1$s %2$s %3$s in ons overzicht. %4$s daarvan hebben we al nagekeken bij het park zelf%5$s.' ),
					esc_html( (string) $aantal ),
					esc_html( 1 === $aantal ? 'park' : 'parken' ),
					esc_html( $regio ? $in . ( 1 === $aantal ? ' staat' : ' staan' ) : ( 1 === $aantal ? 'staat' : 'staan' ) ),
					esc_html( (string) $volledig ),
					esc_html( $volledig ? '; ' . $zwembad . ' ' . ( 1 === $zwembad ? 'heeft' : 'hebben' ) . ' een binnenzwembad' : '' )
				);
			} else {
				echo esc_html( 'Hier komen de parken' . ( $regio ? ' ' . $in : '' ) . '. We vullen het overzicht elke dag aan.' );
			}
			?>
		</p>
		<?php if ( $regio && term_description() ) : ?>
			<div class="wkp-kort"><?php echo wp_kses_post( term_description() ); ?></div>
		<?php endif; ?>
	</header>
	<?php if ( $regio && wkp_sfeerfoto( $regio_s ) ) : ?>
		<figure class="wkp-regiobeeld"><?php echo wkp_sfeer_img( $regio_s, 'large', 'eager' ); // Al ontsnapt. ?><figcaption>Sfeerbeeld van de streek, geen foto van een park</figcaption></figure>
	<?php endif; ?>
	<?php if ( $regio && wkp_regio_intro( $regio_s ) ) : ?>
		<div class="wkp-regiotekst"><?php echo wp_kses_post( wkp_regio_intro( $regio_s ) ); ?></div>
	<?php endif; ?>

	<div class="wkp-filters" role="group" aria-label="Filters" data-filters>
		<?php foreach ( wkp_wensen() as $slug => $w ) : ?>
			<button class="wkp-filter" type="button" aria-pressed="false" data-wens="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $w[0] ); ?></button>
		<?php endforeach; ?>
	</div>
	<div class="wkp-telling">
		<span aria-live="polite"><strong data-aantal><?php echo (int) $aantal; ?></strong> <span data-aantal-woord><?php echo 1 === $aantal ? 'park' : 'parken'; ?></span><span data-aantal-uitleg>, nagekeken parken eerst</span></span>
		<label>Sorteer <select data-sorteer><option value="match">Beste match</option><option value="naam">Op naam</option></select></label>
	</div>

	<ol class="wkp-parken" data-lijst>
		<?php
		foreach ( $parken as $r ) {
			get_template_part( 'template-parts/park-rij', null, $r );
		}
		if ( function_exists( 'wkp_gesponsord_html' ) ) {
			echo wkp_gesponsord_html( $regio_s ); // Al ontsnapt in de plugin (een <li>); het script zet hem na het tweede park.
		}
		?>
	</ol>
	<p class="wkp-leeg" data-leeg hidden>Geen nagekeken parken die aan al je wensen voldoen. Haal een wens weg, of kijk bij de parken die we nog niet hebben nagekeken.</p>

	<?php $prov_lijsten = ( $regio && function_exists( 'wkp_lijst_links' ) ) ? wkp_lijst_links( $regio_s ) : array(); ?>
	<?php if ( $prov_lijsten ) : ?>
		<nav class="wkp-faq" aria-label="Lijsten <?php echo esc_attr( $in ); ?>">
			<h2 style="font-size:24px">Nagekeken parken <?php echo esc_html( $in ); ?>, per wens</h2>
			<p class="wkp-chips" style="justify-content:flex-start">
				<?php foreach ( $prov_lijsten as $url => $label ) : ?>
					<a class="wkp-chip" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</p>
		</nav>
	<?php endif; ?>
	<?php if ( $regio ) : ?>
		<nav class="wkp-faq" aria-label="Andere regio's">
			<h2 style="font-size:24px">Andere regio's</h2>
			<p class="wkp-chips" style="justify-content:flex-start">
				<?php foreach ( wkp_provincies() as $slug => $prov ) : if ( $slug === $regio_s ) { continue; } ?>
					<a class="wkp-chip" href="<?php echo esc_url( wkp_regio_link( $slug ) ); ?>"><?php echo esc_html( $prov[0] ); ?></a>
				<?php endforeach; ?>
			</p>
		</nav>
	<?php endif; ?>
</div>
<?php
get_footer();
