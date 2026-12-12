<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('short_urls', function (Blueprint $table) {
            $table->string('short', 32)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('short_urls')->where('short', 'like', '_______%')->exists()) {
            throw new RuntimeException('Cannot reduce short code length while codes longer than six characters exist.');
        }

        Schema::table('short_urls', function (Blueprint $table) {
            $table->string('short', 6)->change();
        });
    }
};
