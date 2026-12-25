<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('barcode_format', 20)->default('CODE_128')->after('barcode');
            $table->string('barcode_source', 20)->default('system')->after('barcode_format');
            $table->unique(['business_id', 'barcode'], 'products_business_barcode_unique');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique('products_business_barcode_unique');
            $table->dropColumn(['barcode_format', 'barcode_source']);
        });
    }
};
