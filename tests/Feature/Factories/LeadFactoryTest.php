<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Tests\Feature\Factories;

use Agenciafmd\Leads\Database\Factories\LeadFactory;
use Agenciafmd\Leads\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

it('creates leads within the last year with the same creation and update dates', function (): void {
    LeadFactory::new()
        ->count(20)
        ->create();

    $leads = Lead::query()->get();

    expect($leads)->toHaveCount(20)
        ->and($leads->every(fn (Lead $lead): bool => $lead->created_at->between(now()->subYear(), now())))->toBeTrue()
        ->and($leads->every(fn (Lead $lead): bool => $lead->created_at->equalTo($lead->updated_at)))->toBeTrue()
        ->and($leads->pluck('created_at')->unique()->count())->toBeGreaterThan(1);
});
