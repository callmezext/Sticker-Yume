<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('whatsapp_jid', 120)->nullable()->after('phone_number');
            $table->string('whatsapp_link_code', 24)->nullable()->unique()->after('whatsapp_jid');
            $table->timestamp('whatsapp_linked_at')->nullable()->after('whatsapp_link_code');
        });

        Schema::table('stickers', function (Blueprint $table): void {
            $table->string('share_code', 24)->nullable()->unique()->after('id');
        });

        Schema::table('bot_settings', function (Blueprint $table): void {
            $table->string('bot_phone', 32)->nullable()->after('bot_name');
        });

        $stickers = DB::table('stickers')->whereNull('share_code')->get(['id']);
        foreach ($stickers as $sticker) {
            DB::table('stickers')->where('id', $sticker->id)->update([
                'share_code' => 'STK-'.strtoupper(Str::random(6)),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['whatsapp_link_code']);
            $table->dropColumn(['whatsapp_jid', 'whatsapp_link_code', 'whatsapp_linked_at']);
        });

        Schema::table('stickers', function (Blueprint $table): void {
            $table->dropUnique(['share_code']);
            $table->dropColumn('share_code');
        });

        Schema::table('bot_settings', function (Blueprint $table): void {
            $table->dropColumn('bot_phone');
        });
    }
};
