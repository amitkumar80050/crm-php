<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting_list_items', function (Blueprint $table) {
            $table->id();
            $table->string('section');
            $table->string('list_key');
            $table->string('value');
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['section', 'list_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setting_list_items');
    }
};
