<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Tests\Feature\Axon;

use Agenciafmd\Admix\Database\Factories\UserFactory;
use Agenciafmd\Admix\Models\User;
use Agenciafmd\Axon\Testing\AxonToolCaller;
use Agenciafmd\Leads\Database\Factories\LeadFactory;
use Agenciafmd\Leads\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    if (! class_exists(AxonToolCaller::class)) {
        $this->markTestSkipped('agenciafmd/filament-axon não está instalado no projeto.');
    }

    Storage::fake('local');
    Storage::fake('public');

    $user = UserFactory::new()->create()->fresh();
    assert($user instanceof User);
    $this->user = $user;
});

it('creates a lead from a source', function (): void {
    config()->set('filament-leads.sources', ['newsletter' => 'Newsletter']);

    $result = AxonToolCaller::call('leads_create', ['source' => 'newsletter', 'name' => 'Maria', 'email' => 'maria@example.com'], $this->user);

    expect($result->isError())->toBeFalse()
        ->and(Lead::query()->where('email', 'maria@example.com')->value('source'))->toBe('newsletter');
});

it('changes the fields sent to the lead and keeps the others', function (): void {
    LeadFactory::new()->create([
        'email' => 'joao@example.com',
        'fields' => ['utm_source' => 'google', 'utm_content' => 'anuncio-01', 'mensagem' => 'Olá'],
    ]);

    $result = AxonToolCaller::call('leads_update', [
        'record' => 'joao@example.com',
        'fields' => ['Utm content' => 'anuncio-02', 'mensagem' => ''],
    ], $this->user);

    expect($result->isError())->toBeFalse()
        ->and(Lead::query()->where('email', 'joao@example.com')->sole()->fields)
        ->toEqual(['utm_source' => 'google', 'utm_content' => 'anuncio-02']);
});
