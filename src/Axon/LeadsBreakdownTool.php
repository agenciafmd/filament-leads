<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Axon;

use Agenciafmd\Leads\Models\Lead;
use Agenciafmd\Leads\Resources\Leads\LeadResource;
use Agenciafmd\Leads\Services\LeadService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Override;
use Throwable;

/**
 * O ranking dos leads por um campo do fields num período ("top 5 utm_content do mês"). O banco agrupa e conta
 * pelo índice do campo; o modelo recebe só o ranking, em vez de ler lead a lead.
 */
#[IsReadOnly]
final class LeadsBreakdownTool extends Tool
{
    private const int DEFAULT_LIMIT = 10;

    private const int MAX_LIMIT = 50;

    protected string $name = 'leads_breakdown';

    protected string $description = 'Ranking dos leads por um campo (utm_source, utm_content, empreendimento...) num período: devolve os valores '
        . 'com a quantidade de leads, do maior para o menor, o total de leads do período e quantos têm o campo preenchido. '
        . 'Use para perguntas como "top 5 utm_content do mês" ou "leads por campanha na semana".';

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'field' => $schema->string()->enum(LeadService::INDEXED_FIELDS)->description('O campo do lead a agrupar.')->required(),
            'from' => $schema->string()->description('Início do período, AAAA-MM-DD. Sem ele, desde o primeiro lead.'),
            'to' => $schema->string()->description('Fim do período, AAAA-MM-DD (o dia inteiro). Sem ele, até agora.'),
            'limit' => $schema->integer()->description('Quantos valores devolver (padrão ' . self::DEFAULT_LIMIT . ', máximo ' . self::MAX_LIMIT . ').'),
        ];
    }

    public function handle(Request $request): ResponseFactory|Response
    {
        if (! LeadResource::canViewAny()) {
            return Response::error('O usuário não tem permissão para ver os leads.');
        }

        $field = $request->get('field');

        if (! is_string($field) || ! in_array($field, LeadService::INDEXED_FIELDS, true)) {
            return Response::error('Campo inválido. Use um destes: ' . implode(', ', LeadService::INDEXED_FIELDS) . '.');
        }

        try {
            $from = $this->date($request->get('from'))?->startOfDay();
            $until = $this->date($request->get('to'))?->endOfDay();
        } catch (Throwable) {
            return Response::error('Data inválida. Use o formato AAAA-MM-DD.');
        }

        $limit = $request->get('limit');
        $limit = is_numeric($limit) ? max(1, min((int) $limit, self::MAX_LIMIT)) : self::DEFAULT_LIMIT;

        $period = $this->leads()
            ->when($from, static fn (Builder $query, CarbonInterface $from): Builder => $query->where('created_at', '>=', $from))
            ->when($until, static fn (Builder $query, CarbonInterface $until): Builder => $query->where('created_at', '<=', $until));

        $ranking = LeadService::breakdownQuery($this->leads(), $field, $from, $until)
            ->limit($limit)
            ->toBase()
            ->get();

        return Response::structured([
            'field' => $field,
            'from' => $from?->toDateString(),
            'to' => $until?->toDateString(),
            'leads' => (clone $period)->count(),
            'with_value' => (clone $period)->whereRaw(LeadService::fieldExpression($field) . ' is not null')->count(),
            'top' => $ranking
                ->map(static fn (object $row): array => ['value' => $row->field_value ?? null, 'leads' => (int) ($row->leads ?? 0)])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Os leads que o usuário vê no painel: a consulta do Resource, com os escopos dele.
     *
     * @return Builder<Lead>
     */
    private function leads(): Builder
    {
        /** @var Builder<Lead> */
        return LeadResource::getEloquentQuery();
    }

    private function date(mixed $value): ?CarbonInterface
    {
        return is_string($value) && mb_trim($value) !== '' ? Carbon::parse(mb_trim($value)) : null;
    }
}
