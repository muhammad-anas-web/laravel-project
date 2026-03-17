<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CompanyHistory extends Model
{
    use HasFactory;

    protected $table = 'company_history';
    protected $primaryKey = 'HistoryID';

    protected $fillable = [
        'HistoryID',
        'Title',
        'Year',
        'Description',
        'created_at',
        'updated_at'
    ];

    public $timestamps = true;
}
