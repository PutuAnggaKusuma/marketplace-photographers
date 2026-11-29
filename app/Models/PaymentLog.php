<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    use HasFactory;

    protected $table = 'payment_logs';

    public $timestamps = false;

    protected $fillable = [
        'id_payment',
        'provider',
        'event_type',
        'raw_response',
        'created_at',
    ];

    protected $casts = [
        'raw_response' => 'array',
        'created_at' => 'datetime',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'id_payment');
    }
}
