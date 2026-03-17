<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsClient extends Model
{
    use HasFactory;
    protected $primaryKey = 'ClientID';
    protected $table = 'cms_clients';
    protected $fillable = [
        'Name',
        'Email',
        'Phone',
        'Address',
        'CompanyName',
    ];

    public function clientServices()
    {
        return $this->hasMany(CmsClientService::class, 'ClientID', 'ClientID');
    }

    public function projects()
    {
        return $this->hasMany(CmsProject::class, 'ClientID', 'ClientID');
    }

    public function invoices()
    {
        return $this->hasMany(CmsInvoice::class, 'ClientID', 'ClientID');
    }
}
