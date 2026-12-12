<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingCampaign extends Model
{
    protected $fillable = [
        'type', 'name', 'subject', 'message', 'voice_file', 'contacts_file',
        'total_recipients', 'invalid_count', 'status', 'created_by',
    ];

    public static $types = [
        'sms'   => 'SMS Marketing',
        'call'  => 'Call Marketing',
        'email' => 'Email Marketing',
    ];

    public function recipients()
    {
        return $this->hasMany(MarketingRecipient::class, 'campaign_id');
    }
}
