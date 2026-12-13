<?php

namespace Hmones\LaravelDigest\Tests\Feature;

use Hmones\LaravelDigest\Enums\DigestType;
use Hmones\LaravelDigest\Facades\Digest;
use Hmones\LaravelDigest\Models\Digest as DigestModel;
use Hmones\LaravelDigest\Notifications\DefaultDigestNotification;
use Hmones\LaravelDigest\Tests\TestCase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

class NotificationDigestTest extends TestCase
{
    protected $thresholdConfKey = 'laravel-digest.amount.threshold';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config([$this->thresholdConfKey => 3]);
    }

    public function test_notification_digest_rejects_when_no_notifiable_provided(): void
    {
        $result = Digest::add('batch', DefaultDigestNotification::class, ['x'], null);
        $this->assertFalse($result);
        $this->assertEquals(0, DigestModel::count());
    }

    public function test_notification_digest_rejects_unknown_class(): void
    {
        $result = Digest::add('batch', 'NotARealClass', ['x'], null, ['mail' => 'a@b.c']);
        $this->assertFalse($result);
    }

    public function test_notification_digest_stores_recipe_and_handler_type(): void
    {
        config([$this->thresholdConfKey => 10]);
        Digest::add('batch', DefaultDigestNotification::class, ['x'], null, ['mail' => 'a@b.c']);

        $record = DigestModel::first();
        $this->assertEquals(DigestType::Notification, $record->type);
        $this->assertEquals(DefaultDigestNotification::class, $record->dispatchable);
        $this->assertEquals(['type' => 'route', 'routes' => ['mail' => 'a@b.c']], $record->notifiable);
    }

    public function test_notification_digest_sent_after_threshold(): void
    {
        $route = ['mail' => 'a@b.c'];
        foreach ($this->testData as $row) {
            Digest::add('batch', DefaultDigestNotification::class, $row, null, $route);
        }
        Notification::assertSentTo(
            new AnonymousNotifiable,
            DefaultDigestNotification::class,
            fn ($notification, $channels, $notifiable) => $notification->data === $this->testData
                && ($notifiable->routes['mail'] ?? null) === 'a@b.c'
        );
        $this->assertEquals(0, DigestModel::count());
    }

    public function test_notification_digest_groups_by_notifiable(): void
    {
        config([$this->thresholdConfKey => 2]);
        Digest::add('batch', DefaultDigestNotification::class, ['a'], null, ['mail' => 'one@x.c']);
        Digest::add('batch', DefaultDigestNotification::class, ['b'], null, ['mail' => 'two@x.c']);
        // Neither route has reached threshold yet
        Notification::assertNothingSent();
        $this->assertEquals(2, DigestModel::count());

        Digest::add('batch', DefaultDigestNotification::class, ['c'], null, ['mail' => 'one@x.c']);
        // Only the first route reached threshold (2 records)
        Notification::assertSentTimes(DefaultDigestNotification::class, 1);
        $this->assertEquals(1, DigestModel::count());
    }

    public function test_notification_digest_frequency_command_dispatches(): void
    {
        $route = ['mail' => 'a@b.c'];
        foreach ($this->testData as $row) {
            Digest::add('batch', DefaultDigestNotification::class, $row, DigestModel::DAILY, $route);
        }
        $this->artisan('digest:send daily');
        Notification::assertSentTo(
            new AnonymousNotifiable,
            DefaultDigestNotification::class,
            fn ($notification) => $notification->data === $this->testData
        );
        $this->assertEquals(0, DigestModel::count());
    }
}
