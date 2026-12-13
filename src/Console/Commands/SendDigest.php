<?php

namespace Hmones\LaravelDigest\Console\Commands;

use Hmones\LaravelDigest\Enums\DigestType;
use Hmones\LaravelDigest\Facades\Digest;
use Hmones\LaravelDigest\Models\Digest as Model;
use Hmones\LaravelDigest\Support\NotifiableResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

class SendDigest extends Command
{
    protected $signature = 'digest:send {frequency : A configured frequency name (daily, weekly, monthly, or any custom frequency defined in config)}';

    protected $description = 'Send Digest Emails Stored in the Database';

    public function handle(): void
    {
        if (! config('laravel-digest.frequency.enabled')) {
            $this->info('The digest frequency option is not enabled from the configuration, please enable it first');

            return;
        }

        $frequency = $this->argument('frequency');

        if (! in_array($frequency, Digest::getFrequencies())) {
            $this->error('The frequency you selected is not available!');

            return;
        }

        $this->info('Sending '.$frequency.' emails');
        $this->dispatchBatches($frequency);
        $this->info(ucfirst($frequency).' emails sent');
    }

    protected function dispatchBatches(string $frequency): void
    {
        $method = config('laravel-digest.method');

        $records = Model::where('frequency', $frequency)
            ->orderBy('created_at', 'desc')
            ->get();

        $batches = $records->groupBy(fn (Model $record) => implode('|', [
            $record->batch,
            $record->type->value,
            $record->dispatchable,
            $record->notifiable ? json_encode($record->notifiable) : '',
        ]));

        foreach ($batches as $batch) {
            $first = $batch->first();
            $dispatchable = $first->dispatchable;
            $data = $batch->pluck('data')->toArray();
            $ids = $batch->pluck('id')->all();

            if ($first->type === DigestType::Notification) {
                $target = NotifiableResolver::fromRecipe($first->notifiable);
                if ($target !== null) {
                    $notificationMethod = $method === 'send' ? 'sendNow' : 'send';
                    Notification::$notificationMethod($target, new $dispatchable($data));
                }
            } else {
                Mail::$method(new $dispatchable($data));
            }

            Model::whereIn('id', $ids)->delete();
        }
    }
}
