<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            // Markdown; empty = the page does not exist and is not linked.
            $table->text('privacy_policy')->nullable();
            $table->text('terms_of_use')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn(['privacy_policy', 'terms_of_use']);
        });
    }
};
