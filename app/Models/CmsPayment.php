<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsPayment extends Model
{
    use HasFactory;

    // Specify the table name
    protected $table = 'cms_payments';

    // Specify the primary key
    protected $primaryKey = 'PaymentID';

    protected $fillable = [
        'InvoiceID',
        'PaymentAmount',
        'PaymentDate',
        'PaymentMethod',
        'PaymentStatus'
    ];

    public function invoice()
    {
        return $this->belongsTo(CmsInvoice::class, 'InvoiceID', 'InvoiceID');
    }
}
