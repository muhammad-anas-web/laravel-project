<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsInvoiceItem extends Model
{
    use HasFactory;

    // Specify the table name
    protected $table = 'cms_invoice_items';

    // Specify the primary key
    protected $primaryKey = 'ItemID';

    // Enable timestamps
    public $timestamps = true;

    // Mass assignable attributes
    protected $fillable = [
        'InvoiceID',
        'ServiceID',
        'Description',
        'Quantity',
        'UnitCost',
        'TotalPrice',
    ];

    /**
     * Get the invoice that owns the invoice item.
     */
    public function invoice()
    {
        return $this->belongsTo(CmsInvoice::class, 'InvoiceID', 'InvoiceID');
    }

    /**
     * Get the service associated with the invoice item.
     */
    public function service()
    {
        return $this->belongsTo(CmsService::class, 'ServiceID', 'ServiceID');
    }
}
