<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class UserStatus extends Model
{
    protected $table = 'user_statuses';

    protected $fillable = [
        'user_id',
        'active_conversation_id',
        'is_online',
        'last_active_at',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'last_active_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'active_conversation_id');
    }
}
