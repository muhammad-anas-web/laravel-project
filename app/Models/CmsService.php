<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsService extends Model
{
    use HasFactory;

    protected $table = 'cms_services';

    protected $primaryKey = 'ServiceID';

    public $timestamps = true;

    protected $fillable = [
        'Name',
        'Description',
        'BasePrice',
    ];

    public function clientServices()
    {
        return $this->hasMany(CmsClientService::class, 'ServiceID', 'ServiceID');
    }
    public function invoiceItems()
    {
        return $this->hasMany(CmsInvoiceItem::class, 'ServiceID', 'ServiceID');
    }
}
