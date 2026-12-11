<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ConsultationVideo;
use App\Services\ConsultationWorkflow;
use App\Services\OwnerAcceptance;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\XenditClient;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class OwnerAcceptanceTest extends TestCase
{
    private const ORIGIN = 'https://agac.example.test';

    private const ACCESS = 'fictional-owner-test-secret-for-framework-only';

    private function setPrivateProduction(): void
    {
        $this->app->detectEnvironment(static fn () => 'production');
        config([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.url' => self::ORIGIN,
            'pilot.owner_acceptance' => true,
            'pilot.owner_database' => 'owner_test_only',
            'pilot.owner_password_hash' => hash('sha256', self::ACCESS),
            'pilot.owner_email_recipients' => 'patient@example.test,doctor@example.test',
            'pilot.synthetic_only' => false,
            'pilot.video_sandbox' => false,
            'pilot.doctor_review' => true,
            'pilot.consultation_rehearsal' => true,
            'video.enabled' => true,
            'video.turnix_token' => 'not-a-real-relay-token',
            'video.turnix_region' => 'us-west',
            'session.secure' => true,
            'session.encrypt' => true,
            'session.http_only' => true,
            'database.default' => 'mysql',
            'database.connections.mysql.url' => null,
            'database.connections.mysql.database' => 'owner_test_only',
            'queue.default' => 'sync',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => 'smtps',
            'mail.mailers.smtp.host' => 'mail.example.test',
            'mail.mailers.smtp.username' => 'sender@example.test',
            'mail.mailers.smtp.password' => 'fixture-not-a-real-password',
            'mail.mailers.smtp.url' => null,
            'mail.from.address' => 'sender@example.test',
            'xendit.enabled' => true,
            'xendit.secret_key' => 'xnd_development_fixture_not_valid',
            'xendit.webhook_token' => 'fixture-callback-token',
            'xendit.business_id' => 'fixture-business',
            'xendit.return_origin' => self::ORIGIN,
            'xendit.paid_rehearsal' => true,
            'xendit.saved_card_rehearsal' => false,
            'xendit.consultation_fee_minor' => 10000,
            'xendit.doctor_fee_minor' => 7000,
            'premium.rehearsal' => false,
        ]);
        Http::preventStrayRequests();
    }

    public function test_default_production_does_not_enable_paid_calls_or_video(): void
    {
        $this->setPrivateProduction();
        config(['pilot.owner_acceptance' => false]);

        $this->assertFalse(app(PaidConsultations::class)->enabled());
        $this->assertFalse(app(ConsultationVideo::class)->enabled());
    }

    public function test_private_production_enables_the_three_workflows_and_keeps_pages_private(): void
    {
        $this->setPrivateProduction();

        $this->assertTrue(OwnerAcceptance::ready());
        $this->assertTrue(app(ConsultationWorkflow::class)->enabled());
        $this->assertTrue(app(PaidConsultations::class)->enabled());
        $this->assertTrue(app(ConsultationVideo::class)->enabled());
        $this->get(self::ORIGIN.'/register')->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Basic realm="Agac private launch testing"');
        $this->get(self::ORIGIN.'/doctor/login')->assertUnauthorized();
        $this->get(self::ORIGIN.'/consultations')->assertUnauthorized();
        $this->withServerVariables(['PHP_AUTH_USER' => 'agac-owner', 'PHP_AUTH_PW' => self::ACCESS])
            ->get(self::ORIGIN.'/register')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->post(self::ORIGIN.'/register', ['email' => 'unapproved@example.test'])->assertForbidden();
    }

    public function test_incomplete_configuration_and_live_keys_fail_closed(): void
    {
        $this->setPrivateProduction();
        foreach ([
            'xendit.secret_key' => 'xnd_production_fixture_never_used',
            'database.connections.mysql.database' => 'another_database',
            'mail.mailers.smtp.scheme' => 'smtp',
            'mail.mailers.smtp.password' => '',
            'pilot.owner_email_recipients' => '',
            'pilot.owner_password_hash' => '',
            'xendit.return_origin' => 'https://another.example.test',
            'session.secure' => false,
        ] as $key => $unsafe) {
            $previous = config($key);
            config([$key => $unsafe]);
            $this->assertFalse(OwnerAcceptance::ready(), $key);
            $this->assertFalse(app(XenditClient::class)->enabled(), $key);
            $this->get(self::ORIGIN.'/login')->assertNotFound();
            config([$key => $previous]);
        }

        $this->get('https://wrong.example.test/login')->assertNotFound();
    }

    public function test_free_mode_keeps_email_and_video_enabled_but_blocks_every_payment_entry(): void
    {
        $this->setPrivateProduction();
        config([
            'pilot.owner_free' => true,
            'xendit.enabled' => false,
            'xendit.paid_rehearsal' => false,
            'xendit.secret_key' => null,
            'xendit.webhook_token' => null,
            'xendit.business_id' => null,
            'xendit.return_origin' => null,
            'xendit.consultation_fee_minor' => 0,
            'xendit.doctor_fee_minor' => 0,
        ]);
        $this->assertTrue(OwnerAcceptance::ready());
        $this->assertTrue(app(ConsultationWorkflow::class)->enabled());
        $this->assertTrue(app(ConsultationVideo::class)->enabled());
        $this->assertFalse(app(PaidConsultations::class)->enabled());
        $this->assertFalse(app(XenditClient::class)->enabled());
        $this->get(self::ORIGIN.'/login')->assertOk()->assertHeaderMissing('WWW-Authenticate')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(self::ORIGIN.'/register')->assertOk()->assertSee('Consultations are free.');
        $this->get(self::ORIGIN.'/consultations')->assertRedirect(self::ORIGIN.'/login');
        $this->getJson(self::ORIGIN.'/consultations')->assertUnauthorized()->assertHeaderMissing('WWW-Authenticate');
        $this->postJson(self::ORIGIN.'/login', ['email' => 'unapproved@example.test'])->assertForbidden();
        foreach (['/register', '/login', '/doctor/register', '/forgot-password'] as $path) {
            $this->post(self::ORIGIN.$path, [
                'email' => 'unapproved@example.test',
                'password' => 'fictional-password-should-not-be-flashed',
            ])->assertRedirect(self::ORIGIN.$path)
                ->assertSessionHasErrors('email')
                ->assertSessionMissing('_old_input.password');
        }
        $this->actingAs(new User(['email' => 'unapproved@example.test']));
        $this->get(self::ORIGIN.'/consultations')->assertForbidden();
        $this->get(self::ORIGIN.'/payment-methods')->assertNotFound();
        $this->post(self::ORIGIN.'/consultations/1/payment')->assertNotFound();
        $this->postJson(self::ORIGIN.'/webhooks/xendit')->assertNotFound();
        config(['xendit.enabled' => true]);
        $this->assertFalse(OwnerAcceptance::ready());
    }

    public function test_callback_still_requires_the_provider_token(): void
    {
        $this->setPrivateProduction();

        $this->postJson(self::ORIGIN.'/webhooks/xendit', ['event' => 'unknown.fixture'])->assertForbidden();
        $this->postJson(self::ORIGIN.'/webhooks/xendit', ['event' => 'unknown.fixture'], [
            'x-callback-token' => 'fixture-callback-token',
        ])->assertNoContent();
    }

    public function test_only_approved_email_recipients_are_allowed_including_copies(): void
    {
        $this->setPrivateProduction();
        $message = (new Email)->to('patient@example.test');
        $this->assertNull(Event::until(new MessageSending($message, [])));
        $message->bcc('unapproved@example.test');
        $this->assertFalse(Event::until(new MessageSending($message, [])));
    }
}
