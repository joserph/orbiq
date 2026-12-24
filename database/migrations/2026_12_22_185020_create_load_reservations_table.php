<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('load_reservations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('load_id')
                ->constrained('loads')
                ->cascadeOnDelete();

            $table->foreignId('client_id')
                ->constrained('clients')
                ->cascadeOnDelete();

            $table->unsignedInteger('reserved_pieces')->default(0);

            $table->timestamps();

            $table->unique(['load_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('load_reservations');
    }
};
