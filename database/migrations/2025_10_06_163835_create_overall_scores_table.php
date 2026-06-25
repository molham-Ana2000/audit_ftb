<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('overall_scores', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('audit_result_id');
            $t->string('form_id')->nullable();
            $t->string('location_id');
            $t->dateTime('submitted_at')->nullable();
            $t->decimal('score_avg_pct', 6, 3)->nullable();
            $t->decimal('score_pct', 6, 3)->nullable();     
            $t->timestamps();

            $t->unique(['audit_result_id','location_id','form_id'], 'overall_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('overall_scores'); }
};
