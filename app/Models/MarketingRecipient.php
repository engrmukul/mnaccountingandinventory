<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingRecipient extends Model
{
    protected $fillable = ['campaign_id', 'contact', 'status'];
}
