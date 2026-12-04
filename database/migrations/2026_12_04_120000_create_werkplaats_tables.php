<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Werkplaatsbord (Wim 04-12-2026): wie kijkt welke subgroep na, en wat is er nagekeken. Additief. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('werkplaats_toewijzingen')) {
            Schema::create('werkplaats_toewijzingen', function (Blueprint $t) {
                $t->id();
                $t->string('depot', 10);
                $t->string('subgroep', 40);
                $t->unsignedBigInteger('core_user_id')->nullable();
                $t->string('naam')->nullable();
                $t->string('status', 20)->default('toegewezen');   // toegewezen | bezig
                $t->timestamp('gestart_op')->nullable();
                $t->string('door')->nullable();
                $t->timestamps();
                $t->unique(['depot', 'subgroep']);
            });
        }
        if (! Schema::hasTable('werkplaats_meldingen')) {
            Schema::create('werkplaats_meldingen', function (Blueprint $t) {
                $t->id();
                $t->string('depot', 10);
                $t->string('subgroep', 40);
                $t->integer('aantal');   // +1 nagekeken, -1 correctie
                $t->unsignedBigInteger('core_user_id')->nullable();
                $t->string('naam')->nullable();
                $t->timestamps();
                $t->index(['depot', 'subgroep', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        // Bewust leeg: geen data weggooien.
    }
};
