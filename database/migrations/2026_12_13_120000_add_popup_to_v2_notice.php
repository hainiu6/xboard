<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('v2_notice', 'popup')) {
            Schema::table('v2_notice', function (Blueprint $table) {
                $table->boolean('popup')->default(false);
            });
        }
    }

    public function down(): void
    {
        Schema::table('v2_notice', fn (Blueprint $table) => $table->dropColumn('popup'));
    }
};
