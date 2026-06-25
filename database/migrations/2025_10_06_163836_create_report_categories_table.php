<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('report_categories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('audit_result_id');
            $t->string('form_id')->nullable();
            $t->string('location_id');
            $t->dateTime('submitted_at')->nullable();
            $t->string('category_name');       // "Report Category Name"
            $t->decimal('score_pct', 6, 3)->nullable();
            $t->timestamps();

            $t->unique(['audit_result_id','location_id','form_id','category_name'], 'report_cat_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('report_categories'); }
};

