<?php

namespace App\Models;

use App\Support\TravelCost;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficialTravelParticipant extends Model
{
    protected $fillable = [
        'official_travel_request_id', 'participant_name', 'participant_role', 'user_id', 'position', 'employee_number', 'tier', 'lodging_mode',
        'daily_amount', 'transport_amount', 'lodging_amount', 'representation_amount', 'daily_used', 'transport_used', 'lodging_used', 'representation_used',
    ];

    protected $casts = [
        'daily_amount' => 'float', 'transport_amount' => 'float', 'lodging_amount' => 'float', 'representation_amount' => 'float',
        'daily_used' => 'float', 'transport_used' => 'float', 'lodging_used' => 'float', 'representation_used' => 'float',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(OfficialTravelRequest::class, 'official_travel_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tierLabel(): string
    {
        return $this->tier ? config("travel.tiers.{$this->tier}")[0] : '-';
    }

    public function total(string $suffix = 'amount'): float
    {
        return collect(TravelCost::COMPONENTS)->keys()->sum(fn ($key) => (float) $this->{"{$key}_{$suffix}"});
    }
}
