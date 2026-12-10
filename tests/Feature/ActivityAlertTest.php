<?php

namespace Tests\Feature;

use App\Mail\ActivityAlertMail;
use App\Models\ResourceDownload;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\TemplateDownloadRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The maintainer gets one short email when a reader confirms a digest subscription,
 * requests a template, downloads a free tool or starts a paid plan. Nothing for
 * anonymous exports, nothing when turned off, and no more than the hourly cap.
 */
class ActivityAlertTest extends TestCase
{
    use RefreshDatabase;

    private const TO = 'maintainer@example.org';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['aipolicytracker.activity_alerts' => true, 'aipolicytracker.activity_emails' => [self::TO], 'aipolicytracker.activity_alerts_per_hour' => 30]);
    }

    private function assertAlert(string $subjectContains, ?string $replyTo = null): void
    {
        Mail::assertSent(ActivityAlertMail::class, fn (ActivityAlertMail $m) => $m->hasTo(self::TO)
            && str_contains($m->alertSubject, $subjectContains)
            && ($replyTo === null || $m->hasReplyTo($replyTo)));
    }

    public function test_the_default_recipient_is_the_maintainer_mailbox(): void
    {
        $config = require base_path('config/aipolicytracker.php');
        $this->assertSame(['bhaskar@aipolicytracker.org'], $config['activity_emails']);
    }

    public function test_a_confirmed_digest_subscription_is_reported_once_and_a_pending_one_is_not(): void
    {
        $s = Subscriber::create(['email' => 'reader@example.org', 'token' => Subscriber::newToken(), 'topics' => ['eu'], 'source' => 'policies']);
        Mail::assertNotSent(ActivityAlertMail::class);

        $this->post(route('subscribe.confirm.post', $s->token))->assertOk();
        $this->assertAlert('reader@example.org', 'reader@example.org');

        // Confirming again changes nothing and sends nothing more.
        $this->post(route('subscribe.confirm.post', $s->token))->assertOk();
        Mail::assertSent(ActivityAlertMail::class, 1);
    }

    public function test_a_template_request_is_reported_with_who_asked(): void
    {
        TemplateDownloadRequest::create(['template_slug' => 'ai-risk-register', 'name' => 'Ana', 'email' => 'ana@acme-bank.com', 'company' => 'Acme Bank', 'terms_accepted_at' => now(), 'marketing_consent_at' => now()]);

        $this->assertAlert('Template requested', 'ana@acme-bank.com');
        Mail::assertSent(ActivityAlertMail::class, fn (ActivityAlertMail $m) => ($m->fields['Organisation'] ?? null) === 'Acme Bank'
            && ($m->fields['Template updates'] ?? null) === 'Opted in');

        $mail = new ActivityAlertMail('Template requested: AI risk register', 'Template download requested', ['Organisation' => 'Acme Bank'], route('backend.admin.downloads'), 'ana@acme-bank.com');
        $mail->assertSeeInHtml('Acme Bank')->assertSeeInText('Organisation: Acme Bank')->assertSeeInText('Open in the admin')
            ->assertDontSeeInHtml('Unsubscribe');
    }

    public function test_a_free_tool_download_is_reported(): void
    {
        $user = User::factory()->create(['email' => 'lead@example.com', 'organization_name' => 'Example Health Ltd']);
        ResourceDownload::create(['user_id' => $user->id, 'resource_slug' => 'some-tool', 'file_name' => 'some-tool.xlsx', 'version' => '1.0', 'terms_accepted_at' => now()]);

        $this->assertAlert('Free tool downloaded', 'lead@example.com');
        Mail::assertSent(ActivityAlertMail::class, fn (ActivityAlertMail $m) => ($m->fields['Organisation'] ?? null) === 'Example Health Ltd');
    }

    public function test_a_paid_plan_is_reported_when_it_becomes_active_and_not_otherwise(): void
    {
        $user = User::factory()->create(['email' => 'buyer@example.com']);
        $sub = Subscription::create(['user_id' => $user->id, 'provider' => 'dodo', 'provider_subscription_id' => 'sub_1', 'product_id' => 'pdt_month', 'plan_key' => 'pro_monthly', 'status' => 'pending']);
        Mail::assertNotSent(ActivityAlertMail::class);

        $sub->update(['status' => 'active']);
        $this->assertAlert('Paid plan active', 'buyer@example.com');

        $sub->update(['current_period_end' => now()->addMonth()]);
        $sub->update(['status' => 'cancelled']);
        Mail::assertSent(ActivityAlertMail::class, 1);

        Subscription::create(['user_id' => $user->id, 'provider' => 'dodo', 'provider_subscription_id' => 'sub_2', 'product_id' => 'pdt_month', 'plan_key' => 'pro_monthly', 'status' => 'active']);
        Mail::assertSent(ActivityAlertMail::class, 2);
    }

    public function test_alerts_can_be_turned_off_and_are_capped_per_hour(): void
    {
        config(['aipolicytracker.activity_alerts' => false]);
        TemplateDownloadRequest::create(['template_slug' => 'ai-risk-register', 'name' => 'A', 'email' => 'a@example.org', 'company' => 'A', 'terms_accepted_at' => now()]);
        Mail::assertNotSent(ActivityAlertMail::class);

        config(['aipolicytracker.activity_alerts' => true, 'aipolicytracker.activity_alerts_per_hour' => 2]);
        foreach (['b', 'c', 'd'] as $n) {
            TemplateDownloadRequest::create(['template_slug' => 'ai-risk-register', 'name' => $n, 'email' => $n.'@example.org', 'company' => $n, 'terms_accepted_at' => now()]);
        }
        Mail::assertSent(ActivityAlertMail::class, 2);
    }

    public function test_anonymous_exports_send_nothing(): void
    {
        $this->get(route('changes.export'))->assertOk();
        Mail::assertNotSent(ActivityAlertMail::class);
    }
}
