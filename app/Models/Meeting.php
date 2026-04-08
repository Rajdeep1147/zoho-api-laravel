<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    protected $fillable = [
        'user_id',
        'source',
        'remote_id',
        'title',
        'description',
        'start_time',
        'end_time',
        'timezone',
        'join_url',
        'source_data',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'source_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
