<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('phone');
            $table->string('gender', 20)->nullable()->after('birth_date');
            $table->decimal('height_cm', 5, 1)->nullable()->after('gender');
            $table->decimal('weight_kg', 5, 1)->nullable()->after('height_cm');

            $table->decimal('foot_length_left_cm', 4, 1)->nullable();
            $table->decimal('foot_length_right_cm', 4, 1)->nullable();
            $table->decimal('foot_width_left_cm', 4, 1)->nullable();
            $table->decimal('foot_width_right_cm', 4, 1)->nullable();
            $table->decimal('shoe_size_eu', 3, 1)->nullable();
            $table->string('foot_arch', 20)->nullable();
            $table->text('foot_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'birth_date',
                'gender',
                'height_cm',
                'weight_kg',
                'foot_length_left_cm',
                'foot_length_right_cm',
                'foot_width_left_cm',
                'foot_width_right_cm',
                'shoe_size_eu',
                'foot_arch',
                'foot_notes',
            ]);
        });
    }
};
