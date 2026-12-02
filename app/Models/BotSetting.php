<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    protected $table = 'bot_settings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'bot_name',
        'bot_phone',
        'bot_enabled',
        'worker_url',
        'max_duration_seconds',
        'allow_public_gallery',
        'connection_status',
        'last_connected_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bot_enabled' => 'boolean',
            'max_duration_seconds' => 'integer',
            'allow_public_gallery' => 'boolean',
            'last_connected_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::first() ?? self::create([
            'bot_name' => 'YUME WA Bot',
            'bot_phone' => '6285713150253',
            'bot_enabled' => false,
            'worker_url' => (string) (config('services.whatsapp_worker.url') ?: 'http://127.0.0.1:4010'),
            'max_duration_seconds' => 5,
            'allow_public_gallery' => true,
            'connection_status' => 'disconnected',
        ]);
    }
}
