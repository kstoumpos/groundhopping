/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './*.php',
    './template-parts/**/*.php',
    './inc/**/*.php', // inc/i18n.php renders the language switcher markup
    './assets/js/**/*.js', // match-finder.js toggles classes at runtime; scan it so those utilities actually get compiled
  ],
  theme: {
    // extend (not override) as of the homepage redesign: the new design
    // leans on Tailwind's own zinc/purple/black/white, so we stopped
    // replacing the whole palette. Custom keys below are a MIX of the
    // current hazard-tape/concrete tokens (header, footer, homepage) and
    // a couple of leftover tokens still referenced on grounds / campaign
    // detail pages, not yet redesigned.
    extend: {
      colors: {
        // Logo palette (Nov 2026 refresh #2 — resampled directly from the
        // new "ultras badge" crest: a near-black navy background, a
        // distressed parchment-cream ring, a vivid flame-orange flare and
        // an emerald green double stripe. Same token names as before, so
        // every template keeps working unchanged — only the hex values
        // moved, closer to the actual badge than the previous refresh.
        'amf-red': '#e8511e',
        // Accessibility (Dec 2026): a deeper cut of the same flame orange for
        // anything that carries white text, or orange text on white/cream.
        // #e8511e only reaches 3.7:1 against white; this reaches 5.1:1
        // (WCAG AA). Plain amf-red stays for large display text, borders
        // and bars on the navy, where it already passes.
        'amf-red-deep': '#c4420f',
        'hazard-yellow': '#f4883f',
        'spray-neon': '#00a862',
        'wfl-purple': '#9333ea', // was #a855f7 (3.96:1 under white text); now 5.4:1
        'concrete-dark': '#0a2440',
        'card-dark': '#123355',
        'paper-light': '#f3e2c8',

        // Unused by any current template; kept for a future status-badge
        // pattern (e.g. a "live now" indicator distinct from amf-red).
        'status-live': '#ff2e7e',
        'status-postponed': '#8a8378',
      },
      fontFamily: {
        // Homepage / header / footer:
        // Second family in each stack = Greek fallback (the first has no
        // Greek glyphs); loaded in ag_enqueue_fonts() in functions.php.
        display: ['"Chakra Petch"', 'Tektur', 'sans-serif'],
        mono: ['"IBM Plex Mono"', '"Noto Sans Mono"', 'monospace'],
        tag: ['"Permanent Marker"', 'Tektur', 'cursive'],
        // The crest badge's own ring lettering — a heavy vintage slab
        // (flared serif feet on straight strokes). Reserved for the few
        // spots that ARE the badge's voice (the ticker, the text-logo
        // fallback) rather than swapped in site-wide, so it reads as a
        // deliberate echo of the mark, not a full typeface change.
        crest: ['"Alfa Slab One"', '"Roboto Slab"', 'serif'],
        // Still used on grounds / campaign detail pages, not yet redesigned:
        label: ['Oswald', '"Sofia Sans Extra Condensed"', 'Arial Narrow', 'system-ui', 'sans-serif'],
        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
      },
      borderRadius: {
        none: '0px',
        sm: '4px',
        DEFAULT: '4px',
        full: '9999px',
      },
      fontSize: {
        // Original named type scale — still used on grounds / campaign
        // detail pages. The homepage now uses Tailwind's own text-xs …
        // text-6xl scale directly instead (see front-page.html), so
        // nothing new was added here for it.
        caption: ['12px', { lineHeight: '16px', fontWeight: '500' }],
        'body-sm': ['13px', { lineHeight: '18px' }],
        body: ['15px', { lineHeight: '22px' }],
        'body-lg': ['17px', { lineHeight: '26px' }],
        'label-sm': ['12px', { lineHeight: '14px', letterSpacing: '0.6px', fontWeight: '600' }],
        'label-lg': ['15px', { lineHeight: '18px', letterSpacing: '0.5px', fontWeight: '600' }],
        h3: ['20px', { lineHeight: '24px', fontWeight: '600' }],
        h2: ['28px', { lineHeight: '30px' }],
        h1: ['40px', { lineHeight: '40px' }],
        hero: ['56px', { lineHeight: '0.98', letterSpacing: '-0.5px' }],
      },
      keyframes: {
        marquee: {
          '0%': { transform: 'translateX(0%)' },
          '100%': { transform: 'translateX(-50%)' },
        },
      },
      animation: {
        // The ticker's track is rendered TWICE back to back (see
        // parts/header.html) and scrolled exactly -50%, so it loops with
        // no visible seam.
        marquee: 'marquee 28s linear infinite',
      },
    },
  },
  // Tailwind's preflight reset fights with WordPress core block CSS
  // (buttons, lists) in the block editor context; theme.json + this
  // theme's few core-block style overrides already handle that baseline,
  // so we turn preflight off rather than fight two resets.
  corePlugins: {
    preflight: false,
  },
  plugins: [],
};
