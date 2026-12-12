<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('v2_server', function (Blueprint $table) {
            // Keep the owner ID after account deletion so the node stays private.
            $table->unsignedInteger('assigned_user_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('v2_server', function (Blueprint $table) {
            $table->dropIndex(['assigned_user_id']);
        });
        Schema::table('v2_server', function (Blueprint $table) {
            $table->dropColumn('assigned_user_id');
        });
    }
};
