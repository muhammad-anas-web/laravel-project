<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsProject extends Model
{
    use HasFactory;

    // Specify the table name
    protected $table = 'cms_projects';

    // Specify the primary key
    protected $primaryKey = 'ProjectID';

    // Enable timestamps
    public $timestamps = true;

    // Mass assignable attributes
    protected $fillable = [
        'ClientID',
        'ProjectName',
        'Description',
        'StartDate',
        'EndDate',
        'Status',
    ];

    /**
     * Get the client that owns the project.
     */
    public function client()
    {
        return $this->belongsTo(CmsClient::class, 'ClientID', 'ClientID');
    }
}
