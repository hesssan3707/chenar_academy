<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'name',
        'contact',
        'message',
        'is_read',
        'is_flagged',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'is_flagged' => 'boolean',
    ];
}
