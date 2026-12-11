# SEPS website

WordPress build of the Sunrise English Private School redesign
([Figma](https://www.figma.com/design/ujP9xOuLv54gf5NguY2eud/SEPS-Website-Redesign)).

**Phase 1:** global header and footer, and the home page.

## What's in the repo

```
wp-content/
├── themes/seps/            Custom classic theme (presentation only)
│   ├── inc/                Setup, assets, navigation, template tags
│   │   └── scf/            Secure Custom Fields: options page + field groups (code-registered)
│   ├── template-parts/
│   │   ├── header/         Top bar, masthead (logo, nav, CTA, mobile drawer)
│   │   ├── footer/         Footer
│   │   └── sections/       One file per home page section
│   ├── assets/src/         SCSS (BEM, tokens) and JS (ES modules)
│   └── assets/dist/        Compiled CSS/JS. Committed, so the theme runs without a build.
└── plugins/seps-core/      Content model: Testimonials + FAQs post types, their fields,
                            and the `wp seps seed` command
```

The post types live in a plugin so that content survives a future theme change.

## Local setup (LocalWP)

1. In LocalWP, create a site (e.g. **seps**, preferred setup) on the **same PHP version as WP Engine** (currently 8.4).
2. Put the repo in the site root. The repo *is* `app/public`: its `.gitignore` only tracks the project files, `wp-content/themes/seps` and `wp-content/plugins/seps-core`, so it sits alongside WordPress core:

   ```bash
   cd ~/Local\ Sites/seps/app/public
   git init -b main
   git remote add origin git@github-eightysix:HensalDeon/SEPS.git
   git fetch origin
   git reset --hard origin/main   # overwrites wp-content/themes/seps and plugins/seps-core
   git branch -u origin/main
   cd wp-content/themes/seps && npm install && npm run build
   ```

3. In LocalWP, click **Open site shell** and run:

   ```bash
   wp plugin install secure-custom-fields contact-form-7 flamingo --activate
   wp theme activate seps
   wp plugin activate seps-core
   wp seps seed
   ```

`wp seps seed` fills a fresh site with the Figma content: the pages from the sitemap, all six menus (with the header dropdowns), Site Settings, the home page sections, news posts, testimonials, FAQs, staff and every page's sections, plus the images (with alt text). Seeded items are updated in place, never duplicated.

**Updating an existing site to the December 2026 design** (dropdowns, new sections and pages) without touching testimonials, FAQs, staff or the Careers page:

```bash
wp seps seed --only=pages,reading,settings,posts,menus,home,about,leader-pages,academics,admissions,student-life,news-events,reports,love-for-uae,contact,resources,careers-application,legal,confirmations
```

Buttons and cards link to the school's real documents. The CBSE disclosure PDFs ship with the plugin (`seps-core/demo/documents`). The other documents (policies, achievements, handbook, reports, blogs, forms, about 200 MB) are **downloaded from seps-auh.com** into the Media Library the first time the `menus`, `about`, `admissions`, `student-life`, `news-events`, `reports`, `love-for-uae` and `resources` steps run. These steps need an internet connection and take a few minutes the first time. If a download fails, the seeder warns and links to the file on seps-auh.com instead.

> **Re-running overwrites edits** to seeded items (Home sections, menus, Site Settings…). On an existing site, run only the steps you need, e.g. `wp seps seed --only=staff,about`. Run `wp help seps seed` for the list of steps.

**Day to day:** edit the theme and plugin directly in the Local site (they are the repo), then commit and push. Run `npm run build` after changing SCSS or JS.

> Don't symlink the theme or plugin into Local. LocalWP's *Push to WP Engine* doesn't follow symlinks, so the theme never reaches the server and the site loads blank.

> `.wpe-push-ignore` (site root) stops *Push to WP Engine* from uploading `.git`, `node_modules`, `assets/src`, `package.json` and the docs. Add any new development-only file to it.

## Deploying to WP Engine (from LocalWP)

1. `npm run build` in `wp-content/themes/seps` if styles or scripts changed.
2. In LocalWP: **Push** → *an existing site* → **SEPS** → **Staging**.
   - **Code changes only:** Files → *Select files* → tick `themes/seps` and `plugins/seps-core`. Leave **Database unticked** so content edited on staging isn't overwritten.
   - **First deploy, or a deliberate content reset:** All files + Database.
   - ⚠️ **Always untick every red "Will be deleted" row** before pushing. Those are WP Engine's own files that don't exist in Local (`wp-content/advanced-cache.php`, favicons). Deleting `advanced-cache.php` disables WP Engine's cache integration.
   - ⚠️ **Plugins (e.g. Contact Form 7, Flamingo, SCF):** keep them on the **same version in Local and on staging**, and push a plugin folder with **"all files"**, never "only newer files". A partial push mixes two versions of the plugin and crashes the site (it happened with CF7: Local 6.1.4 on PHP 8.2 vs staging 6.2.6 on PHP 8.4). If a plugin crashes staging, deactivate it in the WP Engine portal (**Plugins and themes**), then re-push the whole folder. Don't *delete* Contact Form 7 in wp-admin: its uninstall removes the saved forms.
3. In the WP Engine portal: **Cache → Clear all caches**.

The sync script excludes development files (`node_modules`, SCSS/JS sources, build configs), so only what the site needs goes to the server.

## Where content is managed

Everything on the home page is editable. Nothing is hard-coded in templates.

| What | Where in wp-admin |
|---|---|
| Logo | Appearance → Customize → Site Identity |
| School name / "Abu Dhabi" line | Settings → General (Site Title / Tagline) |
| Email, phone, address, social links, header CTA, footer heading, subscribe text, footer photo, copyright | **Site Settings** (sidebar) |
| Header navigation and dropdowns | Appearance → Menus → *Header: Primary navigation* (the school's current menu: Home, About Us, Academics, CBSE, Admission, News and Events, Career, Contact). To sort a dropdown under small headings (as in About Us, Admission, News and Events), add a **Custom Link** with the URL `#` (the heading, e.g. *Documents (PDF)*) and put its links under it. Each heading starts a new column; tick **Same column as the heading above** on a heading to stack it under the previous one (e.g. *Resources* under *Student Life*). Without headings, a page's links flow into up to three columns (four links per column). A link placed under another link shows indented (↳), e.g. *Parents Council Framework* under *SEPS Parent School Contract*. A link's grey second line is its **Description** (enable it under *Screen Options*). Links to other websites set to open in a new tab get a ↗. Each top-level item has a **feature card** (photo, heading, text, button and its colour) under *Dropdown options* in its menu item settings; leave the heading empty for no card. |
| Top bar links | Appearance → Menus → *Header: Top bar links* |
| Footer columns | Appearance → Menus → *Footer: Column 1/2/3*. **The menu name is the column heading.** |
| Privacy / Terms links | Appearance → Menus → *Footer: Legal links* |
| Home page sections | Pages → Home. One tab per section, each with a *Show this section* toggle. |
| Inner pages (About, Academics and future pages) | Pages → *page* → **Sections**. Add, remove and drag to reorder (new in Dec 2026: Text + highlight cards (Alumni), Photo grid, Confirmation, Principal / Vice Principal message (the Home blocks, for any page), Profile (photo + long message with *Read more* and expandable details), Full message (letter: heading and highlighted quote beside the message, with a sign-off, e.g. About Our Principal); plus options: Latest posts *Hand-picked cards* (e.g. student blog PDFs instead of posts), Info Cards *Cards per row* and a second button, Documents *Download tiles*, Cards *Card style*, *Filter tabs* and *List of all cards*, Message *White* / *Quote, photo, text*, Facilities strip, Image + Text Blocks button, Text *On this page*): Page Hero, Image + Text Blocks, Values & Guidelines, Message, Team, Highlights & Focus Areas, Badge Accordion, Timetable, Documents, Requirements, Info Cards, Text + Image, Notice + Checklist, FAQs, Cards (carousel or grid), Latest posts, Enquiry form, Map, Photo + stacked cards, Photo + accordion panel, Facilities (photo grid), Text. The Page Hero heading can have a line break; the hero also has an optional note line, decoration (and its height), "Keep in view" (photo crop focus), a second (white) button and a *Wide text, narrow photo* layout. Text + Image photos can sit left or right, fill the text height, be a circle (three sizes) or a document preview (with a full-screen link), with an optional rounded corner and decorations. Every section has an optional **Section ID** so links can jump to it (e.g. `/academics/#mandatory-disclosure`). |
| Privacy Policy / Terms & Conditions | Pages → *Privacy Policy* / *Terms & Conditions* → **Sections**: a text-only Page Hero (title band; leave the hero image empty) and a *Text* section with the policy. Update the *Last updated* note in the hero when the text changes. |
| Staff (Principals, Leadership Team) | **Staff** (sidebar). Photo = Featured image, *Position* field, *Team*, and *Order* to sort. Shown by the Team section. |
| Testimonials | **Testimonials** (sidebar). The home page shows the latest 6 unless specific ones are picked. |
| FAQs | **FAQs** (sidebar). Ordered by *Order*; can be hand-picked per page. |
| Forms (Contact, Careers Application) | **Contact → Contact Forms** → *Contact page enquiry*, *Careers application* (Contact Form 7). Registration is not a form on this site: every *Register Now* / *Apply Now* button links to the school's online registration portal (ETH Digital Campus); change the header one in Site Settings and the others where they appear (menus, Home, About, Admissions). *Form* tab: fields and dropdown options (keep the theme's markup and classes). *Mail* tab: who receives enquiries (To, Cc, Bcc via *Additional headers*), the email subject and text; *Mail (2)* can send parents an automatic reply. *Messages* tab: the texts shown after sending. The form shown on a page is picked in its Form section (*Compact* with a photo, or *Full width* for long forms in steps). |
| Form submissions | **Flamingo → Inbound Messages** keeps a copy of every submission (requires the Flamingo plugin). Uploaded CVs and cover letters are attached to the email only; Flamingo does not keep files. |
| News | Posts, in categories (Academics, Events, National Identity, Sports, Community, Kindergarten, Library). The newest appear on Home (Latest News) and News & Events; each opens the article page. There is no list of all news (removed in the design): "View All News" and the article breadcrumb lead to the page chosen in **Site Settings → News articles → News page** (News & Events), where the sidebar box is also edited. |
| Announcement bar (Home) | Pages → Home → *Announcement* tab: text, link and the *Show this section* toggle. Visitors can close it; a changed text or link shows again. |
| Principal’s / Vice Principal’s full message | Pages → About → *Principal’s Message* / *Vice Principal’s Message* (a Page Hero and a Text section). The *Read Full Profile* buttons on Home (Principal / Vice Principal tabs) and About (their sections) link here. |
| Thank-you pages | Pages → *Enquiry Sent*, *Application Submitted* (a Confirmation section). Each form opens its page after sending, set in Contact → Contact Forms → form → **Additional Settings**: `seps_redirect: /enquiry-sent/`. A form can also have `seps_reference: SEPS`, which gives every submission a reference number (e.g. SEPS-2027-00042) for the page and emails (`{reference}`, `[seps-reference]`). |

## Front-end build

Requires Node 20+.

```bash
cd wp-content/themes/seps
npm install
npm run dev     # watch SCSS + JS with source maps
npm run build   # production build → assets/dist (commit the result)
npm run lint    # stylelint (SCSS) + eslint (JS)
```

- **CSS:** Sass → Autoprefixer. Design tokens are CSS custom properties (`abstracts/_tokens.scss`). Type and spacing scale fluidly from 375px to the 1920px Figma frame.
- **JS:** esbuild bundle, loaded with `defer`. Everything is progressive enhancement: the page works without JS (`no-js` fallback for the mobile nav).
- **Font:** Outfit, self-hosted variable WOFF2. There are no requests to Google.

## PHP standards

The code follows the WordPress Coding Standards. To lint (Composer required):

```bash
composer install   # also installs WordPress stubs, which removes IDE "unknown function" warnings
composer lint
```

## Building inner pages (section builder)

Every page except Home is built from **Page Sections** (`inc/scf/fields-page-sections.php`). Each section type is a template in `template-parts/sections/` that receives its data as `$args`, the same contract the home page uses.

News & Events is a normal section-builder page; there is no posts page (Settings → Reading → Posts page is empty). Articles use `single.php`. If a posts page is set again, `home.php` shows its sections, then category tabs, the featured (sticky) story and the paginated list of posts (`template-parts/post-list.php`); category archives and search use the same list.

To add a section type for a new design:

1. Add its layout to `page_section_layouts()` and its template slug to `page_section_templates()`. Keys follow `field_seps_ps_{layout}_{name}` and must never change once content exists.
2. Create `template-parts/sections/{slug}.php`. Use `wp_unique_id()` for heading IDs, since sections can repeat on a page.
3. Create `assets/src/scss/sections/_{slug}.scss`, add it to `main.scss`, and follow the `--edge` rule below.
4. Add demo content for the page to `wp seps seed` as a new step.

Reuse existing section types whenever a design repeats one.

## Layout rule for new pages: `--edge`

Every section must line up with the header at every screen width, including wider than the 1920px design.

- **Contained content:** use `.container` (max 1620px).
- **Full-bleed sections** (background or photo to the screen edge): keep the background full-bleed, but pad or position the content with **`var(--edge)`**, the distance from the screen edge to the container edge. Never use `--gutter` or fixed values measured from the screen edge.
  - Text in a full-bleed half: `padding-inline-start: var(--edge);`
  - Decorative shapes: `left/right: var(--edge)` or `calc(var(--edge) ± …)`
  - Compositions that only work at design width: `max-width: 120rem; margin-inline: auto;`
- `--edge` only works inside `<main>`. In the header or footer, use `max(var(--gutter), (100% - var(--container-max)) / 2)`.
- **Check new pages at 390, 768, 1280, 1440, 1920 and 2560px.** At 2560, every section should start on the same line as the header logo.

## Responsive behaviour

The Figma file has desktop frames only. Responsive layouts follow the design's structure:

- **Header:** inline navigation from 1440px. Below that, an off-canvas drawer with focus trap, Escape to close, and the utility links and socials included. The top bar collapses to email and phone on mobile.
- **Sections:** multi-column layouts step down to 2 columns, then 1. Decorative shapes scale with the viewport.
- **Highlights strip:** a static row at 1536px+. Below that, an infinite marquee that pauses on hover and stays static for users who prefer reduced motion.
- **Testimonials:** the photo dome bleeds into the FAQ section on desktop, as designed. Below 1280px it sits in normal flow. The carousel shows 2 cards per view, or 1 on mobile.
- **Footer:** the decorative photo shows at 1536px+. Menus reflow to 2 columns, then 1.

## Deliberate additions beyond the Figma

- **Accessibility:** skip link, visible focus rings, `aria-current`, screen-reader context on repeated buttons ("Apply Now: Kindergarten"), and alt text on every image.
- **SEO:** FAQPage structured data (JSON-LD) on the FAQ section.

## Open items for the client / TL

See [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md) (logo, social and portal URLs, testimonial and FAQ copy, newsletter integration).

Each sitemap entry is a **single page**: its sub-items (e.g. About → Vision & Mission, Leadership) are sections on that page, not separate pages. Pages not yet designed exist as empty placeholders, ready for the next phases.

## Forms (Contact Form 7)

The site's forms are Contact Form 7 forms styled by the theme
(`template-parts/sections/contact-form.php`, `_enquiry.scss`): the Contact
page enquiry and the **Careers
application** (Careers Application, with CV and cover letter uploads). The
footer's **Subscribe** box is a third, small form (*Footer subscribe
(newsletter)*: an email field and *Subscribe Now*; chosen in Site Settings →
Footer, styled in `layout/_footer.scss`). Each sign-up is emailed to the
school and kept in Flamingo; there is no mailing-list service. The
seeder creates them with the design's fields and sends them to the *Email* in
Site Settings; after that, edit them in **Contact → Contact Forms**.

- **Keep the markup** when editing the *Form* tab: each field sits in
  `<div class="enquiry__field">` with `class:enquiry__control` on the tag, so
  it matches the design. Add new fields by copying an existing block. Long
  forms group fields in numbered steps (`enquiry__step`, `enquiry__grid`);
  radio groups are `<fieldset class="enquiry__field enquiry__field--choice">`.
- **Conditionally required fields:** the option `required-if:<field>:<value>`
  makes a field required only when another field has that value, e.g.
  `[text subject required-if:job-type:Academic]` (the theme validates it).
- **Repeatable groups:** a form can hold extra copies of a group of fields
  that appear on a button (`data-repeat`, see `form-extras.js`).
- **CF7 loads only where a form is shown** (the theme turns off its
  site-wide script and stylesheet and its automatic `<p>` tags). With the
  footer subscribe form, that is every page.
- **Spam:** connect Cloudflare Turnstile or reCAPTCHA in Contact → Integration.
- **Saved copies:** with Flamingo active, every submission is listed under
  Flamingo → Inbound Messages, so nothing is lost if an email fails.

### Email delivery

The form's **From** address (Contact → Contact Forms → *Mail* tab) must be a
real address on the site's own domain; CF7 does not accept mail-tags such as
`[_site_domain]` inside it. The seeder sets it to `wordpress@<this site's
domain>`, so after pushing to another environment, update it there:

| Environment | From |
|---|---|
| LocalWP | `[_site_title] <wordpress@seps.local>` |
| WP Engine staging | `[_site_title] <wordpress@seps.wpenginepowered.com>` |
| Live (with SMTP) | the school mailbox used by the SMTP plugin, e.g. `[_site_title] <website@seps-auh.com>` |

- **LocalWP:** emails are caught by Mailpit (Local → site → *Tools* → Mailpit).
- **WP Engine:** sends via its own mail service. For reliable delivery to a
  school mailbox, set up an SMTP plugin (e.g. WP Mail SMTP with the school's
  Google Workspace / Microsoft 365 account).
