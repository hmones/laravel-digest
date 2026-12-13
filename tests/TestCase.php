<?php

namespace Hmones\LaravelDigest\Tests;

use Hmones\LaravelDigest\Facades\Digest;
use Hmones\LaravelDigest\LaravelDigestServiceProvider;
use Hmones\LaravelDigest\Mail\DefaultMailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Test;

abstract class TestCase extends Test
{
    use RefreshDatabase;

    protected $testData = [
        ['name' => 'First'],
        ['name' => 'Second'],
        ['name' => 'Third'],
    ];

    protected function getPackageProviders($app)
    {
        return [
            LaravelDigestServiceProvider::class,
        ];
    }

    protected function addEmails(array $data, string $batch = 'testBatch', ?string $frequency = null): void
    {
        foreach ($data as $record) {
            Digest::add($batch, DefaultMailable::class, $record, $frequency);
        }
    }
}
