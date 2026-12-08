<?php

namespace App\Services;

use App\Models\FunnelEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consultas do painel do funil. Conta SESSÕES únicas por etapa
 * (um visitante que recarrega a página não infla o número).
 */
class FunnelReport
{
    /** Etapas do funil, da esquerda para a direita. `step` só se aplica ao evento quiz_step_view. */
    public const STAGES = [
        ['label' => 'Presell', 'event' => 'presell_view'],
        ['label' => 'Abriu o quiz', 'event' => 'quiz_start'],
        ['label' => 'Nome', 'event' => 'quiz_step_view', 'step' => 1],
        ['label' => 'Perfil', 'event' => 'quiz_step_view', 'step' => 2],
        ['label' => 'Vidas', 'event' => 'quiz_step_view', 'step' => 3],
        ['label' => 'Planos', 'event' => 'quiz_step_view', 'step' => 4],
        ['label' => 'WhatsApp', 'event' => 'quiz_step_view', 'step' => 5],
        ['label' => 'Lead', 'event' => 'generate_lead'],
    ];

    /**
     * @return list<array{label: string, count: int, pct_prev: ?float, dropped: int, lost_pct: ?float, direct: int}>
     *
     * - pct_prev: % que seguiu da etapa anterior (null se não comparável, ex.: acessos diretos ao quiz)
     * - lost_pct: % que saiu em relação à etapa anterior
     * - direct: sessões a mais que a etapa anterior (entraram sem passar por ela, como acesso direto ao quiz)
     */
    public function funnel(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = [];
        $previous = null;

        foreach (self::STAGES as $stage) {
            $count = FunnelEvent::query()
                ->whereBetween('created_at', [$from, $to])
                ->where('event', $stage['event'])
                ->when(isset($stage['step']), fn (Builder $q) => $q->where('step', $stage['step']))
                ->distinct()
                ->count('session_id');

            $comparable = $previous !== null && $previous > 0 && $count <= $previous;

            $rows[] = [
                'label' => $stage['label'],
                'count' => $count,
                'pct_prev' => $comparable ? round($count / $previous * 100, 1) : null,
                'dropped' => $comparable ? $previous - $count : 0,
                'lost_pct' => $comparable ? round(($previous - $count) / $previous * 100, 1) : null,
                'direct' => $previous !== null && $count > $previous ? $count - $previous : 0,
            ];

            $previous = $count;
        }

        return $rows;
    }
}
