<?php
/**
 * Twee ketens naast elkaar, uit de parken die we hebben nagekeken.
 */

$r    = wkp_route();
$defs = wkp_keten_defs();
$na   = $defs[ $r['a'] ][0];
$nb   = $defs[ $r['b'] ][0];
$sa   = wkp_keten_samenvatting( $r['a'] );
$sb   = wkp_keten_samenvatting( $r['b'] );
$nu   = wp_date( 'j F Y' );

// "x van de n", en erbij hoe vaak het park er niets over zegt (dat tellen we niet als nee).
$deel = function ( $s, $w ) {
	if ( ! $s['n'] ) {
		return '–';
	}
	$onbekend = $s['n'] - $s['bekend'][ $w ];
	return $s['wens'][ $w ] . ' van ' . $s['n'] . ( $onbekend > 0 ? ' · ' . $onbekend . ' niet vermeld' : '' );
};
$rijen = array(
	'Aantal parken'                    => array( (string) $sa['totaal'], (string) $sb['totaal'] ),
	'Door ons nagekeken'               => array( (string) $sa['n'], (string) $sb['n'] ),
	'Subtropisch of overdekt zwembad'  => array( $deel( $sa, 'zwembad' ), $deel( $sb, 'zwembad' ) ),
	'Hond welkom (alle of sommige huisjes)' => array( $deel( $sa, 'hond' ), $deel( $sb, 'hond' ) ),
	'Peuterbad'                        => array( $deel( $sa, 'peuters' ), $deel( $sb, 'peuters' ) ),
	'Wellness of sauna op het park'    => array( $deel( $sa, 'wellness' ), $deel( $sb, 'wellness' ) ),
	'In het bos'                       => array( $deel( $sa, 'bos' ), $deel( $sb, 'bos' ) ),
	'Aan zee'                          => array( $deel( $sa, 'zee' ), $deel( $sb, 'zee' ) ),
	'In de provincies'                 => array( implode( ', ', $sa['prov'] ), implode( ', ', $sb['prov'] ) ),
);

// Hoeveel van de parken, in gewone woorden.
$hoeveel = function ( $x, $n ) {
	if ( ! $n ) {
		return '';
	}
	$r = $x / $n;
	if ( $x === $n ) {
		return 'elk park';
	}
	if ( $r >= 0.8 ) {
		return 'bijna elk park';
	}
	if ( $r >= 0.6 ) {
		return 'de meeste parken';
	}
	if ( $r >= 0.4 ) {
		return 'ongeveer de helft van de parken';
	}
	return $x ? 'een paar parken' : 'geen enkel park';
};

// Kort antwoord: wat betekent het verschil voor jou? Alleen uit de nagekeken parken.
$kort = array();
if ( $sa['n'] && $sb['n'] ) {
	$za = $sa['wens']['zwembad'] / $sa['n'];
	$zb = $sb['wens']['zwembad'] / $sb['n'];
	if ( $za >= 0.8 && $zb >= 0.8 ) {
		$kort[] = 'Bij allebei heeft bijna elk park een overdekt of subtropisch zwembad.';
	} elseif ( abs( $za - $zb ) >= 0.2 ) {
		list( $hoog, $sh, $laag, $sl ) = $za > $zb ? array( $na, $sa, $nb, $sb ) : array( $nb, $sb, $na, $sa );
		$kort[] = sprintf( 'Wil je zeker binnen kunnen zwemmen, kies dan %1$s: daar heeft %2$s een overdekt of subtropisch zwembad. Bij %3$s geldt dat voor %4$s.', $hoog, $hoeveel( $sh['wens']['zwembad'], $sh['n'] ), $laag, $hoeveel( $sl['wens']['zwembad'], $sl['n'] ) );
	} else {
		$kort[] = 'Een overdekt zwembad heeft bij allebei ' . $hoeveel( $sa['wens']['zwembad'] + $sb['wens']['zwembad'], $sa['n'] + $sb['n'] ) . '.';
	}
	if ( $sa['totaal'] && $sb['totaal'] && max( $sa['totaal'], $sb['totaal'] ) >= 3 * min( $sa['totaal'], $sb['totaal'] ) ) {
		list( $groot, $gt, $klein, $kt ) = $sa['totaal'] > $sb['totaal'] ? array( $na, $sa['totaal'], $nb, $sb['totaal'] ) : array( $nb, $sb['totaal'], $na, $sa['totaal'] );
		$kort[] = sprintf( '%1$s heeft veel meer parken (%2$d tegen %3$d), dus meer keus in plek en sfeer.', $groot, $gt, $kt );
	}
	if ( $sa['wens']['hond'] >= 0.8 * $sa['n'] && $sb['wens']['hond'] >= 0.8 * $sb['n'] ) {
		$deels = array();
		foreach ( array( array( $na, $sa ), array( $nb, $sb ) ) as $k ) {
			if ( $k[1]['hond_deels'] * 2 > $k[1]['n'] ) {
				$deels[] = $k[0];
			}
		}
		$kort[] = 'Je hond mag bij allebei mee' . ( $deels ? '; bij ' . implode( ' en ', $deels ) . ' meestal alleen in een deel van de huisjes, dus let daarop bij het boeken.' : '.' );
	}
} else {
	$kort[] = 'We hebben nog te weinig parken van ' . ( $sa['n'] ? $nb : $na ) . ' nagekeken om ze goed te vergelijken.';
}

get_header();
?>
<div class="wkp-wrap">
	<header class="wkp-lijstkop">
		<p class="wkp-klein"><a href="<?php echo esc_url( get_post_type_archive_link( 'park' ) ); ?>">Alle vakantieparken</a> ›</p>
		<h1><?php echo esc_html( $r['titel'] ); ?></h1>
		<p class="wkp-kort"><mark>Kort antwoord</mark>
			<?php echo esc_html( implode( ' ', $kort ) ); ?>
		</p>
	</header>

	<section>
		<h2>De verschillen op een rij</h2>
		<table class="wkp-tabel">
			<thead><tr><th scope="col"></th><th scope="col"><?php echo esc_html( $na ); ?></th><th scope="col"><?php echo esc_html( $nb ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $rijen as $label => $w ) : ?>
				<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( $w[0] ); ?></td><td><?php echo esc_html( $w[1] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>

	<?php
	$extra = array();
	foreach ( array( array( $na, $sa ), array( $nb, $sb ) ) as $paar ) {
		foreach ( $paar[1]['aankomst'] as $wat => $park ) {
			$extra[] = array( $paar[0], 'Aankomst', $wat, $park );
		}
		foreach ( $paar[1]['hondkosten'] as $wat => $park ) {
			$extra[] = array( $paar[0], 'Hond', $wat, $park );
		}
	}
	if ( $extra ) :
		?>
		<section>
			<h2>Aankomst en kosten voor de hond</h2>
			<p>Voorbeelden van wat de parken zelf opgeven. Het kan per park verschillen.</p>
			<table class="wkp-tabel">
				<thead><tr><th scope="col">Keten</th><th scope="col">Wat</th><th scope="col">Volgens het park</th><th scope="col">Park</th></tr></thead>
				<tbody>
				<?php foreach ( $extra as $e ) : ?>
					<tr><td><?php echo esc_html( $e[0] ); ?></td><td><?php echo esc_html( $e[1] ); ?></td><td><?php echo esc_html( $e[2] ); ?></td><td><?php echo esc_html( $e[3] ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</section>
	<?php endif; ?>

	<?php foreach ( array( $r['a'] => $na, $r['b'] => $nb ) as $sleutel => $naam ) : ?>
		<?php $parken = wkp_keten_parken( $sleutel ); ?>
		<?php if ( $parken ) : ?>
			<section>
				<h2>Nagekeken parken van <?php echo esc_html( $naam ); ?></h2>
				<ol class="wkp-parken">
					<?php
					foreach ( $parken as $rij ) {
						get_template_part( 'template-parts/park-rij', null, $rij );
					}
					?>
				</ol>
			</section>
		<?php endif; ?>
	<?php endforeach; ?>

	<section class="wkp-regiotekst">
		<h2 style="font-size:22px">Hoe we vergelijken</h2>
		<p class="wkp-klein">We tellen alleen parken die we zelf hebben nagekeken op de site van het park; bij elk park staat wanneer en met welke bronnen. Zegt een park nergens iets over, dan staat er "niet vermeld" en tellen we het niet als nee. Stand van <?php echo esc_html( $nu ); ?>.</p>
	</section>

	<?php
	$andere = wkp_vergelijk_links();
	unset( $andere[ $r['url'] ] );
	if ( $andere ) :
		?>
		<nav class="wkp-faq" aria-label="Andere vergelijkingen">
			<h2 style="font-size:24px">Andere vergelijkingen</h2>
			<p class="wkp-chips" style="justify-content:flex-start">
				<?php foreach ( $andere as $url => $label ) : ?>
					<a class="wkp-chip" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</p>
		</nav>
	<?php endif; ?>
</div>
<?php
get_footer();
