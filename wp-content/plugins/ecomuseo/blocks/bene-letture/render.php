<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
if ( ! $id ) {
	echo ecomuseo_block_empty( 'Letture: nessun bene.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$letture  = ecomuseo_get_letture_visibili( $id );
$prev     = ecomuseo_paesaggio_prevalente( $id );
$req_l    = ecomuseo_req_lettura();
$percorso = ecomuseo_req_percorso();
$paesaggi = array_intersect_key( ecomuseo_paesaggi(), $letture );
$attiva   = isset( $paesaggi[ $req_l ] ) ? $req_l : ( isset( $paesaggi[ $prev ] ) ? $prev : (string) array_key_first( $paesaggi ) );
$link     = get_permalink( $id );

ob_start();
?>
<div class="sechd">
	<?php echo ecomuseo_block_heading( $attributes, 'Letture' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( $percorso ) : ?>
		<span class="small mute">Sei entrato dal percorso «<?php echo esc_html( get_the_title( $percorso ) ); ?>»</span>
	<?php elseif ( $req_l ) : ?>
		<span class="small mute">Sei entrato dal paesaggio <?php echo esc_html( mb_strtolower( ecomuseo_paesaggio_nome( $req_l ) ) ); ?></span>
	<?php endif; ?>
</div>
<?php if ( ! $paesaggi ) : ?>
	<p class="empty-l">Le letture di questo bene sono in redazione.</p>
<?php else : ?>
	<div class="tabs" role="tablist" aria-label="Letture del bene">
		<?php foreach ( $paesaggi as $k => $p ) : ?>
			<a role="tab" id="tab-<?php echo esc_attr( $k ); ?>" aria-controls="lettura-<?php echo esc_attr( $k ); ?>" href="<?php echo esc_url( add_query_arg( 'lettura', $k, $link ) . '#letture' ); ?>" data-tab="<?php echo esc_attr( $k ); ?>" aria-selected="<?php echo $k === $attiva ? 'true' : 'false'; ?>"><?php echo ecomuseo_icona_paesaggio( $k, 16, ecomuseo_colore_paesaggio( $k ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $p['nome'] ); ?><?php if ( $k === $prev && count( $paesaggi ) > 1 ) : ?><span class="star" title="Lettura prevalente" aria-label="prevalente">●</span><?php endif; ?></a>
		<?php endforeach; ?>
	</div>
	<?php
	foreach ( $paesaggi as $k => $p ) :
		$l = $letture[ $k ];
		?>
		<div class="lett" role="tabpanel" id="lettura-<?php echo esc_attr( $k ); ?>" aria-labelledby="tab-<?php echo esc_attr( $k ); ?>"<?php echo $k === $attiva ? '' : ' hidden'; ?>>
			<div>
				<?php if ( 'in_aggiornamento' === $l['stato'] ) : ?><span class="upd">Scheda in aggiornamento</span><?php endif; ?>
				<?php if ( $l['titolo'] ) : ?><h3 style="margin-top:0"><?php echo esc_html( $l['titolo'] ); ?></h3><?php endif; ?>
				<?php if ( $l['abstract'] ) : ?><p class="abs"><?php echo esc_html( $l['abstract'] ); ?></p><?php endif; ?>
				<div class="entry"><?php echo apply_filters( 'the_content', $l['testo'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo salvato già filtrato. ?></div>
				<?php if ( $l['galleria'] ) : ?>
					<div class="gal">
						<?php foreach ( $l['galleria'] as $img ) : ?>
							<figure>
								<a href="<?php echo esc_url( (string) wp_get_attachment_url( $img ) ); ?>"><?php echo wp_get_attachment_image( $img, 'medium_large' ); ?></a>
								<?php if ( wp_get_attachment_caption( $img ) ) : ?><figcaption><?php echo esc_html( wp_get_attachment_caption( $img ) ); ?></figcaption><?php endif; ?>
							</figure>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<aside class="aside">
				<div class="box">
					<h4>Fonti di questa lettura</h4>
					<?php
					$lf = array_filter( $l['fonti'], static fn( $f ) => 'publish' === get_post_status( $f ) );
					if ( $lf ) :
						?>
						<ul class="src">
							<?php foreach ( $lf as $f ) : ?>
								<li><a href="<?php echo esc_url( get_permalink( $f ) ); ?>"><?php echo esc_html( get_the_title( $f ) ); ?></a><span><?php echo esc_html( ecomuseo_fonte_meta( $f ) ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="small mute">Nessuna fonte collegata.</p>
					<?php endif; ?>
				</div>
				<div class="box">
					<h4>Percorsi con questa lettura</h4>
					<?php
					$pl = array_filter( ecomuseo_get_percorsi_del_bene( $id, $k ), static fn( $x ) => 'publish' === $x->post_status );
					if ( $pl ) :
						?>
						<div class="chips"><?php foreach ( $pl as $x ) : ?><a class="chip" href="<?php echo esc_url( get_permalink( $x ) ); ?>"><?php echo esc_html( get_the_title( $x ) ); ?></a><?php endforeach; ?></div>
					<?php else : ?>
						<p class="small mute">Nessuno.</p>
					<?php endif; ?>
				</div>
			</aside>
		</div>
	<?php endforeach; ?>
<?php endif; ?>
<?php
echo ecomuseo_block_wrap( ob_get_clean(), 'eco-letture', array( 'id' => 'letture' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
