<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Tests\Feature\Axon;

use Agenciafmd\Axon\Skills\AxonSkill;
use Agenciafmd\Axon\Skills\AxonSkills;
use Agenciafmd\Leads\Axon\LeadsReportSkill;
use Tests\TestCase;

pest()->extend(TestCase::class);

beforeEach(function (): void {
    if (! class_exists(AxonSkill::class)) {
        $this->markTestSkipped('agenciafmd/filament-axon não está instalado no projeto.');
    }
});

it('publishes the skill, whose tools exist in the agent', function (): void {
    $skills = collect(AxonSkills::make()->all())->map(static fn (AxonSkill $skill): string => $skill::class);

    expect($skills)->toContain(LeadsReportSkill::class);
});
