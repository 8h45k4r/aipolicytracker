<?php

namespace App\Support;

use App\Mail\ActivityAlertMail;
use App\Models\ResourceDownload;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\TemplateDownloadRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One short email to the maintainer each time a reader subscribes to something or takes a
 * download that is recorded against a person:
 *
 *  - a digest subscription is confirmed (the double opt-in is complete, not merely requested);
 *  - a template is requested through the template form;
 *  - a free tool is downloaded from /guides/tools;
 *  - a paid plan becomes active (new, or back from on hold or expired).
 *
 * Anonymous CSV, JSON and open-data exports are not reported: they name nobody and are mostly
 * crawlers. Addresses come from aipolicytracker.activity_emails; ACTIVITY_ALERTS=false turns the
 * alerts off. A cap per hour stops a burst of sign-ups from flooding the mailbox, and a mail
 * failure is reported and never reaches the reader whose action caused it.
 */
final class ActivityAlert
{
    public static function register(): void
    {
        Subscriber::created(static function (Subscriber $s): void {
            if ($s->confirmed_at !== null && $s->unsubscribed_at === null) {
                self::subscriber($s);
            }
        });
        Subscriber::updated(static function (Subscriber $s): void {
            if ($s->wasChanged('confirmed_at') && $s->confirmed_at !== null && $s->unsubscribed_at === null) {
                self::subscriber($s);
            }
        });
        TemplateDownloadRequest::created(static fn (TemplateDownloadRequest $r) => self::template($r));
        ResourceDownload::created(static fn (ResourceDownload $d) => self::resource($d));
        Subscription::created(static function (Subscription $s): void {
            if ($s->status === 'active') {
                self::plan($s);
            }
        });
        Subscription::updated(static function (Subscription $s): void {
            if ($s->wasChanged('status') && $s->status === 'active') {
                self::plan($s);
            }
        });
    }

    private static function subscriber(Subscriber $s): void
    {
        $topics = (array) ($s->topics ?? []);
        self::send('New digest subscriber: '.$s->email, 'Digest subscription confirmed', [
            'Email' => $s->email,
            'Topics' => $topics === [] || in_array('all', $topics, true) ? 'All jurisdictions' : implode(', ', $topics),
            'Frequency' => $s->frequency ?: 'weekly',
            'Signed up from' => $s->source ? '/'.ltrim($s->source, '/') : null,
        ], self::url('backend.admin.subscribers'), $s->email);
    }

    private static function template(TemplateDownloadRequest $r): void
    {
        $title = $r->template()['title'] ?? $r->template_slug;
        self::send('Template requested: '.$title, 'Template download requested', [
            'Template' => $title,
            'Name' => $r->name,
            'Email' => $r->email,
            'Organisation' => $r->company,
            'Job title' => $r->job_title,
            'Country' => $r->country,
            'Template updates' => $r->marketing_consent_at ? 'Opted in' : 'Not opted in',
        ], self::url('backend.admin.downloads'), $r->email);
    }

    private static function resource(ResourceDownload $d): void
    {
        $user = $d->user;
        $title = $d->tool->title ?? $d->resource_slug;
        self::send('Free tool downloaded: '.$title, 'Free tool downloaded', [
            'Tool' => $title,
            'Version' => $d->version,
            'Name' => $user?->name,
            'Email' => $user?->email,
            'Organisation' => $user?->organization_name,
            'Updates' => $user?->marketing_consent_at ? 'Opted in' : 'Not opted in',
        ], self::url('backend.admin.downloads'), $user?->email);
    }

    private static function plan(Subscription $s): void
    {
        $user = $s->user;
        self::send('Paid plan active: '.$s->planName().($user ? ' · '.$user->email : ''), 'Paid plan active', [
            'Plan' => $s->planName(),
            'Name' => $user?->name,
            'Email' => $user?->email,
            'Organisation' => $user?->organization_name,
            'Renews or ends' => $s->current_period_end?->toDateString(),
            'Last event' => $s->last_event_type,
        ], self::url('backend.admin.billing.index'), $user?->email);
    }

    /** @param  array<string, string|null>  $fields */
    private static function send(string $subject, string $heading, array $fields, ?string $adminUrl, ?string $replyTo): void
    {
        if (! config('aipolicytracker.activity_alerts', true)) {
            return;
        }
        $to = array_values(array_unique(array_filter((array) config('aipolicytracker.activity_emails', []))));
        if ($to === []) {
            return;
        }
        $fields = array_filter($fields, static fn ($v) => $v !== null && $v !== '');

        // After the surrounding transaction commits (a billing webhook saves inside one), so a
        // rolled-back change is never announced. Outside a transaction this runs at once.
        DB::afterCommit(static function () use ($to, $subject, $heading, $fields, $adminUrl, $replyTo): void {
            $allowed = RateLimiter::attempt('activity-alerts', max(1, (int) config('aipolicytracker.activity_alerts_per_hour', 30)), static function () use ($to, $subject, $heading, $fields, $adminUrl, $replyTo): void {
                // Each address gets its own message, so one failing mailbox does not stop the other.
                foreach ($to as $address) {
                    try {
                        Mail::to($address)->send(new ActivityAlertMail($subject, $heading, $fields, $adminUrl, $replyTo));
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
            }, 3600);
            if ($allowed === false) {
                logger()->notice('activity_alert.capped', ['subject' => $subject]);
            }
        });
    }

    private static function url(string $route): ?string
    {
        return app('router')->has($route) ? route($route) : null;
    }
}
