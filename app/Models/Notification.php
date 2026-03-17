<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    // Define the table name if it doesn't follow Laravel's naming convention
    protected $table = 'notifications';

    // Specify the primary key if it's different from 'id'
    protected $primaryKey = 'NotificationID';

    // Disable Laravel's timestamp management if your table uses different names
    public $timestamps = false;

    // Define which attributes are mass assignable
    protected $fillable = [
        'UserID',
        'Title',
        'Message',
        'IsRead',
        'NotificationType',
        'RelatedID',
        'CreatedAt',
        'UpdatedAt',
    ];

    // Automatically manage the created_at and updated_at fields
    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';

    protected $casts = [
        'CreatedAt' => 'datetime',
        'UpdatedAt' => 'datetime',
    ];

    /**
     * The user that the notification belongs to.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'UserID');
    }
}
