<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('products', 'prix, 8, 2') && !Schema::hasColumn('products', 'prix')) {
            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('prix, 8, 2', 'prix');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'prix') && !Schema::hasColumn('products', 'prix, 8, 2')) {
            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('prix', 'prix, 8, 2');
            });
        }
    }
};
