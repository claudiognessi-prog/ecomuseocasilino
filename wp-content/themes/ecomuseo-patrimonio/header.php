<?php
/**
 * Testata.
 *
 * @package Ecomuseo_Patrimonio
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#contenuto">Vai al contenuto</a>
<header class="site-header">
	<div class="hd">
		<?php if ( has_custom_logo() ) : ?>
			<?php the_custom_logo(); ?>
		<?php else : ?>
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><span class="site-title"><?php bloginfo( 'name' ); ?></span></a>
		<?php endif; ?>
		<button class="burger" id="burger" aria-label="Apri il menu" aria-expanded="false" aria-controls="nav"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
		<nav class="main" id="nav" aria-label="Menu principale">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'principale',
					'container'      => false,
					'depth'          => 1,
					'fallback_cb'    => 'eco_menu_fallback',
				)
			);
			?>
		</nav>
	</div>
</header>
<main id="contenuto">
