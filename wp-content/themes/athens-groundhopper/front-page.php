<?php
/**
 * Homepage.
 *
 * Sections: hero (up to 3 full slides — each with its own image,
 * eyebrow, headline, subhead and buttons, crossfading together — fully
 * editable from Appearance → Customize → Hero Slider — see
 * ag_get_hero_slides() in functions.php — falling back to the plain dark
 * hero with hardcoded default copy when fewer than 2 slides have an
 * image set; with exactly 1, that slide's own text renders as a static,
 * non-crossfading hero); the Hopping Match
 * Finder — month/area/tier filters over the WHOLE fixture list, AJAX'd
 * into its own #ag-finder-results grid (assets/js/match-finder.js,
 * ag_ajax_filter_fixtures() in functions.php); Tickets & Law survival
 * notes (#ticket-rules); Weekend Radar (#radar) — a Leaflet map of the
 * grounds hosting a match on the upcoming Saturday/Sunday
 * (ag_upcoming_weekend_range()), filtered by day, AJAX'd via
 * assets/js/radar-map.js and ag_ajax_radar_map(); and the mailing-list
 * sign-up (template-parts/newsletter.php, handler in inc/newsletter.php).
 *
 * The AED fund pitch (section, hero button, header/footer links) is
 * deliberately off the homepage until the campaign's legal setup is
 * sorted. The /support/ archive and Campaign CPT still exist untouched.
 * Match Finder and Weekend Radar are deliberately two different tools —
 * one searches the whole calendar, the other is a that-weekend map — so
 * they don't share a results container or a query.
 */
get_header();

$ag_hero_slides = ag_get_hero_slides();

// AED campaign paused: drop any hero button pointing at the fund, even if
// it was saved in the Customizer before the pause.
foreach ( $ag_hero_slides as &$ag_s ) {
	foreach ( array( 'button1', 'button2' ) as $ag_b ) {
		if ( false !== stripos( (string) $ag_s[ $ag_b . '_link' ], '/support' ) || preg_match( '/\bAED\b|defib/i', (string) $ag_s[ $ag_b . '_label' ] ) ) {
			$ag_s[ $ag_b . '_label' ] = '';
			$ag_s[ $ag_b . '_link' ]  = '';
		}
	}
}
unset( $ag_s );
?>

    <main id="main-content" tabindex="-1">

        <!-- ============ HERO ============ -->
        <?php
        /**
         * Treated as a title card from a grassroots-football documentary,
         * not a marketing banner: thin film-leader bars top and bottom
         * (the same mono "slate" language in both, and nowhere else on
         * the page), a floodlight glow + fine grain standing in for
         * photography when no Customizer image is set yet, and the
         * headline anchored low-left like a subtitle rather than centred.
         * ag-hero-img gets its slow Ken Burns drift from src/input.css,
         * gated behind prefers-reduced-motion there.
         */
        ?>
        <section class="relative bg-concrete-dark text-paper-light overflow-hidden flex flex-col min-h-[640px] h-[90vh] md:h-[92vh]"<?php echo count( $ag_hero_slides ) > 1 ? ' data-ag-hero-slider' : ''; ?>>

            <div class="relative z-20 flex justify-between items-center gap-3 font-mono text-[10px] md:text-[11px] uppercase tracking-[0.25em] text-paper-light/75 px-4 md:px-6 py-2.5 border-b border-white/10 bg-black/30">
                <span class="truncate"><?php esc_html_e( 'A Groundhopping.gr field recording', 'athens-groundhopper' ); ?></span>
                <span class="hidden sm:inline shrink-0"><?php esc_html_e( 'Athens & Attica, GR', 'athens-groundhopper' ); ?></span>
            </div>

            <div class="relative flex-1">

                <?php if ( $ag_hero_slides ) : ?>

                    <?php
                    /**
                     * Every slide is `absolute inset-0` — including slide 0 —
                     * not just "relative" for the first one. inset-0 sizes a
                     * slide from real offsets against this flex-1 box, which
                     * a flex item with flex-grow always resolves to a
                     * definite pixel height; a nested `h-full` percentage
                     * chain under that same flex item is NOT reliably
                     * definite in the same way and was overflowing past the
                     * hero's own bottom edge on tall slide copy. The content
                     * block below is `absolute inset-0` for the same reason,
                     * instead of `h-full`.
                     */
                    ?>
                    <?php foreach ( $ag_hero_slides as $ag_i => $ag_slide ) : ?>
                        <div class="absolute inset-0 transition-opacity duration-1000 ease-in-out <?php echo 0 === $ag_i ? 'opacity-100' : 'opacity-0 pointer-events-none'; ?>" data-ag-hero-slide<?php echo 0 === $ag_i ? '' : ' aria-hidden="true" inert'; ?>>
                            <div class="absolute inset-0 z-0 overflow-hidden">
                                <?php
                                // ag_hero_img_html() escapes internally.
                                echo ag_hero_img_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                    $ag_slide['image'],
                                    $ag_slide['caption'] ? $ag_slide['caption'] : wp_strip_all_tags( str_replace( '*', '', $ag_slide['headline'] ) ),
                                    0 === $ag_i
                                );
                                ?>
                                <div class="absolute inset-0 bg-concrete-dark/35"></div>
                                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent"></div>
                                <div class="ag-hero-glow absolute inset-0 mix-blend-screen pointer-events-none"></div>
                                <div class="ag-hero-grain absolute inset-0 pointer-events-none"></div>
                            </div>

                            <?php if ( $ag_slide['caption'] && $ag_slide['link'] ) : ?>
                                <a href="<?php echo esc_url( $ag_slide['link'] ); ?>" class="absolute bottom-5 right-4 md:right-6 z-10 text-[11px] font-label uppercase tracking-wide bg-black/50 hover:bg-black/70 px-3 py-1.5 rounded-full transition">
                                    <?php echo esc_html( $ag_slide['caption'] ); ?> &rarr;
                                </a>
                            <?php elseif ( $ag_slide['caption'] ) : ?>
                                <span class="absolute bottom-5 right-4 md:right-6 z-10 text-[11px] font-label uppercase tracking-wide bg-black/50 px-3 py-1.5 rounded-full">
                                    <?php echo esc_html( $ag_slide['caption'] ); ?>
                                </span>
                            <?php endif; ?>

                            <div class="absolute inset-0 z-[1] flex flex-col justify-end max-w-6xl mx-auto px-4 md:px-6 pb-12 md:pb-16">
                                <?php if ( $ag_slide['eyebrow'] ) : ?>
                                    <p class="font-mono text-[11px] md:text-xs uppercase tracking-[0.25em] text-hazard-yellow/90 mb-3 md:mb-4">
                                        <?php echo esc_html( $ag_slide['eyebrow'] ); ?>
                                    </p>
                                <?php endif; ?>

                                <?php if ( $ag_slide['headline'] ) : ?>
                                    <h1 class="font-display text-4xl sm:text-5xl md:text-7xl lg:text-8xl font-bold leading-[0.95] md:leading-[0.92] tracking-tight max-w-4xl">
                                        <?php echo ag_hero_accent_html( $ag_slide['headline'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ag_hero_accent_html() escapes internally. ?>
                                    </h1>
                                <?php endif; ?>

                                <?php if ( $ag_slide['subhead'] ) : ?>
                                    <p class="mt-4 md:mt-5 text-sm md:text-lg text-zinc-300 max-w-xl">
                                        <?php echo esc_html( $ag_slide['subhead'] ); ?>
                                    </p>
                                <?php endif; ?>

                                <?php if ( ( $ag_slide['button1_label'] && $ag_slide['button1_link'] ) || ( $ag_slide['button2_label'] && $ag_slide['button2_link'] ) ) : ?>
                                    <div class="mt-5 md:mt-8 flex flex-wrap gap-3">
                                        <?php if ( $ag_slide['button1_label'] && $ag_slide['button1_link'] ) : ?>
                                            <a href="<?php echo esc_url( $ag_slide['button1_link'] ); ?>" class="ag-btn ag-btn-primary"><?php echo esc_html( $ag_slide['button1_label'] ); ?></a>
                                        <?php endif; ?>
                                        <?php if ( $ag_slide['button2_label'] && $ag_slide['button2_link'] ) : ?>
                                            <a href="<?php echo esc_url( $ag_slide['button2_link'] ); ?>" class="ag-btn ag-btn-outline"><?php echo esc_html( $ag_slide['button2_label'] ); ?></a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if ( count( $ag_hero_slides ) > 1 ) : ?>
                        <?php
                        /**
                         * Slide controls. Each dot is a 24px button (WCAG
                         * 2.5.8 target size) drawing a small 10px mark, and a
                         * pause/play button comes first: the slider
                         * auto-advances, and anything that moves on its own
                         * for more than 5 s must be stoppable (WCAG 2.2.2).
                         * hero-slider.js also never auto-advances when the
                         * visitor's OS asks for reduced motion.
                         */
                        ?>
                        <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1 bg-black/40 rounded-full px-1.5 py-0.5">
                            <button
                                type="button"
                                class="w-6 h-6 inline-flex items-center justify-center bg-transparent border-0 text-white cursor-pointer rounded-full"
                                data-ag-hero-toggle
                                aria-pressed="false"
                                data-label-pause="<?php esc_attr_e( 'Pause slideshow', 'athens-groundhopper' ); ?>"
                                data-label-play="<?php esc_attr_e( 'Play slideshow', 'athens-groundhopper' ); ?>"
                                aria-label="<?php esc_attr_e( 'Pause slideshow', 'athens-groundhopper' ); ?>"
                            >
                                <svg class="ag-icon-pause w-3 h-3 block" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M3 2h3v12H3zM10 2h3v12h-3z"/></svg>
                                <svg class="ag-icon-play w-3 h-3 hidden" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M4 2l10 6-10 6z"/></svg>
                            </button>
                            <?php foreach ( $ag_hero_slides as $ag_i => $ag_slide ) : ?>
                                <button
                                    type="button"
                                    class="group w-6 h-6 inline-flex items-center justify-center bg-transparent border-0 cursor-pointer rounded-full"
                                    data-ag-hero-dot="<?php echo esc_attr( $ag_i ); ?>"
                                    <?php echo 0 === $ag_i ? 'aria-current="true"' : ''; ?>
                                    aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total slides */ __( 'Show slide %1$d of %2$d', 'athens-groundhopper' ), $ag_i + 1, count( $ag_hero_slides ) ) ); ?>"
                                ><span class="block w-2.5 h-2.5 rounded-full transition <?php echo 0 === $ag_i ? 'bg-white' : 'bg-white/40 group-hover:bg-white/70'; ?>" data-ag-hero-dot-mark aria-hidden="true"></span></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php else : ?>

                    <!-- No slides configured yet — graphic (no-photo) version of the same frame. -->
                    <div class="absolute inset-0 bg-gradient-to-br from-concrete-dark via-card-dark to-concrete-dark">
                        <div class="ag-hero-glow absolute inset-0 mix-blend-screen pointer-events-none"></div>
                        <div class="ag-hero-grain absolute inset-0 pointer-events-none"></div>
                    </div>

                    <div class="absolute inset-0 z-[1] flex flex-col justify-end max-w-6xl mx-auto px-4 md:px-6 pb-12 md:pb-16">
                        <h1 class="font-display text-4xl sm:text-5xl md:text-7xl lg:text-8xl font-bold leading-[0.95] md:leading-[0.92] tracking-tight max-w-4xl">
                            <?php esc_html_e( 'Find a match tonight, anywhere in Athens.', 'athens-groundhopper' ); ?>
                        </h1>
                        <p class="mt-4 md:mt-5 text-sm md:text-lg text-zinc-300 max-w-xl">
                            <?php esc_html_e( 'Champions League nights, non-league Sundays, women’s football — one club-neutral guide to every ground, kickoff and terrace in the city.', 'athens-groundhopper' ); ?>
                        </p>
                        <div class="mt-5 md:mt-8 flex flex-wrap gap-3">
                            <a href="#radar" class="ag-btn ag-btn-primary"><?php esc_html_e( 'See this weekend’s matches', 'athens-groundhopper' ); ?></a>
                        </div>
                    </div>

                <?php endif; ?>
            </div>

            <div class="relative z-20 flex justify-between items-center gap-3 font-mono text-[10px] md:text-[11px] uppercase tracking-[0.25em] text-paper-light/75 px-4 md:px-6 py-2.5 border-t border-white/10 bg-black/30">
                <span class="truncate"><?php esc_html_e( 'Shot on every terrace in Attica', 'athens-groundhopper' ); ?></span>
                <span class="hidden sm:inline shrink-0">37.98&deg;N 23.73&deg;E</span>
            </div>

        </section>

        <!-- ============ HOPPING MATCH FINDER ============ -->
        <section class="bg-card-dark text-paper-light border-y-2 border-paper-light">
            <div class="max-w-6xl mx-auto px-4 py-10">
                <h2 class="font-display text-xl uppercase tracking-wide mb-5"><?php esc_html_e( 'Hopping Match Finder', 'athens-groundhopper' ); ?></h2>

                <?php
                /**
                 * Wired to assets/js/match-finder.js: any change here calls
                 * the ag_filter_fixtures AJAX action (functions.php) and
                 * swaps the result into #ag-finder-results just below —
                 * this tool's OWN results grid, separate from Weekend
                 * Radar's map. Filters by calendar MONTH (not a single
                 * day) + area; the six tier pills are independent toggle
                 * buttons (aria-pressed), not a single-select — none
                 * pressed means every tier. Tier values match
                 * ag_fixture_tier()'s return values in functions.php.
                 */
                $ag_month_options = array();
                for ( $ag_m = 0; $ag_m < 6; $ag_m++ ) {
                    $ag_month_dt = current_datetime()->modify( "+{$ag_m} months" );
                    $ag_month_options[ $ag_month_dt->format( 'Y-m' ) ] = wp_date( 'F Y', $ag_month_dt->getTimestamp() );
                }
                ?>
                <div class="flex flex-wrap gap-3 items-center">
                    <label class="sr-only" for="ag-finder-month"><?php esc_html_e( 'Month', 'athens-groundhopper' ); ?></label>
                    <select id="ag-finder-month" class="ag-card px-3 py-2 text-sm bg-concrete-dark border border-white/10 text-paper-light">
                        <option value=""><?php esc_html_e( 'Any month (upcoming)', 'athens-groundhopper' ); ?></option>
                        <?php foreach ( $ag_month_options as $ag_month_val => $ag_month_label ) : ?>
                            <option value="<?php echo esc_attr( $ag_month_val ); ?>"><?php echo esc_html( $ag_month_label ); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="sr-only" for="ag-finder-area"><?php esc_html_e( 'Area', 'athens-groundhopper' ); ?></label>
                    <select id="ag-finder-area" class="ag-card px-3 py-2 text-sm bg-concrete-dark border border-white/10 text-paper-light">
                        <option value=""><?php esc_html_e( 'Any area', 'athens-groundhopper' ); ?></option>
                        <option value="epsa"><?php esc_html_e( 'Athens centre', 'athens-groundhopper' ); ?></option>
                        <option value="epspeir"><?php esc_html_e( 'Piraeus', 'athens-groundhopper' ); ?></option>
                        <option value="epsana"><?php esc_html_e( 'East Attica', 'athens-groundhopper' ); ?></option>
                        <option value="epsda"><?php esc_html_e( 'West Attica', 'athens-groundhopper' ); ?></option>
                    </select>

                    <div class="flex flex-wrap gap-2 ml-auto">
                        <button type="button" data-ag-tier="international" aria-pressed="false" class="ag-pill bg-zinc-800 text-zinc-300 transition hover:opacity-80 outline outline-2 outline-offset-2 outline-transparent"><?php esc_html_e( 'International', 'athens-groundhopper' ); ?></button>
                        <button type="button" data-ag-tier="sl1" aria-pressed="false" class="ag-pill bg-amf-red-deep text-white transition hover:opacity-80 outline outline-2 outline-offset-2 outline-transparent">SL1</button>
                        <button type="button" data-ag-tier="sl2" aria-pressed="false" class="ag-pill bg-amf-red-deep text-white transition hover:opacity-80 outline outline-2 outline-offset-2 outline-transparent">SL2</button>
                        <button type="button" data-ag-tier="gamma-ethniki" aria-pressed="false" class="ag-pill bg-amf-red-deep text-white transition hover:opacity-80 outline outline-2 outline-offset-2 outline-transparent"><?php esc_html_e( '3rd Division', 'athens-groundhopper' ); ?></button>
                        <button type="button" data-ag-tier="non-league" aria-pressed="false" class="ag-pill bg-spray-neon text-black transition hover:opacity-80 outline outline-2 outline-offset-2 outline-transparent"><?php esc_html_e( 'Non-League', 'athens-groundhopper' ); ?></button>
                        <button type="button" data-ag-tier="womens" aria-pressed="false" class="ag-pill bg-wfl-purple text-white transition hover:opacity-80 outline outline-2 outline-offset-2 outline-transparent"><?php esc_html_e( 'Women’s', 'athens-groundhopper' ); ?></button>
                    </div>
                </div>

                <div id="ag-finder-results" class="mt-6">
                <?php
                $ag_finder_query = new WP_Query( ag_upcoming_fixtures_args( array( 'posts_per_page' => 9 ) ) );
                if ( $ag_finder_query->have_posts() ) :
                    ?>
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 auto-rows-fr">
                        <?php
                        while ( $ag_finder_query->have_posts() ) :
                            $ag_finder_query->the_post();
                            get_template_part( 'template-parts/fixture-card', null, array( 'post_id' => get_the_ID() ) );
                        endwhile;
                        ?>
                    </div>
                    <?php
                    wp_reset_postdata();
                else :
                    ?>
                    <p class="text-sm text-zinc-400 border border-dashed border-zinc-700 p-6">
                        <?php esc_html_e( 'No upcoming fixtures yet. Try a different month or area.', 'athens-groundhopper' ); ?>
                    </p>
                <?php
                endif;
                ?>
                </div>
            </div>
        </section>

        <!-- ============ WEEKEND RADAR ============ -->
        <section id="radar" class="bg-concrete-dark text-paper-light">
            <div class="max-w-6xl mx-auto px-4 py-14">
                <?php $ag_weekend = ag_upcoming_weekend_range(); ?>
                <div class="flex items-end justify-between flex-wrap gap-3 mb-6">
                    <div>
                        <h2 class="font-display text-2xl md:text-3xl font-bold"><?php esc_html_e( 'Weekend Radar', 'athens-groundhopper' ); ?></h2>
                        <p class="text-xs text-zinc-400 mt-1">
                            <?php echo esc_html( ag_weekend_label( $ag_weekend ) ); ?> &middot; <?php esc_html_e( 'grounds hosting a match this weekend', 'athens-groundhopper' ); ?>
                        </p>
                    </div>
                    <?php
                    /**
                     * Day toggle — both pressed by default (the whole
                     * weekend). Wired to assets/js/radar-map.js, which calls
                     * the ag_radar_map AJAX action (functions.php) and
                     * re-renders the Leaflet pins in #ag-radar-map below.
                     */
                    ?>
                    <div class="flex gap-2">
                        <button type="button" data-ag-day="saturday" aria-pressed="true" class="ag-pill bg-hazard-yellow text-black transition hover:opacity-80 outline outline-2 outline-offset-2 outline-white"><?php esc_html_e( 'Saturday', 'athens-groundhopper' ); ?></button>
                        <button type="button" data-ag-day="sunday" aria-pressed="true" class="ag-pill bg-hazard-yellow text-black transition hover:opacity-80 outline outline-2 outline-offset-2 outline-white"><?php esc_html_e( 'Sunday', 'athens-groundhopper' ); ?></button>
                    </div>
                </div>

                <div id="ag-radar-map" class="h-[420px] md:h-[480px] border-2 border-zinc-700"></div>
                <p id="ag-radar-unmapped-note" class="hidden text-xs text-zinc-400 mt-3"></p>
            </div>
        </section>

        <!-- ============ TICKETS & LAW ============ -->
        <section id="ticket-rules" class="bg-paper-light text-black border-y-2 border-black">
            <div class="max-w-6xl mx-auto px-4 py-14">
                <h2 class="font-display text-2xl md:text-3xl font-bold mb-8"><?php esc_html_e( 'Tickets & Law — survival notes', 'athens-groundhopper' ); ?></h2>
                <div class="grid gap-6 md:grid-cols-3">

                    <div class="ag-card bg-white border border-black p-5">
                        <h3 class="font-display text-sm uppercase tracking-wide text-amf-red-deep mb-2"><?php esc_html_e( 'Bring ID', 'athens-groundhopper' ); ?></h3>
                        <p class="text-sm text-zinc-700">
                            <?php esc_html_e( 'Greek clubs commonly require a valid photo ID at the gate for away and neutral supporters. Carry a passport or EU ID card, not just a photo of one.', 'athens-groundhopper' ); ?>
                        </p>
                    </div>

                    <div class="ag-card bg-white border border-black p-5">
                        <h3 class="font-display text-sm uppercase tracking-wide text-amf-red-deep mb-2"><?php esc_html_e( 'Keep it neutral on transit', 'athens-groundhopper' ); ?></h3>
                        <p class="text-sm text-zinc-700">
                            <?php esc_html_e( 'Leave colours out of sight on the metro, bus and tram around derby fixtures. This is a practical safety note, not a style choice.', 'athens-groundhopper' ); ?>
                        </p>
                    </div>

                    <div class="ag-card bg-white border border-black p-5">
                        <h3 class="font-display text-sm uppercase tracking-wide text-amf-red-deep mb-2"><?php esc_html_e( 'Respect the ground', 'athens-groundhopper' ); ?></h3>
                        <p class="text-sm text-zinc-700">
                            <?php esc_html_e( 'Amateur grounds sit inside residential neighbourhoods. Keep noise, parking and matchday behaviour considerate — these clubs depend on local goodwill.', 'athens-groundhopper' ); ?>
                        </p>
                    </div>

                </div>
            </div>
        </section>

        <?php get_template_part( 'template-parts/newsletter' ); ?>

    </main>

<?php get_footer(); ?>