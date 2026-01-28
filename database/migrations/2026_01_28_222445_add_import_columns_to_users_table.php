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
        Schema::table('users', function (Blueprint $table) {
            $table->string('national_id')->nullable()->unique()->after('email');
            $table->string('mobile')->nullable()->after('national_id');
            $table->text('address')->nullable()->after('mobile');
            $table->string('grade')->nullable()->after('role'); // e.g. "Excellent", "Very Good"
            $table->double('percentage')->nullable()->after('grade');
            $table->double('total_score')->nullable()->after('percentage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['national_id', 'mobile', 'address', 'grade', 'percentage', 'total_score']);
        });
    }
};
