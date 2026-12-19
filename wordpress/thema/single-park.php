<?php
/**
 * Parkpagina. Alle gegevens komen uit het parkenbestand (_wkp_data).
 */

get_header();

while ( have_posts() ) :
	the_post();
	$p        = wkp_park( get_the_ID() );
	if ( ! $p ) {
		echo '<div class="wkp-wrap"><h1 style="padding-top:40px">' . esc_html( get_the_title() ) . '</h1></div>';
		continue;
	}
	$volledig = 'volledig' === wkp_park_status( $p );
	$regio_l  = wkp_regio_link( $p['provincie'] );
	$prov     = wkp_provincie_naam( $p['provincie'] );
	$laagste  = function_exists( 'wkp_laagste_prijs' ) ? wkp_laagste_prijs( $p ) : null;

	// Foto's: uitgelichte afbeelding plus eventuele extra foto's (ids in _wkp_fotos).
	$fotos = array();
	if ( has_post_thumbnail() ) {
		$fotos[] = get_post_thumbnail_id();
	}
	$extra = get_post_meta( get_the_ID(), '_wkp_fotos', true );
	if ( is_array( $extra ) ) {
		foreach ( $extra as $id ) {
			if ( count( $fotos ) < 5 && wp_attachment_is_image( $id ) && ! in_array( (int) $id, $fotos, true ) ) {
				$fotos[] = (int) $id;
			}
		}
	}
	?>
	<div class="wkp-wrap">
		<p style="margin:18px 0 0;font-size:15px"><a href="<?php echo esc_url( $regio_l ); ?>">Alle parken in <?php echo esc_html( $prov ); ?></a></p>

		<?php if ( $fotos ) : ?>
			<div class="wkp-collage<?php echo count( $fotos ) < 3 ? ' wkp-collage--een' : ''; ?>">
				<?php foreach ( ( count( $fotos ) < 3 ? array_slice( $fotos, 0, 1 ) : $fotos ) as $i => $id ) : ?>
					<div><?php echo wp_get_attachment_image( $id, 0 === $i ? 'wkp-breed' : 'wkp-tegel', false, array( 'loading' => 0 === $i ? 'eager' : 'lazy' ) ); ?></div>
				<?php endforeach; ?>
			</div>
			<?php if ( ! empty( $p['beeld_bron'] ) ) : ?>
				<p class="wkp-fotobron"><?php echo esc_html( $p['beeld_bron'] ); ?></p>
			<?php endif; ?>
		<?php endif; ?>

		<div class="wkp-parkkop">
			<div>
				<p><?php echo esc_html( wkp_park_sub( $p ) ); ?></p>
				<h1><?php echo esc_html( $p['naam'] ); ?></h1>
			</div>
			<div class="wkp-parkkop__knoppen">
				<button class="wkp-knop wkp-knop--rand" type="button" aria-pressed="false" data-bewaar="<?php echo esc_attr( $p['slug'] ); ?>" data-bewaar-naam="<?php echo esc_attr( $p['naam'] ); ?>"><span style="color:var(--koraal);display:inline-flex"><?php echo wkp_icoon( 'hart', 18 ); ?></span><span data-bewaar-tekst>Bewaar</span></button>
				<a class="wkp-knop wkp-knop--rand" href="<?php echo esc_url( home_url( '/mijn-lijstje/' ) ); ?>" data-vergelijk="<?php echo esc_attr( $p['slug'] ); ?>" data-bewaar-naam="<?php echo esc_attr( $p['naam'] ); ?>">Vergelijk</a>
			</div>
		</div>

		<?php if ( ! $volledig ) : ?>
			<div class="wkp-basismelding">
				<p style="margin:0"><strong>Dit park hebben we nog niet nagekeken.</strong> We weten nu alleen waar het ligt<?php echo ! empty( $p['keten'] ) ? esc_html( ' en dat het bij ' . $p['keten'] . ' hoort' ) : ''; ?>. Zodra we de feiten bij het park zelf hebben gecontroleerd, staan ze hier, met datum.</p>
				<p style="margin:12px 0 0">
					<?php if ( ! empty( $p['website'] ) ) : ?>
						<?php echo wkp_park_knop( $p ); // Al ontsnapt. ?>
					<?php endif; ?>
					<a class="wkp-knop" href="<?php echo esc_url( $regio_l ); ?>">Nagekeken parken in <?php echo esc_html( $prov ); ?></a>
				</p>
			</div>
		<?php else : ?>

			<?php if ( ! empty( $p['geschikt'] ) && is_array( $p['geschikt'] ) ) : ?>
				<div class="wkp-geschikt">
					<?php foreach ( $p['geschikt'] as $g ) : $toon = isset( $g['toon'] ) && in_array( $g['toon'], array( 'goed', 'matig', 'nee' ), true ) ? $g['toon'] : 'goed'; ?>
						<div class="<?php echo esc_attr( $toon ); ?>">
							<span class="wkp-label"><?php echo esc_html( $g['voor'] ); ?></span>
							<strong><?php echo esc_html( $g['oordeel'] ); ?></strong>
							<?php if ( ! empty( $g['uitleg'] ) ) : ?><span><?php echo esc_html( $g['uitleg'] ); ?></span><?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<p class="wkp-klein" style="margin:10px 0 0">Op basis van wat het park zelf zegt, nagekeken op <?php echo esc_html( wkp_datum( $p['nagekeken'] ) ); ?>. Wij zijn er niet geweest.</p>

			<?php
			$secties = array( 'feiten' => 'Feiten op een rij', 'boeken' => 'Waar boeken', 'kosten' => 'Wat kost het echt' );
			if ( ! empty( $p['secties'] ) && is_array( $p['secties'] ) ) {
				foreach ( $p['secties'] as $s ) {
					if ( ! empty( $s['anker'] ) && ! empty( $s['titel'] ) ) {
						$secties[ sanitize_title( $s['anker'] ) ] = $s['titel'];
					}
				}
			}
			$heeft_kaart = isset( $p['lat'], $p['lon'] );
			if ( ! empty( $p['huisjes'] ) ) {
				$secties = array_slice( $secties, 0, 1, true ) + array( 'huisjes' => 'Huisjes' ) + array_slice( $secties, 1, null, true );
			}
			if ( ! empty( $p['afstanden'] ) || $heeft_kaart ) {
				$secties['ligging'] = 'Ligging';
			}
			if ( empty( $p['kosten'] ) ) {
				unset( $secties['kosten'] );
			}
			?>
			<nav class="wkp-anker" aria-label="Op deze pagina">
				<?php foreach ( $secties as $anker => $label ) : ?>
					<a href="#<?php echo esc_attr( $anker ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wkp-parklijf">
				<div class="wkp-parklijf__hoofd">
					<?php if ( ! empty( $p['samenvatting'] ) ) : ?>
						<p style="font-size:19px;margin:0 0 32px;max-width:720px"><?php echo esc_html( $p['samenvatting'] ); ?></p>
					<?php endif; ?>

					<section id="feiten">
						<h2>Feiten op een rij</h2>
						<table class="wkp-tabel">
							<thead><tr><th scope="col">Wat</th><th scope="col">Bij <?php echo esc_html( $p['naam'] ); ?></th></tr></thead>
							<tbody>
							<?php foreach ( (array) ( isset( $p['feiten'] ) ? $p['feiten'] : array() ) as $f ) : if ( ! is_array( $f ) || count( $f ) < 2 ) { continue; } ?>
								<tr><th scope="row"><?php echo esc_html( $f[0] ); ?></th><td<?php echo ( isset( $f[2] ) && 'nee' === $f[2] ) ? ' class="nee"' : ''; ?>><?php echo esc_html( $f[1] ); ?></td></tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</section>

					<?php if ( ! empty( $p['huisjes'] ) ) : ?>
						<section id="huisjes">
							<h2>Soorten huisjes</h2>
							<table class="wkp-tabel">
								<thead><tr><th scope="col">Soort</th><th scope="col">Wat je krijgt</th></tr></thead>
								<tbody>
								<?php foreach ( $p['huisjes'] as $h ) : if ( ! is_array( $h ) || count( $h ) < 2 ) { continue; } ?>
									<tr><th scope="row"><?php echo esc_html( $h[0] ); ?></th><td><?php echo esc_html( $h[1] ); ?></td></tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						</section>
					<?php endif; ?>

					<section id="boeken">
						<h2>Waar boek je dit park?</h2>
						<?php
						$aanbieders = function_exists( 'wkp_aanbieders' ) ? wkp_aanbieders( $p ) : array();
						if ( $aanbieders ) :
							?>
							<p class="wkp-klein" style="font-size:15px">Zelfde soort verblijf, verschillende aanbieders. Prijzen uit hun prijslijsten, met datum.</p>
							<table class="wkp-tabel">
								<thead><tr><th scope="col">Aanbieder</th><th scope="col">Prijs</th><th scope="col">Gecheckt</th><th scope="col"><span class="wkp-sr">Link</span></th></tr></thead>
								<tbody>
								<?php foreach ( $aanbieders as $i => $a ) : ?>
									<tr>
										<th scope="row"><?php echo esc_html( $a['winkel'] ); ?><?php echo 0 === $i ? '<span class="wkp-tag" style="background:var(--meer-tint);color:var(--meer-donker)">laagste</span>' : ''; ?></th>
										<td>€ <?php echo esc_html( $a['prijs'] ); ?> <span class="wkp-klein"><?php echo esc_html( $a['wat'] ); ?></span></td>
										<td class="wkp-klein"><?php echo esc_html( wkp_datum( $a['datum'] ) ); ?></td>
										<td><a class="wkp-knop <?php echo 0 === $i ? 'wkp-knop--koraal' : 'wkp-knop--partner'; ?>" style="min-height:40px;padding:0 16px" href="<?php echo esc_url( $a['link'] ); ?>" rel="sponsored nofollow noopener" target="_blank">Bekijk</a></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
							<p class="wkp-klein">Dit zijn partnerlinks: boek je daar, dan krijgen wij een vergoeding. Jouw prijs blijft gelijk. De volgorde is op prijs, niet op vergoeding.</p>
						<?php else : ?>
							<p>We hebben nog geen prijzen van boekingssites voor dit park. Je kunt beschikbaarheid en prijs zien op de site van het park zelf.</p>
							<?php if ( ! empty( $p['website'] ) ) : ?>
								<p><?php echo wkp_park_knop( $p ); // Al ontsnapt. ?></p>
								<?php $pl = wkp_park_link( $p ); if ( $pl && $pl['partner'] ) : ?>
									<p class="wkp-klein">Dit is een partnerlink: boek je via deze link, dan krijgen wij een kleine vergoeding van de aanbieder. Jouw prijs blijft gelijk en het verandert niets aan wat we over het park schrijven.</p>
								<?php endif; ?>
							<?php endif; ?>
						<?php endif; ?>
					</section>

					<?php if ( ! empty( $p['kosten'] ) ) : ?>
						<section id="kosten">
							<h2>Wat kost het echt?</h2>
							<p>De prijs die je eerst ziet is vaak niet alles. Dit komt er bij dit park meestal nog bij:</p>
							<table class="wkp-tabel">
								<thead><tr><th scope="col">Kosten</th><th scope="col">Bedrag</th></tr></thead>
								<tbody>
								<?php foreach ( $p['kosten'] as $k ) : if ( ! is_array( $k ) || count( $k ) < 2 ) { continue; } ?>
									<tr><th scope="row"><?php echo esc_html( $k[0] ); ?></th><td><?php echo esc_html( $k[1] ); ?></td></tr>
								<?php endforeach; ?>
								</tbody>
							</table>
							<?php if ( ! empty( $p['kosten_toelichting'] ) ) : ?>
								<p class="wkp-totaal"><?php echo esc_html( $p['kosten_toelichting'] ); ?></p>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<?php if ( ! empty( $p['afstanden'] ) || $heeft_kaart ) : ?>
						<section id="ligging">
							<h2>Ligging</h2>
							<?php if ( ! empty( $p['afstanden'] ) ) : ?>
								<table class="wkp-tabel">
									<thead><tr><th scope="col">Naar</th><th scope="col">Afstand vanaf het park</th></tr></thead>
									<tbody>
									<?php foreach ( $p['afstanden'] as $a ) : if ( ! is_array( $a ) || count( $a ) < 2 ) { continue; } ?>
										<tr><th scope="row"><?php echo esc_html( $a[0] ); ?></th><td><?php echo esc_html( $a[1] ); ?></td></tr>
									<?php endforeach; ?>
									</tbody>
								</table>
							<?php endif; ?>
							<?php if ( $heeft_kaart ) : ?>
								<div class="wkp-kaart" data-lat="<?php echo esc_attr( $p['lat'] ); ?>" data-lon="<?php echo esc_attr( $p['lon'] ); ?>" data-naam="<?php echo esc_attr( $p['naam'] ); ?>">
									<span class="wkp-kaart__speld" aria-hidden="true"><?php echo wkp_icoon( 'pin', 28 ); ?></span>
									<button class="wkp-knop wkp-knop--rand" type="button" data-kaart-laden>Toon op de kaart</button>
									<p>De kaart komt van OpenStreetMap en laadt pas als je klikt. De speld staat op het midden van de postcode van het park.</p>
								</div>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<?php
					foreach ( (array) ( isset( $p['secties'] ) ? $p['secties'] : array() ) as $s ) :
						if ( empty( $s['titel'] ) || empty( $s['tekst'] ) ) {
							continue;
						}
						?>
						<section id="<?php echo esc_attr( sanitize_title( isset( $s['anker'] ) ? $s['anker'] : $s['titel'] ) ); ?>" class="wkp-tekst">
							<h2 style="margin-top:0"><?php echo esc_html( $s['titel'] ); ?></h2>
							<?php echo wp_kses_post( $s['tekst'] ); ?>
						</section>
					<?php endforeach; ?>

					<?php if ( ! empty( $p['bronnen'] ) ) : ?>
						<section class="wkp-bronnen" aria-label="Bronnen">
							<strong>Bronnen</strong>
							<ul>
								<?php foreach ( $p['bronnen'] as $b ) : if ( empty( $b['url'] ) ) { continue; } ?>
									<li><a href="<?php echo esc_url( $b['url'] ); ?>" rel="noopener" target="_blank"><?php echo esc_html( isset( $b['naam'] ) ? $b['naam'] : $b['url'] ); ?></a><?php echo ! empty( $b['bekeken'] ) ? esc_html( ', bekeken ' . wkp_datum( $b['bekeken'] ) ) : ''; ?></li>
								<?php endforeach; ?>
							</ul>
							<p>Klopt er iets niet meer? <a href="<?php echo esc_url( home_url( '/hoe-wij-werken/#fout-melden' ) ); ?>">Meld het ons</a>, dan kijken we het na.</p>
						</section>
					<?php endif; ?>
				</div>

				<aside class="wkp-parklijf__zij" aria-label="Meer">
					<?php
					if ( function_exists( 'wkp_blokbanner_html' ) ) {
						echo wkp_blokbanner_html( $p, 'park-zijbalk' ); // Al ontsnapt in de plugin.
					}
					$lijkt = array();
					$mijn  = wkp_park_kenmerken( $p );
					foreach ( wkp_parken( $p['provincie'] ) as $r ) {
						if ( $r['p']['slug'] === $p['slug'] || 'volledig' !== wkp_park_status( $r['p'] ) ) {
							continue;
						}
						$score = 0;
						foreach ( wkp_park_kenmerken( $r['p'] ) as $k => $v ) {
							$score += ( 1 === $v && 1 === $mijn[ $k ] ) ? 1 : 0;
						}
						$lijkt[] = array( $score, $r );
					}
					usort( $lijkt, function ( $a, $b ) {
						return $b[0] - $a[0];
					} );
					if ( $lijkt ) :
						?>
						<div class="wkp-zijblok">
							<h2>Lijkt hierop</h2>
							<ul>
								<?php foreach ( array_slice( $lijkt, 0, 4 ) as $l ) : ?>
									<li><a href="<?php echo esc_url( get_permalink( $l[1]['post'] ) ); ?>"><?php echo esc_html( $l[1]['p']['naam'] ); ?></a><br><span class="wkp-klein"><?php echo esc_html( $l[1]['p']['plaats'] ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
					<?php
					$gidsen = wkp_gidsen_bij_park( $p );
					if ( $gidsen ) :
						?>
						<div class="wkp-zijblok">
							<h2>Goed om te weten</h2>
							<ul>
								<?php foreach ( $gidsen as $g ) : ?>
									<li><a href="<?php echo esc_url( get_permalink( $g ) ); ?>"><?php echo esc_html( get_the_title( $g ) ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</aside>
			</div>

			<?php if ( $laagste || ! empty( $p['website'] ) ) : ?>
				<div class="wkp-boekbalk" data-boekbalk>
					<div class="wkp-wrap wkp-boekbalk__binnen">
						<?php if ( $laagste ) : ?>
							<p>Laagste prijs <strong>€ <?php echo esc_html( $laagste['prijs'] ); ?></strong> <?php echo esc_html( $laagste['wat'] . ' · ' . $laagste['winkel'] . ', ' . wkp_datum( $laagste['datum'] ) ); ?> · <a href="#boeken">vergelijk aanbieders</a></p>
							<p class="wkp-boekbalk__uitleg">Partnerlink: boek je via ons, dan krijgen wij een vergoeding. Jouw prijs blijft gelijk.</p>
							<a class="wkp-knop wkp-knop--koraal" href="<?php echo esc_url( $laagste['link'] ); ?>" rel="sponsored nofollow noopener" target="_blank">Bekijk beschikbaarheid</a>
						<?php else : ?>
							<p><strong style="font-size:19px"><?php echo esc_html( $p['naam'] ); ?></strong> · prijzen en beschikbaarheid op de site van het park</p>
							<?php echo wkp_park_knop( $p, 'wkp-knop wkp-knop--koraal' ); // Al ontsnapt. ?>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
