<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Destination extends Model
{
    protected $fillable = [
        'slug', 'name', 'region', 'tag',
        'price', 'days', 'image', 'blurb',
    ];

    protected $casts = [
        'price' => 'integer',
        'days'  => 'integer',
    ];

    public function packages()
    {
        return $this->belongsToMany(Package::class, 'destination_package')->withTrashed();
    }

    public function image_url(): string
    {
        return 'assets/img/' . $this->image;
    }
}
