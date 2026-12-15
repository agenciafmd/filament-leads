<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Tests\Feature\Services;

use Agenciafmd\Leads\Services\LeadService;
use Agenciafmd\Postal\Models\Postal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

it('lists the postal forms and the configured sources in alphabetical order', function (): void {
    config()->set('filament-leads.sources', [
        'newsletter' => 'Newsletter',
        'invalid' => ['not a label'],
    ]);
    Postal::factory()->create(['slug' => 'contato', 'name' => 'Contato']);
    Postal::factory()->create(['slug' => 'trabalhe-conosco', 'name' => 'Trabalhe conosco']);

    expect(LeadService::sources()->all())->toBe([
        'contato' => 'Contato',
        'newsletter' => 'Newsletter',
        'trabalhe-conosco' => 'Trabalhe conosco',
    ]);
});

it('lets a configured source replace the name of a postal form', function (): void {
    config()->set('filament-leads.sources', ['contato' => 'Fale conosco']);
    Postal::factory()->create(['slug' => 'contato', 'name' => 'Contato']);

    expect(LeadService::sources()->all())->toBe(['contato' => 'Fale conosco']);
});

it('reads the fields of the description in snake_case, without the empty ones', function (): void {
    $description = implode("\n", [
        'Empreendimento: Av. Dr. Epitácio Pessoa',
        'Política de Privacidade: Sim',
        'gclid: ',
        'Utm content: anuncio-01',
        'utm_source: adwords',
    ]);

    expect(LeadService::fieldsFromDescription($description))->toBe([
        'empreendimento' => 'Av. Dr. Epitácio Pessoa',
        'politica_de_privacidade' => 'Sim',
        'utm_content' => 'anuncio-01',
        'utm_source' => 'adwords',
    ]);
});

it('keeps the lines without a field name in the value of the field before them', function (): void {
    $description = "Mensagem: Olá,\ngostaria de visitar\nhttps://fmd.ag/imovel\nCidade: São Paulo";

    expect(LeadService::fieldsFromDescription($description))->toBe([
        'mensagem' => "Olá,\ngostaria de visitar\nhttps://fmd.ag/imovel",
        'cidade' => 'São Paulo',
    ]);
});

it('reads no fields from an empty description', function (): void {
    expect(LeadService::fieldsFromDescription(null))->toBe([]);
});

it('keeps inside the message the lines that look like a field but are not a field of the form', function (): void {
    $description = "Mensagem: Segue a proposta\nValor de venda: R$ 1.000\nutm_source: google";

    expect(LeadService::fieldsFromDescription($description, ['mensagem', 'utm_source']))->toBe([
        'mensagem' => "Segue a proposta\nValor de venda: R$ 1.000",
        'utm_source' => 'google',
    ]);
});

it('takes the message out of the fields', function (): void {
    expect(LeadService::splitMessage(['mensagem' => 'Olá', 'utm_source' => 'google']))->toBe([
        'description' => 'Olá',
        'fields' => ['utm_source' => 'google'],
    ]);
});
