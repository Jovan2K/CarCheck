<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['path', 'mime_type', 'size', 'contents'])]
class UploadedMedia extends Model
{
    protected $table = 'uploaded_media';
}
