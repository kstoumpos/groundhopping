<footer class="bg-concrete-dark border-t-2 border-paper-light">
    <div class="max-w-6xl mx-auto px-4 py-10 grid gap-8 md:grid-cols-3">

        <div>
            <?php if ( has_custom_logo() ) : ?>
                <div class="flex items-center [&_img]:max-h-[128px] md:[&_img]:max-h-[160px] [&_img]:max-w-[260px] md:[&_img]:max-w-[320px] [&_img]:w-auto [&_img]:h-auto [&_img]:object-contain">
                    <?php the_custom_logo(); ?>
                </div>
            <?php else : ?>
                <!-- Fallback until a logo is set in Appearance → Customize → Site Identity.
                     font-crest: matches the fallback badge used in header.php. -->
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="bg-amf-red-deep text-white font-crest px-2.5 py-1 text-base border-2 border-white shadow-[3px_3px_0px_#fff] -rotate-1 inline-block transition hover:opacity-90">
                    GROUNDHOPPING<span class="text-hazard-yellow">.GR</span>
                </a>
            <?php endif; ?>
            <p class="mt-3 text-sm text-zinc-400 max-w-xs">
                <?php esc_html_e( 'An independent, club-neutral guide to Champions League nights, non-league Sundays and women’s football across Athens & Attica.', 'athens-groundhopper' ); ?>
            </p>
        </div>

        <div>
            <h2 class="font-display text-sm uppercase tracking-widest text-paper-light mb-3"><?php esc_html_e( 'Guide', 'athens-groundhopper' ); ?></h2>
            <ul class="list-none p-0 m-0 space-y-1.5 text-sm text-zinc-400">
                <li><a href="<?php echo esc_url( home_url( '/#radar' ) ); ?>" class="text-zinc-400 no-underline hover:text-spray-neon transition"><?php esc_html_e( 'Weekend Radar', 'athens-groundhopper' ); ?></a></li>
                <li><a href="<?php echo esc_url( home_url( '/#ticket-rules' ) ); ?>" class="text-zinc-400 no-underline hover:text-spray-neon transition"><?php esc_html_e( 'Tickets & Law', 'athens-groundhopper' ); ?></a></li>
                <li><a href="<?php echo esc_url( home_url( '/grounds/' ) ); ?>" class="text-zinc-400 no-underline hover:text-spray-neon transition"><?php esc_html_e( 'All Grounds', 'athens-groundhopper' ); ?></a></li>
                <li><a href="<?php echo esc_url( home_url( '/clubs/' ) ); ?>" class="text-zinc-400 no-underline hover:text-spray-neon transition"><?php esc_html_e( 'All Clubs', 'athens-groundhopper' ); ?></a></li>
                <li><a href="<?php echo esc_url( ag_blog_page_url() ); ?>" class="text-zinc-400 no-underline hover:text-spray-neon transition"><?php esc_html_e( 'Blog', 'athens-groundhopper' ); ?></a></li>
                <li><a href="<?php echo esc_url( ag_contact_page_url() ); ?>" class="text-zinc-400 no-underline hover:text-spray-neon transition"><?php esc_html_e( 'Contact', 'athens-groundhopper' ); ?></a></li>
            </ul>
        </div>

        <?php if ( ag_social_links() ) : ?>
        <div>
            <h2 class="font-display text-sm uppercase tracking-widest text-paper-light mb-3"><?php esc_html_e( 'Follow us', 'athens-groundhopper' ); ?></h2>
            <p class="text-sm text-zinc-400 mb-4 max-w-xs"><?php esc_html_e( 'Matchday photos, weekend picks and news from the grounds.', 'athens-groundhopper' ); ?></p>
            <?php ag_social_icons( array( 'labels' => true ) ); ?>
        </div>
        <?php endif; ?>

    </div>

    <div class="border-t border-zinc-800">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap justify-between items-center gap-2 text-[11px] text-zinc-400 uppercase tracking-wider">
            <span>&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> Groundhopping.gr — <?php esc_html_e( 'against modern football', 'athens-groundhopper' ); ?></span>
            <nav aria-label="<?php esc_attr_e( 'Legal pages', 'athens-groundhopper' ); ?>"><?php ag_legal_links(); ?></nav>
            <?php ag_language_switcher( 'font-label', true ); ?>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>