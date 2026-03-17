<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteInfo extends Model
{
    use HasFactory;

    protected $table = 'siteinfo';
    protected $primaryKey = 'InfoID';

    protected $fillable = [
        'SiteTitle',
        'Tagline',
        'SiteIcon',
        'SiteUrl',
        'ShortDescription',
        'FacebookLink',
        'XLink',
        'InstagramLink',
        'LinkedInLink',
        'Address',
        'Email',
        'PhoneNo',
    ];
}
