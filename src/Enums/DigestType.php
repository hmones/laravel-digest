<?php

namespace Hmones\LaravelDigest\Enums;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Notifications\Notification;

enum DigestType: string
{
    case Mail = 'mail';
    case Notification = 'notification';

    public static function forClass(string $dispatchable): ?self
    {
        if (! class_exists($dispatchable)) {
            return null;
        }

        if (is_subclass_of($dispatchable, Mailable::class)) {
            return self::Mail;
        }

        if (is_subclass_of($dispatchable, Notification::class)) {
            return self::Notification;
        }

        return null;
    }
}
