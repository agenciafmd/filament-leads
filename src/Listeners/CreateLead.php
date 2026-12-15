<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Listeners;

use Agenciafmd\Leads\Models\Lead;
use Agenciafmd\Leads\Services\LeadService;
use Agenciafmd\Postal\Events\NotificationSent;

final class CreateLead
{
    public function handle(NotificationSent $data): void
    {
        $fields = config('filament-leads.fields');
        $fields = collect(is_array($fields) ? $fields : [])
            ->filter(static fn (mixed $aliases): bool => is_array($aliases));
        $remappedData = collect($data->data)
            ->mapWithKeys(function (mixed $value, string|int $key) use ($fields): array {
                $field = $fields->search(fn (array $field): bool => in_array(mb_strtolower((string) $key), $field, true));

                return [($field ?: $key) => $value];
            });

        $source = $remappedData->pull('source');
        $name = $remappedData->pull('name');
        $email = $remappedData->pull('email');
        $phone = $remappedData->pull('phone');
        $message = $remappedData->pull('description');
        $leadFields = $remappedData
            ->mapWithKeys(static fn (mixed $value, string|int $key): array => [
                LeadService::fieldKey($key) => is_array($value) ? implode(', ', $value) : mb_trim((string) $value),
            ])
            ->filter(static fn (string $value, string $key): bool => $key !== '' && $value !== '')
            ->all();

        Lead::query()
            ->create([
                'source' => $source,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'description' => is_scalar($message) && mb_trim((string) $message) !== '' ? mb_trim((string) $message) : null,
                'fields' => $leadFields === [] ? null : $leadFields,
            ]);
    }
}
