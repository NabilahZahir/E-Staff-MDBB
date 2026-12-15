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
            $table->string('staff_id')->nullable()->after('email');
            $table->string('department')->nullable()->after('staff_id');
            $table->string('designation')->nullable()->after('department');
            $table->string('phone')->nullable()->after('designation');
            $table->integer('leave_balance')->default(25)->after('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['staff_id', 'department', 'designation', 'phone', 'leave_balance']);
        });
    }
};
