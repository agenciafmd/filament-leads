<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Services;

use Agenciafmd\Postal\Models\Postal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class LeadService
{
    /**
     * Os campos com índice no banco: os que o agente agrupa e filtra.
     *
     * @var array<int, string>
     */
    public const array INDEXED_FIELDS = ['empreendimento', 'utm_campaign', 'utm_content', 'utm_medium', 'utm_source', 'utm_term'];

    /**
     * O tamanho que o índice guarda de cada campo; um valor maior é cortado ao gravar, senão o MySQL recusa o lead.
     */
    public const int INDEXED_FIELD_LENGTH = 512;

    public static function make(): static
    {
        return resolve(self::class);
    }

    /**
     * Origens dos leads: os formulários do postal e as origens extras do config.
     *
     * @return Collection<string, string> slug => nome
     */
    public static function sources(): Collection
    {
        $postalSources = class_exists(Postal::class)
            ? Postal::query()
                ->select(['name', 'slug'])
                ->get()
                ->mapWithKeys(static fn (Postal $postal): array => [
                    $postal->slug => $postal->name,
                ])
                ->all()
            : [];

        $configSources = config('filament-leads.sources');
        $configSources = collect(is_array($configSources) ? $configSources : [])
            ->filter(static fn (mixed $label): bool => is_string($label))
            ->mapWithKeys(static fn (string $label, int|string $source): array => [(string) $source => $label])
            ->all();

        return collect([...$postalSources, ...$configSources])
            ->sort();
    }

    /**
     * A chave de um campo do lead, sempre em snake_case: "Utm content", "utm_content" e "UTM Content" viram
     * "utm_content"; "Política de Privacidade" vira "politica_de_privacidade".
     */
    public static function fieldKey(int|string $key): string
    {
        return str((string) $key)
            ->slug('_')
            ->toString();
    }

    /**
     * As chaves, em snake_case, dos campos que são a mensagem do lead e vão para o description.
     *
     * @return array<int, string>
     */
    public static function messageKeys(): array
    {
        $aliases = config('filament-leads.fields.description');

        return collect(is_array($aliases) ? $aliases : [])
            ->filter(static fn (mixed $alias): bool => is_string($alias))
            ->map(static fn (string $alias): string => self::fieldKey($alias))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Os campos de um lead a partir do texto antigo do description, que guardava uma linha "Campo: valor" por
     * campo. Os campos vazios ficam de fora, e uma linha sem "Campo:" continua o valor do campo anterior.
     *
     * Dentro de uma mensagem, uma linha "Algo: valor" só abre um campo novo quando "algo" está em $knownKeys: é
     * texto da mensagem, não um campo do formulário. Sem $knownKeys, toda linha "Campo:" abre um campo.
     *
     * @param  array<int, string>  $knownKeys
     * @return array<string, string>
     */
    public static function fieldsFromDescription(?string $description, array $knownKeys = []): array
    {
        $fields = [];
        $current = null;
        $messageKeys = self::messageKeys();

        foreach (preg_split('/\R/u', (string) $description) ?: [] as $line) {
            $key = preg_match('/^([^:]{1,60}):(?!\/\/)\s?(.*)$/u', $line, $matches) === 1 ? self::fieldKey($matches[1]) : '';
            $insideMessage = $current !== null && in_array($current, $messageKeys, true);

            if ($key !== '' && (! $insideMessage || $knownKeys === [] || in_array($key, $knownKeys, true))) {
                $current = $key;
                $fields[$current] = mb_trim($matches[2]);

                continue;
            }

            if ($current !== null && mb_trim($line) !== '') {
                $fields[$current] = mb_trim($fields[$current] . "\n" . $line);
            }
        }

        return array_filter($fields, static fn (string $value): bool => $value !== '');
    }

    /**
     * Separa a mensagem dos outros campos: a mensagem vai para o description, o resto fica nos fields.
     *
     * @param  array<string, string>  $fields
     * @return array{description: string|null, fields: array<string, string>}
     */
    public static function splitMessage(array $fields): array
    {
        $messageKeys = self::messageKeys();
        $message = collect($fields)->only($messageKeys)->filter()->implode("\n\n");

        return [
            'description' => $message === '' ? null : $message,
            'fields' => collect($fields)->except($messageKeys)->all(),
        ];
    }

    /**
     * A expressão do índice funcional de um campo. O COLLATE utf8mb4_bin é o mesmo do `->>` do MySQL: é o que
     * deixa o banco usar o índice nas consultas que leem o campo com {@see self::fieldExpression()}.
     */
    public static function indexExpression(string $key): string
    {
        return sprintf("CAST(fields->>'$.%s' AS CHAR(%d)) COLLATE utf8mb4_bin", $key, self::INDEXED_FIELD_LENGTH);
    }

    /**
     * A expressão SQL que lê um campo do lead. Escrita assim, sem o CAST, o MySQL a troca pelo índice do campo;
     * com o CAST do índice repetido na consulta, ele não reconhece o índice.
     */
    public static function fieldExpression(string $key): string
    {
        return sprintf("fields->>'$.%s'", $key);
    }

    /**
     * Corta os campos indexados no tamanho que o índice aceita.
     *
     * @param  array<string, string>  $fields
     * @return array<string, string>
     */
    public static function limitIndexedFields(array $fields): array
    {
        foreach (self::INDEXED_FIELDS as $key) {
            if (isset($fields[$key])) {
                $fields[$key] = mb_substr($fields[$key], 0, self::INDEXED_FIELD_LENGTH);
            }
        }

        return $fields;
    }

    /**
     * O ranking dos valores de um campo indexado: cada valor com a quantidade de leads, do maior para o menor.
     * Lê o campo por {@see self::fieldExpression()}, para que o MySQL responda pelo índice.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $leads
     * @return Builder<TModel>
     */
    public static function breakdownQuery(Builder $leads, string $field, ?CarbonInterface $from = null, ?CarbonInterface $until = null): Builder
    {
        $expression = self::fieldExpression($field);

        return $leads
            ->selectRaw("{$expression} as field_value, count(*) as leads")
            ->whereRaw("{$expression} is not null")
            ->when($from, static fn (Builder $query, CarbonInterface $from): Builder => $query->where('created_at', '>=', $from))
            ->when($until, static fn (Builder $query, CarbonInterface $until): Builder => $query->where('created_at', '<=', $until))
            ->groupBy('field_value')
            ->orderByDesc('leads')
            ->orderBy('field_value');
    }
}
