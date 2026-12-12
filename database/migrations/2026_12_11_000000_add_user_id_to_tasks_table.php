<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // Preserve legacy tasks whose owners are unknown.
            $table->foreignId('user_id')->nullable()->constrained();
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id', 'id']);
            $table->dropColumn('user_id');
        });
    }
};
