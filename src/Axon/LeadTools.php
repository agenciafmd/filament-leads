<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Axon;

use Agenciafmd\Axon\Tools\ResourceTools;
use Agenciafmd\Leads\Resources\Leads\LeadResource;
use Agenciafmd\Leads\Services\LeadService;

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
            'description' => ['type' => 'string', 'title' => __('Description')],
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
}
