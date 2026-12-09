# Theme translations (EN → EL)

- `athens-groundhopper.pot` — every translatable string in the theme (template).
- `el.po` — Greek translations (edit this).
- `el.mo` — compiled file WordPress actually reads. **Recompile after every edit to el.po.**

TranslatePress shows Greek pages under `/el/` and switches the WordPress
locale to `el`, which makes WordPress load `el.mo` for this theme.

## Editing a translation

Easiest: open `el.po` in [Poedit](https://poedit.net/), change the text, save —
Poedit writes `el.mo` automatically.

Command line alternative: `msgfmt languages/el.po -o languages/el.mo`

## Adding new strings

Wrap new visible text in `__( 'Text', 'athens-groundhopper' )` /
`esc_html_e( 'Text', 'athens-groundhopper' )`, then in Poedit use
*Catalog → Update from POT/source code* (or `wp i18n make-pot . languages/athens-groundhopper.pot`)
and translate the new entries.

Text typed into WordPress itself (post content, ground notes, customised hero
copy) isn't in these files — translate it on the Greek page with
TranslatePress → *Translate Site*.
