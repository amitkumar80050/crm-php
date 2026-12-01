<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('module')->default('leads');
            $table->string('file_name');
            $table->integer('file_size')->default(0);
            $table->string('file_type');
            $table->string('ip_address')->nullable();
            $table->integer('total_records')->default(0);
            $table->integer('valid_records')->default(0);
            $table->integer('invalid_records')->default(0);
            $table->integer('duplicate_records')->default(0);
            $table->integer('imported_records')->default(0);
            $table->integer('updated_records')->default(0);
            $table->integer('skipped_records')->default(0);
            $table->integer('failed_records')->default(0);
            $table->string('duplicate_strategy')->default('skip');
            $table->string('status')->default('completed');
            $table->json('column_mapping')->nullable();
            $table->integer('duration_ms')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
