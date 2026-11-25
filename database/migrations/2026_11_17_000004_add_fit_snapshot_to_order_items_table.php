<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->json('fit')->nullable()->after('configuration');
            $table->string('foot_photo_path')->nullable()->after('fit');
            $table->text('fit_notes')->nullable()->after('foot_photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['fit', 'foot_photo_path', 'fit_notes']);
        });
    }
};
