<?php

/*
|--------------------------------------------------------------------------
| AI Policy Tracker application settings
|--------------------------------------------------------------------------
|
| Deployment-specific values live in the environment (.env) rather than in
| source code so the repository can be published without leaking private
| addresses, analytics IDs, or credentials. See .env.example for the list.
|
*/

$csv = static fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [

    // Users whose e-mail address appears here can access the /backend admin area.
    'admin_emails' => $csv(env('ADMIN_EMAILS')),

    // ---------------------------------------------------------------------
    // Product identity and positioning (used in metadata and structured data)
    // ---------------------------------------------------------------------
    'site_name' => env('SITE_NAME', 'AIPolicyTracker'),
    'tagline' => 'AI governance intelligence, from regulation to evidence.',
    'positioning' => 'AIPolicyTracker is AI governance intelligence, from regulation to evidence.',
    'supporting' => 'Track regulations. Map obligations. Operationalise controls. Prove compliance. Every claim traceable to its official source.',
    'trust_statement' => 'AI policy, verified at the source: every important policy claim links to a primary official source, shows its current status and displays a last-verified date.',
    'disclaimer' => 'Disclaimer: this site is informational only and not legal advice. Check the linked official sources and consult a qualified lawyer before acting.',
    'default_og_image' => env('SITE_OG_IMAGE', '/og-default.png'),
    // Dimensions of the default social card. Declared in the markup so Slack, LinkedIn
    // and X reserve the right box before the file loads; only emitted for the default
    // image, because a per-page image may have its own size.
    'default_og_image_width' => (int) env('SITE_OG_IMAGE_WIDTH', 1200),
    'default_og_image_height' => (int) env('SITE_OG_IMAGE_HEIGHT', 630),
    'github_url' => env('SITE_GITHUB_URL', 'https://github.com/8h45k4r/aipolicytracker'),
    'certifyi_url' => env('SITE_CERTIFYI_URL', 'https://certifyi.ai'),
    'newsletter_url' => env('SITE_NEWSLETTER_URL'), // optional external subscription form
    // Official project profiles: footer, email templates and Organization sameAs. Order is display order.
    'social' => [
        ['key' => 'linkedin', 'label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/aipolicytracker/'],
        ['key' => 'x', 'label' => 'X (Twitter)', 'url' => 'https://x.com/aipolicytracker'],
        ['key' => 'facebook', 'label' => 'Facebook', 'url' => 'https://www.facebook.com/aipolicytracker'],
        ['key' => 'instagram', 'label' => 'Instagram', 'url' => 'https://www.instagram.com/aipolicytracker/'],
    ],
    'social_profiles' => $csv(env('SITE_SOCIAL_PROFILES')), // extra verified profile URLs for Organization sameAs
    // The project's X handle, for the `twitter:site` card attribution.
    'x_handle' => env('SITE_X_HANDLE', '@aipolicytracker'),

    // ---------------------------------------------------------------------
    // Open data
    // ---------------------------------------------------------------------
    'data_license' => 'CC BY 4.0',
    'data_license_url' => 'https://creativecommons.org/licenses/by/4.0/',
    'data_schema_version' => '1.0.0',
    // The day the structured dataset was first released (the first entry in the
    // release history on /open-data), for the corpus Dataset's datePublished.
    'data_first_released' => '2026-09-10',
    'citation' => 'AIPolicyTracker (year). "Record title". https://aipolicytracker.org/... (accessed date). Data licensed CC BY 4.0.',
    // The dataset's Zenodo concept DOI (resolves to the newest archived release), for
    // example 10.5281/zenodo.1234567. Left unset, nothing DOI-related is rendered
    // anywhere: no placeholder, no empty field. Set it only after Zenodo has minted it;
    // see docs/reference/releases.md. A bare DOI or a https://doi.org/ URL is accepted.
    'dataset_doi' => env('DATASET_DOI'),
    'stale_after_days' => 180,

    // ---------------------------------------------------------------------
    // Analytics and search-engine verification (all optional)
    // ---------------------------------------------------------------------
    'google_analytics_id' => env('GOOGLE_ANALYTICS_ID'),
    'cloudflare_analytics_token' => env('CLOUDFLARE_ANALYTICS_TOKEN'),
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),
    'bing_site_verification' => env('BING_SITE_VERIFICATION'),
    // When true, analytics scripts load only after the visitor accepts the consent banner.
    'analytics_require_consent' => (bool) env('ANALYTICS_REQUIRE_CONSENT', true),

    // Public links shown in the header/footer. Leave empty to hide the item.
    'links' => [
        'airis' => env('SITE_LINK_AIRIS'),
        'whitepaper' => env('SITE_LINK_WHITEPAPER'),
        // Set only to point at a policy hosted elsewhere. Left empty, the site's own
        // /privacy and /terms pages are used; see config/legal.php.
        'privacy_policy' => env('SITE_LINK_PRIVACY_POLICY'),
        'terms_of_use' => env('SITE_LINK_TERMS_OF_USE'),
    ],

    // The project's official mailbox. It is the address on the About page, in the
    // footer, in the Organization structured data, in /.well-known/security.txt and
    // in the API description, so a reader, a crawler and a security researcher all
    // reach the same person. Override per deployment with CONTACT_EMAIL.
    'contact_email' => env('CONTACT_EMAIL', 'bhaskar@aipolicytracker.org'),
    // The domain every published address must be on. An address elsewhere (a personal
    // mailbox) is left off every page; see AppSettingsServiceProvider. Empty switches the
    // rule off.
    'public_email_domain' => env('PUBLIC_EMAIL_DOMAIN', 'aipolicytracker.org'),

    // Limits on the public digest form (SubscribeController). Bots that solve the bot check
    // were signing up made-up addresses, and the confirmation emails to them used up the mail
    // provider's daily quota, so download and enquiry emails people asked for failed.
    //  - confirmations_per_day: confirmation emails the form may send in a day, site-wide; the
    //    rest of the quota is left for mail people request. 0 switches the cap off.
    //  - per_ip_per_day: sign-ups accepted from one client address in a day.
    //  - min_fill_seconds: a form sent back faster than this after the page was served is
    //    treated as a bot and ignored (0 switches the check off).
    'subscribe' => [
        'confirmations_per_day' => (int) env('SUBSCRIBE_CONFIRMATIONS_PER_DAY', 30),
        'per_ip_per_day' => (int) env('SUBSCRIBE_PER_IP_PER_DAY', 3),
        'min_fill_seconds' => (int) env('SUBSCRIBE_MIN_FILL_SECONDS', 3),
    ],

    // Every contact address listed on the About page. Defaults to the official
    // mailbox above; set CONTACT_EMAILS to list more than one.
    'contact_emails' => $csv(env('CONTACT_EMAILS')) ?: array_values(array_filter([env('CONTACT_EMAIL', 'bhaskar@aipolicytracker.org')])),
    // Where a pricing, licence or support enquiry is mailed (LicenceEnquiryController). Both the
    // maintainer and the project mailbox, so one being away does not leave an enquiry unread.
    // Override with ENQUIRY_EMAILS (comma-separated).
    'enquiry_emails' => $csv(env('ENQUIRY_EMAILS')) ?: ['bhaskar@aipolicytracker.org', 'info@aipolicytracker.org'],
    // Who gets a short email when a reader confirms a digest subscription, requests a template,
    // downloads a free tool or starts a paid plan (App\Support\ActivityAlert). Override with
    // ACTIVITY_EMAILS (comma-separated); ACTIVITY_ALERTS=false turns the emails off, and at most
    // ACTIVITY_ALERTS_PER_HOUR are sent in any hour.
    'activity_emails' => $csv(env('ACTIVITY_EMAILS')) ?: ['bhaskar@aipolicytracker.org'],
    'activity_alerts' => (bool) env('ACTIVITY_ALERTS', true),
    'activity_alerts_per_hour' => (int) env('ACTIVITY_ALERTS_PER_HOUR', 30),
    // Whether the environment listed the addresses itself. When it did not, an address
    // saved in the admin Settings page replaces the default list (AppSettingsServiceProvider).
    'contact_emails_from_env' => $csv(env('CONTACT_EMAILS')) !== [],

    // Key contributors listed on the About page. Edit here (not secret) or leave empty.
    // Each entry: ['name' => '...', 'url' => 'https://...', 'icon' => 'fa-brands fa-linkedin']
    'contributors' => [],

    // Maintainers shown on the About page.
    'maintainers' => [
        ['name' => 'Bhaskar Bhatt', 'role' => 'Founder and maintainer', 'url' => 'https://bhaskar.com.np/', 'same_as' => ['https://github.com/8h45k4r', 'https://www.linkedin.com/in/8h45k4r/', 'https://x.com/8h45k4r']],
    ],

    // Organisation behind the project (shown on the About page and in structured data).
    'organization' => [
        'name' => 'Certifyi AI',
        'url' => 'https://certifyi.ai',
        'tagline' => 'Powering AI governance for regulated industries',
    ],

    // Datasets and works this site builds on; rendered as references on the About page.
    'references' => [
        ['title' => 'The AI Risk Repository: A comprehensive meta-review, database, and taxonomy of risks from artificial intelligence', 'authors' => 'Slattery, P., Saeri, A. K., Grundy, E. A. C., Graham, J., Noetel, M., Uuk, R., Dao, J., Pour, S., Casper, S., & Thompson, N. (2025)', 'url' => 'https://arxiv.org/abs/2408.12622', 'publisher' => 'MIT AI Risk Initiative, arXiv:2408.12622', 'license' => 'CC BY 4.0'],
        ['title' => 'Preventing Repeated Real World AI Failures by Cataloging Incidents: The AI Incident Database', 'authors' => 'McGregor, S. (2021)', 'url' => 'https://incidentdatabase.ai/', 'publisher' => 'Proceedings of the AAAI Conference on Artificial Intelligence (IAAI-21); Responsible AI Collaborative', 'license' => 'CC BY-SA 4.0'],
        ['title' => 'Ethical and social risks of harm from Language Models', 'authors' => 'Weidinger, L. et al. (2021)', 'url' => 'https://arxiv.org/abs/2112.04359', 'publisher' => 'DeepMind, arXiv:2112.04359', 'license' => null],
        ['title' => 'AI Risk Management Framework (AI RMF 1.0)', 'authors' => 'National Institute of Standards and Technology (2023)', 'url' => 'https://www.nist.gov/itl/ai-risk-management-framework', 'publisher' => 'NIST', 'license' => 'Public domain (US Government work)'],
        ['title' => 'Regulation (EU) 2024/1689 (Artificial Intelligence Act)', 'authors' => 'European Parliament and Council (2024)', 'url' => 'https://eur-lex.europa.eu/eli/reg/2024/1689/oj', 'publisher' => 'Official Journal of the European Union', 'license' => 'EU reuse policy (Decision 2011/833/EU)'],
    ],

    // Shared secret for the scheduled digest trigger (can also be set from the admin settings page).
    'cron_token' => env('CRON_TOKEN'),

    // Upper bound for client-supplied page sizes on JSON list endpoints.
    'max_per_page' => (int) env('MAX_PER_PAGE', 100),

    // The first administrator account, created once by `php artisan db:seed`
    // (Database\Seeders\AdminSeeder). Leave the password empty to skip it.
    'seed_admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // What the host's environment says for each setting the admin Settings page manages,
    // read here so the page can show it without calling env() at request time. The list
    // is the environment names in AdminController::ENV_NAMES; keep the two in step.
    'settings_env' => (static function (): array {
        $names = [
            'MAIL_MAILER', 'RESEND_KEY', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME', 'CRON_TOKEN',
            'BILLING_ENABLED', 'DODO_PAYMENTS_ENVIRONMENT', 'DODO_PAYMENTS_API_KEY', 'DODO_PAYMENTS_WEBHOOK_KEY',
            'TURNSTILE_SITE_KEY', 'TURNSTILE_SECRET_KEY', 'DODO_PRODUCT_PRO_MONTHLY', 'DODO_PRODUCT_PRO_YEARLY',
            'CONTACT_EMAIL', 'GOOGLE_ANALYTICS_ID', 'CLOUDFLARE_ANALYTICS_TOKEN', 'ANALYTICS_REQUIRE_CONSENT',
            'SOCIAL_CARDS_ENABLED', 'EMAIL_DOMAIN_ENFORCEMENT', 'GOOGLE_SITE_VERIFICATION', 'BING_SITE_VERIFICATION',
            'SITE_X_HANDLE', 'SITE_NEWSLETTER_URL', 'DATASET_DOI', 'SPONSOR_URL',
            'X_POSTING', 'X_MODE', 'X_API_KEY', 'X_API_SECRET', 'X_ACCESS_TOKEN', 'X_ACCESS_SECRET',
            'X_MENTIONS', 'X_HASHTAGS', 'X_MONTHLY_CAP', 'X_MIN_IMPACT',
        ];

        return array_combine($names, array_map(static fn (string $name) => env($name), $names));
    })(),

    // Health check (`php artisan aip:health`, run by the Docker HEALTHCHECK).
    'health' => [
        // "off" when this container does not run the scheduler (docker/entrypoint.sh);
        // the check then skips the scheduler tick.
        'scheduler' => env('SCHEDULER', 'work'),
        // Written by docker/entrypoint.sh when the container starts. While it is younger
        // than the grace period the tick is not checked, because the scheduler has not
        // had a minute to report yet. Absent (a host without the entrypoint), no grace.
        'boot_marker' => '/tmp/aip-booted',
        'grace_minutes' => 5,
        'tick_max_age_minutes' => 5,
    ],
    // Email ADMIN_EMAILS when production hits an unhandled error (App\Support\ErrorAlert;
    // one email per distinct error an hour, 20 a day at most). Off with ERROR_ALERTS=false.
    'error_alerts' => (bool) env('ERROR_ALERTS', true),
];
