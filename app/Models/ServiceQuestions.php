<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceQuestions extends Model
{
    use HasFactory;
    protected $primaryKey = 'QuestionID';
    protected $table = 'services_questions';
    protected $fillable = [
        'ServiceID',
        'QuestionTitle',
        'Answer',
    ];


    public function service()
    {
        return $this->belongsTo(Service::class, 'ServiceID', 'ServiceID');
    }
}
