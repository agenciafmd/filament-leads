<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Axon;

use Agenciafmd\Axon\Tools\ResourceTools;
use Agenciafmd\Leads\Resources\Leads\LeadResource;
use Agenciafmd\Leads\Services\LeadService;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * O CRUD de leads no agente (filament-axon).
 */
final class LeadTools extends ResourceTools
{
    public function resource(): string
    {
        return LeadResource::class;
    }

    public function columns(): array
    {
        return ['id', 'is_active', 'source', 'name', 'email', 'phone', 'created_at'];
    }

    public function writable(): array
    {
        return [
            'name' => ['type' => 'string', 'title' => __('Name'), 'maxLength' => 255],
            'source' => [
                'type' => 'string',
                'title' => __('Source'),
                'description' => 'De onde o lead veio.',
                'enum' => LeadService::sources()->keys()->map(static fn (mixed $source): string => (string) $source)->values()->all(),
            ],
            'email' => ['type' => 'string', 'title' => __('Email'), 'format' => 'email', 'maxLength' => 255],
            'phone' => ['type' => 'string', 'title' => __('Phone'), 'description' => 'Formato brasileiro: (99) 99999-9999.', 'maxLength' => 255],
            'description' => ['type' => 'string', 'title' => __('Message'), 'description' => 'A mensagem que a pessoa escreveu.'],
            'fields' => [
                'type' => 'object',
                'title' => __('Fields'),
                'description' => 'Campos extras do lead, com a chave em snake_case (ex.: {"utm_source": "google"}). Ao alterar, envie só os campos que mudam; valor vazio remove o campo.',
                'additionalProperties' => ['type' => 'string'],
            ],
            'is_active' => ['type' => 'boolean', 'title' => __('Is active')],
        ];
    }

    public function required(): array
    {
        return ['source'];
    }

    public function lookup(): array
    {
        return ['email', 'name', 'phone'];
    }

    public function filters(): array
    {
        return ['source', 'is_active'];
    }

    public function files(): array
    {
        return [];
    }

    /**
     * Os campos enviados entram por cima dos que o lead já tem, com a chave em snake_case; um valor vazio remove
     * o campo.
     */
    #[Override]
    protected function filling(Model $record, array $values): void
    {
        if (! array_key_exists('fields', $values)) {
            return;
        }

        $current = $record->getOriginal('fields');
        $sent = is_array($values['fields']) ? $values['fields'] : [];
        $fields = collect(is_array($current) ? $current : []);

        foreach ($sent as $key => $value) {
            $fields->put(LeadService::fieldKey($key), is_scalar($value) ? mb_trim((string) $value) : '');
        }

        $fields = $fields->reject(static fn (mixed $value, int|string $key): bool => $key === '' || $value === '' || $value === null)->all();

        $record->setAttribute('fields', $fields === [] ? null : $fields);
    }
}
