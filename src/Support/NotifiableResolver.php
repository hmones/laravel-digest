<?php

namespace Hmones\LaravelDigest\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\AnonymousNotifiable;
use InvalidArgumentException;

class NotifiableResolver
{
    public static function toRecipe(mixed $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['type' => 'route', 'routes' => $notifiable->routes];
        }

        if ($notifiable instanceof Model) {
            return [
                'type' => 'model',
                'class' => get_class($notifiable),
                'key' => $notifiable->getKey(),
            ];
        }

        if (is_array($notifiable)) {
            return ['type' => 'route', 'routes' => $notifiable];
        }

        throw new InvalidArgumentException('Unsupported notifiable: must be an Eloquent model, AnonymousNotifiable, or a routes array.');
    }

    public static function fromRecipe(?array $recipe): AnonymousNotifiable|Model|null
    {
        if (empty($recipe)) {
            return null;
        }

        if (($recipe['type'] ?? null) === 'model') {
            $class = $recipe['class'] ?? null;

            if (! is_string($class) || ! class_exists($class)) {
                return null;
            }

            return $class::find($recipe['key']);
        }

        if (($recipe['type'] ?? null) === 'route') {
            $anonymous = new AnonymousNotifiable;
            foreach ($recipe['routes'] ?? [] as $channel => $route) {
                $anonymous->route($channel, $route);
            }

            return $anonymous;
        }

        return null;
    }
}
