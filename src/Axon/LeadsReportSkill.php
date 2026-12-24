<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Axon;

use Agenciafmd\Axon\Skills\AxonSkill;

/**
 * O relatório de leads de um período, comparado com o anterior.
 */
final class LeadsReportSkill extends AxonSkill
{
    public function name(): string
    {
        return 'relatorio-de-leads';
    }

    public function title(): string
    {
        return 'Relatório de leads';
    }

    public function whenToUse(): string
    {
        return 'Quando o usuário pedir um relatório, um resumo ou uma análise dos leads de um período, ou quiser comparar períodos, origens ou campanhas. Não use para procurar um lead específico.';
    }

    public function tools(): array
    {
        return ['leads_breakdown'];
    }

    public function instructions(): string
    {
        return <<<'TXT'
            Objetivo: mostrar como foi a captação de leads no período e o que mudou em relação ao anterior.

            1. Período: use o que o usuário informou. Sem período, use o mês atual, do dia 1º até hoje, e diga isso na resposta.
            2. Período anterior: compare intervalos equivalentes. Mês até hoje: os mesmos dias do mês anterior. Mês fechado: o mês anterior inteiro. Outros: a mesma quantidade de dias, logo antes.
            3. Chame leads_breakdown para o período e para o anterior com utm_source, utm_medium e utm_campaign: seis chamadas, com limit 10. Use "empreendimento" só se o usuário pedir.
            4. Mostre, nesta ordem: um kpi com o total de leads, a variação em % e os leads sem utm_source; um chart das origens; e uma table das campanhas com leads no período, no anterior e a variação.
            5. Feche com até 3 destaques curtos, com números: o que mais cresceu, o que mais caiu e o que merece atenção.

            Regras:
            - "leads" é o total do período, e "with_value" é quantos têm o campo preenchido. Leads sem origem = leads - with_value.
            - Um valor ausente do ranking anterior pode só estar fora do top 10. Não diga que é novo nem que era zero sem conferir com limit 50.
            - Se o período anterior teve zero leads, não calcule a variação: diga que não há base de comparação.
            - Não atribua causa aos números. Apresente possíveis motivos como hipótese.
            - Não cite nome, e-mail nem telefone de leads no relatório.
            TXT;
    }
}
