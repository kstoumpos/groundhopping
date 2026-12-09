<?php
/**
 * 404 — nothing matched the request. A search box (same markup as
 * search.php's own) plus quick links to the three main archives, so a
 * broken or outdated link still gets someone somewhere useful.
 *
 * @package Athens_Groundhopper
 */

get_header();
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen">
	<div class="max-w-[1200px] mx-auto w-full px-8 py-20 text-center">

		<p class="font-display text-h1 text-paper-light mb-2">404</p>
		<h1 class="font-display font-normal text-h2 text-paper-light mb-4"><?php esc_html_e( 'That ground’s not on the map.', 'athens-groundhopper' ); ?></h1>
		<p class="text-body text-zinc-400 mb-8">
			<?php esc_html_e( 'The page you’re after has moved, been renamed, or never existed. Try a search, or jump straight to one of the guides below.', 'athens-groundhopper' ); ?>
		</p>

		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2 justify-center mb-10">
			<input type="search" name="s" value="" aria-label="<?php esc_attr_e( 'Search', 'athens-groundhopper' ); ?>" placeholder="<?php esc_attr_e( 'Search clubs, grounds, fixtures…', 'athens-groundhopper' ); ?>"
				class="ag-card px-3 py-2 text-sm bg-concrete-dark border border-zinc-700 text-paper-light">
			<button type="submit" class="ag-btn-primary text-xs"><?php esc_html_e( 'Search', 'athens-groundhopper' ); ?></button>
		</form>

		<div class="flex justify-center">
			<?php get_template_part( 'template-parts/quick-links' ); ?>
		</div>

	</div>
</main>

<?php get_footer(); ?>
