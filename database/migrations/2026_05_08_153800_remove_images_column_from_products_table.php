<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Remove legacy JSON column to avoid conflict with images() relationship.
            $table->dropColumn('images');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Restore old column if this migration is rolled back.
            $table->json('images')->nullable()->after('stock');
        });
    }
};
