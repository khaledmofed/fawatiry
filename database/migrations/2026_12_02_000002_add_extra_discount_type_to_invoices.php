<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // How extra_discount is read: a fixed 'amount' or a 'percent' of the subtotal after line discounts.
            $table->string('extra_discount_type', 10)->default('amount');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('extra_discount_type');
        });
    }
};
