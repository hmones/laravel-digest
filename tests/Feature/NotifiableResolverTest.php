<?php

namespace Hmones\LaravelDigest\Tests\Feature;

use Hmones\LaravelDigest\Facades\Digest;
use Hmones\LaravelDigest\Models\Digest as DigestModel;
use Hmones\LaravelDigest\Notifications\DefaultDigestNotification;
use Hmones\LaravelDigest\Support\NotifiableResolver;
use Hmones\LaravelDigest\Tests\Fixtures\TestRecipient;
use Hmones\LaravelDigest\Tests\TestCase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class NotifiableResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('test_recipients', function ($table) {
            $table->id();
            $table->string('email');
            $table->timestamps();
        });

        Notification::fake();
        config(['laravel-digest.amount.threshold' => 2]);
    }

    public function test_to_recipe_from_eloquent_model(): void
    {
        $user = TestRecipient::create(['email' => 'a@b.c']);

        $recipe = NotifiableResolver::toRecipe($user);

        $this->assertEquals([
            'type' => 'model',
            'class' => TestRecipient::class,
            'key' => $user->getKey(),
        ], $recipe);
    }

    public function test_to_recipe_from_anonymous_notifiable(): void
    {
        $anonymous = (new AnonymousNotifiable)->route('slack', 'https://hooks.slack.com/x');

        $recipe = NotifiableResolver::toRecipe($anonymous);

        $this->assertEquals([
            'type' => 'route',
            'routes' => ['slack' => 'https://hooks.slack.com/x'],
        ], $recipe);
    }

    public function test_to_recipe_rejects_unsupported_input(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NotifiableResolver::toRecipe('not-a-notifiable');
    }

    public function test_from_recipe_round_trip_for_model(): void
    {
        $user = TestRecipient::create(['email' => 'a@b.c']);
        $recipe = NotifiableResolver::toRecipe($user);

        $restored = NotifiableResolver::fromRecipe($recipe);

        $this->assertInstanceOf(TestRecipient::class, $restored);
        $this->assertEquals($user->getKey(), $restored->getKey());
    }

    public function test_from_recipe_returns_null_for_missing_class(): void
    {
        $restored = NotifiableResolver::fromRecipe([
            'type' => 'model',
            'class' => 'App\\Models\\WasRenamedOrDeleted',
            'key' => 1,
        ]);

        $this->assertNull($restored);
    }

    public function test_from_recipe_returns_null_for_missing_model_row(): void
    {
        $restored = NotifiableResolver::fromRecipe([
            'type' => 'model',
            'class' => TestRecipient::class,
            'key' => 999999,
        ]);

        $this->assertNull($restored);
    }

    public function test_from_recipe_returns_null_for_empty_recipe(): void
    {
        $this->assertNull(NotifiableResolver::fromRecipe(null));
        $this->assertNull(NotifiableResolver::fromRecipe([]));
    }

    public function test_notification_dispatched_against_eloquent_notifiable(): void
    {
        $user = TestRecipient::create(['email' => 'a@b.c']);

        Digest::add('b', DefaultDigestNotification::class, ['x'], null, $user);
        Digest::add('b', DefaultDigestNotification::class, ['y'], null, $user);

        Notification::assertSentTo(
            $user,
            DefaultDigestNotification::class,
            fn ($notification) => $notification->data === [['x'], ['y']]
        );
        $this->assertEquals(0, DigestModel::count());
    }

    public function test_orphan_rows_are_deleted_when_notifiable_unresolvable(): void
    {
        config(['laravel-digest.amount.threshold' => 10]);

        // Seed rows directly with a bogus model recipe so dispatch cannot resolve the target.
        DigestModel::create([
            'batch' => 'b',
            'type' => 'notification',
            'dispatchable' => DefaultDigestNotification::class,
            'frequency' => DigestModel::DAILY,
            'notifiable' => ['type' => 'model', 'class' => 'App\\Gone', 'key' => 1],
            'data' => ['x'],
        ]);

        $this->artisan('digest:send daily');

        Notification::assertNothingSent();
        $this->assertEquals(0, DigestModel::count(), 'Orphan rows must be deleted, not re-queued forever.');
    }
}
