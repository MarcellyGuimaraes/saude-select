<?php

use App\Models\FunnelEvent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eventos de navegação do funil (presell + quiz) para o painel interno.
     * Tabela nova e independente: não altera nenhuma tabela existente.
     * O painel também cria a tabela sozinho; por isso esta migration é segura de rodar a qualquer momento.
     */
    public function up(): void
    {
        FunnelEvent::ensureTable();
    }

    public function down(): void
    {
        Schema::dropIfExists('funnel_events');
    }
};
