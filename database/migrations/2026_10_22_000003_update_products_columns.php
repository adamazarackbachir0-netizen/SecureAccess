<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('Description')->nullable()->change();
            $table->decimal('prix', 10, 2)->change();
            $table->unsignedInteger('stock_quantity')->change();
            $table->string('categorie', 100)->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('Description')->nullable(false)->change();
            $table->decimal('prix', 8, 2)->change();
            $table->integer('stock_quantity')->change();
            $table->string('categorie')->change();
        });
    }
};
