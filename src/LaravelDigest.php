<?php

namespace Hmones\LaravelDigest;

use Hmones\LaravelDigest\Models\Digest as Model;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class LaravelDigest
{
    protected string $method;

    protected array $frequencies;

    protected array $customFrequencies;

    public function __construct()
    {
        $this->method = config('laravel-digest.method', 'queue');
        $this->frequencies = array_keys(array_filter(config('laravel-digest.frequency'), fn ($key) => $key !== 'enabled', ARRAY_FILTER_USE_KEY));
        $this->customFrequencies = array_filter(config('laravel-digest.frequency'), fn ($key) => ! in_array($key, [
            'enabled',
            'daily',
            'weekly',
            'monthly',
        ]), ARRAY_FILTER_USE_KEY);
    }

    public function getCustomFrequencies(): array
    {
        return $this->customFrequencies;
    }

    public function getFrequencies(): array
    {
        return $this->frequencies;
    }

    public function add(string $batch, string $mailable, $data, $frequency = null): bool
    {
        if (! $this->isValidFrequency($frequency) || ! $this->isValidMailable($mailable)) {
            return false;
        }

        $frequency = $frequency ?? config('laravel-digest.amount.threshold');

        Model::create(compact(['batch', 'mailable', 'frequency', 'data']));

        $isAmountBased = ! in_array($frequency, $this->frequencies);

        if ($isAmountBased && config('laravel-digest.amount.enabled')) {
            $this->dispatchIfThresholdReached($batch, $mailable, (int) $frequency);
        }

        return true;
    }

    protected function dispatchIfThresholdReached(string $batch, string $mailable, int $threshold): void
    {
        DB::transaction(function () use ($batch, $mailable, $threshold) {
            $records = Model::where('batch', $batch)
                ->where('mailable', $mailable)
                ->whereNotIn('frequency', $this->frequencies)
                ->lockForUpdate()
                ->get();

            if ($records->count() < $threshold) {
                return;
            }

            $this->sendBatch($this->method, $mailable, $records->pluck('data')->toArray());
            Model::whereIn('id', $records->pluck('id')->all())->delete();
        });
    }

    protected function sendBatch(string $method, string $mailable, array $data): void
    {
        Mail::$method(new $mailable($data));
    }

    protected function isValidFrequency($frequency): bool
    {
        return (config('laravel-digest.frequency.enabled') && in_array($frequency, $this->frequencies))
            || (config('laravel-digest.amount.enabled') && ((int) $frequency !== 0 || is_null($frequency)));
    }

    protected function isValidMailable(string $mailable): bool
    {
        return class_exists($mailable) && is_subclass_of($mailable, Mailable::class);
    }
}
