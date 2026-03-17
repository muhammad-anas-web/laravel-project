<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Download extends Model
{
    protected $primaryKey = 'DownloadID';
    protected $fillable = ['DownloadTitle', 'DownloadFile'];
}
