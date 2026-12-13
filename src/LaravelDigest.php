<?php

namespace Hmones\LaravelDigest;

use Hmones\LaravelDigest\Enums\DigestType;
use Hmones\LaravelDigest\Models\Digest as Model;
use Hmones\LaravelDigest\Support\NotifiableResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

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

    public function add(string $batch, string $dispatchable, $data, $frequency = null, mixed $to = null): bool
    {
        $type = $this->resolveType($dispatchable);

        if ($type === null || ! $this->isValidFrequency($frequency)) {
            return false;
        }

        if ($type === DigestType::Notification && $to === null) {
            return false;
        }

        $frequency = $frequency ?? config('laravel-digest.amount.threshold');
        $notifiable = $to !== null ? NotifiableResolver::toRecipe($to) : null;

        Model::create([
            'batch' => $batch,
            'type' => $type,
            'dispatchable' => $dispatchable,
            'frequency' => $frequency,
            'notifiable' => $notifiable,
            'data' => $data,
        ]);

        $isAmountBased = ! in_array($frequency, $this->frequencies);

        if ($isAmountBased && config('laravel-digest.amount.enabled')) {
            $this->dispatchIfThresholdReached($batch, $type, $dispatchable, $notifiable, (int) $frequency);
        }

        return true;
    }

    protected function dispatchIfThresholdReached(string $batch, DigestType $type, string $dispatchable, ?array $notifiable, int $threshold): void
    {
        DB::transaction(function () use ($batch, $type, $dispatchable, $notifiable, $threshold) {
            $query = Model::where('batch', $batch)
                ->where('type', $type->value)
                ->where('dispatchable', $dispatchable)
                ->whereNotIn('frequency', $this->frequencies);

            if ($notifiable === null) {
                $query->whereNull('notifiable');
            } else {
                $query->where('notifiable', json_encode($notifiable));
            }

            $records = $query->lockForUpdate()->get();

            if ($records->count() < $threshold) {
                return;
            }

            $this->sendBatch($type, $dispatchable, $records->pluck('data')->toArray(), $notifiable);
            Model::whereIn('id', $records->pluck('id')->all())->delete();
        });
    }

    protected function sendBatch(DigestType $type, string $dispatchable, array $data, ?array $notifiable): void
    {
        if ($type === DigestType::Notification) {
            $target = NotifiableResolver::fromRecipe($notifiable);
            if ($target === null) {
                return;
            }
            $method = $this->method === 'send' ? 'sendNow' : 'send';
            Notification::$method($target, new $dispatchable($data));

            return;
        }

        Mail::{$this->method}(new $dispatchable($data));
    }

    protected function resolveType(string $dispatchable): ?DigestType
    {
        return DigestType::forClass($dispatchable);
    }

    protected function isValidFrequency($frequency): bool
    {
        return (config('laravel-digest.frequency.enabled') && in_array($frequency, $this->frequencies))
            || (config('laravel-digest.amount.enabled') && ((int) $frequency !== 0 || is_null($frequency)));
    }
}
