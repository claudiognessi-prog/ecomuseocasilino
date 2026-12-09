<?php
/**
 * Un percorso: mappa con le tappe numerate e fisarmonica delle tappe, poi allegati.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();

while ( have_posts() ) :
	the_post();
	$id       = get_the_ID();
	$tappe    = ecomuseo_get_tappe( $id );
	$allegati = ecomuseo_get_allegati( $id );

	// Pin numerati nell'ordine delle tappe.
	$features = array();
	foreach ( $tappe as $i => $t ) {
		$g = ecomuseo_geojson( array( $t['bene'] ) );
		if ( 'publish' !== get_post_status( $t['bene'] ) || ! $g['features'] ) {
			continue;
		}
		$f                        = $g['features'][0];
		$f['properties']['n']     = $i + 1;
		$f['properties']['tappa'] = $i;
		$f['properties']['url']   = ecomuseo_link_lettura( $t['bene'], $t['paesaggio'], $id );
		$features[]               = $f;
	}
	?>
	<section class="pagehd band"><div class="wrap">
		<?php eco_crumb( array( array( 'Percorsi', get_post_type_archive_link( 'eco_percorso' ) ), array( get_the_title(), null ) ) ); ?>
		<div class="sch-top">
			<div>
				<h1><?php the_title(); ?></h1>
				<div style="margin-top:12px"><?php echo eco_chips_paesaggi( eco_paesaggi_percorso( $id ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php if ( has_excerpt() ) : ?><p style="margin-top:12px"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			</div>
			<?php echo eco_thumb( $id, 'eco-wide', 'Foto rappresentativa del percorso', 'aspect-ratio:16/9' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div></section>

	<?php if ( get_the_content() ) : ?>
		<section class="band wrap" style="padding-bottom:0"><div class="entry"><?php the_content(); ?></div></section>
	<?php endif; ?>

	<section class="band wrap"><div class="perc">
		<div class="mapbox"><?php eco_map( $features, array( 'numbered' => true, 'label' => 'Mappa del percorso con le tappe' ) ); ?></div>
		<div>
			<h2 style="margin-bottom:6px"><?php echo esc_html( count( $tappe ) . ( 1 === count( $tappe ) ? ' tappa' : ' tappe' ) ); ?></h2>
			<p class="small mute">Le tappe non hanno una sequenza obbligata. Tocca un pin o una tappa.</p>
			<div class="acc" data-acc>
				<?php
				foreach ( $tappe as $i => $t ) :
					$b = $t['bene'];
					$l = ecomuseo_get_lettura( $b, $t['paesaggio'], false );
					?>
					<details data-i="<?php echo esc_attr( $i ); ?>"<?php echo 0 === $i ? ' open' : ''; ?>>
						<summary>
							<span class="n"><?php echo esc_html( $i + 1 ); ?></span>
							<span class="tt"><b><?php echo esc_html( get_the_title( $b ) ); ?></b><span><?php echo esc_html( trim( wp_strip_all_tags( eco_quartieri( $b ) ) . ' · ' . ecomuseo_lettura_label( $t['paesaggio'] ), ' ·' ) ); ?></span></span>
							<?php echo eco_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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

			<h2 style="margin:36px 0 14px">Allegati</h2>
			<?php if ( $allegati ) : ?>
				<ul class="att">
					<?php foreach ( $allegati as $a ) : ?>
						<li>
							<?php
							if ( str_starts_with( $a['mime'], 'image/' ) ) {
								echo wp_get_attachment_image( $a['id'], 'medium' );
							} elseif ( str_starts_with( $a['mime'], 'video/' ) ) {
								echo '<video src="' . esc_url( $a['url'] ) . '" preload="metadata" muted></video>';
							} else {
								echo eco_placeholder( strtoupper( (string) wp_check_filetype( $a['url'] )['ext'] ) ?: 'File' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
							<div><a href="<?php echo esc_url( $a['url'] ); ?>"><b><?php echo esc_html( $a['titolo'] ); ?></b></a><div class="small mute"><?php echo esc_html( $a['descrizione'] ); ?></div></div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="mute">Nessun allegato per questo percorso. Qui compariranno video e registrazioni delle passeggiate.</p>
			<?php endif; ?>
		</div>
	</div></section>
	<?php
endwhile;

get_footer();
