<?php
/**
 * Scheda di un bene: nucleo comune, letture a schede, vincoli, beni collegati,
 * fonti, percorsi, dati ICCD.
 *
 * Parametri:
 * - ?lettura=storico   apre la scheda su quella lettura (si arriva da un paesaggio)
 * - ?percorso=123      mostra la barra del percorso con tappa precedente e successiva
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();

while ( have_posts() ) :
	the_post();
	$id       = get_the_ID();
	$letture  = ecomuseo_get_letture( $id );
	$paesaggi = ecomuseo_paesaggi();
	$prev     = ecomuseo_paesaggio_prevalente( $id );
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$req_l    = isset( $_GET['lettura'] ) ? sanitize_key( wp_unslash( $_GET['lettura'] ) ) : '';
	$req_p    = isset( $_GET['percorso'] ) ? absint( $_GET['percorso'] ) : 0;
	// phpcs:enable
	// Si mostrano solo le letture che esistono: i paesaggi senza lettura non compaiono.
	// Anche le letture "in aggiornamento" senza testo (segnaposto, es. dalla migrazione) restano nascoste.
	$mostrate = array_filter(
		array_intersect_key( $paesaggi, $letture ),
		static fn( $k ) => ! ( 'in_aggiornamento' === $letture[ $k ]['stato'] && '' === trim( wp_strip_all_tags( $letture[ $k ]['testo'] ) ) ),
		ARRAY_FILTER_USE_KEY
	);
	$attiva   = isset( $mostrate[ $req_l ] ) ? $req_l : ( $prev ? $prev : (string) array_key_first( $mostrate ) );
	$percorso = ( $req_p && 'eco_percorso' === get_post_type( $req_p ) && 'publish' === get_post_status( $req_p ) ) ? $req_p : 0;
	$vincoli  = ecomuseo_get_vincoli( $id );
	$relazioni = ecomuseo_get_relazioni( $id );
	$percorsi = ecomuseo_get_percorsi_del_bene( $id );
	$altri    = (string) get_post_meta( $id, '_eco_altri_nomi', true );
	$indirizzo = (string) get_post_meta( $id, '_eco_indirizzo', true );
	$lat      = get_post_meta( $id, '_eco_lat', true );
	$lng      = get_post_meta( $id, '_eco_lng', true );
	$geom     = (string) get_post_meta( $id, '_eco_geometria', true );

	// Tutte le fonti della scheda, con la lettura in cui compaiono.
	$fonti = array();
	foreach ( $letture as $k => $l ) {
		foreach ( $l['fonti'] as $f ) {
			if ( 'publish' === get_post_status( $f ) ) {
				$fonti[ $f ][] = $k;
			}
		}
	}

	// Barra del percorso.
	if ( $percorso ) {
		$tappe = ecomuseo_get_tappe( $percorso );
		$pos   = null;
		foreach ( $tappe as $i => $t ) {
			if ( (int) $t['bene'] === $id && ( ! $req_l || $t['paesaggio'] === $req_l ) ) {
				$pos = $i;
				break;
			}
		}
		if ( null !== $pos ) {
			$pv = $tappe[ $pos - 1 ] ?? null;
			$nx = $tappe[ $pos + 1 ] ?? null;
			?>
			<nav class="via" aria-label="Percorso">
				<span>Percorso <a href="<?php echo esc_url( get_permalink( $percorso ) ); ?>"><?php echo esc_html( get_the_title( $percorso ) ); ?></a> · tappa <?php echo esc_html( ( $pos + 1 ) . ' di ' . count( $tappe ) ); ?></span>
				<span style="margin-left:auto;display:flex;gap:16px;flex-wrap:wrap">
					<?php if ( $pv ) : ?><a href="<?php echo esc_url( ecomuseo_link_lettura( $pv['bene'], $pv['paesaggio'], $percorso ) ); ?>">‹ <?php echo esc_html( get_the_title( $pv['bene'] ) ); ?></a><?php endif; ?>
					<?php if ( $nx ) : ?><a href="<?php echo esc_url( ecomuseo_link_lettura( $nx['bene'], $nx['paesaggio'], $percorso ) ); ?>"><?php echo esc_html( get_the_title( $nx['bene'] ) ); ?> ›</a><?php endif; ?>
				</span>
			</nav>
			<?php
		}
	}
	?>
	<section class="pagehd band"><div class="wrap">
		<?php eco_crumb( array( array( 'Patrimonio', get_post_type_archive_link( 'eco_bene' ) ), array( get_the_title(), null ) ) ); ?>
		<div class="sch-top">
			<div>
				<p class="kick"><?php echo esc_html( ecomuseo_tipologia_label( $id ) ); ?></p>
				<h1><?php the_title(); ?></h1>
				<div style="margin-top:14px"><?php echo eco_chips_paesaggi( array_keys( $letture ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php if ( has_excerpt() ) : ?><p style="margin-top:12px"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<dl class="facts">
					<?php if ( eco_quartieri( $id ) ) : ?><dt>Quartiere</dt><dd><?php echo eco_quartieri( $id, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd><?php endif; ?>
					<?php if ( $indirizzo ) : ?><dt>Indirizzo</dt><dd><?php echo esc_html( $indirizzo ); ?></dd><?php endif; ?>
					<?php if ( '' !== $lat && '' !== $lng ) : ?><dt>Coordinate</dt><dd><?php echo esc_html( $lat . ', ' . $lng ); ?></dd><?php endif; ?>
					<?php if ( $altri ) : ?><dt>Altri nomi</dt><dd><?php echo esc_html( $altri ); ?></dd><?php endif; ?>
					<?php if ( $geom ) : ?><dt>Geometria</dt><dd><?php echo esc_html( $geom ); ?></dd><?php endif; ?>
					<?php
					$web   = (string) get_post_meta( $id, '_eco_web', true );
					$tel   = (string) get_post_meta( $id, '_eco_telefono', true );
					$email = (string) get_post_meta( $id, '_eco_email', true );
					$orari = (string) get_post_meta( $id, '_eco_orari', true );
					?>
					<?php if ( $web ) : ?><dt>Sito</dt><dd><a href="<?php echo esc_url( $web ); ?>" rel="noopener"><?php echo esc_html( get_post_meta( $id, '_eco_web_label', true ) ? get_post_meta( $id, '_eco_web_label', true ) : 'Sito web' ); ?></a></dd><?php endif; ?>
					<?php if ( $tel ) : ?><dt>Telefono</dt><dd><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $tel ) ); ?>"><?php echo esc_html( $tel ); ?></a></dd><?php endif; ?>
					<?php if ( $email ) : ?><dt>Contatti</dt><dd><?php echo is_email( $email ) ? '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>' : '<a href="' . esc_url( $email ) . '" rel="noopener">Modulo di contatto</a>'; ?></dd><?php endif; ?>
					<?php if ( $orari ) : ?><dt>Orari</dt><dd><?php echo nl2br( esc_html( $orari ) ); ?></dd><?php endif; ?>
					<?php if ( $prev ) : ?><dt>Lettura prevalente</dt><dd><?php echo esc_html( ecomuseo_paesaggio_nome( $prev ) ); ?></dd><?php endif; ?>
				</dl>
			</div>
			<div>
				<?php if ( has_post_thumbnail() ) : ?>
					<p><?php the_post_thumbnail( 'eco-wide', array( 'style' => 'border-radius:6px' ) ); ?></p>
				<?php endif; ?>
				<?php
				$geo = ecomuseo_geojson( array( $id ) );
				if ( $geo['features'] ) :
					?>
					<div class="mapbox" style="background:var(--bg);border:1px solid var(--line)"><?php eco_map( $geo['features'], array( 'label' => 'Posizione del bene' ) ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div></section>

	<section class="band wrap" id="letture">
		<div class="sechd" style="margin-bottom:6px">
			<h2>Letture</h2>
			<?php if ( $percorso ) : ?>
				<span class="small mute">Sei entrato dal percorso «<?php echo esc_html( get_the_title( $percorso ) ); ?>»</span>
			<?php elseif ( $req_l && isset( $paesaggi[ $req_l ] ) ) : ?>
				<span class="small mute">Sei entrato dal paesaggio <?php echo esc_html( mb_strtolower( ecomuseo_paesaggio_nome( $req_l ) ) ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( $mostrate ) : ?><div class="tabs" role="tablist" aria-label="Letture del bene">
			<?php foreach ( $mostrate as $k => $p ) : ?>
				<a role="tab" id="tab-<?php echo esc_attr( $k ); ?>" aria-controls="lettura-<?php echo esc_attr( $k ); ?>" href="<?php echo esc_url( add_query_arg( 'lettura', $k, get_permalink() ) . '#letture' ); ?>" data-tab="<?php echo esc_attr( $k ); ?>" aria-selected="<?php echo $k === $attiva ? 'true' : 'false'; ?>" ><?php echo esc_html( $p['nome'] ); ?><?php if ( $k === $prev ) : ?><span class="star" aria-label="prevalente">●</span><?php endif; ?></a>
			<?php endforeach; ?>
		</div><?php endif; ?>

		<?php
		if ( ! $mostrate ) :
			?>
			<p class="empty-l" style="margin-top:20px">Le letture di questo bene sono in redazione.</p>
			<?php
		endif;
		foreach ( $mostrate as $k => $p ) :
			$l = $letture[ $k ] ?? null;
			?>
			<div class="lett" role="tabpanel" id="lettura-<?php echo esc_attr( $k ); ?>" aria-labelledby="tab-<?php echo esc_attr( $k ); ?>"<?php echo $k === $attiva ? '' : ' hidden'; ?>>
				<?php if ( ! $l ) : ?>
					<div class="empty-l">
						<h3 style="margin-top:0"><?php echo esc_html( ucfirst( ecomuseo_lettura_label( $k ) ) ); ?> non ancora scritta</h3>
						<p>Le letture sono facoltative e si aggiungono nel tempo. Quando verrà scritta, il bene comparirà anche nel paesaggio <?php echo esc_html( mb_strtolower( $p['nome'] ) ); ?>.</p>
					</div>
				<?php elseif ( 'in_aggiornamento' === $l['stato'] ) : ?>
					<div class="empty-l">
						<span class="upd">Scheda in aggiornamento</span>
						<h3 style="margin-top:4px"><?php echo esc_html( $l['titolo'] ); ?></h3>
						<p><?php echo esc_html( $l['abstract'] ? $l['abstract'] : 'Questa lettura è in redazione e sarà pubblicata dopo la revisione.' ); ?></p>
					</div>
				<?php else : ?>
					<div>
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
										<li><a href="<?php echo esc_url( get_permalink( $f ) ); ?>"><?php echo esc_html( get_the_title( $f ) ); ?></a><span><?php echo esc_html( eco_fonte_meta( $f ) ); ?></span></li>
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
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</section>

	<?php if ( $vincoli ) : ?>
	<section class="band" style="background:var(--soft)"><div class="wrap">
		<h2 style="margin-bottom:6px">Vincoli</h2>
		<p class="mute">Le tutele che gravano sul bene, spiegate in linguaggio piano.</p>
		<div class="vinc">
			<?php
			foreach ( $vincoli as $v ) :
				$tipo  = wp_get_object_terms( $v->ID, 'eco_tipo_vincolo', array( 'fields' => 'names' ) );
				$altri_beni = ecomuseo_get_beni_del_vincolo( $v->ID, $id );
				$righe = array(
					'Norma'           => get_post_meta( $v->ID, '_eco_norma', true ),
					'Provvedimento'   => get_post_meta( $v->ID, '_eco_provvedimento', true ),
					'Ultima verifica' => get_post_meta( $v->ID, '_eco_data_verifica', true ) ? date_i18n( 'j F Y', strtotime( get_post_meta( $v->ID, '_eco_data_verifica', true ) ) ) : '',
					'Fonte ufficiale' => get_post_meta( $v->ID, '_eco_fonte_istituzionale', true ),
				);
				$url_uff = get_post_meta( $v->ID, '_eco_url_ufficiale', true );
				?>
				<article>
					<?php if ( $tipo && ! is_wp_error( $tipo ) ) : ?><span class="tp"><?php echo esc_html( implode( ', ', $tipo ) ); ?></span><?php endif; ?>
					<h3 style="margin:10px 0 6px"><a href="<?php echo esc_url( get_permalink( $v ) ); ?>" style="color:inherit;text-decoration:none"><?php echo esc_html( get_the_title( $v ) ); ?></a></h3>
					<p><?php echo esc_html( $v->post_excerpt ); ?></p>
					<dl>
						<?php foreach ( $righe as $dt => $dd ) : ?>
							<?php if ( $dd ) : ?><dt><?php echo esc_html( $dt ); ?></dt><dd><?php echo esc_html( $dd ); ?></dd><?php endif; ?>
						<?php endforeach; ?>
					</dl>
					<?php if ( $url_uff ) : ?><p class="small" style="margin:10px 0 0"><a href="<?php echo esc_url( $url_uff ); ?>" rel="noopener">Vai alla fonte ufficiale</a></p><?php endif; ?>
					<?php if ( $altri_beni ) : ?><p class="small mute" style="margin:10px 0 0">Vincolo condiviso con <?php echo esc_html( count( $altri_beni ) . ( 1 === count( $altri_beni ) ? ' altro bene' : ' altri beni' ) ); ?></p><?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
		<p class="disc"><?php echo esc_html( eco_disclaimer_vincoli() ); ?></p>
	</div></section>
	<?php endif; ?>

	<section class="band wrap">
		<?php if ( $relazioni ) : ?>
			<h2 style="margin-bottom:18px">Beni collegati</h2>
			<ul class="rel">
				<?php foreach ( $relazioni as $r ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $r['bene'] ) ); ?>"><span><?php echo esc_html( $r['etichetta'] ); ?></span><b><?php echo esc_html( get_the_title( $r['bene'] ) ); ?></b></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $fonti ) : ?>
			<h2 style="margin:44px 0 14px">Fonti</h2>
			<div class="tbl"><table>
				<thead><tr><th>Fonte</th><th>Tipo</th><th>Lettura</th></tr></thead>
				<tbody>
					<?php foreach ( $fonti as $f => $ks ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( get_permalink( $f ) ); ?>"><?php echo esc_html( get_the_title( $f ) ); ?></a></td>
							<td><?php echo esc_html( eco_fonte_meta( $f ) ); ?></td>
							<td><?php echo esc_html( implode( ', ', array_map( 'ecomuseo_paesaggio_nome', $ks ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table></div>
		<?php endif; ?>

		<h2 style="margin:44px 0 14px">Percorsi</h2>
		<?php
		$percorsi = array_filter( $percorsi, static fn( $x ) => 'publish' === $x->post_status );
		if ( $percorsi ) :
			?>
			<div class="grid"><?php foreach ( $percorsi as $x ) { eco_card_percorso( $x->ID ); } ?></div>
		<?php else : ?>
			<p class="mute">Il bene non è ancora tappa di un percorso.</p>
		<?php endif; ?>

		<?php
		$iccd = array_filter( ecomuseo_get_iccd( $id ), static fn( $c ) => '' !== $c['valore'] );
		if ( $iccd ) :
			?>
			<div style="margin-top:44px"><details class="iccd">
				<summary>Dati catalografici ICCD</summary>
				<div class="tbl"><table>
					<thead><tr><th>Paragrafo</th><th>Campo</th><th>Contenuto</th></tr></thead>
					<tbody>
						<?php foreach ( $iccd as $sigla => $c ) : ?>
							<tr><td><?php echo esc_html( $c['paragrafo'] ); ?></td><td><?php echo esc_html( $c['etichetta'] ); ?> <span class="mute small"><?php echo esc_html( $sigla ); ?></span></td><td><?php echo esc_html( $c['valore'] ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table></div>
				<p class="small mute">La catalogazione ufficiale passa da SIGECweb.</p>
			</details></div>
		<?php endif; ?>
	</section>
	<?php
endwhile;

get_footer();
