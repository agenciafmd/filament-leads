<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Tests\Feature\Axon;

use Agenciafmd\Admix\Database\Factories\UserFactory;
use Agenciafmd\Admix\Models\User;
use Agenciafmd\Axon\Testing\AxonToolCaller;
use Agenciafmd\Leads\Database\Factories\LeadFactory;
use Agenciafmd\Leads\Models\Lead;
use Agenciafmd\Leads\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    if (! class_exists(AxonToolCaller::class)) {
        $this->markTestSkipped('agenciafmd/filament-axon não está instalado no projeto.');
    }

    $user = UserFactory::new()->create()->fresh();
    assert($user instanceof User);
    $this->user = $user;
});

it('ranks the values of a field among the leads of the period', function (): void {
    $this->travelTo('2026-12-15 10:00:00');
    LeadFactory::new()->count(3)->create(['fields' => ['utm_content' => 'anuncio-a'], 'created_at' => '2026-12-02']);
    LeadFactory::new()->create(['fields' => ['utm_content' => 'anuncio-b'], 'created_at' => '2026-12-10']);
    LeadFactory::new()->create(['fields' => ['utm_source' => 'google'], 'created_at' => '2026-12-11']);
    LeadFactory::new()->count(5)->create(['fields' => ['utm_content' => 'anuncio-b'], 'created_at' => '2026-11-20']);

    $result = AxonToolCaller::call('leads_breakdown', ['field' => 'utm_content', 'from' => '2026-12-01', 'to' => '2026-12-15', 'limit' => 5], $this->user);

    expect($result->isError())->toBeFalse()
        ->and($result->data)->toMatchArray([
            'field' => 'utm_content',
            'leads' => 5,
            'with_value' => 4,
            'top' => [
                ['value' => 'anuncio-a', 'leads' => 3],
                ['value' => 'anuncio-b', 'leads' => 1],
            ],
        ]);
});

it('refuses a field without an index', function (): void {
    $result = AxonToolCaller::call('leads_breakdown', ['field' => 'gclid'], $this->user);

    expect($result->isError())->toBeTrue();
});

it('answers the ranking from the index of the field', function (string $field): void {
    LeadFactory::new()->count(3)->create();
    $query = LeadService::breakdownQuery(Lead::query(), $field, now()->startOfMonth(), now())->limit(5);

    $plan = DB::select('explain ' . $query->toSql(), $query->getBindings())[0];

    expect($plan->key)->toBe("leads_fields_{$field}_index");
})->with(LeadService::INDEXED_FIELDS);

it('cuts an indexed field to the size of its index', function (): void {
    $lead = LeadFactory::new()->create(['fields' => ['utm_content' => str_repeat('a', 600)]]);

    expect(mb_strlen($lead->refresh()->fields['utm_content'] ?? ''))->toBe(LeadService::INDEXED_FIELD_LENGTH);
});
