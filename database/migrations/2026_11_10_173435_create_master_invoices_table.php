<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('master_invoices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('my_company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->foreignId('load_id')
                ->unique()
                ->constrained('loads')
                ->cascadeOnDelete();

            $table->foreignId('logistics_company_id')
                ->constrained('logistics_companies')
                ->cascadeOnDelete();

            $table->string('bl')->nullable();
            $table->string('carrier')->nullable();
            $table->string('invoice')->nullable();
            $table->date('date')->nullable();

            $table->decimal('total_bunches', 12, 2)->default(0);
            $table->decimal('total_fulls', 12, 3)->default(0);
            $table->decimal('total_pieces', 12, 2)->default(0);
            $table->decimal('total_stems', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->foreignId('user_id')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // $table->string('coordination')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_invoices');
    }
};
