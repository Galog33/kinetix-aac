<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Nomes antigos dos personagens (App\Support\FormerNames). O servidor Kinetix cria a mesma tabela quando abre antes do site. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('player_former_names', function (Blueprint $t) {
            $t->string('name', 255)->primary();
            $t->integer('player_id')->index();
            $t->bigInteger('reserved_until');
            $t->boolean('hidden')->default(false);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        $this->dropAll('player_former_names');
    }
};
