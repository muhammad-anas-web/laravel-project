<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;
    protected $primaryKey = 'PostID';
    protected $table = 'blogs';
    protected $fillable = [
        'PostTitle',
        'Description',
        'Date',
        'Image',
        'userID',
    ];
}
