<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('magento_stocks', function (Blueprint $table): void {
            $table->json('advanced_stock')->nullable()->after('backorders');
        });
    }

    public function down(): void
    {
        Schema::dropColumns('magento_stocks', ['advanced_stock']);
    }
};
