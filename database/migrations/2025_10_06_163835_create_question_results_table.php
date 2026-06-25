<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('question_results', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('audit_result_id');
            $t->string('form_id')->nullable();
            $t->string('location_id');
            $t->dateTime('submitted_at')->nullable();
            $t->text('question_text');  // ✅ TEXT not string
            $t->string('answer')->nullable();
            $t->decimal('points_earned', 10, 3)->nullable();
            $t->decimal('points_possible', 10, 3)->nullable();
            $t->timestamps();
        });

        // ✅ Add unique index separately with prefix limit
        DB::statement('ALTER TABLE question_results ADD UNIQUE KEY question_unique (audit_result_id, location_id, form_id, question_text(191))');
    }

    public function down(): void { 
        Schema::dropIfExists('question_results'); 
    }
};