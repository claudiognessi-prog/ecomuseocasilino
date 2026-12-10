<?php
/**
 * Testata per gli indici in PHP (archivi del patrimonio, quartieri).
 * Mostra la stessa testata a blocchi che si modifica in Aspetto › Editor.
 *
 * @package Ecomuseo_Patrimonio
 */

// La testata si compone prima di wp_head, così i suoi stili finiscono nell'head.
$eco_testata = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"site-header"} /-->' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<a class="screen-reader-text" href="#contenuto">Vai al contenuto</a>
<?php echo $eco_testata; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<main id="contenuto" class="eco-main">
