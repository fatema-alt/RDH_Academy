<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $fillable = ['title', 'file_path', 'disk', 'mime_type', 'size', 'collection'];
}
