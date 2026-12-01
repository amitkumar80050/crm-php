<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remark_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remark_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('url');
            $table->string('type')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remark_attachments');
    }
};
