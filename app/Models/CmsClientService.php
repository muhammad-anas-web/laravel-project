<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsClientService extends Model
{
    use HasFactory;

    // Specify the table name
    protected $table = 'cms_client_services';

    // Specify the primary key
    protected $primaryKey = 'ID';

    // Enable timestamps
    public $timestamps = true;

    // Mass assignable attributes
    protected $fillable = [
        'ClientID',
        'ServiceID',
        'Price',
    ];

    protected $casts = [
        'Price' => 'decimal:2',
    ];


    /**
     * Get the client that owns the client service.
     */
    public function client()
    {
        return $this->belongsTo(CmsClient::class, 'ClientID', 'ClientID');
    }

    /**
     * Get the service that belongs to the client service.
     */
    public function service()
    {
        return $this->belongsTo(CmsService::class, 'ServiceID', 'ServiceID');
    }
}
