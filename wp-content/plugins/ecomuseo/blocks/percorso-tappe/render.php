<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id = ecomuseo_block_target( $attributes, $block, 'eco_percorso' );
if ( ! $id ) {
	echo ecomuseo_block_empty( 'Tappe: nessun percorso.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$tappe = ecomuseo_get_tappe( $id );
if ( ! $tappe ) {
	echo ecomuseo_block_empty( 'Tappe: il percorso non ha ancora tappe.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

// Pin numerati nell'ordine delle tappe, colorati con il paesaggio della tappa.
$features = array();
foreach ( $tappe as $i => $t ) {
	$g = ecomuseo_geojson( array( $t['bene'] ) );
	if ( 'publish' !== get_post_status( $t['bene'] ) || ! $g['features'] ) {
		continue;
	}
	$f                            = $g['features'][0];
	$f['properties']['n']         = $i + 1;
	$f['properties']['tappa']     = $i;
	$f['properties']['paesaggio'] = $t['paesaggio'];
	$f['properties']['url']       = ecomuseo_link_lettura( $t['bene'], $t['paesaggio'], $id );
	$features[]                   = $f;
}
$mappa = ! isset( $attributes['mostraMappa'] ) || $attributes['mostraMappa'];

ob_start();
?>
<div class="<?php echo $mappa ? 'perc' : 'perc perc-solo'; ?>">
	<?php if ( $mappa ) : ?>
		<div class="mapbox"><?php echo ecomuseo_map_html( $features, array( 'numbered' => true, 'label' => 'Mappa del percorso con le tappe', 'nolegend' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>
	<div>
		<?php
		$titolo = isset( $attributes['titolo'] ) && '' !== trim( $attributes['titolo'] ) ? $attributes['titolo'] : count( $tappe ) . ( 1 === count( $tappe ) ? ' tappa' : ' tappe' );
		?>
		<h2 class="eco-sec-title"><?php echo esc_html( $titolo ); ?></h2>
		<p class="small mute">Le tappe non hanno una sequenza obbligata.<?php echo $mappa ? ' Tocca un pin o una tappa.' : ''; ?></p>
		<div class="acc" data-acc>
			<?php
			foreach ( $tappe as $i => $t ) :
				$b = $t['bene'];
				$l = ecomuseo_get_lettura( $b, $t['paesaggio'], false );
				?>
				<details data-i="<?php echo esc_attr( $i ); ?>"<?php echo 0 === $i ? ' open' : ''; ?>>
					<summary>
						<span class="n" style="--pc:<?php echo esc_attr( ecomuseo_colore_paesaggio( $t['paesaggio'] ) ); ?>"><?php echo esc_html( $i + 1 ); ?></span>
						<span class="tt"><b><?php echo esc_html( get_the_title( $b ) ); ?></b><span><?php echo esc_html( trim( wp_strip_all_tags( ecomuseo_quartieri_html( $b ) ) . ' · ' . ecomuseo_lettura_label( $t['paesaggio'] ), ' ·' ) ); ?></span></span>
						<?php echo ecomuseo_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</summary>
					<div class="in">
						<?php if ( 'pubblicata' === $t['stato'] ) : ?>
							<?php if ( $l['titolo'] ) : ?><p class="small" style="font-weight:600;color:var(--oli);margin-bottom:2px"><?php echo esc_html( $l['titolo'] ); ?></p><?php endif; ?>
							<p><?php echo esc_html( $l['abstract'] ); ?></p>
							<a class="btn ghost" href="<?php echo esc_url( ecomuseo_link_lettura( $b, $t['paesaggio'], $id ) ); ?>">Vai alla lettura completa</a>
						<?php else : ?>
							<span class="upd">Scheda in aggiornamento</span>
							<p><?php echo esc_html( get_the_excerpt( $b ) ); ?></p>
							<?php if ( 'publish' === get_post_status( $b ) ) : ?>
								<a class="btn ghost" href="<?php echo esc_url( get_permalink( $b ) ); ?>">Vai alla scheda</a>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</div>
<?php
echo ecomuseo_block_wrap( ob_get_clean(), 'eco-tappe' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
