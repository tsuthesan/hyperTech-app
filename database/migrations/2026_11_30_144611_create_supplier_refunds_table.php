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
        Schema::create('supplier_refunds', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_id')
                ->constrained('purchases')
                ->restrictOnDelete();

            $table->foreignId('purchase_return_id')
                ->nullable()
                ->constrained('purchase_returns')
                ->nullOnDelete();

            $table->decimal('amount', 12, 2);
            $table->date('refund_date');

            $table->enum('refund_method', [
                'cash',
                'bank_transfer',
                'cheque',
            ]);

            $table->string('reference')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['purchase_id', 'refund_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_refunds');
    }
};
