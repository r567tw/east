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
        Schema::create('short_urls', function (Blueprint $table) {
            $table->id();
            $table->string('short', 32)->unique();
            $table->text('url');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
            $table->foreignId('user_id')->constrained();
            $table->integer('visit_count')->default(0);
            $table->string('user_type')->default('user');
            $table->string('title')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('short_urls');
    }
};
