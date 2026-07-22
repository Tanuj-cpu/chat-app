<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = [];

    public function participants()
    {
        return $this->belongsToMany(\App\Models\User::class, 'conversation_users', 'conversation_id', 'user_id')->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
