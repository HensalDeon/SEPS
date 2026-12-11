# SEPS — project instructions

WordPress build of the SEPS website from Figma, delivered page by page.
See README.md for setup, structure and deployment.

## Layout rule: every section must respect `--edge` (mandatory)

Content must line up with the header on every screen width, including
wider than the 1920px design.

- **Contained sections:** put content inside `.container` (max 1620px). Nothing else is needed.
- **Full-bleed sections** (background or photo runs to the screen edge): keep the background full-bleed, but pad or position content with `var(--edge)`, never `var(--gutter)` or fixed px/vw from the screen edge.
  - Text in a full-bleed half: `padding-inline-start: var(--edge);`
  - Decorative shapes near the edge: `left/right: var(--edge)` or `calc(var(--edge) ± …)`.
  - Elements that touch the screen edge at 1920 (e.g. domes): `right: calc(var(--edge) - var(--gutter));`
  - A composition that only works at design width: cap the section with `max-width: 120rem; margin-inline: auto;`.
  - Cap decorative shapes at their design size (e.g. `width: min(43%, 51.875rem)`).
- `--edge` (in `abstracts/_tokens.scss`) uses `cqi` and is only valid **inside `.site-main`**. In the header or footer, use the %-based equivalent: `max(var(--gutter), (100% - var(--container-max)) / 2)`.
- **Verify every new page at 390, 768, 1280, 1440, 1920 and 2560px.** At 2560, every section must start on the same line as the header logo.

## Other conventions

- **Field groups:** SCF field groups are registered in code (`inc/scf/`), with stable keys `field_seps_{prefix}_{name}`. One Group field per section, passed to `template-parts/sections/*.php` as `$args`.
- **Header dropdowns (design v2, Dec 2026).** The primary menu matches the school's current site: Home, About Us, Academics, CBSE, Admission, News and Events, Career, Contact. Dropdowns are sorted under small headings (9 Dec 2026): a menu item with the URL "#" is a heading over its links and starts a new column, unless its "Same column as the heading above" field (`stack`) is ticked. Dropdowns without headings (Academics, CBSE, Career) flow their links into up to three columns (four per column). Menu item Description = grey line; a link under a link shows indented (↳). Each top-level item can have a photo card (SCF fields on menu items, `inc/scf/fields-menu.php`). Rendered by `seps_primary_nav()` in `inc/navigation.php`; behaviour in `navigation.js`.
- **Registration (9 Dec 2026).** Every "Register Now" / "Apply Now" button opens the school's ETH Digital Campus portal (https://seps.ethdigitalcampus.com/RegistrationPortal?dbConnVar=SEPS, new tab; seeder constant `REGISTRATION_URL`). The site's Register Now page, registration form and Registration Submitted page were removed; the seeder trashes/deletes them on existing sites.
- **Pages.** Most sitemap sub-items (e.g. About → Leadership) are sections on the parent page, linked from the dropdowns by Section ID. Exceptions: News & Events has two child pages (Love for the UAE, Activity Reports), About has two (About Our Principal, About Our Vice Principal: the full messages behind "Read Full Profile", in the "Full message (letter)" section), and the forms' thank-you pages. All News, Photo Gallery and Gallery Album were removed from the design (Dec 2026): there is no posts page; articles link back to News & Events (Site Settings → News articles → News page). Child pages show a breadcrumb in the Page Hero automatically.
- **Inner pages use the section builder** (`inc/scf/fields-page-sections.php`, flexible content `page_sections`, keys `field_seps_ps_{layout}_{name}`). For each new page design, reuse existing section types first; add new layouts only for genuinely new sections (see README "Building inner pages"). Use `wp_unique_id()` for heading IDs.
- **Seeder:** each page gets its own `wp seps seed` step. Users run `--only=<steps>` on existing sites, because re-seeding overwrites edits.
- **Content model:** post types and taxonomies go in the `seps-core` plugin, not the theme.
- **Escaping:** template tags in `inc/template-tags.php` return fully escaped HTML.
- **CSS:** BEM, design tokens as custom properties, mobile-first `mq()` mixin. The nav breakpoint is 1440px; keep `$breakpoints.nav` and `navigation.js` in sync.
- **Build and lint:** after SCSS/JS changes, run `npm run build` and `npm run lint` in `wp-content/themes/seps`.
- **Repo location (11 Dec 2026):** the Git repo is the LocalWP site root (`~/Local Sites/seps/app/public`). Edit the theme and plugin in place; there is no sync step. `.gitignore` is an allowlist (project files, `themes/seps`, `plugins/seps-core`), so WordPress core, uploads, other plugins and `wp-config.php` stay out of Git. `.wpe-push-ignore` keeps `.git`, `node_modules`, `assets/src` and the docs off WP Engine; add new development-only files to it.
- **Never symlink into Local:** WP Engine push doesn't follow symlinks.
- **Pushing from Local:** always untick the red "Will be deleted" rows (WP Engine's `advanced-cache.php`, favicons). Keep Local and WP Engine on the same PHP and plugin versions, and push plugin folders with "all files" (a partial push of CF7 crashed staging).
