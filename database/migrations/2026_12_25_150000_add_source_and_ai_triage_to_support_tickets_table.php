<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->string('source', 24)->default('web')->after('locale')->index();
            $table->string('external_message_id', 255)->nullable()->after('source')->index();
            $table->unsignedBigInteger('imap_uid')->nullable()->after('external_message_id')->index();
            $table->json('ai_analysis')->nullable()->after('imap_uid');
            $table->timestamp('ai_analyzed_at')->nullable()->after('ai_analysis');
            $table->unsignedBigInteger('admin_tg_message_id')->nullable()->after('ai_analyzed_at');
        });

        Schema::table('support_ticket_messages', function (Blueprint $table): void {
            $table->string('external_message_id', 255)->nullable()->after('body')->index();
        });
    }

    public function down(): void
    {
        Schema::table('support_ticket_messages', function (Blueprint $table): void {
            $table->dropIndex(['external_message_id']);
            $table->dropColumn(['external_message_id']);
        });

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropIndex(['source']);
            $table->dropIndex(['external_message_id']);
            $table->dropIndex(['imap_uid']);
            $table->dropColumn([
                'source',
                'external_message_id',
                'imap_uid',
                'ai_analysis',
                'ai_analyzed_at',
                'admin_tg_message_id',
            ]);
        });
    }
};
