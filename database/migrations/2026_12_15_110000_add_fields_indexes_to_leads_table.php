<?php

declare(strict_types=1);

use Agenciafmd\Leads\Services\LeadService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Índices funcionais nos campos do fields que o agente agrupa e filtra. Cada índice leva também o created_at e o
 * deleted_at, para que um ranking num período seja respondido só pelo índice, sem ler a tabela.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (LeadService::INDEXED_FIELDS as $key) {
            DB::statement(sprintf(
                'CREATE INDEX leads_fields_%s_index ON leads ((%s), created_at, deleted_at)',
                $key,
                LeadService::indexExpression($key),
            ));
        }
    }
};
