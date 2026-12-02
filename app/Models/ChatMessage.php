<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use PunyaKode, HasFactory;

    protected $table = 'chat_messages';

    protected function prefiksKode(): string
    {
        return 'cm';
    }

    protected $fillable = [
        'chat_session_id',
        'role',
        'pesan',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'sumber' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
