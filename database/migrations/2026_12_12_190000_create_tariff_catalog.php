<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tariff_entries', function (Blueprint $table) {
            $table->string('code', 10)->primary();
            $table->string('parent_code', 10)->nullable();
            $table->text('description');
            $table->text('context')->nullable();
            $table->string('unit', 64)->nullable();
            $table->text('duty')->nullable();
            $table->text('notes')->nullable();
            $table->text('search_text');
            $table->string('source', 80);
            $table->unsignedSmallInteger('page');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('tariff_entry_code', 10)->nullable();
            $table->foreign('tariff_entry_code')->references('code')->on('tariff_entries');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['tariff_entry_code']);
            $table->dropColumn('tariff_entry_code');
        });
        Schema::dropIfExists('tariff_entries');
    }
};
