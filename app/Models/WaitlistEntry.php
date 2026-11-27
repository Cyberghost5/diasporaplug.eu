<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitlistEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
        'city',
        'role_interest',
        'referral_source',
        'referral_code',
        'discount_redeemed',
        'redeemed_by_user_id',
    ];

    protected $casts = [
        'discount_redeemed' => 'boolean',
    ];

    public function redeemedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by_user_id');
    }
}
