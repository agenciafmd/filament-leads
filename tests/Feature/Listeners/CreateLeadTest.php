<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Tests\Feature\Listeners;

use Agenciafmd\Leads\Listeners\CreateLead;
use Agenciafmd\Leads\Models\Lead;
use Agenciafmd\Postal\Events\NotificationSent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use function Pest\Laravel\assertDatabaseHas;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

it('creates the lead with the message in the description and the other fields in its fields', function (): void {
    new CreateLead()->handle(new NotificationSent([
        'source' => 'contato',
        'Nome' => 'Fulano',
        'e-mail' => 'fulano@example.com',
        'celular' => '11999999999',
        'mensagem' => 'Olá',
        'cidade' => 'São Paulo',
    ]));

    assertDatabaseHas(Lead::class, [
        'source' => 'contato',
        'name' => 'Fulano',
        'email' => 'fulano@example.com',
        'phone' => '11999999999',
        'description' => 'Olá',
    ]);
    expect(Lead::query()->sole()->fields)->toEqual(['cidade' => 'São Paulo']);
});

it('keeps the other fields of the lead in snake_case and without the empty ones', function (): void {
    new CreateLead()->handle(new NotificationSent([
        'source' => 'contato',
        'Nome' => 'Fulano',
        'Utm content' => 'anuncio-01',
        'Política de Privacidade' => 'Sim',
        'gclid' => '',
    ]));

    expect(Lead::query()->sole()->fields)->toEqual([
        'utm_content' => 'anuncio-01',
        'politica_de_privacidade' => 'Sim',
    ]);
});

it('reads the fields of the lead in alphabetical order', function (): void {
    new CreateLead()->handle(new NotificationSent([
        'source' => 'contato',
        'utm_source' => 'google',
        'empreendimento' => 'Casa',
        'gclid' => 'abc',
    ]));

    expect(array_keys(Lead::query()->sole()->fields ?? []))->toBe(['empreendimento', 'gclid', 'utm_source']);
});
