<?php

namespace Hmones\LaravelDigest\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class TestRecipient extends Model
{
    use Notifiable;

    protected $guarded = [];

    public function routeNotificationForMail(): string
    {
        return $this->email;
    }
}
