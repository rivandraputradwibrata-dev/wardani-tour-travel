<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'slug', 'label', 'icon', 'tagline', 'description', 'cta', 'notes',
    ];

    protected $casts = [
        'notes' => 'array',
    ];

    public function packages()
    {
        return $this->belongsToMany(Package::class, 'service_package')->withTrashed();
    }
}
