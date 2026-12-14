<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FunnelEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * Cria a tabela se ainda não existir. É chamado pelo painel e pelo /api/track, então o
     * funil funciona sem ninguém rodar `php artisan migrate` depois do deploy.
     * (A migration usa este mesmo método, então rodar `migrate` depois também não dá conflito.)
     */
    public static function ensureTable(): void
    {
        if (Schema::hasTable('funnel_events')) {
            return;
        }

        try {
            Schema::create('funnel_events', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 64)->index();
                $table->string('event', 40);
                $table->unsignedTinyInteger('step')->nullable();
                $table->string('page', 120)->nullable();
                $table->string('profile', 20)->nullable();
                $table->string('state_name', 60)->nullable();
                $table->string('utm_source', 150)->nullable();
                $table->string('utm_medium', 150)->nullable();
                $table->string('utm_campaign', 150)->nullable();
                $table->string('utm_content', 150)->nullable();
                $table->string('utm_term', 150)->nullable();
                $table->text('props')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['event', 'step', 'created_at']);
                $table->index('created_at');
            });
        } catch (\Throwable $e) {
            // dois acessos ao mesmo tempo: se a outra requisição já criou, está tudo certo
            if (! Schema::hasTable('funnel_events')) {
                throw $e;
            }
        }
    }

    /** Eventos aceitos pelo /api/track (qualquer outro é rejeitado). */
    public const EVENTS = [
        'presell_view',
        'presell_scroll_50',
        'presell_cta_click',
        'presell_modal_open',
        'presell_whatsapp_click',
        'quiz_start',
        'quiz_location_resolved',
        'quiz_step_view',
        'quiz_profile_selected',
        'quiz_lives_defined',
        'quiz_plans_loaded',
        'quiz_plan_selected',
        'quiz_plan_deselected',
        'quiz_proposal_requested',
        'quiz_whatsapp_submit',
        'quiz_error',
        'generate_lead',
    ];

    /** Marca gravada nos eventos reconstruídos do log do servidor (props.backfill). */
    public const BACKFILL_MARCA = 'log-2026-12-01_08';

    /**
     * Carrega UMA vez a semana de 01/12 a 08/12 reconstruída do log de acessos do servidor, para o painel
     * não começar vazio. Só pessoas (sem robôs), sem IP: o visitante vira um código que não dá para reverter.
     * Não faz nada se já foi carregada, se o arquivo não existe ou se estiver desligada (FUNIL_BACKFILL=false).
     */
    public static function backfillDoLog(): void
    {
        if (! config('services.funil.backfill', true)) {
            return;
        }

        $arquivo = database_path('backfill/funil-log-2026-12.json');
        if (! is_file($arquivo)) {
            return;
        }

        $jaCarregada = fn () => static::query()->where('props', 'like', '%"backfill":"'.self::BACKFILL_MARCA.'"%')->exists();
        if ($jaCarregada()) {
            return;
        }

        $carregar = function () use ($arquivo, $jaCarregada) {
            if ($jaCarregada()) {
                return; // outra requisição acabou de carregar
            }
            $linhas = json_decode((string) file_get_contents($arquivo), true) ?: [];
            foreach (array_chunk($linhas, 200) as $lote) {
                DB::table('funnel_events')->insert($lote);
            }
        };

        try {
            Cache::lock('funil-backfill', 30)->block(5, $carregar);
        } catch (\Throwable) {
            $carregar(); // sem cache/lock disponível: carrega do mesmo jeito (a checagem acima evita duplicar)
        }
    }

    /** Nome de cada passo do quiz (step 6 = tela de sucesso). */
    public const STEP_NAMES = [
        1 => 'Nome',
        2 => 'Perfil',
        3 => 'Vidas',
        4 => 'Planos',
        5 => 'WhatsApp',
        6 => 'Sucesso',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'props' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
