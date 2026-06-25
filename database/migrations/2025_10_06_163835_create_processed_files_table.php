<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('processed_files', function (Blueprint $t) {
            $t->id();
            $t->string('filename')->unique();
            $t->string('type'); // overall|question|report|audit
            $t->string('fingerprint')->nullable(); // md5/size+mtime
            $t->timestamp('remote_last_modified')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('processed_files'); }
};

