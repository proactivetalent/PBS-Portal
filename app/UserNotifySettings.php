<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class UserNotifySettings extends Model
{
    //
    protected $table='user_notify_settings';
    protected $fillable =['user_id','sent_by','dob','ecb','fdny','hpd','inspections','permits','agency_flags_set_at'];
    /**
     * Cast these settings to boolean since your DB columns are boolean
     */
    protected $casts = [
        'agency_flags_set_at' => 'datetime',
        'dob'         => 'boolean',
        'ecb'         => 'boolean',
        'fdny'        => 'boolean',
        'hpd'         => 'boolean',
        'inspections' => 'boolean',
        'permits'     => 'boolean',
    ];

}
