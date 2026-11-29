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
        Schema::create('master_invoice_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('master_invoice_id')
                ->constrained('master_invoices')
                ->cascadeOnDelete();

            $table->foreignId('client_id')
                ->constrained('clients')
                ->cascadeOnDelete();

            $table->foreignId('farm_id')
                ->constrained('farms')
                ->cascadeOnDelete();

            $table->foreignId('load_id')
                ->constrained('loads')
                ->cascadeOnDelete();

            $table->foreignId('flower_variety_id')
                ->constrained('flower_varieties')
                ->cascadeOnDelete();

            $table->string('hawb')->nullable();

            $table->integer('pieces')
                ->storedAs('fb + hb + qb + eb + db');

            $table->integer('fb')->default(0);
            $table->integer('hb')->default(0);
            $table->integer('qb')->default(0);
            $table->integer('eb')->default(0);
            $table->integer('db')->default(0);

            $table->integer('stems')->default(1);
            $table->decimal('price', 12, 4)->default(0);
            $table->integer('bunches')
                ->storedAs('stems / stems_p_bunches');
            $table->decimal('fulls', 12, 4)
                ->storedAs(
                    'fb + (hb * 0.5) + (qb * 0.25) + (eb * 0.125) + (db * 0.0625)'
                );
            $table->decimal('total', 12, 2)
                ->storedAs('stems * price');

            $table->foreignId('user_id')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->integer('stems_p_bunches')->default(25);
            $table->string('fa_cl_de')->nullable();

            // $table->foreignId('client_confirmation_id')->nullable()
            //     ->constrained('clients')
            //     ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_invoice_items');
    }
};
