<?php
/**
 * Piè di pagina.
 *
 * @package Ecomuseo_Patrimonio
 */
?>
</main>
<footer class="site-footer band">
	<div class="wrap cols">
		<div>
			<?php if ( has_custom_logo() ) : ?>
				<div class="flogo"><?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'alt' => get_bloginfo( 'name' ) ) ); ?></div>
			<?php else : ?>
				<p style="font:700 26px 'Barlow Condensed',sans-serif;margin:0"><?php bloginfo( 'name' ); ?></p>
			<?php endif; ?>
			<p class="small" style="margin-top:14px;max-width:26em"><?php bloginfo( 'description' ); ?></p>
		</div>
		<?php
		$colonne = array(
			'footer-1' => 'Patrimonio',
			'footer-2' => 'L\'Ecomuseo',
			'footer-3' => 'Progetti',
		);
		foreach ( $colonne as $loc => $titolo ) :
			?>
			<div>
				<h4><?php echo esc_html( $titolo ); ?></h4>
				<?php
				if ( has_nav_menu( $loc ) ) {
					wp_nav_menu(
						array(
							'theme_location' => $loc,
							'container'      => false,
							'depth'          => 1,
						)
					);
				} elseif ( 'footer-1' === $loc && eco_has_plugin() ) {
					printf(
						'<ul><li><a href="%s">Tutte le schede</a></li><li><a href="%s">Percorsi</a></li><li><a href="%s">Quartieri</a></li></ul>',
						esc_url( get_post_type_archive_link( 'eco_bene' ) ),
						esc_url( get_post_type_archive_link( 'eco_percorso' ) ),
						esc_url( home_url( '/quartieri/' ) )
					);
				}
				?>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="wrap lic">Contenuti con licenza CC BY-NC-SA 4.0.</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
