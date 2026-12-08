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
        ['label' => 'Clicou no botão', 'event' => 'presell_cta_click'],
        ['label' => 'Abriu o quiz', 'event' => 'quiz_start'],
        ['label' => 'Nome', 'event' => 'quiz_step_view', 'step' => 1],
        ['label' => 'Perfil', 'event' => 'quiz_step_view', 'step' => 2],
        ['label' => 'Vidas', 'event' => 'quiz_step_view', 'step' => 3],
        ['label' => 'Planos', 'event' => 'quiz_step_view', 'step' => 4],
        ['label' => 'WhatsApp', 'event' => 'quiz_step_view', 'step' => 5],
        ['label' => 'Lead', 'event' => 'generate_lead'],
    ];

    /** Origens do menu: chave => texto. A chave vazia é "todas". */
    public const ORIGINS = [
        '' => 'Todas as origens',
        'google' => 'Google',
        'meta' => 'Meta (Facebook/Instagram)',
        'direto' => 'Direto',
        'outras' => 'Outras',
    ];

    /** Valores de utm_source que contam como Meta. */
    private const META = ['meta', 'facebook', 'fb', 'instagram', 'ig'];

    /**
     * @return list<array{label: string, count: int, pct_prev: ?float, dropped: int, lost_pct: ?float, direct: int}>
     *
     * - pct_prev: % que seguiu da etapa anterior (null se não comparável, ex.: acessos diretos ao quiz)
     * - lost_pct: % que saiu em relação à etapa anterior
     * - direct: sessões a mais que a etapa anterior (entraram sem passar por ela, como acesso direto ao quiz)
     */
    public function funnel(CarbonInterface $from, CarbonInterface $to, ?string $origin = null): array
    {
        $rows = [];
        $previous = null;

        foreach (self::STAGES as $stage) {
            $count = $this->base($from, $to, $origin)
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

    /**
     * Quantas sessões vieram de cada origem no período (independe do filtro de origem escolhido).
     *
     * @return array{google: int, meta: int, direto: int, outras: int}
     */
    public function originCounts(CarbonInterface $from, CarbonInterface $to): array
    {
        $out = ['google' => 0, 'meta' => 0, 'direto' => 0, 'outras' => 0];

        $this->base($from, $to, null)
            ->selectRaw('utm_source, count(distinct session_id) as total')
            ->groupBy('utm_source')
            ->get()
            ->each(function ($row) use (&$out) {
                $out[self::bucket($row->utm_source)] += (int) $row->total;
            });

        return $out;
    }

    /** Há dados reconstruídos do log do servidor dentro do período? (para avisar na tela) */
    public function hasBackfill(CarbonInterface $from, CarbonInterface $to): bool
    {
        return FunnelEvent::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('props', 'like', '%"backfill"%')
            ->exists();
    }

    /** Agrupa o utm_source em google / meta / direto / outras. */
    public static function bucket(?string $source): string
    {
        $s = strtolower(trim((string) $source));

        return match (true) {
            $s === '' => 'direto',
            str_starts_with($s, 'google') => 'google',
            in_array($s, self::META, true) => 'meta',
            default => 'outras',
        };
    }

    private function base(CarbonInterface $from, CarbonInterface $to, ?string $origin): Builder
    {
        return FunnelEvent::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($origin === 'google', fn (Builder $q) => $q->where('utm_source', 'like', 'google%'))
            ->when($origin === 'meta', fn (Builder $q) => $q->whereIn('utm_source', self::META))
            ->when($origin === 'direto', fn (Builder $q) => $q->where(fn ($w) => $w->whereNull('utm_source')->orWhere('utm_source', '')))
            ->when($origin === 'outras', fn (Builder $q) => $q
                ->whereNotNull('utm_source')->where('utm_source', '!=', '')
                ->where('utm_source', 'not like', 'google%')
                ->whereNotIn('utm_source', self::META));
    }
}
