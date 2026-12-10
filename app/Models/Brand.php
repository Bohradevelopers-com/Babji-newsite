<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $guarded = [];

    protected $casts = ['is_featured' => 'boolean'];

    public function products() { return $this->hasMany(Product::class); }
}