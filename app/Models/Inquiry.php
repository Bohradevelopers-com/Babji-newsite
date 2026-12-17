<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
    ];

    public const TYPES = [
        'contact' => 'Contact',
        'quote' => 'Quote',
        'trade' => 'Trade account',
        'product' => 'Product enquiry',
        'catalogue' => 'Catalogue request',
    ];

    public const STATUSES = [
        'new' => 'New',
        'in_progress' => 'In progress',
        'closed' => 'Closed',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
