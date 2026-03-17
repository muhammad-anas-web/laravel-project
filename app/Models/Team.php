<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use HasFactory;

    protected $table = 'team';

    protected $primaryKey = 'TeamID';

    public $timestamps = true;

    protected $fillable = [
        'FullName',
        'Designation',
        'Image',
        'Facebook_link',
        'X_link',
        'Linkedin_link',
        'Instagram_link',
    ];
}
