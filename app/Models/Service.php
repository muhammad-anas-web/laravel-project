<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;
    protected $primaryKey = 'ServiceID';
    protected $table = 'services';
    protected $fillable = [
        'ServiceTitle',
        'Description',
        'ParentID',
        'Brochure',
        'Image',
        'userID',
    ];

    public function childs()
    {
        return $this->hasMany(Service::class, 'ParentID');
    }

    public function questions()
    {
        return $this->hasMany(ServiceQuestions::class, 'ServiceID', 'ServiceID');
    }
}
