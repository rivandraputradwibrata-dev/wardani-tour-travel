<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug', 'name', 'level', 'price', 'days', 'people',
        'min_pax', 'max_pax', 'includes', 'image', 'region_id',
    ];

    protected $casts = [
        'price'    => 'integer',
        'min_pax'  => 'integer',
        'max_pax'  => 'integer',
        'includes' => 'array',
    ];

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_package');
    }

    public function image_url(): string
    {
        return 'assets/img/' . $this->image;
    }

    public function slugForCode(): string
    {
        return str_replace('-', '_', $this->slug);
    }
}
