<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('v2_mailbox_message', function (Blueprint $table) {
            $table->unsignedBigInteger('thread_id')->nullable();
            $table->unsignedBigInteger('last_reply_id')->nullable();
            $table->boolean('from_user')->default(false);
            $table->index(['thread_id', 'id']);
            $table->index(['from_user', 'read_at']);
        });
    }

    public function down(): void
    {
        DB::table('v2_mailbox_message')->whereNotNull('thread_id')->delete();
        Schema::table('v2_mailbox_message', function (Blueprint $table) {
            $table->dropIndex(['thread_id', 'id']);
            $table->dropIndex(['from_user', 'read_at']);
            $table->dropColumn(['thread_id', 'last_reply_id', 'from_user']);
        });
    }
};
