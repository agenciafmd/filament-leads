<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Database\Seeders;

use Agenciafmd\Leads\Database\Factories\LeadFactory;
use Agenciafmd\Leads\Models\Lead;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class LeadSeeder extends Seeder
{
    public function run(): void
    {
        Lead::query()
            ->truncate();

        DB::transaction(static fn () => LeadFactory::new()
            ->count(5000)
            ->create());
    }
}
