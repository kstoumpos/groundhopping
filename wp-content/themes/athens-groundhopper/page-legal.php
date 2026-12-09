<?php
/**
 * Terms of Use / Privacy Policy / Cookie Policy (/terms/, /privacy/,
 * /cookies/). Not picked by WordPress's template hierarchy directly —
 * inc/legal.php routes those three slugs here. The text itself is in
 * template-parts/legal/<slug>-<en|el>.php.
 *
 * @package Athens_Groundhopper
 */

get_header();

$ag_slug  = ag_current_legal_slug();
$ag_pages = ag_legal_pages();
$ag_lang  = ag_lang();
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen text-paper-light">

	<header class="relative overflow-hidden border-b border-zinc-800">
		<div class="absolute inset-0 ag-hero-glow"></div>
		<div class="absolute inset-0 ag-hero-grain"></div>
		<div class="relative max-w-3xl mx-auto px-4 md:px-8 pt-16 md:pt-20 pb-10">
			<p class="font-mono text-[11px] uppercase tracking-[0.15em] text-zinc-300 m-0 mb-4">
				<?php
				printf(
					/* translators: %s: date */
					esc_html__( 'Last updated: %s', 'athens-groundhopper' ),
					'<time datetime="' . esc_attr( AG_LEGAL_UPDATED ) . '">' . esc_html( ag_greek_genitive_month( date_i18n( 'j F Y', strtotime( AG_LEGAL_UPDATED ) ) ) ) . '</time>'
				);
				?>
			</p>
			<h1 class="font-display text-4xl md:text-6xl font-bold leading-[0.95] tracking-tight m-0"><?php echo esc_html( $ag_pages[ $ag_slug ]['label'] ); ?></h1>
		</div>
	</header>

	<div class="max-w-3xl mx-auto px-4 md:px-8 py-12">

		<nav class="mb-10" aria-label="<?php esc_attr_e( 'Legal pages', 'athens-groundhopper' ); ?>">
			<ul class="flex flex-wrap gap-2 list-none m-0 p-0">
				<?php foreach ( $ag_pages as $ag_s => $ag_p ) : ?>
					<li>
						<a href="<?php echo esc_url( ag_legal_page_url( $ag_s ) ); ?>"
							class="ag-pill no-underline <?php echo $ag_s === $ag_slug ? 'bg-hazard-yellow text-black' : 'bg-card-dark text-zinc-200 hover:bg-zinc-800'; ?>"
							<?php echo $ag_s === $ag_slug ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $ag_p['label'] ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="ag-prose">
			<?php get_template_part( 'template-parts/legal/' . $ag_slug . '-' . $ag_lang ); ?>
		</div>

	</div>
</main>

<?php get_footer(); ?>
