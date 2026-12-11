<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class ContactInvite extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'inviter_type',
        'inviter_id',
        'contact_name',
        'contact_phone',
        'channel',
        'invite_token',
        'status',
    ];
}
