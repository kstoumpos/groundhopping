<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="ag-skip-link" href="#main-content"><?php esc_html_e( 'Skip to content', 'athens-groundhopper' ); ?></a>

<header class="bg-concrete-dark">

    <!-- Alert ticker: a genuine CSS marquee (duplicated track, scrolled
         exactly -50%) so the loop has no visible seam. Background colour
         is "hazard-yellow" (functions.php slug) which is now an amber tint
         of the logo's orange, not literal caution-tape yellow — same role,
         brand-derived colour. Set in "crest" — the crest's own ring-text
         face — since this ticker plays the same role the ring lettering
         plays on the badge: a loop of all-caps lines running the rim. -->
    <!-- Motion lives in src/input.css (.ag-ticker-track): off under
         prefers-reduced-motion, paused on hover/focus and by the pause
         button below (assets/js/ticker.js). -->
    <div class="ag-ticker relative bg-hazard-yellow text-black font-crest text-sm uppercase tracking-widest py-2 border-b-2 border-black overflow-hidden whitespace-nowrap">
        <div class="ag-ticker-track flex w-max">
            <div class="flex gap-8 pr-8">
                <span>&#9733; <?php esc_html_e( 'GROUNDHOPPING.GR // THE INDEPENDENT ATHENS FOOTBALL RADAR', 'athens-groundhopper' ); ?> &#9733;</span>
                <span><?php esc_html_e( 'KEEP IT NEUTRAL ON METRO & PUBLIC TRANSIT', 'athens-groundhopper' ); ?></span>
                <span><?php esc_html_e( 'SUPPORT BOTH MEN’S EPSA & WOMEN’S LEAGUES (WFL)', 'athens-groundhopper' ); ?></span>
                <span><?php esc_html_e( 'RESPECT THE NEIGHBORHOODS & LOCAL TERRACES', 'athens-groundhopper' ); ?></span>
                <span>&#9733; <?php esc_html_e( 'GROUNDHOPPING.GR // AGAINST MODERN FOOTBALL', 'athens-groundhopper' ); ?> &#9733;</span>
            </div>
            <!-- duplicate track, aria-hidden: this second copy is what makes the -50% loop seamless -->
            <div class="flex gap-8 pr-8" aria-hidden="true">
                <span>&#9733; <?php esc_html_e( 'GROUNDHOPPING.GR // THE INDEPENDENT ATHENS FOOTBALL RADAR', 'athens-groundhopper' ); ?> &#9733;</span>
                <span><?php esc_html_e( 'KEEP IT NEUTRAL ON METRO & PUBLIC TRANSIT', 'athens-groundhopper' ); ?></span>
                <span><?php esc_html_e( 'SUPPORT BOTH MEN’S EPSA & WOMEN’S LEAGUES (WFL)', 'athens-groundhopper' ); ?></span>
                <span><?php esc_html_e( 'RESPECT THE NEIGHBORHOODS & LOCAL TERRACES', 'athens-groundhopper' ); ?></span>
                <span>&#9733; <?php esc_html_e( 'GROUNDHOPPING.GR // AGAINST MODERN FOOTBALL', 'athens-groundhopper' ); ?> &#9733;</span>
            </div>
        </div>
        <button type="button" class="ag-ticker-toggle absolute right-0 top-0 bottom-0 px-3 bg-hazard-yellow border-0 border-l-2 border-black text-black cursor-pointer"
            aria-pressed="false"
            data-label-pause="<?php esc_attr_e( 'Pause scrolling text', 'athens-groundhopper' ); ?>"
            data-label-play="<?php esc_attr_e( 'Resume scrolling text', 'athens-groundhopper' ); ?>"
            aria-label="<?php esc_attr_e( 'Pause scrolling text', 'athens-groundhopper' ); ?>">
            <svg class="ag-icon-pause w-4 h-4 block" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M3 2h3v12H3zM10 2h3v12h-3z"/></svg>
            <svg class="ag-icon-play w-4 h-4 hidden" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M4 2l10 6-10 6z"/></svg>
        </button>
    </div>

    <?php
    /**
     * This nav is hand-typed HTML, not wp_nav_menu(): its first two links
     * are same-page anchors (#radar, #ticket-rules) into front-page.php's
     * sections, which only resolve correctly ON the homepage — exactly the
     * original design's intent. A 'primary' menu location is already
     * registered in functions.php; once there are real separate pages for
     * each section, swap this block for:
     *   wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false ) )
     */
    ?>
    <!-- Sticky bar: cream (not stark white) so the amber ticker above and
         the navy hero below both read as one continuous frame, with the
         boundary between ticker and bar marked the same way a ref marks a
         line — a single hazard-yellow rule, not a soft generic shadow. -->
    <div class="sticky top-0 z-50 bg-paper-light border-b-2 border-hazard-yellow">
        <div class="max-w-6xl mx-auto px-4 py-4 flex justify-between items-center flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <?php if ( has_custom_logo() ) : ?>
                    <div class="flex items-center [&_img]:max-h-[80px] md:[&_img]:max-h-[96px] [&_img]:max-w-[320px] md:[&_img]:max-w-[400px] [&_img]:w-auto [&_img]:h-auto [&_img]:object-contain">
                        <?php the_custom_logo(); ?>
                    </div>
                <?php else : ?>
                    <!-- Fallback until a logo is set in Appearance → Customize → Site Identity.
                         font-crest: the real crest's own ring-text face, since this text
                         badge stands in for the mark itself. -->
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="bg-amf-red-deep text-white font-crest px-2.5 py-1 text-base border-2 border-white shadow-[3px_3px_0px_#fff] -rotate-1 inline-block transition hover:opacity-90">
                        GROUNDHOPPING<span class="text-hazard-yellow">.GR</span>
                    </a>
                <?php endif; ?>
                <!-- Same mono "slate" voice as the hero's field-recording
                     strip (front-page.php) — one identity device reused,
                     not a second decorative label system. -->
                <span class="font-mono text-xs text-zinc-600 uppercase tracking-[0.2em] hidden md:inline">
					<?php esc_html_e( 'Athens Concrete & Terrace Archive', 'athens-groundhopper' ); ?>
				</span>
            </div>

            <?php
            $ag_nav_links = array(
                home_url( '/#radar' )        => __( 'Weekend Radar', 'athens-groundhopper' ),
                home_url( '/#ticket-rules' ) => __( 'Tickets & Law', 'athens-groundhopper' ),
                ag_blog_page_url()           => __( 'Blog', 'athens-groundhopper' ),
                ag_contact_page_url()        => __( 'Contact', 'athens-groundhopper' ),
            );
            ?>

            <!-- Desktop (lg, 1024px+): inline nav + flags. Phones and tablets get the hamburger. -->
            <div class="hidden lg:flex items-center gap-4">
                <nav class="flex gap-6 text-lg font-label font-semibold uppercase tracking-wide" aria-label="<?php esc_attr_e( 'Main menu', 'athens-groundhopper' ); ?>">
                    <?php foreach ( $ag_nav_links as $ag_url => $ag_label ) : ?>
                        <a href="<?php echo esc_url( $ag_url ); ?>" class="text-black no-underline border-b-2 border-transparent hover:border-hazard-yellow pb-0.5 transition-colors"><?php echo esc_html( $ag_label ); ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php ag_social_icons( array( 'variant' => 'dark', 'class' => 'border-l border-zinc-300 pl-4' ) ); ?>
                <?php ag_language_switcher( 'border-l border-zinc-300 pl-4' ); ?>
            </div>

            <!-- Mobile: hamburger button (assets/js/mobile-menu.js toggles the panel below). -->
            <button type="button" id="ag-menu-toggle"
                class="lg:hidden inline-flex items-center justify-center w-11 h-11 bg-transparent border-2 border-black rounded-sm text-black cursor-pointer"
                aria-controls="ag-mobile-menu" aria-expanded="false"
                aria-label="<?php esc_attr_e( 'Open menu', 'athens-groundhopper' ); ?>"
                data-label-open="<?php esc_attr_e( 'Open menu', 'athens-groundhopper' ); ?>"
                data-label-close="<?php esc_attr_e( 'Close menu', 'athens-groundhopper' ); ?>">
                <svg class="ag-icon-open w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                <svg class="ag-icon-close w-6 h-6 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
            </button>
        </div>

        <div id="ag-mobile-menu" class="lg:hidden hidden border-t-2 border-black bg-paper-light">
            <nav class="max-w-6xl mx-auto px-4 py-2 flex flex-col font-label font-semibold uppercase tracking-wide text-lg" aria-label="<?php esc_attr_e( 'Main menu', 'athens-groundhopper' ); ?>">
                <?php foreach ( $ag_nav_links as $ag_url => $ag_label ) : ?>
                    <a href="<?php echo esc_url( $ag_url ); ?>" class="block py-3 border-b border-zinc-300 text-black no-underline hover:text-amf-red transition-colors"><?php echo esc_html( $ag_label ); ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="max-w-6xl mx-auto px-4 pt-3 pb-4 flex flex-wrap items-center justify-between gap-4">
                <?php ag_social_icons( array( 'variant' => 'dark' ) ); ?>
                <?php ag_language_switcher(); ?>
            </div>
        </div>
    </div>

</header>