<?php

namespace Hmones\LaravelDigest\Tests\Feature;

use Hmones\LaravelDigest\Enums\DigestType;
use Hmones\LaravelDigest\Mail\DefaultMailable;
use Hmones\LaravelDigest\Notifications\DefaultDigestNotification;
use Hmones\LaravelDigest\Tests\TestCase;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Messages\MailMessage;

class DefaultDispatchablesTest extends TestCase
{
    public function test_default_mailable_builds(): void
    {
        $mailable = new DefaultMailable(['x']);
        $this->assertInstanceOf(Mailable::class, $mailable->build());
    }

    public function test_default_notification_via_and_to_mail(): void
    {
        $notification = new DefaultDigestNotification(['a', 'b']);

        $this->assertEquals(['mail'], $notification->via(null));

        $message = $notification->toMail(null);
        $this->assertInstanceOf(MailMessage::class, $message);
    }

    public function test_digest_type_for_class_resolution(): void
    {
        $this->assertSame(DigestType::Mail, DigestType::forClass(DefaultMailable::class));
        $this->assertSame(DigestType::Notification, DigestType::forClass(DefaultDigestNotification::class));
        $this->assertNull(DigestType::forClass('Totally\\Missing\\Class'));
        $this->assertNull(DigestType::forClass(self::class));
    }
}
