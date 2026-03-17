<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsInvoice extends Model
{
    use HasFactory;

    // Specify the table name
    protected $table = 'cms_invoices';

    // Specify the primary key
    protected $primaryKey = 'InvoiceID';

    // Enable timestamps
    public $timestamps = true;

    // Mass assignable attributes
    protected $fillable = [
        'ClientID',
        'InvoiceDate',
        'DueDate',
        'Status',
    ];

    // Cast attributes to specific types
    protected $casts = [
        'InvoiceDate' => 'date',
        'DueDate' => 'date',
    ];

    /**
     * Get the client that owns the invoice.
     */
    public function client()
    {
        return $this->belongsTo(CmsClient::class, 'ClientID', 'ClientID');
    }

    /**
     * Get the invoice items for the invoice.
     */
    public function invoiceItems()
    {
        return $this->hasMany(CmsInvoiceItem::class, 'InvoiceID', 'InvoiceID');
    }

    public function payments()
    {
        return $this->hasMany(CmsPayment::class, 'InvoiceID', 'InvoiceID');
    }
}
