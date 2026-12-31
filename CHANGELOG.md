# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Security
- Build tooling: `minimatch` 11.0.31 (from Dependabot #212, which no longer applied after #211 changed the same overrides).
- Dependency security releases: `nesbot/carbon` 3.17.0 (GHSA-5cvh-686p-h46c, GHSA-3hfg-7jjg-93f8), `egulias/email-validator` 4.0.7, `league/commonmark` 2.13.1, `masterminds/html5` 2.15.1 and `nette/utils` 4.1.7, for advisories published since 23 December (three high) that failed the Security workflow on `main` and so blocked every deploy.
- Base images PHP 8.3.37 and Node 26.15.1; dodopayments/client 6.40.0, PhpSpreadsheet 5.13.0, Pint 1.33.0, Collision 8.10.0, Vite 8.4.4, Playwright 1.66.1, amCharts 5.25.3 and GitHub Actions patch releases (from Dependabot #202 to #206).
- Dependency updates folded in from Dependabot: dodopayments/client 6.39.0, resend-php 1.21.0, Vite 8.4.2, ESLint 10.17.0, Playwright 1.66.0, amCharts 5.25.1, PostCSS 8.5.35, glob 14.0.7, minimatch 11.0.10, the Node 26.14.0 build image and GitHub Actions patch releases. Major upgrades of PHP and Tailwind are no longer proposed weekly; they move with the Laravel 13 and Tailwind 4 migrations.
- Dependency security releases: `laravel/framework` 12.77.0, Symfony components 7.4.27 (`http-foundation`, `mime`,
  `http-kernel`, `routing`, `mailer` and others), `guzzlehttp/guzzle` 7.19.1 and `masterminds/html5` 2.13.0, for the
  advisories published since 10 December (several high) that failed the Security workflow on every commit. The audit
  is now clean without the Laravel ignore list, which is removed (debt #63 closed).
- Framework security release: `laravel/framework` 12.76.0, with Symfony 7.4.26 components, `league/commonmark`
  2.10.11 and `league/uri` 7.10.1. It fixes the medium advisories of 9 December that have a 12.x fix (X-Forwarded-Prefix
  URL and HTML injection, the `enforceSameOrigin()` open redirect, validation memory exhaustion, and the `distinct`
  rule bypasses).
- The dependency audit ignores 33 `laravel/framework` advisories by id, each with its reason in `composer.json`.
  Their published ranges also match every Laravel 12 release, so the audit failed on the patched 12.76.0 and
  blocked every deploy; none applies to this application on 12.76.0 (debt #63). New advisories still fail it.
- HTTP client security release: `guzzlehttp/guzzle` 7.17.5 with `guzzlehttp/psr7` 2.13.7 (GHSA-q8xj-qg45-4pvq and
  GHSA-fhrc-5gm6-wm85, low: response header lines misread as separate headers, and proxy credentials sent to
  tunnelled origins). The advisories failed the Security workflow.
- Date library security release: `nesbot/carbon` 3.15.2 (CVE-2026-141398 and CVE-2026-140253, medium,
  published 10 December: formatting and interval parsing took quadratic time on long input), with
  `symfony/translation` 7.4.26 and two polyfills. The advisories failed the Security workflow on every commit.
- Build tooling: `cross-spawn` 7.1.2 (GHSA-ghv9-86vm-4v8m, GHSA-m6qr-m48x-3xhh, GHSA-w3gc-668g-rf8f: command
  and argument injection on Windows), pulled in by ESLint. Not part of the site; the dependency audit failed on it.
- Symfony security releases: `symfony/http-kernel`, `symfony/routing` and `symfony/mailer` 7.4.24 (CVE-2026-133743,
  CVE-2026-133746, CVE-2026-133754, CVE-2026-133751 and CVE-2026-133755, published 25 November), with their
  dependencies. The advisories failed the Security workflow on main, which every deploy needs green.
- Build tooling: a new advisory against `picomatch` (GHSA-fc5q-39xc-vjpf, high) has no fixed release. It is
  used only by the CSS and script build, on this repository's own file patterns, and is not part of the site.
  The dependency audit now allows it by id, recorded as debt #60, until a fixed version is published. Without
  that the Security workflow fails on every commit and nothing can be deployed.
- Framework security release: `laravel/framework` 12.72.0 (CVE-2026-128083, low severity, fixed in 12.71.0).
  The advisory of 13 November failed the Security workflow on every commit, and a deploy needs that workflow
  green, so nothing had reached production since.
- Digest sign-ups: bots that passed the bot check were signing up made-up addresses. The confirmation
  emails to them used up the mail provider's daily quota, so template downloads people had requested
  failed to send. The form now has three limits:
  - it ignores a form sent back within 3 seconds of loading;
  - it accepts at most 3 sign-ups a day from one client address;
  - it sends at most 30 confirmation emails a day site-wide, then tells people sign-ups are paused
    until tomorrow.
- Build tooling: minimatch is pinned to 11.0.8 and glob to 14.0.5 (GHSA-g3hv-75wg-m249, GHSA-3g3m-2fjr-6pw4, both moderate). They are used only by the linter and the CSS build, not by the site; `npm audit` now reports nothing.
- Sign-in: when one address passes 20 failed sign-ins in 10 minutes and the automated check (Turnstile) is
  configured, the form asks for the check instead of refusing everyone on that address, so a wrongly
  reported client address cannot lock all readers out. Without the check configured it stays a hard stop.
- Sign-in: one address trying a password against many accounts is stopped after 20 failures in 10 minutes
  (the existing per-email limit stays). Password reset, password change and account deletion are throttled.
- The password-reset form gives the same answer whether or not an account uses the address.
- Changing an account's email address needs the current password, and the old address is told.
- Account deletion now asks for confirmation and says when the password was wrong; the jurisdiction sort
  works. Both relied on inline handlers that the Content Security Policy blocks.
- The production image no longer contains the host's environment file. `.dockerignore` excluded `.env` only at
  the build-context root, while production keeps its secrets in `deploy/.env` inside the checkout, so every
  image built on the host carried them. Patterns now match at any depth and `deploy/` is excluded; the Security
  workflow plants env files and fails if any reaches the image. Operators: rebuild, prune old images and build
  cache, and rotate the keys if an image or cache ever left the host (deploy/README-docker.md).
- Checkout refuses a plan whose price at the payment provider differs from the price on the pricing page, or
  that cannot be checked, so a customer is never charged a price they were not shown. Billing stays off.
- Runtime security releases of 21 October 2026: the production image now runs PHP 8.3.36 (CVE-2026-109618 and
  CVE-2026-109619, remote code execution) and builds its assets on Node.js 26.12.1. Base images are pinned to a
  patch release, the deploy pulls fresh base images, and the Security workflow fails an image whose PHP release
  differs from the pin.

### Added
- The change log now records the Colorado AI Act's repeal against the act itself, and the date Connecticut SB 5's frontier provisions took effect (1 October 2026).
- A guide to AI incident reporting laws: who must report an AI incident, to which authority and within what time,
  under the EU AI Act, California SB 53, New York's RAISE Act and India's DPDP Act, with the voluntary frameworks that
  recommend it. The incident tracker and every incident page link to it.
- 51 policy records for the 20 countries whose pages search engines show most, each of which had one or two
  instruments on record: data protection laws with automated-decision rights, AI bills, and regulator and central
  bank AI guidance for South Africa, Kenya, Nigeria, Ghana, Egypt, Bangladesh, Pakistan, Nepal, Malaysia, China,
  Indonesia, Thailand, the Philippines, New Zealand, Brazil, Mexico, Peru, Chile, Russia and Saudi Arabia. All are
  pending review (method and checklist in `docs/reference/research-2026-12-10.md`).
- 33 more AI policy records, all pending review: US defence and federal AI guidance (DoD Directive 3000.09, the
  CDAO and DIU responsible AI guides, the NAIC model bulletin, FCC 24-17, the Treasury financial services AI framework),
  California SB 1111, SB 1159 and SB 574, New York digital replica and deepfake laws, Washington, Maine, Minnesota,
  Nebraska, Nevada, Alabama and Indiana laws, and India, Jordan, UAE, Israel, South Korea and Vietnam instruments. Seven
  ISO/IEC and IEEE AI standards are listed as metadata, and four new controls cover duties these laws create:
  crisis referral and protections for minors in companion chatbots, independent bias audits, and AI safety reporting. Five more US states get their own pages.
- The AI standards tracker (/ai-standards) now lists ten standards, enough to be indexed by search engines and listed
  in the sitemap.
- Taiwan's AI Basic Act is shown as in force since 14 January 2026; the EU code of practice on labelling AI-generated
  content (10 June 2026) and the Article 50 guidelines (20 July 2026) are recorded.
- 96 more AI policy records, all pending review: US federal health, credit, model-risk and procurement rules
  (42 CFR Part 2, CMS-4201-F, Section 1557, ONC HTI-1, ECOA, FCRA, SR 26-2, OMB M-25-22 and M-26-04, the
  TAKE IT DOWN Act), 23 California laws and regulations, New York's financial regulator letters and digital
  replica laws, other US states (Arizona, Colorado, Illinois, Indiana, Maryland, Montana, New Jersey, North
  Dakota, Pennsylvania, Texas), the GDPR, DMA, DSA and DORA, UK data protection and online safety law, Hong Kong
  and Singapore financial regulators, India, Canada, Japan and Australia. Five US states get their own pages.
  Each record links its official source; dates not confirmed there are left empty.
- A short "Suggest a policy" form at the foot of /policies: policy name, jurisdiction, official source and
  an optional 280-character note. Suggestions go to the same review queue as /contribute and are never
  published until a reviewer has checked the official source.
- AI attacks in charts: a year-by-year chart of deliberate against accidental incidents (in the 7 September
  snapshot the share coded deliberate is 30% in 2019 and 65% in 2025), a matrix of who is harmed by which kind of
  risk, one colour per risk domain across every chart, jump links to the seven sections, and buttons that filter
  the board's cards by label.
- AI attacks in charts (`/ai-attacks`): the incident record without a list of records. Seven sections: incidents per
  month, who was responsible and whether it was meant (a flow chart from entity through intent to risk domain), where
  incidents concentrate by year, what frameworks describe against what is recorded, who is affected, a board of the
  busiest kinds of incident with a direction label on each, and the instruments on record for each risk domain.
  Three views: all incidents, deliberate misuse, and security and malicious use.
  - Year-on-year figures on this page end at the last month in which three-quarters of incidents are classified.
    Classification trails the record by months, and a comparison run to today shows every kind of incident falling.
  - The open page checks for new records every five minutes and redraws when the daily sync brings some.
- The weekly digest forms say that temporary or throwaway addresses are not accepted (they were
  already refused); personal mailboxes such as Gmail and Outlook are welcome.
- Eight more AI Voices photos (53 of 101), confirmed against each person's Wikidata entry.
- More figures in place of text:
  - obligation pages: "From the law to the evidence", five linked steps with the record's own counts
    (the law, who it binds, controls, evidence, templates);
  - methodology: "The life of a record" in five steps, and the source tiers drawn as a ladder.
  - jurisdiction pages: a bar of binding law against guidance, and a count per status, each linking
    to the filtered policy listing.
- Pricing: while online checkout is closed, the Builder buttons ("Pay monthly" and "$490 per year")
  are "Request by email" and open the enquiry form with that plan chosen. Prices are unchanged.
- Pricing and licence enquiries are mailed to both bhaskar@aipolicytracker.org and
  info@aipolicytracker.org, and the form shows both as a direct email link.
- "Support the project" on the pricing page: a way to contribute with no plan and no fixed amount,
  arranged by email, with a figure of where support goes. A person can write from a personal address.
- People: Yagya Raj Pandeya, Ph.D. (Kathmandu University) joins the research contributors.
- The header stays on screen while scrolling. On pages other than the home page, the search box
  pushed Subscribe off the screen between 1280 and about 1440 px wide. Search is now an icon below
  1536 px, and side panels and jump links sit below the header.
- "At a glance" figures on the policy and obligation listings:
  - policies split by status, obligations by category, both by whether they bind;
  - drawn from the records that match the filters, and every part links into the listing.
- A twelve-month chart at the top of the change log: every change, and the urgent or high-impact
  ones, by month, each month linking to its archive.
- Share images for AI Voices profiles, with the AIPolicyTracker logo, the person's name and role,
  and their photo or initials.
- AI Voices photos where an openly licensed one exists. Each comes from Wikimedia Commons, linked
  from the person's Wikidata item, with Wikidata's recorded positions or citizenship confirming
  it is the same person. The author and licence are credited on the profile, and anything with
  non-commercial or no-derivatives terms is left out. Other profiles keep their initials.
- News (`/news`): one dated list of AI policy news, made of three streams:
  - headlines from official feeds: NIST, the UK AI Security Institute, DSIT and GOV.UK, the European Commission's digital strategy site, and the Federal Register;
  - this tracker's recorded changes;
  - recorded AI incidents.

  Readers can filter by topic and by stream. Each item shows only its headline, date and publisher and links to the source. Feeds are collected every two hours and each time the site starts, so a deploy never leaves the page without headlines.
- AI Voices (`/voices`): profiles of 101 people who hold offices shaping AI policy, safety and governance:
  - who is included: regulators, ministers, legislators, safety institutes, international and standards bodies;
  - chosen by role, not ranked, with no photographs and nothing private;
  - each profile has its official profile, sources and related laws;
  - all are pending review;
  - corrections and removal requests go through the correction form.
- Menus: a News menu (news, consultations and hearings, newsletter, AI Voices). The two new compliance kits are listed under Guides. The full desktop menu now shows from 1280 px wide; narrower screens use the menu button.
- Figures in place of text:
  - a "what you can do here" flow on the home page;
  - a twelve-month deadline timeline on the calendar;
  - a dated timeline of when each law's requirements apply on policy pages;
  - a sources diagram on the news page.
- AI Companion Chatbot Safety Kit (`/templates/companion-chatbot-safety-kit`) contains:
  - not-human notices, minor safeguards, a crisis protocol and a publication procedure to adapt;
  - a disclosure schedule and a crisis referral log;
  - every companion-chatbot law on record. Laws whose duties are not yet recorded (California SB 243 and
    SB 1119, Connecticut SB 5) are listed rather than guessed.

  Washington ESHB 2225 now carries five duties and New York General Business Law Article 47 two, read
  from the official texts. They are pending review.
- Guides and template pages have a Markdown copy at their URL plus `.md`, also served to a client that
  asks for `text/markdown`. Each copy carries a canonical link to the page and is not indexed. Guides
  state when they were published and last edited, and how many of the records they rest on are verified.
- Upcoming public meetings and hearings on AI on `/calendar`, collected from official Federal Register
  notices. Each is listed by the first full date in the notice's own words, which are shown beside it, and
  is kept apart from reviewed entries until a reviewer confirms it.
- Open consultations and comment deadlines on `/calendar`: AI comment periods collected each day from the US
  Federal Register's own API, listed by the date comments close. Entries a reviewer has confirmed against
  the official page are listed apart from those collected automatically, which are labelled as not yet
  reviewed. A confirmed entry whose date moves goes back to review. See `docs/modules/consultations.md`.
- California ADMT and Risk Assessment Kit (`/templates/california-admt-compliance-kit`), for the CPPA rules
  whose ADMT duties apply from 1 January 2027. It has Pre-use Notice, opt-out, access and risk-assessment
  texts, a register of ADMT uses, an opt-out log that counts the 15 business days, and a risk-assessment
  tracker with the review, update and submission dates. The California record now carries five duties and
  four dated deadlines read from the approved regulation text, each citing its section. They are pending
  review.
- Compliance workbook for each saved system. A saved applicability profile can now hold what the
  system does, who owns it and its stage. Its workbook is one XLSX with a gap-analysis sheet (status, gap,
  owner and target date to fill in), deadlines, the controls that meet each duty, expected evidence,
  official sources and a version history. A new version is stored only when the records behind it change,
  and the owner is emailed what changed. Part of Builder once selling is on; the free register download
  is unchanged. See `docs/modules/compliance-workbooks.md`.
- Templates: the hub has a jump link to each group of templates, its filter opens on demand so the first
  template is a screen higher on a phone, and each group links its own page. A template page has a jump
  link to each of its sections.
- Free self-assessments beside the templates: the hub pairs each assessment with the template it goes
  with, framework and type pages list the ones that fit, and a template page answers which assessment
  goes with it. The list now has 31, adding the NRB Risk Management Guidelines 2026 assessment. They run
  on Certifyi, a related product, and every placement says so.
- A record page returns its Markdown file when the request says `Accept: text/markdown`, for policies,
  jurisdictions, obligations, controls and changes, and names the file in a `Link` header. Browsers are
  unaffected. Every page now names the change log feed for feed readers.
- Browser smoke tests (Playwright, `npm run test:e2e`, CI job "Browser smoke tests") for the scripts under the
  Content Security Policy, keyboard and dialog behaviour, and the analytics consent flow.
- Maintenance workflow (manual): status, cache clear and rebuild, app restart with a health wait, and a prune
  limited to this project's stopped containers and dangling images. It uses its own forced-command key, shares
  the deploy lock and never deploys. Reworked from PR #156: no fallback that redeployed main without CI, no
  host-wide prune of volumes, and the cache clear no longer empties the scheduler tick or the incident sync cursor.
- Template update emails now work. Readers who tick "email me when this template gets a new version" get one
  email per new version, with the changelog, a link and related templates, and a one-click unsubscribe. The
  first build and unchanged rebuilds notify nobody; failures are retried up to three times; nobody is added to
  the digest. The checkbox no longer promises emails about guides, which were never sent.
- Pricing page: live data counts (jurisdictions, instruments, obligations, controls, changes,
  verified records) replace static claims. A feature comparison table maps each capability to its
  live page. Trust and methodology cards link to independence, freshness, coverage, corrections
  and funding documentation.
- Header search field visible from the xl breakpoint (1280 px) instead of 2xl (1536 px), so
  most desktop visitors see the inline search box rather than only an icon.
- Change desk: bulk-check action lets reviewers select multiple instruments and record an
  outcome for all of them at once, with shift-click range selection.
- Contribute page: data partnership and research collaboration card with a link to the
  licence enquiry form on the pricing page.
- Governance documentation: GOVERNANCE.md rewritten with roles, decision-making, bus factor and
  succession. New CONFLICT_OF_INTEREST.md, FUNDING.md and MANUAL_SETUP_CHECKLIST.md. CODEOWNERS
  updated to request the independent data reviewer on data changes. PR template adds a
  conflict-of-interest declaration. Independence page updated for the new reviewer appointment.
- Status badges: `/badges/{policy}.svg` shows a record's legal status and review state ("pending review" until a
  named reviewer verifies it). Each policy page offers the badge as Markdown and HTML, linked to the record's
  permanent address; `/embed` lists it beside the widgets.
- JSON download for obligation and jurisdiction detail pages (matching the existing
  policy JSON download). `<link rel="alternate" type="application/json">` added for
  SEO and agent discovery.
- Print-friendly styles: detail pages print as a clean single-column layout with URLs
  shown and navigation chrome removed.
- Back-to-top button: appears after scrolling past the first viewport on long pages.
- Admin command palette: search button now visible on mobile and tablet screens,
  so the Ctrl/Cmd+K palette is reachable without a keyboard.
- Audit log: long route parameters are expandable instead of silently truncated
  at 140 characters.
- Jurisdictions page: filter pills to narrow by type (country, state,
  supranational, territory, region) and region jump links for quick navigation.
  A summary line shows the count of jurisdictions and instruments.
- Jurisdictions page: region filter pills to narrow the listing by geographic
  region (Africa, Americas, Asia, Europe, International, Oceania). Sort
  dropdown preserves both type and region filters.
- Controls page: jurisdiction dropdown to filter the control catalogue by
  which jurisdiction's duties a control serves.
- Obligation detail: sidebar lists other duties under the same policy
  instrument for easier navigation between related requirements.
- Keyboard shortcut: press `/` anywhere on the public site to jump to the
  header search field (same pattern as the admin nav shortcut).
- State-of-AI report: region headings link to the jurisdictions page filtered
  by that region.
- Jurisdictions page: sort by instrument count alongside the existing
  alphabetical order; the dropdown preserves type and region filters.
- Policy detail: sidebar "Compare" section links to the comparison tool
  for related jurisdictions, mirroring the cross-link already on
  jurisdiction pages.
- Controls: JSON download (`/controls/{slug}.json`) matching the existing
  policy/obligation/jurisdiction JSON endpoints. Download and copy-link
  buttons on each control detail page.
- Change year pages: summary stat cards (changes, jurisdictions,
  urgent/high-impact, instruments affected), CSV export link with year
  filtering, and RSS feed link.
- "On this page" table of contents on obligation and jurisdiction detail
  pages (mobile disclosure + sidebar sticky nav), matching the TOC already
  present on policy detail pages.
- Copy-link button on comparison, change detail and framework detail
  pages for easy sharing.
- Copy-link button on policy, obligation, jurisdiction, guide, risk
  browse and incident browse pages for consistent sharing across all
  detail and listing views.
- Footer: Templates and Search links added to the Explore column so
  every section of the site is reachable from the global footer.
- Obligation detail: sidebar shows recent changes for the same policy
  instrument, linking to the change log filtered by jurisdiction.
- Change detail: sidebar lists the binding and voluntary obligations
  under the affected instrument so users can see the scope of a change.
- Keyboard shortcut hint: press `?` on any public page to see a dialog
  listing available shortcuts (`/` for search).
- Template detail: copy-link share button added for consistent sharing.
- "On this page" table of contents on control, change, risk entry and
  incident detail pages (mobile disclosure + sidebar sticky nav),
  matching the TOC pattern on policy and obligation detail pages.
- Share button (native Web Share API) on control, change, risk entry,
  incident and year archive pages.
- Copy-link button on year archive and risk/incident header bars.
- Share button (native Web Share API) on framework, guide, comparison,
  template, policy, obligation, jurisdiction, tool, risk browse, incident
  browse and applicability pages, completing Web Share coverage across all
  public detail and listing views.
- Copy-link and share buttons on implementation tracker, transition,
  audience, regional hub and newsletter issue pages.
- `<x-null-dash>` Blade component for rendering null-safe values with an
  em-dash fallback and optional date formatting (debt #7).
- `aip:env-check` artisan command: fails loudly when required environment
  variables are missing at container startup, before migrations run
  (debt #37).
- `ConfigIsCacheableTest` now compares every config value before and after
  `config:cache`, catching any config file that calls `config()` internally
  (debt #44).

### Changed
- AI incident data refreshed from the AI Incident Database's public snapshot of 21 December 2026: 1,897 incidents and 7,298 reports. The MIT AI Risk Repository's seven domains re-synced with their own names.
- Laravel 13.48 and PHPUnit 12.5 (#144). The routes that run without CSRF protection (billing webhook, cron endpoints, unsubscribe links, Markdown and feed files) now name Laravel 13's `PreventRequestForgery` middleware, which the old name no longer removed.
- Search titles and descriptions for the AI risk and incident pages name what people search for ("AI incidents",
  "AI risks") and fit the results page instead of being cut mid-phrase. Template descriptions open with what the
  template does rather than only its formats, and the incident playbook is listed as the AI incident response plan
  template.
- A notice of a new template version names the template as its canonical page, so search engines rank the template
  rather than the notice.
- Policy page titles lead with the country, as people search: "Bangladesh National AI Policy 2026-2030",
  not "National AI Policy 2026-2030 (Bangladesh)", which results cut before the place. Names that already carry
  the country, regional buckets and bracketed sub-national names keep their form.
- Country page descriptions open with the country's main AI instrument and its status (a binding AI law first,
  then any AI-specific instrument, then a general law), instead of a bare count such as "1 instrument, none
  binding". A withdrawn or superseded instrument is never the one named.
- `seo:ctr-audit` counts the queries a program wrote, not a person (an identifier, a date, eight or more
  words), reports their share and lists them last. In the export of 16 November they were half the listed
  impressions and 3% of the clicks (`docs/reference/search-console-2026-11-16.md`).
- Home page: the heading is now what the site does ("Track every AI law worldwide, with duties,
  deadlines and official sources."); the slogan is a line under it, not part of the heading. The world
  map sits beside the hero, as the page description says. The "Latest AI policy updates" list shows
  changes to the law only, not template releases, folds several entries for one instrument in the same
  week into one, and names the place and the instrument in each title. The trust panel's "Corpus last
  updated", /open-data and the JSON-LD `dateModified` now give the same date. Each count in the stats
  row shows how many records were added this month, and a sentence under it gives the totals.
- Updates hub: template releases appear only under the new "Templates" filter.
- Meta descriptions on policy, jurisdiction, obligation, control, guide and regional pages are built
  from the record's facts and fit 155 characters. Any other long description is cut at its last full
  sentence instead of mid-sentence.
- Regional hubs open with an "In brief" answer of 40 to 60 words, as record pages do.
- Data: 20 instruments have a readable short title, used in page titles and update headlines, in
  place of a cut-off, misleading or very long one (e.g. Malaysia's "Artificial Intelligence" is now
  "AI Governance Bill"). Each is a shortened form of the instrument's official title.
- `/calendar` has a List / Calendar switch. The calendar view lays a month out as a grid: recorded
  deadlines, comment periods closing and public meetings each sit on their day, with previous and next
  months. The same month is listed below the grid for screen readers and small screens. The list stays the
  indexed page.
- A template added or changed in a release is published as soon as the release starts, instead of at the
  next nightly build.
- The deadline calendar (`/calendar`) now opens with the answer: the next recorded AI compliance
  deadline and how many fall in the next twelve months. Upcoming dates are listed by year, each with its
  official source and review status, and dates from the last 180 days stay listed as recently passed. The
  subscription feed is unchanged.
- A country page links the indexed comparison pages it is part of, for example the EU page links
  `/compare/eu-vs-us-ai-regulation`. Before, those pages were linked only from the comparison index.
- Quality and accessibility:
  - The Content Security Policy adds `'strict-dynamic'`.
  - Jurisdiction pages make a dozen fewer database queries.
  - Every foreign key has an index.
  - `/api/v1/enforcement` and `/api/v1/implementation-measures` accept `page` and `per_page` (default and
    maximum 500, so existing clients see the same response).
  - Alert-delivery logs no longer include webhook addresses.
  - The world map no longer hides its zoom buttons inside an image.
  - Focus outlines are at least 3:1 on every surface.
  - Inactive sort arrows are readable.
  - Breadcrumbs, disclosure toggles and "Open the obligation page" links are at least 24px tall.
  - Copy buttons say when copying fails.
  - The map retries if its code fails to load.
  - The edge Worker answers 502 when the origin is down.
  - Unused packages (typescript, laravel/breeze, laravel/sail) are removed.
- Billing and data rights:
  - The billing webhook setup now subscribes to refunds and disputes, so a refund or lost chargeback revokes
    access; re-running it updates an existing endpoint.
  - A webhook abandoned mid-way is applied by the next retry.
  - The payment-failed email waits for its transaction.
  - A second checkout click reopens the same session.
  - Test pings to alert channels need the plan.
  - "Download my data" adds billing, API tokens and what is kept under the account's verified address
    (newsletter, template requests and update emails, licence enquiries, contributions).
  - Deleting an account removes the digest subscription, template requests and API tokens under it, and is
    refused while a paid plan is active.
  - Pages whose address acts for the reader never load analytics.
  - Analytics consent can be withdrawn from the footer ("Analytics choices").
  - The privacy notice names the processors and states what payment records hold.
  - The checkout button links the terms.
- Reliability:
  - Email sends give up after 10 seconds (`MAIL_TIMEOUT`) instead of waiting forever on a stalled provider.
  - Unhandled production errors email `ADMIN_EMAILS` (one per error an hour, 20 a day; `ERROR_ALERTS`).
  - The container restarts a queue worker or scheduler that exits, and stops them cleanly on a deploy.
  - A job killed mid-run no longer blocks itself for a day.
  - Container logs are capped.
  - A failed deploy rolls back to the previous image instead of rebuilding it.
  - In production, the start-up check refuses a local or plain-http `APP_URL` and `APP_DEBUG=true`, and warns
    when mail goes to the log.
- Production server: the container serves with nginx and php-fpm instead of PHP's built-in development server
  (`php artisan serve`), with opcache, per-request limits and a graceful stop. Nothing outside the container
  changes. The Security workflow now boots the image and checks it serves before any deploy.
- Privacy notice: the retention table now lists template requests, template update emails and licence enquiries,
  and says plainly that none is deleted automatically yet and each is deleted on request. Admins can delete a
  licence enquiry for an erasure request; the action is audited.
- `/ai-governance-uae` now answers 301 to `/jurisdictions/uae`, the verified record that already says everything
  the landing said, so search engines see one page for the UAE instead of two. The menu links the record.
- Removed the unused React and Inertia account screens (every account page was already Blade), with their
  packages and build chunks. Responses no longer carry `Vary: X-Inertia`, which had been overwriting the
  site's own `Vary` header on record id lookups.
- Incident and risk pages keep the AI Incident Database's incident number and the MIT entry id out of search
  snippets (`data-nosnippet`); readers still see them. This site's own permanent ids stay citable.
- Templates: a reader who has opened an emailed link downloads the next template in one step (terms ticked again,
  updates optional) instead of filling the form again; "Not you, or change details" brings the form back, prefilled.
  Signed-in accounts get the form prefilled. Subscribe forms require the terms and offer new templates and guides
  as an optional extra; ticking only that extra no longer narrows the digest to templates.
- Admin: nested sidebar (section, entry with icon, submenu of the page's own views), collapse to icons, and the
  full trail in the top bar. Dashboard: the last 30 days against the 30 before (subscribers, accounts, template
  requests, submissions, changes) and weekly growth charts of active subscribers and accounts, each with a table
  view. Change desk: search, jurisdiction and legal-force filters, and a CSV export of what is shown.
- Admin redesign (`docs/reference/admin-redesign-2026-11-09.md`):
  - a light sidebar grouped by the work (Records, Content, Audience, Operations, Administration) in folding groups,
    with counts of waiting work beside entries;
  - one search in a new top bar;
  - the system font in place of Poppins;
  - sentence-case labels;
  - quieter table links;
  - bulk actions shown only once rows are ticked.
- Readability, after reader feedback that text was hard to read and tiring. Changes, measured in
  `docs/reference/design-system.md` (Type):
  - the public site uses the reader's system font instead of Space Grotesk, for body text and headings;
  - running text is larger (17px);
  - the smallest text is 13px;
  - secondary text is darker;
  - badges are sentence case;
  - figures and dates are no longer monospace;
  - "Copy link" and "Share" appear once per record page;
  - header buttons no longer wrap.

  The public pages no longer download a web font.
- Account screens (login, register, verify email, forgot/reset password, profile)
  redesigned with the platform design system: brand colours, consistent card layout,
  proper form spacing, and accessible labels. Removed legacy CSS (hardcoded hex
  colours, MUI overrides, commented-out code, JS-based responsive hiding) from
  app.css in favour of design-token-based utility classes.
- Authenticated layout uses brand design tokens instead of generic Tailwind greys.
- Sign-up IP address is now stored as a keyed HMAC-SHA256 hash
  (`ip_hash`) instead of the plain address, matching the hashing used for
  download and audit log records. Existing rows migrated in place.
  Privacy policy updated accordingly (debt #28).
- The "which date applies" calendar file no longer starts a session and may be cached for an hour, so a calendar
  app can poll it.
- Prices: Pro (Builder) $49 a month or $490 a year, Team $199 a month, Commercial from $5,000 a year. Checkout
  stays off until it is turned on in Settings; the Dodo products must be set to the new prices first (Admin →
  Billing → "Check products against the provider" must read "Price matches").

### Fixed
- Policy, obligation and change lists sorted by title now follow the same order on the live site as in the tests; PostgreSQL's collation had put "AI Transparency Act (SB 942)" after its own amendments. Records without duties or deadlines keep "issued by" in their search description when the name is long (21 of 392 had lost it).
- The updates sitemap listed 68 day and month pages that answered 404, and two that were noindex: it counted
  new template versions, which the updates pages leave out. It now counts changes in the law only, as the pages
  do, and so does the month list on those pages.
- A policy record with no duties or deadlines yet had a search description of under 70 characters ("Name:
  adopted. Official sources linked."). It now also says what kind of instrument it is and who issued it.
- Pages that described the incident data promised a daily or hourly sync from the AI Incident Database. Its API now
  answers web browsers only, and nothing has arrived through it since 4 October. The home page, `/ai-risk/incidents`,
  `/ai-attacks` and the incident FAQ now give the date the data runs to, describe the weekly export as the route it
  arrives by, and say so when no new data has arrived for more than ten days.
- Every address the site prints (footer, About, Privacy, Terms, `llms.txt`, `security.txt`, structured data) is now
  kept to the project's own domain (`PUBLIC_EMAIL_DOMAIN`). An address elsewhere, set in the environment or in the
  admin Settings page, is left off the pages, with the project mailbox in its place. The Settings form refuses
  such an address and says why.
- Accessibility on the AI risk pages: labels in the "who is harmed" grid and in the subdomain treemap on
  `/ai-risk` fell below 4.5:1 contrast (2.3:1 to 3.8:1); the bubble chart on `/ai-attacks` was marked as an image
  while holding links. Both pages now pass an automated WCAG 2 A/AA check.
- AI attacks in charts: the first figure tile printed template source instead of the count, which also pushed the
  other tiles into one narrow column. When the daily incident sync stops delivering, the page now says how many
  days it has been, instead of "synced once a day".
- The weekly refresh of external datasets had failed on every scheduled run since 22 September, so incident
  report lists stayed at the backup of 7 September. The AI Incident Database export is standard CSV, and a
  name carrying quotes inside a JSON list (`jane-\"jd\"-doe`) put a backslash before a quote; PHP's
  default reading took that as an escape and split the row. The files are now read without an escape
  character, and a file that does not parse stops the command with the record number and writes nothing.
- Subscribing to the weekly digest returned a server error when the confirmation email could not be
  sent. The form now says to try again in a few minutes, and the failure is logged.
- Email addresses showed as "[email protected]" in the admin (subscribers, accounts, enquiries), on the
  pricing form and on the about, privacy, terms and open-data pages. The edge hides addresses behind a
  script that the site's security policy blocks. Every page now tells the edge to leave them as written.
- Policy, obligation, change, jurisdiction, guide, comparison and audience pages stated the time their
  database row was last written as `dateModified` and `article:modified_time`. A link check or an admin
  decision re-applied over the data moved it with nothing changed for a reader, and it disagreed with
  the sitemap. They now state when the content last changed: a review, a recorded revision, or first
  publication. This is the same date as the sitemap's `lastmod`.
- Datasets in the structured data name the site's data catalogue (`DataCatalog`).
- SEO and answer-engine check of the live site (`docs/reference/seo-aeo-audit-2026-11-10.md`): `/policies/` and
  `/index.php/policies` now redirect permanently to the clean URL instead of serving a second copy of the page.
- The contact address in the footer of every page read "[email protected]": the edge rewrote it for a script
  the Content Security Policy refuses. The footer and the funding page now mark the address so it is served as
  written. The about, privacy and terms pages are unchanged; see the audit for the edge setting to turn off.
- Emails: the logo and the social icons are sent inside the message, so they show in mail clients that block
  or proxy remote images. The footer names only the site, and an invitation no longer says the reader
  subscribed or offers an unsubscribe link.
- SEO audit against the claude-seo checklist (`docs/reference/seo-aeo-audit-2026-11-03.md`): AI-risk entries
  extracted from one passage no longer share a meta description; the change-by-year pages no longer skip a
  heading level; the status badge image gives its width as well as its height. Hub pages that were linked only
  from the noindexed explore pages (the quarterly report, AI policy examples, the South Asia and UAE overviews)
  are now linked from the home page and the countries they cover, a country's region links to its hub, and
  every month and day archive in the updates sitemap is linked from the updates pages.
- Year archive container class aligned with the design-system
  `container-site` token (was a manual `mx-auto` override).
- Container class: eleven pages (open-data, methodology, contribute,
  privacy, developers, glossary, glossary-term, MCP, terms, newsletter
  index and newsletter issue) now use the `container-site` design token
  instead of manual `mx-auto max-w-4xl` overrides, for consistent
  responsive behaviour across the site.
- Account following page: error state uses design token `bg-state-badbg`
  instead of hardcoded `bg-red-50`.
- Duplicate copy-link buttons on control and change detail pages
  removed (two buttons rendered; now one).
- Table accessibility: added `<caption>` and `scope="col"` to tables
  on the verification, coverage and deadline-PDF pages so screen
  readers announce the table purpose and column headers.
- Removed phantom `alerts.weekly` entitlement from billing config: it was
  defined in every tier but never checked by any code path.
- Watch API: `POST /api/v1/watches` now uses the `subscribed` middleware
  instead of an inline `abort_if`, giving API callers the same structured
  402 response as the web route.
- A higher API limit on the Builder plan: an account token sent as `Authorization: Bearer` is counted per account
  at 600 requests a minute. Without a token the API stays free at 120 a minute per address, unchanged. The paid
  rate applies, and is mentioned on the developer page, only once selling is on.
- Every template in one ZIP (`/templates/all.zip`) on the Builder plan, in every format with a README of versions
  and the licence, rebuilt when a template changes. Single templates stay free. Not offered until selling is on.
- "Subscribe in your calendar" (`webcal://`) on the deadline calendar, jurisdiction pages and the "which date
  applies" result, so a subscribed calendar refreshes when a date moves. The one-off `.ics` download stays.
- `php artisan aip:cache-clear` command: clears all application caches (config, route,
  view, event, OPcache) in one step. Pass `--rebuild` to rebuild production caches after.
- Server maintenance workflow: manual GitHub Actions trigger for cache-clear, restart,
  docker-prune, full-cleanup and status operations without a full redeploy.
- Deploy trigger: CI now dispatches the deploy workflow as soon as the SQLite test and
  JS build pass, without waiting for the PostgreSQL job that routinely times out
  (issue #141, debt #49).
- Obligations no longer inherit `verified` review status from their parent policy
  instrument when they have no `last_verified_at` of their own; they fall back to
  `pending_review` instead (issue #140, debt #11).

## [2.0.0] - 2026-10-20

Dataset snapshot: the records in `data/` on 20 October 2026, after the 2026-Q3 quarter (249 jurisdictions,
244 instruments of which 184 are verified, 117 obligations, 154 dated changes, 26 controls). Every policy,
obligation, change and control now carries a permanent id (`AIPT-…`).

### Upgrade notes
This is a major version because two changes break existing installations:
- **PHP 8.3 is the minimum** (it was 8.2). The production image already ran 8.3.
- **API tokens expire after a year** unless `SANCTUM_EXPIRATION_MINUTES` says otherwise (`0` or empty: until
  revoked). Tokens older than a year stop working on upgrade.

When upgrading a running copy:
1. Run `php artisan migrate`. 17 migrations are new since 1.0.0, among them permanent ids, record revisions,
   source checks, foreign-key indexes, digest deadlines by value, and a separate `invitation_tokens` table.
2. Re-send any invitation sent before the upgrade: invitations now have their own token table.
3. Compare your `.env` with `.env.example`. New keys include `CHANGEDESK_*`, `SCHEDULER`, `SOCIAL_CARD_DISK`,
   `X_ENDPOINT` and `VERIFICATION_CRITICAL_BUDGET` (now 98, with the reason in `config/verification.php`).
4. The Docker image's health check now also runs `php artisan aip:health` (database and scheduler).
5. The operations runbooks moved to `docs/operations/`, and the unused `azure/` deployment files were removed.

### Dependencies
- Composer: laravel/framework 12.70.0, inertiajs/inertia-laravel 3.5.1, dodopayments/client 6.29.2, tightenco/ziggy 2.6.5, laravel/pint 1.32.1, laravel/sail 1.69.0, with their Symfony, Carbon and Monolog patch releases.
- npm: @amcharts/amcharts5 5.21.0, @inertiajs/react 3.9.1, vite 8.3.4, @vitejs/plugin-react 6.1.2, eslint 10.12.0, @eslint-react/eslint-plugin 5.26.1, postcss 8.5.29.
- GitHub Actions: shivammathur/setup-php 2.40.0, actions/setup-node 7.1.0, actions/upload-artifact 7.0.2 (pinned by commit).

### Added
- `ai_specific` in the API, the CSV and NDJSON exports and the OpenAPI schema.
- People who send a correction or suggestion with an email address get a receipt, and later the decision (accepted, not accepted, needs more information) with the reviewer's public note; internal notes are never sent.
- Site search also finds risks, frameworks and published transition measures, with full counts and links to the filtered listing.
- Obligations and changes can be sorted and downloaded as CSV; the download uses the same query as the listing on screen.
- Admin dashboard: recent admin activity (for accounts that can view the audit log), status badges on the latest submissions, and set-up links for email and bot protection.
- `/developers` (the read-only API, its endpoints, bulk data and the licence) and `/mcp` (the open-source MCP server, how to install it and its 16 tools), indexed with FAQ markup, in the sitemap and in `llms.txt`. The MCP page says there is no hosted endpoint yet.
- `php artisan admin:invite <email> "<name>" --role=reviewer` creates an account with an admin role and sends the same invitation as Admin → Users; an existing account is left unchanged.
- Reviewer roster: Joyce Loksee Ho and Kailash Bohara, unpublished until their declarations of interest are received; the editorial desk lists info@aipolicytracker.org.
- `ai_specific` on policy records: pages that say whether a jurisdiction has binding AI law (country FAQs, regional hubs, the world map, comparisons, the quarterly report) count only instruments about AI itself, and name privacy or cyber laws that also apply to AI separately. The validator requires it on a binding record whose name does not mention AI.
- `/pricing` is indexed and linked from the footer whether or not checkout is on, and shows four tiers: Open (free), Builder ($29 a month or $290 a year, the existing Pro checkout), Team ($149 a month) and Commercial (from $6,000 a year) by written agreement, each listing only what exists today, with unbuilt items marked "Coming, not built yet". It carries five pricing questions as FAQPage markup. A licence and custom-coverage enquiry form on `/pricing` and `/open-data` stores each enquiry (`licence_enquiries`) before mailing the contact address, and is throttled, honeypotted and Turnstile-checked; Admin → Audience → Licence enquiries lists them with CSV export. Every policy, template and tool page says commercial use is allowed under CC BY 4.0 and links to the form.
- `php artisan aip:health` fails when the database does not answer or, where the container schedules, when the scheduler has not ticked for 5 minutes (5 minutes' grace after start). The Docker health check runs it beside `/up`.
- `deploy/cron-install.sh` also installs the nightly `deploy/backup.sh` entry, only when `BACKUP_RCLONE_REMOTE` is set and `/etc/cron.d/aip-backup` does not exist.
- Permanent record ids (AIPT-POL-0073, AIPT-OBL-0004, AIPT-CHG-0121, AIPT-CTL-0001) on every policy, duty, change and control: never changed or reused, resolved at `/id/{id}` wherever the record lives, and carried by the API, alert webhooks, context files and the MCP server (`resolve_record_id`). Citations name the id, the record version, the reviewer and the date.
- Record history: each import records which tracked fields of a record changed, from what to what, and the record pages show it. A one-line standing on policy and duty pages says whether the record is still good: no longer in force, a date moved, changed recently, or no change since the last source check.
- Change desk (Admin → Content): official sources due a look on a cadence, most watched first, with one-line check logging, and "Deepen next" for watched instruments with few duties. `/freshness` publishes the target (3 days from an official text to its entry here) and measures it month by month.
- `/independence`: who verifies the records, the Certifyi relationship and its rules, how to check a record yourself, and what is not yet independent.
- Reliance measure: alert links carry `src=alert`, and the admin dashboard shows accounts that acted on an alert in each of the last four weeks.
- `deploy/backup.sh`: nightly checked database dumps, copied off the host with rclone, rotated after 14 days, with `--verify-latest` to rehearse a restore.
- Site search covers AI Incident Database records by headline, and a search with no result offers the main listings.
- `scripts/npm-audit.mjs` audits every npm dependency, build tools included, against a short allowlist with reasons; the security workflow runs it.
- Sub-national AI laws and policies: 53 records across 37 new states, provinces, regions and cities (pending review), including the Illinois AI Safety Measures Act (SB 315), California's training-data, AI transparency, companion-chatbot and CPPA automated decision-making rules, Connecticut SB 5, Washington's companion-chatbot law, Executive Order 14365 on state AI laws, Galicia's and Calabria's regional AI laws, Shanghai's and Shenzhen's AI regulations, NSW's AI policy, assessment framework and digital work systems act, and the Australian state, Indian state, Scottish, Welsh, Canadian provincial, Brazilian state and UAE emirate instruments. See `docs/reference/subnational-research-2026-10-15.md`.
- Country pages list their states' and provinces' AI laws in the body, not only by name in the sidebar.
- Singapore's agentic AI testing: the Starter Kit for Testing Agentic Systems for Safety and Reliability (launched 14 October 2026), the Model AI Governance Framework for Agentic AI, the LLM application testing starter kit and the AI Tester Accreditation Programme (pending review). See `docs/reference/singapore-agentic-testing-2026-10-15.md`.
- Posting to X: each new verified change is posted with a flag, headline, one sentence, its link, hashtags and mentions (@aipolicytracker @8h45k4r by default). Automatic or with approval, within a monthly cap, with failures kept and rate limits retried. Admin → Operations → Posts to X previews, edits, approves and sends; keys live under Settings → Posting to X. Change pages now have their own preview card, which is what shows under each post.
- Obligation pages are titled by article and topic, the way people search ("EU AI Act Article 14: Human oversight"), instead of a duty sentence cut off mid-phrase. Each obligation record can carry a `short_title`; 114 now do. Long instrument names give way to their plain form, acronym or country. South Korea's Framework Act is shown as the AI Basic Act, as its official title names it.
- Admin interface: side panels for invite and funder forms, toasts for results, a confirmation dialog that names the count and the consequence, buttons that show they are working, and Ctrl/⌘ K to jump to any page, action, person, policy record or submission. Poppins is self-hosted, and no page loads fonts from a third party.
- Admin errors (refused, missing, expired, too many requests) are explained inside the admin, naming your role and the permission you'd need. Signed-in administrators have their own limit of 600 requests a minute.
- Users and roles: invite from a side panel with role cards that list what each role can do; roles are changed by name on the account's page with a confirmation; bulk actions have one button each; phones get one card per account; the permissions matrix keeps its headers in view and counts unsaved changes.
- Settings: each group has its own Save that changes only that group, keeps what was typed after an error and labels every value as saved here, from the environment or the default. Switches that change the live site sit apart and ask first.
- Review queue: admins not on the reviewer roster are told before they try to verify; bulk status and confidence default to "Keep current"; publishing asks first; Submissions, Subscribers and alert deliveries can act on every row the filters match and say when a run hit its limit.
- The audit log reads in words ("Changed a role to Editor") with Success and Refused badges and a link to the record.
- The dashboard leads with what needs attention and offers quick actions, including a weekly-digest dry run.
- Admin → Billing: Pro subscriptions, monthly recurring revenue, payments with CSV export, refunds and disputes, revoked and on-hold counts, a webhook log with re-apply for failed events, and a free-tier quota view.
- Admin → Alerts and watches: watches, profiles, channels, the last daily run, Slack and webhook deliveries with retry and CSV export, and the consent log.
- Admin → Funding and funders: owners add, edit, publish and order the funders shown on `/funding`. The dataset DOI, sponsor link and disclosure threshold are settings, checked before saving.
- Admin → Independent checks: the quarter's verification sample, progress, agreement, disputed fields and a CSV for reviewers. The sample draw is also a job.
- The review queue covers implementation measures (verify, publish, export to `data/implementation`) and lists enforcement events pending review. `/gaps` lists measures still in draft or pending review.
- The dashboard counts watches, Pro subscriptions and second checks, and flags failed billing webhooks, failed alert deliveries, recent refunds, measures awaiting review and unresolved second-check disputes.
- The subscribers list marks addresses that belong to a verified account.
- Enforcement tracker at `/enforcement` (fines, orders, warnings, settlements, court decisions, annulments), EU AI Act implementation tracker at `/policies/eu-ai-act/implementation`, and AI standards tracker at `/ai-standards` (CEN-CENELEC JTC 21 and ISO/IEC SC 42, metadata only). Each has an API endpoint, CSV and NDJSON exports and an MCP tool. They stay noindex until five entries are recorded; the enforcement tracker starts empty because an action is recorded only from the regulator's or court's own publication.
- Search suggests results as you type (`/search/suggest`), lists the record you name first and shows a top match.
- Record pages have an "On this page" list, one-line collapsible obligations and "Open official source" as the main action.
- One verification badge (Verified, Pending review, Source-linked) with a legend on every record type.
- Citable releases: `CITATION.cff` and `.zenodo.json`. When `DATASET_DOI` is set, the DOI appears in the dataset markup, on `/open-data` and in "Cite this record", which now includes BibTeX.
- Independent second checks: a second published reviewer can record `second_review` on a policy record, and the validator enforces independence. `/methodology` publishes per-field agreement and Cohen's kappa once 20 records are double-checked; `verification:sample` draws each quarter's 20% sample.
- The applicability check opens its results with a summary (duties that may apply, already in force, next date).
- Pro can be sold again, behind the existing Checkout switch: `/pricing`, checkout, the return page and the customer portal are back. While Checkout is off nothing changes on the public site. When it is on, Free keeps three watches with the daily email and Pro adds up to 500 watches, Slack, webhook and RSS alerts, and saved applicability profiles. Accounts over the free limit keep every watch; alerts read the oldest three.
- Refunds and chargebacks end Pro access: payments are recorded, and a full refund or a lost dispute of the latest payment revokes the subscription it paid for, without rewriting the provider's status. Admin → Billing and the account page say why.
- `/funding`: how the project is paid for, every funder above $1,000 a year (none yet), and the rules that keep funders, subscribers and the related product out of what the records say. `Organization.ownershipFundingInfo` points to it; the footer links it.
- Header "Sign in" or "Account", and account links in the mobile menu.
- A strategy note, a Search Console analysis and a draft NLnet Restack application, as working documents; none of the three was committed to the repository.
- Automatic deploys. Each commit that reaches `main` is deployed by the *Deploy* workflow once CI's finishing jobs and the Security workflow are green for it, over an SSH key whose only permitted command is the deploy script, which refuses any commit not on `main`, waits for the new container, probes the site and rolls back to the previous commit if it does not come up. The same script runs by hand. Setup is four repository secrets and one `install` on the host (`deploy/README-docker.md`, *Automatic deploys*).
- A People page at `/team`: the maintainer, the research contributors who have joined (Kailash Bohara, Joyce Loksee Ho) and a place for independent advisors, each with a portrait, a bio in their own words and the links they chose. Affiliations are stated as identification, not endorsement, and the page says who may verify a record and who may not. Linked from the About page, the footer, the sitemap and llms.txt; every person is published as schema.org Person.
- The People page has its own share card, so a link to it previews as "People behind AIPolicyTracker" with who is listed, instead of the site card's headline. The card's URL moves when the list changes, which is what makes a platform fetch the new one.

### Changed
- Documentation layout: a documentation index (`docs/README.md`), a developer guide and an architecture page in `docs/`; `AGENTS.md` and `CLAUDE.md` at the root for AI coding agents; the operations notes moved from the root to `docs/operations/` (`content.md`, `data-updates.md`, `seo.md`); the strategy note, roadmap, launch check and early reports moved to `docs/archive/`. `SECURITY.md` gains supported versions, disclosure, safe harbour and scope; the pull request template gains type of change, issues and evidence; a *Question* issue form is added.
- The admin seeder reads `config('aipolicytracker.seed_admin')` and refuses the `.env.example` placeholder password outside local and testing. The settings provider and the admin Settings page read the environment through config, not `env()`.
- `deploy/deploy.sh` runs `php artisan queue:restart` after the release swap.
- PHP 8.3 is the minimum, matching the production image; CI tests on 8.3.
- A record whose file leaves `data/` is unpublished on the next import (policies with their duties, jurisdictions and changes), as controls already were.
- Weekly digest issues keep the dates they carried by value; deadline rows are rebuilt on every import, so an archived issue had been showing whichever deadline later took the old id.
- The record standing says "No change recorded as of <date>" only with a date, counting the record's own last check; with none it says the record has not yet been checked.
- The change desk counts a source as checked from the record's `last_checked_at` until the desk logs its own check, shows 25 sources a page, names records by title, and builds its queue once per request.
- Removed the unused axios, Flowbite and flowbite-react packages; the public and account style sheets are about half their previous size.
- AI policy and GRC glossary: 15 new terms (AI GRC, AI risk, the EU AI Act, Google's Secure AI Framework, the OWASP Top 10 for LLM Applications, prompt injection, data poisoning, algorithmic bias, AI lineage, AI impact assessment, AI bill of materials, shadow AI, AI explainability, AI hallucination, agentic AI), and ISO/IEC 42001, the NIST AI RMF and AI red teaming rewritten in the same form: the question, a sourced answer under 50 words, why it matters, related concepts. The glossary is grouped (governance, risk and compliance; AI security; EU AI Act concepts) and answers the five core questions as FAQ. The EU AI Act entry points to its record page instead of a second page; general terms (AI risk, AI GRC) are not linked automatically from records.
- Share cards for glossary terms (the term and its source) and the quarterly report (the quarter's headline figures); the China–US comparison is offered to search engines (both records verified at official sources). `SITE_SOCIAL_PROFILES` is documented as the place for the site's Wikidata item once it exists.
- Search index quality (audit: `docs/reference/seo-aeo-audit-2026-10-14.md`): a listing filtered by a value that names nothing, or by a single country, is `noindex,follow` (the country page answers that question); a listing page past the last is a 404; template releases recorded as changes are site updates (`WebPage`, `noindex`, out of the changes and news sitemaps), not news; an incident page is indexed with at least 25 words of description and a risk classification or a law on record.
- Structured data: policy, obligation, incident and transition-measure pages are `ItemPage` (a policy's main entity is its `Legislation` node, and `isBasedOn` names the official text and the open-data record); `reviewedBy` and `lastReviewed` are no longer emitted on article types; single records no longer declare themselves a `Dataset`.
- Risk-domain pages open with an answer composed from the taxonomy and the counts, and ask "Which laws on record cover this risk area?"; obligation pages link the glossary terms they use; four country answers no longer read "guidance, guidance".
- IndexNow: an hourly job submits pages published or changed in the admin (only pages offered to search engines).
- One corner-radius scale for the whole portal (4, 6, 8, 12 and 16px plus pills), applied by role: badges and checkboxes 4px, buttons, inputs and callouts 8px, cards, panels and tables 12px, dialogs 16px, filter chips as pills. Shadows and motion use shared tokens too. See `docs/reference/design-system.md`.
- Interaction: one focus outline that keeps each control's shape and survives high-contrast mode; hover styles only on devices that hover; invalid fields marked in red; public forms cannot be sent twice by a double click; disabled buttons look unavailable; balanced headings and tabular figures.
- The account screens no longer load Font Awesome or Flowbite from a CDN, and the security policy no longer allows either.
- The header search box appears from 1536px wide, so the header no longer runs off the edge at 1280px.
- Open-source readiness: the deploy guide no longer names the origin server or its user; the amCharts licence ships with the map and each build lists the licence of every bundled package; NOTICE covers fonts, amCharts (not open source), trademarks and team photos; the template licence wording no longer adds a restriction CC BY 4.0 forbids; e-mail addresses are dropped from republished incident report authors.
- Contributors: the pull request template has a data-only path and refers to the components that exist; README lists the PHP extensions needed; CONTRIBUTING says when to commit `public/build`; SECURITY.md, the module docs and the support guide match the repository; `.env.example` lost its duplicate keys and no longer refuses made-up addresses locally.
- No page loads a font from a third party, including the account screens and the verification e-mail.
- Five obligations whose citation was still a note to the reviewer (UAE PDPL, UAE AI Strategy, Nepal) are marked pending review, and the validator refuses a verified duty with a placeholder citation.
- Seven duplicate landing pages now 301 to the page for their subject: `/eu-ai-act` → `/policies/eu-ai-act`; `/ai-regulation-{usa,india,uk,australia}` and `/ai-governance-singapore` → the jurisdiction page; `/ai-policy-nepal` → `/ai-regulation-nepal`. Search Console showed them splitting the same queries with almost no clicks.
- Home: a "where to start" strip by reader sits under the search, the lower sections are compact lists and the FAQ folds; the page is about 37% shorter. It now calls itself an AI regulation and legislation tracker.
- Fonts are self-hosted instead of loaded from fonts.bunny.net; the logo files are 62% smaller and their alt text matches the wordmark; the jurisdictions map script loads only when the map is on screen.
- The policy explorer opens on binding law first. Obligation categories show their names. The updates hub summarises 90 days and labels top stories Urgent, High or Routine.
- Jurisdiction pickers start with fixed quick picks (EU, US, UK, China, India, Japan, Brazil, Canada, Singapore, South Korea), with regions collapsed and larger tap targets.
- Template pages state access the same way everywhere and hide download counts below 25.
- `/ai-risk` has a factual heading, and its trend heading follows the 12-month figure.
- Incident pages list "Laws on record for this risk area": matched by risk subdomain where the domain misleads, never a repealed, archived or superseded law, and with a note that a listed law covers the area rather than applying to the incident. Run `php artisan incidents:enrich --refresh` once after deploying to rematch stored lists.
- MIT AI Risk Repository entries are offered to search engines only with a description of at least 25 words (1,063 of 1,617); the rest stay reachable and `noindex,follow`.
- The quarterly report's title and description answer "AI regulation statistics", with answers to how many AI laws there are and how many countries have a national AI strategy. Obligation pages lead their description with the duty's own summary (54 shared one).
- Structured data names the site's other names (`alternateName`), and `knowsAbout` lists subjects rather than evidence-type labels.
- Dependencies: laravel/tinker 3.0.2 (constraint ^3.0), dodopayments/client 6.27.0, and the Symfony polyfills at 1.43.0. GitHub Actions pins moved to actions/checkout 7.0.1, actions/setup-node 7.0.0 and the current CodeQL action across every workflow. Both are the open Dependabot updates, applied and verified here with the full test suite while the pipeline cannot run.
- Titles and headings use the terms people search for: *AI Policy Tracker: Free Global AI Law and Policy Tracker* (home), *AI policy map* and *AI regulations around the world* (jurisdictions), *{Country} AI Policy & Regulation {year}* (jurisdiction pages), *AI Policy Template* (acceptable use policy), *AI Policy Training* (AI literacy plan), the Nepali year 2082 on the Nepal page and *AI policy* on the India page; template type pages read *AI …*.
- The organisation is named Certifyi AI in the site's structured data, NOTICE, governance and reviewer declaration, and is the default legal entity name (`LEGAL_ENTITY_NAME` overrides it).
- `flowbite-react` and `flowbite` are dev dependencies: they feed Tailwind at build time and nothing imports them at run time. The CI npm audit covers what ships (`--omit=dev`); the Tailwind 3 glob chain's `braces` advisory, which has no fixed version short of Tailwind 4, is recorded as accepted in the scanning reference.
- Admin: the sidebar stays in view while the page scrolls, is grouped (Overview, Content, Audience, Operations, Administration, Your account), has a *Go to* filter (press `/`) and collapses behind a Menu button on phones. The dashboard opens with *Needs attention*: failed jobs, email not sending, admins without a second factor, submissions waiting, stale records, bot protection off, jobs that never ran and unconfirmed subscribers, most serious first and only for accounts that can act on them. Four key figures, system health and the latest submissions follow. The admin stays light when the system is dark.
- The throwaway-domain refresh is shown as off, not failed, while no list source is set, so an old failure of it no longer reads as a live problem.
- Menus show five to seven entries per group, then a link to the group's hub, instead of 60 links in six panels. Jurisdictions is its own group; Frameworks moved under Guides.
- Record pages: Save and Follow are the two buttons; Copy link, Share, Report a correction and How we verify are text links. On a policy page the actions sit in the header and the sidebar's *At a glance* card, which repeated the key facts table's dates, is gone.
- Listings: active filters are named chips above the results (one per value, each removing only itself, with *Clear all*), the result line reads "12 of 187 instruments match", and every filter option shows how many results it would give with the other filters as they are.
- Lists show one compact verification mark (a check, *Verified* and the date); the full line and the reviewer are in the tooltip and on the record page.
- On phones the law-to-evidence strip on the home page is one line per step and the hero is shorter, so the latest updates start about one and a half screens down.
- Template pages open with an answer and a how-to, and carry `ItemPage` with a `DigitalDocument` main entity.
- Home page, after an answer-engine audit: every section opens with a sentence that says what the list under it is; three section headings are the questions readers ask; the audience and role cards link from their title rather than the whole card, so a fifth less of the page is link text; the meta description is shorter; the footer's small SVG icons load eagerly; the subscribe form's honeypot field has a label; the hero copy is in shorter sentences; and the page's data is cached for five minutes.
- A source link is marked `nofollow` only when it leaves the site. A change whose official source is one of our own pages (a template release) carried the mark too, which told crawlers not to follow a link into the site.
- The disclaimer names what it is and whom to consult: "Disclaimer: … consult a qualified lawyer", in the footer and in the per-page notice.
- FAQ questions are headings (`h3`) rather than definition terms, so an answer engine reads each as a section.
- Major front-end and tooling upgrades: React 19, Inertia 3 (`@inertiajs/react` 3 and `inertiajs/inertia-laravel` 3), ESLint 10 and Node 26. Node is pinned in `.nvmrc` and `package.json` `engines`; CI, the security workflow and the Docker build stage read it.
- ESLint's React rules come from `@eslint-react/eslint-plugin`, because `eslint-plugin-react` has no ESLint 10 release. The legacy React components were updated for React 19: `ref` as a prop instead of `forwardRef`, `use()` and `<Context>` for the dropdown, and a window-width store instead of setting state inside an effect.
- `config/inertia.php` points Inertia at `resources/js/Pages` and turns SSR off. No route renders an Inertia page any more (sign-in, registration and the profile are Blade), so the React pages are legacy and could be removed.
- npm 11 blocks package install scripts by default; `@parcel/watcher`'s build-from-source fallback is denied in `allowScripts` because its prebuilt binary is used.

### Removed
- `azure/` (the App Service startup script and nginx config). Production runs on the Docker host; `docker/entrypoint.sh` is the startup path.
- The "Turn obligations into … with Certifyi" banner on eleven page types and the promotional footer sentence. The related product is now named only where the free self-assessments run on it, and in the disclosures on About, Funding and the reviewer roster.
- The GitHub Sponsor button no longer points at certifyi.ai; it points at `/funding`.
- A page per glossary term (`/glossary/{term}`, 22 terms): the definition first, its source, the laws and duties on record that use it and related terms, with `DefinedTerm` and FAQ markup. Policy pages link the terms they use. Review: `docs/reference/seo-aeo-review-2026-10-05.md`.
- "Recompute incident links" on Admin → Jobs and schedule: runs `incidents:enrich --refresh` from the browser, so stored law lists can be rematched after the rules change without shell access to the host.
- An `ai_referral` analytics event for visits from answer engines and AI assistants (ChatGPT, Perplexity, Claude, Gemini, Copilot and others), under the existing consent.
- Free self-assessments at `/self-assessments`: 30 short questionnaires (EU AI Act, risk classification, FRIA, ISO/IEC 42001, NIST AI RMF, US state laws, AI security, governance, privacy and fairness), filterable by type and region. Record, framework, template, audience and guide pages show at most two that fit, in place of the related-product note rather than beside it. They run on Certifyi, a related product; a score is a self-check, not an audit.
- `/ai-policy-examples`: national AI policies and strategies on record (108 from 100 jurisdictions), by region and newest first, with a pointer to the company AI policy template.
- A home-page FAQ (what an AI policy tracker is, whether it is free, the map of AI regulations around the world, coverage, the free AI policy template, how current it is) in FAQPage markup.
- Admin: every list filters, sorts and exports what it shows (audit log, submissions, subscribers, template requests, tool downloads, users, job runs, tools, subscriptions, review queue), and the dashboard's figures carry 30-day trend lines and open the rows behind them. Guides and downloads is split into an overview and three filterable views. The admin reads in Poppins. Findings and dispositions: `docs/reference/admin-review-2026-10-05.md`.
- Answers to the questions people search for in this niche, on the page they land on and in FAQPage markup, all from the records: which countries have AI laws (jurisdictions directory), whether the EU AI Act applies outside the EU and what a high-risk system is, what any law with prohibited-practice duties prohibits, whether a country with states has a federal AI law and which of its states have one, and what an acceptable use policy, risk register, impact assessment and system inventory should contain (from the templates themselves). Mapping and sources in `docs/reference/search-questions-2026-10.md`.
- Site-wide search at `/search` (noindex): jurisdictions, laws, obligations, controls, templates, guides, glossary terms and changes, grouped, title matches first. A search field in the header on wide screens, an icon below that, a labelled Search button beside Menu on phones, and a search field at the top of the mobile menu. The site's `SearchAction` points at it.
- A hub page per navigation group (`/explore/{group}`) listing every page in that group under its section heading.
- Dark mode following the system setting (`prefers-color-scheme`), with charts, the world map, the paginator and heat maps given dark palettes; the admin is unchanged.
- Cloudflare Turnstile keys can be set in Admin → Settings → Bot protection, with a button that checks the secret with Cloudflare; the check also runs on the contribute, subscribe and sign-up forms.
- Five templates (South Korea AI Basic Act checklist, Texas TRAIGA checklist, US state AI law matrix, public-sector AI use-case inventory, synthetic content labelling plan; 41 in all), landing pages per framework and per document type, and eight guides grounded in the records.

### Fixed
- SEO and answer-engine crawl of every sitemap URL (`docs/reference/seo-aeo-audit-2026-10-19.md`): 107 broken internal links fixed (country and state pages linked an updates page that exists only once a change is recorded; controls and the framework comparison linked four framework pages that do not exist yet; `/open-data` linked a repository file the site does not serve); `/ai-risk` shows its FAQ answers, now computed from the incident snapshot instead of hard-coded; `llms.txt` lists one item per line and says commercial use is allowed.
- India's "Is there a federal AI law?" answered yes from its data protection act while the page said it had no AI law; the Asia hub counted privacy laws and bills as binding AI law. Both now count adopted, AI-specific instruments.
- The open-data release history states the live counts (the first release keeps its historical figures, labelled as such), and the web app manifest no longer names a jurisdiction count.
- Nepal's 2024 concept paper was shown as both adopted and under consultation: it now carries its publication date and the superseded status its own note gave it. Timelines show one line per instrument per day.
- Sitemap `lastmod` is the date a record's content last changed (a revision, a verification or first publication), not the deploy time.
- Country and region titles no longer carry the year; listing, status, audience, landing and comparison titles are written to fit instead of being cut with "…".
- A noindex page no longer declares a canonical pointing at another URL.
- HowTo markup is no longer emitted (the steps stay on the page); one Dataset node, on `/open-data`, carries the coverage dates, every export and the DOI once minted, and other pages refer to it.
- The home page heading reads as two phrases, and a country page shows "Upcoming deadlines" only when there are some.
- Deploys purge the Cloudflare cache when `CLOUDFLARE_API_TOKEN` and `CLOUDFLARE_ZONE_ID` are set, so robots.txt, sitemaps and llms.txt are not served stale.
- `/freshness` and the change desk measure only changes dated since measurement began; changes recorded today from earlier research had shown a median lag of hundreds of days.
- Queued X posts whose change has been unpublished are skipped, and a post is claimed before it is sent, so the scheduled run and "Send now" cannot both post it.
- Paginated listings and API pages end every sort on the record id, so rows that tie (most share the import's timestamp) no longer move between pages on PostgreSQL; undated records sort last on both engines.
- API page links follow the configured site address, not the host the first caller sent.
- The AI Incident Database sync walks through a bulk edit that gives more than one run's worth of incidents the same timestamp.
- `policy:import` takes a lock in the shared cache, so two containers or the scheduler cannot import at once.
- Deploys had been held since the morning: the secret scan read X's published OAuth example in a test as a secret, and the repository-wide lint rejected `scripts/npm-audit.mjs`.
- The verification budget is 98 (from 60), with the reason recorded: 38 binding sub-national records, all pending review, joined the critical rules; nothing already confirmed regressed.
- `deploy/README.md` described no scheduler and no queue worker; it now lists the scheduled jobs and the single `schedule:run` cron entry, and says the queue worker idles because mail is sent during the request. `.env.example` lists the keys config reads that it lacked.
- A record de-verified in the admin no longer gets a false revision on each import, and the obligation JSON id now reads AIPT-OBL.
- `/id/` accepts lower-case ids; the policy summary in the API carries `content_version`.
- Reliance counts weeks from Monday everywhere and counts alert clicks on record pages only.
- `deploy/backup.sh` reads its environment file without evaluating it.
- Performance: settings are read with one query per request; foreign-key columns are indexed (run `php artisan migrate`); `llms-full.txt` went from 325 queries to 22, and the completeness report checks duties and controls in one query each; expired database-cache rows are pruned hourly; sitemaps, feeds, `llms.txt`, OpenAPI and share images no longer start a session or set cookies, and the incident and risk sitemap sections (thousands of rows each) are cached for 15 minutes.
- Data checks: `policy:validate` now refuses a duty pointing at a section, or a deadline pointing at a duty, that the record does not have; two EU AI Act references fixed accordingly.
- The AI Incident Database sync walks changes oldest first, so a run stopped by its cap no longer skips the records it did not reach.
- `llms.txt` lists permanent ids, `/id/`, the citation format, `/freshness` and `/independence`, and no longer contains HTML entities.
- Accessibility: links in list items are underlined; the mobile filter sheet keeps focus inside while open and returns it on close; the desktop and mobile filters no longer share ids; the key-dates table can be scrolled by keyboard; the paginator summary is readable in dark mode; the admin account menu's name starts with its visible text; the sign-in and registration screens have a page heading at every width; the password confirmation screen has a heading; `[hidden]` always hides.
- The policy page's change list is in date order, a change summary no longer ends in two full stops, and the duty page's history has one heading.
- The footer links to `/freshness` and `/independence`; the subscribe form uses the searchable jurisdiction picker.
- `.env.example` lists `CHANGEDESK_*`, `SOCIAL_CARD_DISK` and `X_ENDPOINT`; the measurement and history start dates are configurable rather than fixed in the views.
- The sign-in page's side panel uses the brand colour tokens; the raw colour values it used were not in the built stylesheet, so the panel showed without its background.
- Question headings name state and regional instruments with "the" ("Is the Illinois AI Safety Measures Act in force?"), and the country page asks which of its states have their own AI laws.
- A frozen quarterly report stays as frozen: running the freeze again returns the snapshot already taken instead of recomputing it.
- A change entered unpublished counts as news from the day it is published, not the day it was created (news sitemap and the X posting window).
- The deadline calendar says "Status changed" when only a deadline's status changed, and "Moved" only when its date did.
- `/api/v1/incidents?domain=N` filters by the MIT domain number as documented (it returned nothing), and `country=` accepts lower-case codes.
- The weekly digest goes out every week (a 07:00 send last Monday no longer counts as "this week"), and each issue covers the changes since the previous issue, including ones dated earlier but imported after it, without repeating any.
- Daily alerts include a change imported, or backdated, after the previous alert (within 30 days of its date); a same-day re-run no longer sends twice on SQLite. Neither the digest nor alerts list deadlines of unpublished records or deadlines that were superseded.
- A verification decision already exported to `data/` no longer overrides the file on every import, so a record later marked `needs_update` there shows as such.
- An admin takedown survives the nightly import, and republishing restores the first-published date. Decisions are kept in a new `record_publications` table (run `php artisan migrate`; existing data is not touched).
- An administrator's name can no longer be changed through the template download form.
- Admin two-factor sign-in: after 10 wrong codes in a day, authenticator codes are refused until the next day (recovery codes still work) and the account holder is emailed.
- "Sign in" on public pages opens a reader sign-in ("Sign in to AIPolicyTracker", with "Create a free account") and returns to the page it came from; only paths on this site are accepted as the return address.
- The `ai_referral` event is sent when the reader consents on the landing page (it was checked before analytics could load), with `ai_engine` and `landing_path` parameters and more engines recognised.
- Jobs that act on live data or send mail now ask before running; the job table no longer shows a stray "@else".
- Invitations no longer say "sent" when the server's mailer delivers nothing; the account page offers the link to copy instead.
- "Report a correction" on a transition measure returned a server error; it now opens the form with the measure named.
- The review queue no longer records a decision the data check would refuse (a record with no official source).
- An import runs a third fewer queries (8,024 to 5,361), with an identical result, which shortens both test jobs.
- The EU AI Act summary separates entry into force (1 August 2024) from first application (2 February 2025).
- Accessibility: links in body text are underlined, heat-map text contrast fixed, paginator ARIA fixed, heading order on listings, unique attribution landmarks, and chart data tables no longer cause sideways scrolling on phones.
- Ticking "send me the digest" at sign-up or on the account page now subscribes the address to the weekly digest once it is verified (it used to record consent and send nothing); unticking it, or unsubscribing from any issue, turns it off in both places.
- The AI Incident Database API began answering incident queries with "log in to the database" (401). The daily live sync now recognises that, pauses with a clear note on the dashboard and the External data page instead of failing every day, and resumes when `AIID_API_TOKEN` or `AIID_API_COOKIE` is set; incidents keep updating weekly from the public AIID backup.
- Record changes, job runs and imports no longer flush the whole cache store, which reset the sign-in, two-factor and invitation rate limits and the scheduler heartbeat; content caches move to a new generation instead.
- Admin exports keep every row in the list's order (they dropped and repeated rows under a date sort), the subscriber export follows the on-screen filter, and exports and bulk actions are recorded in the audit log with what they touched. Refused forms are logged as failures.
- Deleting a user no longer lands on a 404; publishing keeps a record's first published date and leaves deliberately hidden obligations hidden; a job run skipped because the job was already running no longer reads as a failure; settings and permissions no longer lose what was typed when the password is re-confirmed.
- Search treats `%` and `_` as characters on SQLite (an underscore matched every record).
- The EU AI Act record's own question on dates gave the pre-Omnibus timetable beside the generated, current one; it now matches the record's key dates. The US record named Colorado SB 24-205 as binding, though the Colorado record shows it repealed by SB 26-189 before taking effect.
- Sticky elements (the admin sidebar, record-page sidebars) did not stick, because `overflow-x: hidden` on the page made the body its own scroll container; it is `clip` now.
- Pages whose view placed its own FAQ (templates, policies, guides, landing and hub pages and others) printed the questions twice, because the layout printed them as well. The layout now adds them only when the view has not.
- EU AI Act: Article 50(2), 50(3) and 50(4) apply from 2 August 2026, as the record states; an earlier batch had moved them with the high-risk duties.
- A policy page's *Templates built on this law* block no longer disappears when the policy has no related policies.
- User management: a page per account (capabilities and where they come from, sign-in, invitation and role history, changes made to and by it), invitations by email with a role and a week-long set-password link, bulk role, suspend, restore, verification and delete, last sign-in, access-review filters (admins without a second factor, dormant admins, pending invitations), sorting and CSV export.
- Editable role permissions: owners edit the role × capability matrix, with defaults in code, a reset per role and password confirmation. Settings, billing and user management can never be given to a role.
- A glossary (`/glossary`) of 22 sourced AI governance terms plus the defined vocabulary, one anchor and one `DefinedTerm` per term.
- IndexNow: changed pages are submitted after each import when `INDEXNOW_KEY` is set; `php artisan seo:indexnow` submits by hand.
- Answer boxes on control and change pages; computed questions on curated comparisons; every template and curated comparison in `llms.txt`; transition measures in the sitemap; `lastReviewed` on verified records; editorial-policy properties on the Organization.
- Ten templates: high-risk deployer pack, use-case intake and triage, GPAI provider kit, conformity assessment and QMS, DPIA supplement, decision explanation and appeal, employment bias audit, change log and substantial modification test, frontier safety framework, regulatory horizon scan (36 in all).
- Re-importing unchanged data no longer moves every record's modified date (and with it `dateModified`, sitemap `lastmod` and IndexNow submissions) to the deploy time.
- `robots.txt` gives the named answer-engine crawlers the same disallow rules as everyone else.
- Share previews showed the old static picture with "117 jurisdictions · 182 instruments" painted into it, on every page, because the production image had no TrueType font and the card renderer fell back without a word. The image now installs `font-dejavu`, and the Security workflow runs `social:doctor` inside the built image so a fontless image is a failed build rather than a quiet fallback.
- The nightly AI Incident Database sync had failed every night since the image started running as `www-data`, and "Run now" on it was a 500: the storage volume still carried root ownership from the image before, and the sync's last step writes a snapshot there. The database rows were updated each night regardless; only the snapshot and the exit code were wrong. Compose now runs a one-shot `storage-init` container as root before the app, which chowns the volume, so a deploy repairs it; the entrypoint warns at boot if any storage path is unwritable.
- The throwaway-domain refresh job was scheduled every Wednesday with no source URL, and the command refuses to run without one, so it failed every week. The source now comes from `EMAIL_DISPOSABLE_SOURCE`; unset, the scheduler skips the job and the admin button's failure names the variable.
- The static fallback image itself is redrawn from the same design with no figures in it, so a host that cannot draw cards no longer shows a count that stopped being true. The site card's footer no longer runs into the domain.
- `PHP tests (PostgreSQL)` had never once reported. It was in progress on every one of the last eight commits, including several that predate this branch, and the oldest had been running for five hours; GitHub would have killed it at the six-hour default. Because GitHub serves no log for a job that is still in progress, nothing could be read from it while it ran, so the failure was both slow and invisible — and the divergence the job exists to catch (debt #15's `/reviewers` 500, the retried-webhook 500) has therefore never actually been guarded in CI. Every job in every workflow — all seventeen, across `ci.yml`, `codeql.yml`, `composer-lock.yml`, `deploy-check.yml`, `gates.yml`, `refresh-external-data.yml`, `release.yml`, `security.yml`, `uptime-self-heal.yml` and `validate-data.yml` — now carries a `timeout-minutes`, so a stuck run fails inside the hour and publishes its log. The deployment check needed one for the same reason: thirty probes against a live origin that accepts a connection and then stalls will hold a job open well past the time the probes themselves should take. The cause was then found and fixed. PostgreSQL plans a query from the statistics `ANALYZE` collects, and `ANALYZE` counts only committed rows; `RefreshDatabase` seeds inside a transaction that is rolled back and never committed, so on a fresh database the planner was told every table was empty and chose the plan that suits no rows and ruins thousands. A `count(*)` over 117 obligations took 18 seconds, and a listing re-runs that count once per facet, so a single page never finished rendering — which is why the job ran for hours while the SQLite job passed in eleven minutes. `Tests\TestCase` now runs one `ANALYZE` per test, on the first request, on PostgreSQL only; it costs the SQLite job nothing. `tests/Feature/Site/PublicSiteTest.php` went from hanging for ever at its eleventh test to `OK (27 tests, 474 assertions)` in 2m43s. See debt #49.

### Security
- Settings saved in the admin are no longer written into the configuration cache, where decrypted keys sat in plain text and a cleared key stayed live until a restart.
- Feeds, sitemaps, machine-readable files, embeds and search suggestions that are publicly cacheable start no session, so no cached response carries a visitor's session cookie.
- The outbound address check unwraps 6to4 and local-use NAT64 addresses and refuses Teredo and site-local ones.
- API tokens expire after a year unless `SANCTUM_EXPIRATION_MINUTES` says otherwise (0 or empty: until revoked). Existing tokens older than a year stop working.
- Invitations have their own token table (`invitation_tokens`; run `php artisan migrate`). An invitation and a password reset no longer overwrite each other, and a reset token is never accepted for seven days as an invitation. Invitations sent before the upgrade must be re-sent.
- Alert webhooks also refuse IPv6 private, IPv4-mapped and documentation, benchmarking and multicast addresses, and an address that does not resolve when sent.
- Alert webhooks: an address that is, or resolves to, a loopback, private, link-local, shared or reserved address is refused when saved and again when sent; the connection is pinned to the checked address, redirects are not followed, and connection errors are no longer shown verbatim.
- API tokens are revoked when all sessions are ended (password reset, suspension) and are refused for a suspended account; `SANCTUM_EXPIRATION_MINUTES` optionally sets a lifetime.
- Pages whose address carries a token (subscription confirm and unsubscribe, password reset, invitation, email check) never load analytics, so the token cannot reach an analytics report.
- Invitation emails printed the inviter's account record (email, last sign-in, second-factor fields) where they meant the inviter's name. Only the name is sent now.

## [1.0.0] - 2026-09-27

First tagged release. It covers everything built since the project moved to structured, source-backed records, and closes the ten-phase search-and-growth roadmap (`docs/plans/roadmap.md`). The entries after this summary are the detailed history, newest first.

### Added
- Titles and addresses: one title generator with a 60-character budget, no internal identifiers in titles, headings or slugs, descriptive slugs with 301s from every old address, and a crawl of every sitemap URL in CI (`php artisan seo:audit`).
- An AI policy updates hub with significance levels, a Google News sitemap, an RSS feed per jurisdiction and a newsletter archive.
- Answer-first record pages: a short answer, a key-facts table and questions and answers on every policy page.
- Incident pages with brand-safety rules, harm domains and the policy angle of each incident.
- A templates library: 18 XLSX and DOCX templates generated from the records, versioned, previewed and free to download (`/templates`).
- Country hubs, regional hubs and comparison pairs (`/ai-regulation-*`, `/compare/*`).
- A deadline engine that works out which dates apply, with .ics and PDF exports (`/deadlines/which-date-applies`).
- Watches with email and webhook channels, recorded consent, one-click unsubscribe, a watches API and an obligations register export in XLSX, CSV, JSON and PDF.
- An AI economic transition tracker and a displacement policy index (`/ai-economic-transition`).
- A quarterly State of AI Regulation report, embeddable widgets, a page per reviewer and localised hubs in Spanish, Indonesian and Brazilian Portuguese.
- An admin review queue that acts on a selection for every record kind (policies, jurisdictions, controls, change log entries, transition measures): verify, publish or unpublish the ticked rows or everything a filter matches, with one attestation. Submissions, subscribers and tools take bulk actions too.
- A request ID on every response, shown on the error page and written with every log line, so a reported error can be found.
- Eight more AI governance templates, 26 in all: AI Model Card, AI Data Governance Register, AI Audit Evidence Tracker, AI Literacy and Training Plan, AI Post-Market Monitoring Plan, AI Contract Clause Library, AI Red-Team and Evaluation Test Plan, and AI Governance Board Reporting Pack.
- Template downloads are requested with a work email: name, company, work address (consumer and throwaway mailboxes refused), terms consent and Cloudflare Turnstile. The files arrive as links signed for seven days; requests are listed and exported in the admin.
- An interactive world map of AI regulation (amCharts 5) on `/jurisdictions` and the State of AI Regulation report, loaded only where it appears.
- A Deployment check workflow that reports which shipped features the live site is serving, and a Release workflow that runs from a version tag or from the Actions tab.
- `.github/workflows/security.yml`: secret scanning of the full history (Gitleaks), SAST (Semgrep), dependency audits (composer, npm, Trivy), IaC (Trivy, Checkov) and a container image scan on every pull request; ZAP DAST and an active API scan weekly. Dependabot for composer, npm, Actions and Docker. See `docs/reference/security-scanning.md` and the assessment in `docs/reference/vapt-2026-09-24.md`.
- `data/LICENSE` (CC BY 4.0) and `GOVERNANCE.md`. The API list responses and the CSV and NDJSON exports state the data licence. NOTICE lists the data and third-party dataset licences, and no longer names libraries the project stopped using.
- The maintainer is on the reviewer roster (`data/reviewers/bhaskar-bhatt.yaml`) with a declared interest in the related commercial platform. Nobody could mark a record verified before this: the data validator refuses a signature from a name that has not published a declaration, so the roster had to have somebody on it before the first verification could exist.
- Bulk verification in the review queue. A reviewer who has just read a jurisdiction's instruments end to end selects them, makes the attestation once and records the lot; each record still gets its own dated, named decision that survives re-import and exports to `data/`. The one-at-a-time form was the right shape for a single careful pass and the wrong shape for a reviewing session.
- **Jobs and schedule** in the admin area. Every recurring job (weekly digest, daily alerts, incident sync, external and policy imports, validation, freshness, coverage, domain-list refresh) is catalogued once, runs on its own timetable through Laravel's scheduler, and can be run from the browser. Each run is recorded with who or what started it, how long it took and how it ended, so the dashboard and the jobs page can say when a job last ran instead of an operator guessing. Jobs that send e-mail or rewrite data ask for the password first. The cron endpoints record their runs the same way, and the container runs the scheduler itself, so the platform no longer depends on GitHub Actions to do its recurring work.
- Eleven more settings an operator can change from the browser instead of a deploy: the official contact address, the X handle, an external newsletter URL, the Google Analytics and Cloudflare Analytics tokens, whether analytics wait for consent, whether drawn social cards are used, whether throwaway mailboxes are refused, the staleness threshold in days, and the Search Console and Bing verification tokens. Each overrides the environment value; an empty field keeps it.
- Fifty-five obligations, taking the corpus from 57 to 112, each meeting the record gate: exact article, actor, applicability, effective date, evidence, framework references and at least one control. EU AI Act from 19 to 44 (Articles 16, 18 to 22, 25, 26(4) to (11), 50(2) to (5), 52 to 55, 86 and the Article 6(4) documentation duty); Colorado SB 24-205 from 4 to 10; Texas TRAIGA 7; NYC Local Law 144 5; Korea's AI Basic Act 9; California SB 53 from 2 to 5. All pending human verification; the reviewer flags are in the records' confidence levels and in the strategy note.
- **Controls**: the layer between a duty and its evidence. Twenty-six original control records (`data/controls/*.yaml`, schema `control.schema.json`) each state what an organisation operates, who owns it, how often it runs, the evidence it produces (from a new `evidence_type` taxonomy of 23 terms), the MIT AI Risk Repository subdomains it addresses and the standards clauses it corresponds to. Every one of the 57 published obligations now names the controls that `satisfy` or `support` it (131 links), the validator refuses a dangling reference, and the importer unpublishes rather than deletes a control that leaves the corpus. Pages: `/controls` (filterable by kind, with totals) and `/controls/{slug}`, which lists every duty the control serves grouped by jurisdiction, the evidence table, the risk areas with live incident counts, the clause references and a governance card. Obligation pages show the controls that meet them and an evidence table; policy and jurisdiction pages roll up the controls that meet their duties; framework pages count controls, evidence types, risk areas and incidents and list the controls that cite them. Machine forms: `/controls/{slug}.md`, `/api/v1/controls`, `/open-data/controls.csv|.ndjson`, `/sitemap-controls.xml`, a section in `llms-full.txt` and the OpenAPI description.
- **Audience pages** at `/for/{audience}`: ten cuts of the corpus by role (providers, deployers, general-purpose model providers, public sector), sector (healthcare, financial services, education) and use case (hiring, generative AI, biometrics), generated from the taxonomy terms every obligation carries. Each lists the recorded duties by jurisdiction, the controls that meet them sorted by how many they satisfy, the evidence to keep, upcoming dates, the latest changes and a governance card. A cut with fewer than five duties is served but not indexed or advertised in the sitemap.
- `/frameworks/compare`: the frameworks side by side (type, binding, certification, publisher, how many controls cite each) and a matrix that, for every category of legal duty, counts the controls meeting those duties that have a home in each framework. The reuse question answered from the recorded mappings rather than asserted in prose.
- Four registry entries for what a control may cite, each with a `kind` so a principle, a threat model and a certifiable standard stop sharing one badge: ISO/IEC 23894 and ISO/IEC 42005 (assessment methods), the OWASP Top 10 for LLM Applications and MITRE ATLAS (threat models, cited by entry and mitigation identifier).
- A "law → duty → control → evidence" strip on the homepage with live counts, each tile the page that lists what it counts; audience entry points on the homepage; a shared stat-tile component so every count on the site is set the same way; Controls and By-role links in the navigation and footer.
- `docs/modules/controls.md`, and a research note on the strategy behind all of this at `docs/strategy/ai-governance-intelligence.md`.
- An official mailbox, bhaskar@aipolicytracker.org, published everywhere a person or a machine looks for one: the About page and footer, `SECURITY.md`, the code of conduct and contributing guide, the issue-template chooser, the Composer and npm manifests, `llms.txt`, the OpenAPI description, the `Organization` structured data (as `email` and a `ContactPoint`) and a generated `/.well-known/security.txt` (RFC 9116) whose `Expires` field can never fall into the past. The address is one configuration value, `CONTACT_EMAIL`, so a fork changes it in one place.
- A page for every change-log entry at `/changes/{slug}`. A development that only existed as an anchor on a list could not be shared, cited or returned as an answer on its own; the page states what changed, what it means in practice, the official source, the review status and the related changes, is described as an `Article` dated by the event, and is what the RSS feed, the digest e-mail, the policy page's history, the Markdown context file and the changes sitemap now point at.
- "Cite this record" on every policy, jurisdiction, obligation and change page: the record's address, the date read and the official text it rests on, in the format the open-data page already publishes.
- A named reviewer, where one has verified the record, shown beside the verification line and published as `reviewedBy` in the page's structured data, with the organisation as `author`. Only a verified record names anybody.
- `rel="alternate"` links from each record page to its JSON and Markdown forms, and `X-Robots-Tag: noindex` with a `Link: rel="canonical"` header on those forms and on the CSV and NDJSON exports, so an index treats them as the page in another shape rather than as competing documents.
- `og:locale`, `twitter:site`, `rel="license"`, a web manifest, a 180px Apple touch icon, 192px and 512px icons, and a real `favicon.ico`: the file served at that address was zero bytes.
- Explicit `robots.txt` groups for the answer-engine and assistant crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended and the rest), each allowed on the same terms as every other reader, so a future change to the stance is a decision rather than an accident of the default.
- A regression suite for the search and answer-engine surfaces (`tests/Feature/SeoSurfacesTest.php`) and for the proxy-trust rule (`tests/Feature/TrustedProxiesTest.php`).
- Two sitemap sections, `incidents` and `risks`. Roughly 1,700 recorded AI incident pages and 2,500 MIT AI Risk Repository entries were reachable, indexable and listed in no sitemap at all, which accounts for most of what Search Console reported as discovered and not indexed; the index went from 593 URLs to 4,756, each with a last-modified date from a real record timestamp. Both sections read the table in lazy chunks so the largest sitemaps do not have to be held in memory whole.
- The two dataset descriptions that were missing, on the AI risk overview and the latest-incidents page. A dataset a machine cannot summarise is one it will not cite, and Search Console reports the absence as a missing required field. A test now asserts every dataset the site publishes states its name, description, URL and licence.
- Structured data on every page rather than some of them. `Organization` and `WebSite` were emitted on the homepage alone, while every inner page carried `isPartOf` and `publisher` references to identifiers that resolved to nothing when that page was fetched on its own, which is exactly how an answer engine reads a record page. Both nodes now appear everywhere, and every page describes itself with exactly one page node carrying an identifier, its language, its publisher and a link to its own breadcrumb trail. Thirteen page types that carried nothing but a breadcrumb trail now say what they are. A record page also publishes a `Dataset` naming the JSON and Markdown files that actually serve it under the corpus licence, so a client is told the page is a structured record at a stable URL rather than prose about one. Pages that enumerate records carry a list whose stated count matches what it lists; the change log and the deadline calendar name their feed and calendar distributions. What the publisher claims to cover is read from the corpus: `areaServed` names only regions with published jurisdictions and `knowsAbout` comes from the taxonomy, with a test comparing the claim against the database, because a global remit the records do not support would be the same overclaim in machine-readable form.
- CI runs the full PHP suite a second time against `postgres:16`, the engine production uses, after running the migrations and the policy import exactly as the deploy does. The suite had only ever run on in-memory SQLite, and the two disagree in ways that reached production silently: an unmatched double-quoted identifier is a string literal in SQLite and an error in PostgreSQL, which took `/reviewers` down, and a constraint violation poisons a transaction in PostgreSQL but not in SQLite, which is the webhook bug above. The new job found that one on its first run. Closes technical debt #15.
- A privacy policy at `/privacy` and terms of use at `/terms`, served by the application and linked from the footer of every page, from the sign-up form and from the sitemap. The sign-up checkbox asked readers to accept terms and a privacy policy that resolved to the About page whenever two optional environment variables were unset, which is how the site shipped, and the download gate recorded that acceptance. The privacy page is built from the real schema rather than boilerplate: it names the account columns that exist, states that page counts carry no identifier, that analytics do not load before consent, that no card data touches this application, and that the sign-up IP address is the one field kept in full rather than hashed, which is recorded as technical debt instead of glossed. Two facts that cannot be derived from the codebase, the address for data requests and the governing law, are omitted rather than invented, and appear as soon as they are configured. An externally hosted policy still overrides both pages.
- Registration, the newsletter, a change of address on the profile and the contact address on a contribution now refuse temporary and disposable mailboxes. Work and personal addresses are equally welcome — the rule exists because an alert sent to an inbox that expires in ten minutes never reaches anybody, and because subscriber and download counts should describe people who can be reached. Four checks in order: a trusted-provider list that wins outright so no heuristic can refuse a long-held personal mailbox, RFC 2606 reserved names, a curated list of throwaway domains, and where the domain's mail actually goes. The last is the one that earns its keep: a throwaway service rotates thousands of domains through a handful of its own exchangers, so blocking the exchanger stops the domains no list has catalogued. Measured against 400 known throwaway domains, 62.5% are refused and only 0.2% of that came from the static list; 50 out of 50 legitimate work, regulator, university, hospital and freemail domains were accepted. Shared infrastructure that real organisations use (Cloudflare Email Routing, Google Workspace, Microsoft 365, Amazon SES, Mailgun, ImprovMX, Forward Email, Zoho) is deliberately excluded, and alias services such as SimpleLogin and Hide My Email are accepted because they forward to a mailbox somebody reads. Anything the resolver cannot answer is accepted, and a control lookup means a DNS outage cannot become a sign-up outage. Sign-in and password reset are deliberately not policed, so no existing account is stranded. `php artisan email:check` explains any refusal down to the list entry; `php artisan email:domains-refresh` loads an operator-chosen list into an untracked overlay.
- Structured data for answer engines: a binding instrument is now described as schema.org `Legislation` — its jurisdiction, issuing body, type, adoption and application dates, official source, and `legislationLegalForce` stating in a controlled vocabulary whether it is actually in force, which is the question most often got wrong. Non-binding instruments are deliberately never described as legislation, and a proposal's legal force is left unstated rather than asserted as "not in force". Guides that lay out ordered steps are described as `HowTo`.
- Interlinks to surfaces that shipped but were reachable from nowhere: the review-status badge on every policy and jurisdiction now links to the verification policy, every policy, jurisdiction and obligation offers its Markdown context file beside the record, and a jurisdiction's deadlines section links its own calendar feed.
- Admin security: every admin session now proves a time-based one-time code as well as a password, enrolment is mandatory before any backend route answers, and the actions that change secrets or remove things (settings save, billing provisioning, tool and file deletion, recovery-code regeneration) require a freshly confirmed password. The authenticator secret and the eight single-use recovery codes are encrypted at rest and never serialised; the enrolment page shows the key as text and an `otpauth://` link rather than sending it to a third-party QR service. `php artisan admin:two-factor-reset` is the operator escape hatch for a lost device. A new audit log records every state-changing admin request — who, route, record, status, hashed IP, never request bodies — and is published at Admin → Audit log. RFC 6238 is implemented in-repo with the specification's own test vectors in the suite, rather than adding a dependency.
- Error pages for 403, 419, 429, 500 and 503, joining the existing 404. The 500 and 503 pages are deliberately self-contained — inline styles, no database, no shared layout, no named routes — because a page that depends on the application cannot explain the application being broken, which is why a real fault showed the words "Server Error" on a white page. Both tell the reader the same records remain available as open data, and tests assert the 500 page renders without a single database query.
- Machine-readable surfaces: every published record is now also served as a Markdown context file with a provenance block (`/policies/{slug}.md` and the same for jurisdictions, obligations and changes); the whole corpus exports as CSV and newline-delimited JSON at `/open-data/{dataset}.{csv,ndjson}`; `/open-data/health.json` reports freshness, completeness and review standing in one document; and the JSON Schemas are finally served at `/schema/{name}.schema.json`, the URL each one's `$id` had always claimed and nothing answered. A dependency-free Model Context Protocol server in `agent/` lets an assistant query all of it, offering the corpus health check first. Every artefact carries its own source, review status and last-confirmed date, because these formats are the ones most likely to be quoted without the page around them. `npm test` now runs the agent server's protocol tests instead of an echo. See `docs/reference/machine-readable-surfaces.md`.
- Reviewer roster: `/reviewers` names the people who verify records, publishes every interest each has declared, and shows how many records each has actually verified rather than what they are listed as covering. The roster lives in `data/reviewers` so a declaration and every later change to one is reviewed in a pull request; `policy:validate` now rejects a record whose `reviewed_by` is not a published reviewer, and a roster entry without a declaration of interest ("None declared." counts, an omission does not). While no record has been verified the page says so rather than implying review has happened. See `docs/reference/reviewer-roster.md`.
- Coverage, gaps and corrections: `/coverage` publishes what a record must carry to be checkable (`config/completeness.php`) and how many published records carry it; `/gaps` turns every shortfall into an open queue, required first, filterable by record type and by check, where each row links to the correction form with the record and field already selected; `/corrections` publishes what readers reported and what was decided, refusals included, without the submitter's identity or any text the site never moderated. `php artisan policy:coverage` runs the same report in the data workflow and fails when required gaps exceed the budget, which launched at zero against the full corpus. See `docs/reference/completeness-policy.md`.
- Deadline calendar: `/calendar` publishes a subscribable iCalendar feed of dated application deadlines, whole-corpus or per jurisdiction, with reminders 30 and 7 days ahead and the record's review status and confidence in every entry. Only scheduled dates recorded to an exact day are published; a date held as a month, a year or still undecided is left out rather than guessed into a day.
- Verification policy: every record type now has a published maximum age before its facts must be confirmed again, with an owner per queue (`config/verification.php`). `/verification` publishes the rules, the live counts and the longest overdue records, and `php artisan policy:freshness` runs the same report in the data workflow and fails when critical breaches exceed the agreed budget. A record that has never been confirmed counts as overdue rather than current. The budget is a ratchet set to the backlog that existed at launch and may only be lowered (debt #26). See `docs/reference/verification-policy.md`.
- Social cards declare the preview image's size and alt text (`og:image:width`, `og:image:height`, `og:image:alt`, `twitter:image:alt`), so Slack, LinkedIn and X reserve the correct box before the file loads and screen readers get a description. Dimensions are configurable (`SITE_OG_IMAGE_WIDTH`, `SITE_OG_IMAGE_HEIGHT`) and emitted only for the default image; a test asserts they match the file actually served.
- Change-impact alerts: a Pro account can save an applicability screening as a named profile from the free check, and the daily alert then flags changes that fall in that profile's scope with "May affect: <name>", naming the system in the subject line when one profile is affected. The screening logic moved into `ApplicabilityScreener` so the free tool and the paid alert use one implementation; profiles hold answers only, never customer systems, and every alert repeats that relevance is not a legal determination. Documented in `docs/modules/alerts.md`; debt #25 records that verification depth, not the engine, is what limits the claim.
- Billing diagnosis: Admin → Billing → "Can we sell right now?" asks the provider to open a checkout session for the first purchasable plan and prints its answer (nothing is charged, no attempt row is written); when a customer's checkout is refused, admins also see the provider's response inline on the pricing page, while customers keep the neutral message.
- Alerts (first Pro capability): "Follow for daily alerts" on every policy, jurisdiction and obligation page for Pro accounts (free and guest visitors see "Follow with Pro"), a `/following` page to manage follows, and `alerts:send`, run daily at 06:30 UTC through `POST /cron/alerts`, which emails each Pro follower once a day when a followed record has a new published change or an application date is 30, 7 or 1 days away. Idempotent per user and day, quiet when nothing changed. Documented in `docs/modules/alerts.md`.
- Billing: Admin → Billing lists recent checkout attempts with the provider's response when a session could not be created, so a refused checkout is diagnosable without server logs.
- Billing: one-click provider setup from Admin → Billing ("Provision webhook and products" registers the webhook endpoint for every subscription and payment event, creates the Pro monthly and annual products, and stores the signing secret and product ids encrypted; idempotent) and a Checkout on/off switch in Admin → Settings that overrides `BILLING_ENABLED`, so test-mode selling can start without a redeploy.
- Billing foundation with Dodo Payments as merchant of record: `/pricing` (Free and Pro monthly/annual), hosted checkout hand-off, return page that waits for confirmation, customer portal hand-off, a signature-verified webhook endpoint that mirrors subscriptions locally (idempotent by webhook id, stale-event guard), entitlements (`User::entitled()`, `subscribed` middleware), a plan card on the account page, a payment-failed email with a grace period, Dodo keys in Admin → Settings (encrypted) and an Admin → Billing page with a provider price check. Ships disabled (`BILLING_ENABLED=false`); see `docs/modules/billing.md`.
- Live sync of AI incidents from the AI Incident Database API (`external:sync-aiid-api`): new and modified records with their alleged deployers, developers and harmed parties (with entity identifiers), implicated systems, editor notes, related incidents, MIT and CSET classifications and report metadata are pulled every six hours through the cron trigger, on demand from Admin → External data, and merged into the reviewed JSON by the weekly refresh. `/ai-risk/incidents` lists the latest recorded incidents from the read model with the sync time, each linking to its profile; profiles show editor notes, entity links, implicated systems, related incidents and sync dates. Re-imports of the weekly snapshot never delete or downgrade live-synced rows.
- Five global tool templates: Global AI Regulatory Applicability Matrix, AI Vendor Due Diligence Questionnaire, AI System Technical Documentation Template (Annex IV structure), AI Impact Assessment Template (FRIA and HUDERIA aligned) and AI Policy Statement Template, in XLSX, CSV, Markdown and DOCX; the library now holds ten tools.
- Charts: hover tooltips on every bar, milestone and treemap block; a relative colour scale (below half of peak, half to three-quarters, top quarter) on the incident timeline and the harmed-party and deployer charts with a legend; Download SVG, PNG and CSV on every chart (with source and date stamped).
- Admin Tool library: step-by-step "How to add a tool and upload its files" panel; matching section in the module documentation.
- AI risk hub rebuilt as an evidenced narrative: headline totals with 12-month growth, an incident timeline annotated with policy milestones (each bar opens that year's incidents), the shift in domain shares since 2019, most-named harmed parties and deployers, assessed harm levels, a "where harm is recorded versus where rules exist" coverage table (incidents by country against tracked and binding instruments), instruments per domain, and next steps by persona (CISO, researcher, policymaker or diplomat, civil society and journalists).
- Home page "Start from your job" entry points; policy pages show the AI risk domains an instrument addresses with recorded incident counts; the weekly digest includes the week's recorded AI incidents.
- `docs/reference/personas-and-jobs.md`: personas, pain points and the product's single USP (harm → rule → action, sourced at every step).
- Complete country coverage: 95 further jurisdictions so every UN member state (plus Kosovo, Palestine, Taiwan and Hong Kong) has a record. Where no AI-specific instrument exists the record says so and points to the government portal and a labelled secondary source; four instruments added (El Salvador's AI promotion law, the Holy See's Rome Call for AI Ethics, Azerbaijan's AI Strategy 2025–2028, Tajikistan's AI strategy to 2040). Totals: 212 jurisdictions, 186 instruments.
- MIT AI Risk drilldown: subdomain profile pages (`/ai-risk/{domain}/{subdomain}`) with the repository's definition, causal entity, intent, timing and level breakdowns, incidents per year, the frameworks that cite the subdomain, paginated risk entries and recent incidents; domain→subdomain treemaps on the AI risk hub sized by risk entries and by recorded incidents; subdomain pages in the sitemap.
- Incident profiles list the news reports the AI Incident Database catalogues for that incident (6,434 reports across 1,647 incidents): date, title linked to the publisher, source, authors and the AIID report number. Metadata only; synced weekly from the AIID backup by `external:sync-aiid-reports`.
- Durable human verification: the admin review queue lists unverified and low-confidence instruments first with a link to the official source; saving "verified" requires confirming the source was opened and records reviewer, date and confidence. Decisions are re-applied after every import and `policy:export-verifications` writes them back into the YAML records.
- Admin → Tool library: create, edit, publish/draft/archive free tools; upload, activate, deactivate and remove their files (XLSX, CSV, Markdown, PDF, DOCX, JSON, text). Tools moved from configuration to `tools` and `tool_files` tables, seeded once from the previous configuration; downloads now record the served file and files count downloads.
- Guides page now has search and filter chips (content type, framework, topic, access) and a "Free tools and templates" section: AI System Inventory Template, AI Risk Register Template, EU AI Act Readiness Checklist, AI Incident Response Checklist and AI Governance 30-Day Starter Plan (XLSX, CSV, Markdown). Each tool page previews every field, explains purpose and use, maps to recorded policies and guides, and gates the download behind a free account with explicit licence acceptance; files are served through signed 30-minute links to the requesting account.
- Free-account registration is a server-rendered page (name, email, optional organisation, password, terms; marketing updates opt-in and unticked). Admin "Guides and downloads" page: user and download metrics, most downloaded tools, sign-up sources, download activity, registered users and CSV export; dashboard tiles for users and downloads.
- Single-incident profiles (`/ai-risk/incidents/{id}`) with every stored field, alleged deployer/developer/harmed parties, MIT taxonomy classification, similar incidents, other incidents involving the same deployer, the MIT risk entries describing the same failure mode, a link to the incident's news reports on the AI Incident Database, Save button, JSON export and Article structured data.
- Single-risk profiles (`/ai-risk/risks/{ev_id}`) for each MIT AI Risk Repository entry with the subdomain definition, matching real-world incidents, how other frameworks describe the same risk and the paper's other entries. Browse pages, the home page and domain pages now link to the profiles.
- Maintainer links (website, X, LinkedIn, GitHub) on the About page and in the footer.
- Researcher tooling on AI risk: the full AI Incident Database (1,663 incidents, metadata only) and MIT AI Risk Repository database (2,500 risk entries from 74 frameworks) imported into read-model tables; browse pages with filters (year, domain, subdomain, entity, intent, timing, country, sector, harm level, keyword), CSV/JSON exports that carry licence and citation, a frameworks page, causal entity × intent matrix and stacked domain-by-year charts, and per-domain risk/incident counts and recent incidents.
- Weekly email digest: double opt-in subscribe form (home, change log, jurisdiction pages), branded confirmation and digest emails with one-click unsubscribe, `digest:send` command and a weekly workflow trigger secured by a token.
- New admin (Blade) at `/backend/dashboard`: live counts from the structured model, submissions and feedback with review decisions, subscribers (export CSV, re-send confirmation, delete), external-data status, and a Settings page where the Resend API key, mail transport and cron token are stored encrypted and applied without redeploying. Legacy React admin remains under "Legacy (map data)".
- AI risk section: the seven MIT AI Risk Repository domains and 24 subdomains (CC BY 4.0) with incident counts, per-domain pages linking to related policies, and an AI incidents summary page (AI Incident Database, CC BY-SA 4.0) with yearly, domain, sector, country and harm-level views and links to each incident record. Data lives in `data/external/` and is refreshed weekly by `external:sync-aiid` / `external:sync-mit-risk` through a pull request.
- Structured records bridged from the source-backed legacy dataset: 29 new jurisdictions, 60 policy instruments and 96 dated change events (all `pending_review`, official source on every record), bringing the public site to 39 jurisdictions and 78 instruments.
- Policy-intelligence data foundation: `data/` YAML records with JSON Schema, taxonomies, and `policy:validate`, `policy:import`, `policy:export` commands; new tables for jurisdictions, policy instruments, versions, sections, obligations, applicability rules, deadlines, enforcement events, procurement rules, framework mappings, evidence artifacts, change events, source documents, contributor submissions and reviewer decisions.
- Source-backed seed records for the EU, UK, US (federal, Colorado, California), India, Nepal, Singapore, Australia and the UAE, all marked `pending_review` until human verification.
- Server-rendered public site: home, `/policies`, `/policies/{slug}` (+ `.json`), `/jurisdictions`, `/jurisdictions/{slug}`, `/obligations`, `/obligations/{slug}`, `/compare` (+ curated pages), `/changes` (+ yearly archives and RSS), `/tools/applicability-check`, `/open-data`, `/methodology`, `/about`, `/contribute`, `/guides/*` and editorial landing pages.
- Read-only public API under `/api/v1` with OpenAPI document at `/openapi.json`.
- Technical SEO: per-page metadata, canonicals and noindex rules, sitemap index with six child sitemaps, updated `robots.txt`, JSON-LD structured data, `llms.txt` / `llms-full.txt`, branded 404, legacy redirects.
- Admin review queue and publish/unpublish controls at `/backend/review`.
- Consent-gated analytics hooks and event tracking; Search Console / Bing verification placeholders.
- `PRODUCT_SEO_AEO_AUDIT.md`, `SEO_OPERATIONS.md`, `CONTENT_OPERATIONS.md`, `DATA_UPDATE_OPERATIONS.md`.
- CodeQL analysis, Dependabot configuration, CODEOWNERS, and private vulnerability reporting.
- Cloudflare Worker (`cloudflare/worker.js`) that fronts the public domain.
- Azure App Service startup/nginx configuration and GitHub Actions deploy workflow.
- Production `Dockerfile`, entrypoint, `.dockerignore`, and optional `fly.toml`; README deployment notes for containers and Cloudflare.

### Changed
- Verified records are signed by Bhaskar Bhatt, the accountable reviewer, rather than the editorial desk. Records still pending review are unchanged.
- The Colorado kit is rebuilt on SB 26-189; four September 2026 California changes are recorded (SB 813 and AB 1405, the companion-chatbot package, SB 1050, the AI oversight executive order), pending review.
- The EU AI Act record follows Regulation (EU) 2026/1744: high-risk duties apply from 2 December 2027 for Annex III systems and 2 August 2028 for Annex I products. Colorado's SB 24-205 is marked repealed and SB 26-189 has its own record. Both are pending review against the official texts.
- `composer lint` is enforced in CI; the codebase was formatted once with Pint.
- Contributor docs: fork-first setup, `policy:import` after seeding, schema limits for new records, a worked data-only pull request, and `composer test` no longer times out. A policy record must cite at least one source.
- The verification badge says what it is: a factual check against the official source, not a legal review.
- Repository layout: the three point-in-time audit and implementation reports moved from the repository root to `docs/reports/`, so the root holds only the documents a newcomer reads (README, contributing, governance, security, code of conduct, changelog and the operations notes). References in the debt register and inside the reports follow.
- README: status badges for CI, the gate check, data validation and security; the quick start and the command table moved to the top, where someone cloning the repository looks first; a repository map naming what lives in each directory; security reporting given its own section.
- The operating company is named once on the About page, in `NOTICE` and in the structured data, rather than in the footer of every page, in the About FAQ and in the header of every email. The site footer keeps the maintainer, which is who a reader with a correction needs.
- The address on the automated external-data pull requests is the project's maintainer address rather than a personal mailbox, matching `CONTACT_EMAIL` and `/.well-known/security.txt`.
- `docs/reference/compliance-map.md` cited `CLAUDE.md`, a local editor-tooling file that is git-ignored and so is not in the repository. It now cites the public documents that carry the same rule (`engineering-standard.md`, `change-gates.md`, `CONTRIBUTING.md`).
- `docs/reference/change-gates.md` put "Accepted debt" between gate 4 and gate 5, so the binding document broke its own numbered run and the section read as part of Compliance. It now follows gate 5, matching `.github/PULL_REQUEST_TEMPLATE.md`, which always had it last. The misplacement is not cosmetic: this pull request's own gate check failed for a missing accepted-debt section.
- Debt #48 recorded: `JobRun::run()` calls `@set_time_limit(280)`, which caps the whole PHP process, not a request. The test suite shares one process, so once any test touches `JobRun` the cap applies to every test after it and a slower machine than CI's cannot finish the suite in one run. Not changed here, because the limit is load-bearing for the admin job pages; recorded with the fix that is wanted.
- A local scratch copy of the whole tree (`aipt-rewrite/`) was invisible to git but not to the tools: `composer lint` reported 79 style failures and `npm run lint` 134 errors, every one of them in that second copy, so neither check could be read locally. `.gitignore` now names it, `eslint.config.js` ignores it, and a `pint.json` excludes it. Both checks pass on the project's own files.
- Public design system: the primary action carries a shadow and lifts a pixel on hover; a linked figure reveals a brand rule along its top edge; the law → duty → control → evidence strip numbers its steps, so the sequence still reads on narrow screens where the joining arrows are hidden; the empty state gained a mark, a tighter hierarchy and a tinted ground; the standalone subscribe block is a tinted panel rather than another ruled section; and the homepage masthead sits on a wash that fades into the page.
- The admin now refuses to record a verification signed by a name that is not on the published roster, instead of storing a decision the data check would reject on export. The rule the site publishes and the rule the software enforces are the same rule.
- The homepage leads with the figure that is true of the whole corpus, instruments linked to an official source, and publishes the reviewer-confirmed count beneath it as a link to the verification policy. It had led with a bare zero, which described the review backlog rather than the work.
- The social preview image is the site rather than a poster: the real wordmark, the white page, navy type, the brand rule and a navy footer band with the domain, drawn at render time with live counts. It read as a generic dark slab with numbers that had been wrong for months.
- The comparison page opens on the table, not the picker. With a comparison on screen the jurisdiction picker folds behind one line; without one it opens compact, with quick-pick chips for the ten most-recorded jurisdictions and every region collapsed. It had filled a screen and a half before a reader saw a single row of data.
- Positioning. The site now says what it does: "AI governance intelligence, from regulation to evidence" as the product line, "Track regulations. Map obligations. Operationalise controls. Prove compliance." beneath it, and "AI policy, verified at the source" kept as the trust line. The homepage chain names the verb at each step. The framework comparison says in its own words that it is not a ranking, and shows purpose and structure before any count.
- Controls can be corrected through the contribution form (with their own fields), verified and published from the admin review page, and are counted as an expected gap on any obligation that names none. The applicability screening now ends with the controls to build first. Open-data and reference docs list every control surface.
- Titles are trimmed to 60 characters before the site name is appended, and a policy whose name does not fit the long pattern gets a shorter suffix rather than a truncated one. Two page types carried a literal ellipsis in the browser tab.
- Every page of an indexable listing (policies, obligations, changes) is indexable and canonical to itself. Obligations and changes sent `noindex` together with a canonical to page one, which the search guidelines call contradictory, and a filtered policy listing joined its page number with a second question mark.
- Framework pages route their questions through `Seo::withFaq()`, so the layout renders them where a reader can see them. They carried `FAQPage` markup for text that was on no page.
- A non-binding instrument is described to an answer engine as a `CreativeWork`, not as `Legislation`; a binding one's page node links to its `Legislation` node by identifier instead of carrying a second, thinner description. Record datasets state the official text they rest on, the place they apply to and the source file in the repository. The publisher logo is a raster with declared dimensions, which is what the guidance for one asks for.
- Sitemap dates are claimed only where they are known: static and editorial pages no longer carry the corpus import time, which moved `/privacy` on every deploy; filtered listings are dated by their own records and gated on the same rule the jurisdiction page applies to itself; guides are listed once instead of twice.
- `robots.txt` no longer blocks the API, which the open-data page publishes as a dataset distribution and which sets its own `noindex`, nor the search-result URLs, which are `noindex` and can only carry that tag if a crawler is allowed to read it. A stale rule for a path that has redirected for a year is gone.
- HTML responses are `private, no-cache, must-revalidate` rather than `no-store`. Both force revalidation on every use; `no-store` also barred the back/forward cache, so a reader pressing Back re-rendered the page they had just left.
- Both nginx configurations redirect `www.` to the apex and strip trailing slashes, so a page has one address; and the origin refuses a connection that did not arrive through the edge.
- `llms.txt` dates itself, links each jurisdiction and policy to its Markdown context file, and names the contact address.
- Choosing jurisdictions on the comparison page and the applicability check no longer means scanning 212 checkboxes in one flat list. Both now use a shared picker that groups them by region behind collapsible headings, shows beside each name how many instruments are recorded for it (a dash where nothing AI-specific exists yet, so a reader does not pick a jurisdiction and then find the comparison empty), and adds a type-ahead filter, a live count and removable chips for the current selection. The comparison picker states its four-jurisdiction limit rather than silently discarding the rest. Every checkbox still submits without JavaScript; the search box and chips are rendered hidden and revealed by the script, so nothing inert is ever on screen.
- Free-tool downloads now confirm the reader's name and organisation at the point of download and keep both on the account, and registration requires an organisation when the reader arrived at a template's download gate. A template download is a lead, and sign-up had left the organisation optional, so download records existed that nobody could follow up. Admin → Downloads gains a second export with one row per download (date, tool, version, name, email, organisation, sign-up source, consent, referrer) beside the existing per-user export.
- Positioning: "AIPolicyTracker is the regulatory intelligence layer for AI governance. Monitor source-backed AI policy changes, map obligations to real AI systems, and turn regulatory requirements into practical governance actions." applied to the home page eyebrow and meta description, footer, about page, email header, `llms.txt`, Organization structured data and README.
- Repository hygiene: the implementation report no longer names the working branch used to produce it; pull request descriptions carry no tooling attribution.
- Pricing now lists only what Pro delivers: following records, the daily alert email and application-date reminders. The unbacked "full change history" and "higher API quota" lines, and their unread entitlements, are removed from `config/billing.php`, the pricing page, the account return page, the provider product description and the README (debt #22 closed; remaining plan gaps tracked as #24).
- Positioning: "AIPolicyTracker is the regulatory intelligence layer for AI governance. Monitor source-backed AI policy changes, map obligations to real AI systems, and turn regulatory requirements into practical governance actions." applied to the home page eyebrow and meta description, footer, about page, email header, `llms.txt`, Organization structured data and README.
- Governance docs: a binding engineering standard (`docs/reference/engineering-standard.md`: inspect before coding, Analyze → Design → Implement → Test → Validate → Document, definition of done, verification language) referenced from `CLAUDE.md`, `CONTRIBUTING.md`, the change gates, the compliance map and the pull request template; stale "four gates" wording corrected to five; `IMPLEMENTATION_REPORT.md` marked as a point-in-time record of #16.
- Resilience of external data: each live sync also merges its rows into a local snapshot on the persistent private disk, and `external:import` reads that snapshot after the repository files, so a rebuilt database recovers every live-synced record without the AI Incident Database API; pages never call AIID at request time, and a failed sync leaves the stored data untouched.
- Open-source hygiene: the edge Worker reads its origin host from an `ORIGIN_HOST` variable instead of the repository; stale hosting examples removed; CODEOWNERS covers data, compliance docs, workflows and middleware; new required **Gate check** workflow fails pull requests that do not document the five gates and accepted debt; the deploy workflow purges the Cloudflare cache when the zone secrets are configured.
- Guides framework and topic filters are compact dropdown buttons with a checkbox panel (showing the selected count) instead of native multi-select lists; selections apply when the panel closes.
- Removed the 24 estimated adoption dates added in the coverage expansion; those records now show no date until a reviewer sources one.
- Download-links email after every free-tool download: 24-hour personal links to each format, the related guide and the next-step tool.
- DOCX versions of the EU AI Act Readiness Checklist, AI Incident Response Checklist and 30-Day Starter Plan.
- Anonymous daily page-view counts for the guides library and tool pages (no cookies, IPs or user ids) feeding a 30-day funnel on the admin Guides and downloads page: library views, tool views, download clicks, sign-ups from a gate, downloads, second-tool users.
- "Report a correction" on AI incident and MIT risk profile pages, prefilled with the record's fields and its source link.
- Account page (`/profile`) in the site theme: profile and organisation, password change, download history with fresh links, consent status, resend verification, account deletion.
- Forgot-password, reset-password, verify-email and confirm-password pages are server-rendered in the site theme; the legacy React versions are no longer served.
- Guide titles and summaries rewritten around the reader's outcome (who it is for, what they get) for the four featured guides.
- Open Graph image regenerated in the navy brand (1200×630).
- Technical-debt register: entries #3, #8, #9, #10 and #12 closed (legacy map, CMS and log mailer no longer exist).
- Startup clears all Laravel caches (`optimize:clear`) before rebuilding them, so no configuration, route, view or application cache from the previous release survives a deploy.
- Guides filters are a compact bar: search, content-type and access dropdowns, multi-select framework and topic lists, with active filters shown as removable chips.
- README rewritten around what readers can do, with architecture, data-flow and free-tools diagrams (`docs/diagrams/`); hosting and rate-limit specifics moved out of the public README. Dependabot configuration removed; dependency updates are handled through the release process.
- Admin sign-in is a server-rendered page in the admin theme with a show/hide password control; the legacy React login page with outdated feature copy and a register link is no longer served. Admin layout uses a sticky sidebar and full-height content area.
- Correction form prefilled from the record: opening "Report a correction" on a policy, jurisdiction, obligation or change shows the record, its official source, a field picker with the value currently displayed, and a "correct value" box. The captured context (field, shown value, proposed value, record URL and content version) is stored with the submission and shown in the admin queue and alert email.
- `/subscribe` page with a jurisdiction picker grouped by region, subscriber count and recent changes; "Subscribe" and "Saved" links in the header, mobile menu and footer.
- "Follow" box on every policy page: subscribers can receive changes for one instrument only (policy slugs are now valid digest topics).
- Saved records: a per-browser reading list (`/saved`) with Save buttons on policy, jurisdiction and obligation pages, count badge in the header, and copy as Markdown or JSON.
- Region labels normalised (`Americas`/`Northern America`, `Asia`/`Western Asia`, `South-East Asia`) so jurisdiction grouping and the subscribe page read consistently; US state policy files moved under their own jurisdiction directories.
- Deploy workflow waits for the health endpoint and restarts the app once through the Kudu API if the platform stops the container after a deploy.
- Space Grotesk (with Space Mono for numerals) is now the typeface across the public site, admin and emails.
- HTML responses are served with no-store cache headers so every page reflects the latest import; API, exports, feeds and sitemaps keep their own caching.
- Admins receive an email for every public submission (correction, source, policy, reviewer application) linking to the review queue.
- Home page shows the latest AI incidents with the snapshot date; research pages carry Dataset structured data with CSV/JSON distributions and FAQ schema for search and answer engines.
- Review queue moved into the shared admin layout with a jurisdictions publish table.
- Legacy map site (`/map`, `/news`, `/timeline`, `/bookmarks`) and its admin CRUD are disabled by default (`LEGACY_MAP_ENABLED=false`); old URLs redirect to the new pages. Audit in `docs/reference/admin-audit.md`.
- About page rewritten with an original structure (why it exists, how to use it, how records are made, datasets and research references, team, open-by-default, reviewers, contact) plus FAQ structured data; Organization structured data now carries the founder (bhaskar.com.np) and parent organisation.
- Record verification wording: unverified records now read "Source-linked · checked <date>" instead of "Human verification pending"; the amber banner on policy pages was removed (review status stays in the data, API and llms-full output).
- Footer no longer lists llms.txt; it remains linked from the Open data page and served at /llms.txt.
- Public site brand refresh: official logo lockups (light and dark), SVG favicon from the mark, navy `#002147` primary with semantic brand and state colour tokens, Source Serif 4 / IBM Plex typography, editorial front page (lead changes, upcoming dates, jurisdiction rows) replacing stat tiles and card grids, navy footer with attribution.
- The homepage is now the policy-intelligence site; the legacy map dashboard moved to `/map` (noindex). The client-rendered legacy/admin shell is `noindex`.
- `php artisan migrate --seed` also imports the structured `data/` records after the legacy map dataset.
- Deployment scripts run `policy:import` after migrations.
- Replaced the fictional sample policies with a source-backed dataset (`database/data/ai_policies.json`) covering the EU, UK, US, Canada, Australia, Japan, South Korea, China, South Asia, ASEAN, Africa, the GCC, and Latin America; every entry cites an official source and access date. The seeder is now idempotent and `policies:purge-sample` removes the old sample rows on deployment.
- Binding four-role change gates (`docs/reference/change-gates.md`), technical-debt register, compliance map, module documentation for every existing module, data-integrity test proving all interlinks, and `CLAUDE.md` project rules; PR template restructured around the gates.
- Why comments on every migration.
- Licence changed from MIT to Apache License 2.0 (with `NOTICE`).

### Removed
- Legacy map site and admin CRUD (React/Inertia pages, controllers, models, seeders, the `ai_policies.json` sample dataset and ten database tables). `/map`, `/news`, `/timeline` and `/bookmarks` now redirect permanently to the structured pages; the change log and topic-based digest subscriptions replace news, timeline and bookmarks. Auth, profile and registration are unchanged.

### Fixed
- Reviewer pages answered 500 on PostgreSQL because they queried a column obligations do not have.
- Confirmation prompts on destructive admin actions never ran under the Content-Security-Policy; they do now.
- Verification decisions for controls, change log entries and transition measures are written back to `data/`, not only those for policies and jurisdictions.
- A redesigned social preview card was never redrawn or re-fetched for an unchanged record; the design version is now part of each card's cache key and URL.
- Successive versions of a template shared one change-log title because the version fell outside the 60-character title budget; the version now leads the title.
- The host crontab and the container could both drive the recurring jobs, which would have sent every weekly digest and every daily alert twice. `deploy/cron-install.sh` now installs one `schedule:run` entry instead of three per-job ones, refuses to install at all while the container is scheduling, and removes the old entries when re-run; the container's scheduler can be turned off with `SCHEDULER=off`. The old per-job entries also called artisan directly, so their runs never reached the job log and the admin page reported "never run" while they were running.
- The README said a workflow deploys `main`. There is no such workflow and there never was one in this repository: pushing to `main` runs CI, and a person runs the deploy. It now says so and points at the runbook that applies to the current host.
- Two documents still credited Dependabot with keeping dependencies updated, which stopped being true when its configuration was removed. A security policy that claims a control the repository does not run is worse than one that claims nothing, so `SECURITY.md` and the compliance map now describe what actually happens: CodeQL on every pull request and weekly, dependency updates made through the release process, and `npm audit` and `composer audit` recorded in each change. Whether GitHub raises advisory alerts is named as a repository setting rather than asserted as a fact about the code.
- The image every page showed when it was shared had counts painted into it, and they had stopped being true: it read "117 jurisdictions · 182 instruments" against a corpus of 212 and 186. A number inside a PNG cannot be kept current, and nothing in the system could tell that it had drifted, which on a site whose argument is that its figures can be trusted is the worst place to carry a stale one. Preview cards are now drawn from the record: a policy card shows its real title, jurisdiction, instrument type, whether it binds anybody, and whether a person has verified it, and the site-wide card reads its figures from the database at render time. Each card's URL carries a token derived from the record, because a platform caches a preview against its URL and will otherwise keep showing an old title after an edit. Cards are drawn once and kept on disk. Where a host has no TrueType font the site serves exactly the image it served before rather than a broken one, and `php artisan social:doctor` reports which face resolved on a given host.
- A retried billing webhook was answered with a 500 instead of an acknowledgement. Idempotency is the unique index on the event id, so the duplicate path runs after a failed insert, and PostgreSQL refuses every later statement in a transaction once one has failed. The existence check inside the error handler was itself refused. Providers retry on a non-2xx, so the failure encouraged more of the same. The insert now runs in its own savepoint, and a test asserts the retry is acknowledged while a transaction is open.
- `/reviewers` returned 500 in production. The reviewer roster counted verifications across four record kinds, but `obligations` carries no `reviewed_by` column: obligations record a review status and date and no reviewer, because an obligation's verification belongs to the instrument it was read out of. SQLite reads an unmatched double-quoted identifier as a string literal, so the bad query matched every row and the test suite stayed green; PostgreSQL rejects it (debt #15). The roster now attributes only the kinds that carry a reviewer, still counts every published record in the corpus total, says so on the page, and a test asserts every attributed kind really has the column.
- Deploys had been aborting since the verification policy shipped. `config/verification.php` and `config/completeness.php` held closures, `php artisan config:cache` cannot serialize those, and `azure/startup.sh` ran it under `set -e` — so `policy:import`, `external:import` and the seeders never ran, while the deploy workflow still reported success because it only ships the archive. The rules and checks moved to `App\Services\Verification\VerificationRuleset` and `App\Services\Completeness\CompletenessChecks`; config keeps only serializable values. CI now builds the three production caches, a test fails on any closure left in config, and the startup script logs a cache failure loudly instead of taking the site down.
- Alerts: the module documentation claimed a saved profile contributed no application dates, while the code already included the deadlines of the instruments in the profile's scope. The documentation now matches the behaviour, a test proves that an account which follows nothing but saved a profile is still told when a date in that scope approaches, and an unused helper that could have implied obligations the email never shows was removed.
- Tool downloads returned 404 after a clean deploy because the private storage folder was replaced while the file rows survived. The `local` disk root is now configurable (`FILESYSTEM_LOCAL_ROOT`, set to persistent storage in production), the seeder restores missing seeded files at startup, and the download route falls back to the bundled copy.
- Scheduled uptime self-heal: every 15 minutes the health endpoint is probed and, if it fails twice, the app is restarted once through the Kudu API (skipped while a deploy is running). Covers the container stalls seen after deploys on the free tier.
- AI incidents page no longer scrolls horizontally; grid children and charts are constrained to the viewport.
- Legacy record URLs (`/news/{id}`, `/aipolicytracker/single-view/{id}`) that Google still crawls now redirect permanently to the change log and policy explorer instead of returning 404 or 5xx.
- Deploys now clean the target folder before unpacking the release, so files deleted or moved in the repository no longer linger on the server (stale duplicates had blocked `policy:import`). When the import fails at startup, the validation errors are printed to the container log.
- `/dashboard` redirected to `/map`, which redirected again; it now goes straight to the home page.
- Branded email layout for every message (confirmation, weekly digest, submission alerts and the admin test mail): centred logo, tagline, organisation, "Follow us on social" icons and copyright footer. Official LinkedIn, X, Facebook and Instagram profiles are configured once in `config/aipolicytracker.php` and shown in the website footer, the emails and the Organization structured data.
- Global coverage: 78 new jurisdictions (117 total) and 104 new policy instruments (182 total) with 26 dated change events, covering every EU member state, non-EU Europe (Norway, Iceland, Switzerland, Serbia, Ukraine, Türkiye, Russia), the Council of Europe Framework Convention, international instruments (OECD AI Principles, UNESCO Recommendation, UN General Assembly resolution, G7 Hiroshima code, Bletchley Declaration, ISO/IEC 42001), ASEAN guides, US states (Texas, Utah, Illinois, New York, Tennessee), Canadian provinces (Quebec, Ontario), Central and South America, the Caribbean, Asia-Pacific (New Zealand, Hong Kong, Taiwan, Sri Lanka, Kazakhstan, Uzbekistan, Mongolia, Cambodia), the Middle East (Israel, Jordan, Kuwait, Oman, Lebanon) and Africa (Morocco, Tunisia, Algeria, Ethiopia, Senegal, Mauritius, Benin, Côte d'Ivoire, Uganda, Zambia, Zimbabwe, Sierra Leone, Tanzania, Namibia). Every record links an official source and enters as `pending_review` (debt #18).
- `external:import` failed on PostgreSQL when the MIT database contained duplicate `Ev_ID` values in one upsert batch; duplicates are now suffixed deterministically and the import is idempotent. Startup data steps no longer take the container down on failure.
- Legacy login, register and verify-email pages now use the navy primary and open "Go to home" as a full page load instead of an Inertia visit (which rendered the server-side home page inside a frame).
- Change log pages and the changes sitemap failed on PostgreSQL because year grouping used `substr()` on a date column; years are now derived portably.
- Production startup: `symfony/yaml` declared as a runtime dependency and caches rebuilt before data steps.

### Security
- An account became owner if its email matched `ADMIN_EMAILS`, verified or not. Anyone who registered an owner address that had no account yet, or changed their own profile email to one, could enrol their own authenticator and hold every capability. Ownership now requires a verified address.
- A session holding only an admin's password, stopped at the second-factor challenge, could still change the account's email or password or delete it, and so free an owner address to re-register. The profile and password routes now sit behind the second factor for admins; `POST /confirm-password` is throttled.
- Suspending an account, resetting its second factor, or changing or resetting its password now ends its other sessions and remember-me cookies. They had been checked only at the next password sign-in.
- A billing webhook that failed while being applied was acknowledged as a duplicate on the provider's retry and never applied, so a cancellation hit by a deadlock left Pro access in place. A retry of a failed event is now applied.
- The subscribe form sends at most three confirmation emails per address per day, whatever the source IP. It could be used to mail any unconfirmed address thousands of times a day.
- `/og/site/{slug}.png` drew and stored a fresh image for any made-up slug, so a loop of GETs filled the disk. Only `default` exists now.
- Public CSV exports of third-party data (AI incidents, risks, open data) escape cells a spreadsheet would run as formulas.
- Array query parameters (`page[]=`, `q[]=`, `jurisdictions[][]=`) no longer cause a 500 on the API, the risk browser or the applicability check, and a non-numeric `page` no longer creates a cache entry per variant.
- The AIID and MIT sync commands fail on an HTTP error instead of saving the error page as a workbook.
- A proxy the app trusts could have its visitor's `X-Forwarded-Host`, `-Port` and `-Prefix` rewrite every URL the app generated, including pagination links cached in public API responses. Only `X-Forwarded-For` and `-Proto` are trusted now.
- An admin cannot rename themselves on the profile page: the reviewer roster matches display names, so a rename could sign verifications as someone else.
- Confirming a subscription or unsubscribing takes a button press. Opening the link no longer changes anything, so mail scanners that follow every URL cannot do it for the reader.
- Security headers (CSP, `nosniff`, frame options) are sent on every response, including the API and 404 pages; `X-Powered-By` is removed.
- Full-table exports, `llms-full.txt` and social cards are rate-limited. Jobs cannot overlap, whichever of the scheduler, `/cron/*` or the admin started them. The `past_due` grace period no longer restarts with each webhook. Future-dated records are not reachable by slug. Third-party report links are http(s) only. Flowbite is pinned by Subresource Integrity. The XLSX reader bounds column references.
- Production defaults to secure, encrypted session cookies. The Docker image keeps `public/` read-only for the runtime user, sets `expose_php=Off`, has a health check, and builds assets on Node 22 (Node 20 is end of life).
- GitHub Actions are pinned to commit SHAs, and the one workflow input is validated before use.
- The visitor's address could be chosen by the visitor on the PHP-FPM deployment: nginx resolved the real address from the edge header and then passed the client's own `X-Forwarded-For` through to an application that trusted every proxy. That address keys every rate limit, the login limiter and the hashed addresses in the audit log. nginx now hands the application only the address it resolved, and which proxies may speak for a visitor is a configuration value, `TRUSTED_PROXIES`, read at request time and covered by a test.
- Anyone who knew an address could re-enrol it in the digest after it had unsubscribed, or rewrite its topics, from the public form without a confirmation. An active subscription is now left untouched by the form, an address that opted out starts over with a fresh double opt-in, and the reply is the same in every case so the form cannot be used to find out whether an address is subscribed.
- An authenticator code is accepted once. The step of the last accepted code is kept on the account and a code from that step or earlier is refused, so a code seen over a shoulder cannot be replayed inside the ninety-second window (RFC 6238 §5.2).
- Registration and password-reset requests are rate limited per caller. Both hash, resolve a mail domain or send mail on every request and had no limit but the broker's per-address one.
- One password rule for sign-up, reset and change. Sign-up asked for mixed case and a symbol while a reset accepted any eight characters, so the weakest path set the real minimum.
- Sign-out is a POST. A sign-out reachable by GET can be triggered by any page that embeds the URL as an image.
- The return target after unfollowing a record is honoured only when it is a path on this site; `//host` was accepted as one.
- An uploaded template file keeps its name only when the extension is one of the allowed set, so a text file uploaded as `something.php` is refused rather than stored under a name a web server might one day execute.
- Admin CSV exports prefix any cell that a spreadsheet would run as a formula; names, organisations and referrers are typed by readers.
- Hashed network addresses are keyed with the application secret. A plain SHA-256 of an IPv4 address is reversible in seconds by hashing every candidate.
- The contribution form accepts only `http` and `https` source URLs; the composer-lock workflow passes its input through the environment rather than into the command line; the container runs as `www-data`; the Inertia layout's icon stylesheet, blocked by the content security policy, is now allowed from its host.
- Nonce-based Content-Security-Policy and Cross-Origin-Opener-Policy on every response; PHP version header removed and nginx server tokens hidden. Fifth change gate (Security / VAPT) added to the process with the first assessment recorded in `docs/reference/vapt-2026-09-11.md`.
- Removed 15 unused JavaScript packages left from the legacy map site (amCharts, CKEditor, MUI, Emotion, react-select, react-slick, react-toastify, react-dropzone, DOMPurify) and applied `npm audit fix`; production dependencies now audit clean.

## [0.1.0] - 2026-09-10 (initial import, untagged)

First public open-source release.

### Added
- MIT licence, README, contribution guide, code of conduct, security policy, and source attribution policy.
- GitHub issue templates (bug, policy data correction, new jurisdiction/source, feature), pull request template, and CI workflow (PHP lint/tests, JS lint/build).
- `config/aipolicytracker.php` with environment-driven admin list, public links, contact addresses, analytics ID, and page-size limits.
- `SecurityHeaders` middleware and a restrictive `config/cors.php`.
- ESLint 9 configuration and `npm run lint`.
- Admin access feature tests.
- Migration dropping the legacy `user_infos.password` column.

### Changed
- Admin authorisation now uses `ADMIN_EMAILS` instead of hard-coded addresses.
- Header/footer/about links and contact addresses are read from configuration.
- Google Analytics loads only when `GOOGLE_ANALYTICS_ID` is set.
- JSON error responses no longer include exception messages; page sizes are clamped.
- Country status update validates its input.
- Registration no longer stores the plaintext password.
- Admin seeder creates the first admin from `ADMIN_*` environment variables.
- Tests updated to match the application's redirect behaviour; PHPUnit uses in-memory SQLite.

### Removed
- `/clear-cache` and `/storage-link` web routes.
- Hard-coded personal e-mail addresses, contributor lists, and external document links.
- Duplicate/dead files (copied templates, unused Vue components, duplicate profile pages, unused images) and unused npm packages.

[Unreleased]: https://github.com/8h45k4r/aipolicytracker/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/8h45k4r/aipolicytracker/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/8h45k4r/aipolicytracker/releases/tag/v1.0.0
