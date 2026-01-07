<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'original_name',
        'mime_type',
        'size',
        'checksum',
        'total_chunks',
        'uploaded_chunks',
        'status',
        'disk',
        'path',
    ];

    public function images()
    {
        return $this->hasMany(Image::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
