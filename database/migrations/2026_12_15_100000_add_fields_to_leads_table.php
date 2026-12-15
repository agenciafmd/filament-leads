<?php

declare(strict_types=1);

use Agenciafmd\Leads\Services\LeadService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Leva os campos do formulário, que ficavam no description como "Campo: valor", para a coluna fields, com a chave
 * em snake_case. O description passa a guardar só a mensagem do lead.
 */
return new class extends Migration
{
    /**
     * Um campo que aparece em pelo menos tantos leads é um campo do formulário; abaixo disso, uma linha
     * "Algo: valor" dentro de uma mensagem é texto da mensagem.
     */
    private const int KNOWN_KEY_MIN_LEADS = 10;

    public function up(): void
    {
        Schema::table('leads', static function (Blueprint $table): void {
            $table->json('fields')
                ->after('description')
                ->nullable();
        });

        $knownKeys = $this->knownKeys();

        DB::table('leads')
            ->whereNotNull('description')
            ->select(['id', 'description'])
            ->chunkById(500, static function ($leads) use ($knownKeys): void {
                foreach ($leads as $lead) {
                    $split = LeadService::splitMessage(
                        LeadService::fieldsFromDescription(is_string($lead->description) ? $lead->description : null, $knownKeys),
                    );

                    DB::table('leads')
                        ->where('id', $lead->id)
                        ->update([
                            'description' => $split['description'],
                            'fields' => $split['fields'] === [] ? null : json_encode(LeadService::limitIndexedFields($split['fields']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        ]);
                }
            });
    }

    /**
     * @return array<int, string>
     */
    private function knownKeys(): array
    {
        $counts = [];

        DB::table('leads')
            ->whereNotNull('description')
            ->select(['id', 'description'])
            ->chunkById(500, static function ($leads) use (&$counts): void {
                foreach ($leads as $lead) {
                    foreach (array_keys(LeadService::fieldsFromDescription(is_string($lead->description) ? $lead->description : null)) as $key) {
                        $counts[$key] = ($counts[$key] ?? 0) + 1;
                    }
                }
            });

        return array_keys(array_filter($counts, static fn (int $count): bool => $count >= self::KNOWN_KEY_MIN_LEADS));
    }
};
