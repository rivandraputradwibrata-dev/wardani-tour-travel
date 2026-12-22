<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $fillable = ['slug', 'label', 'description'];

    public function packages()
    {
        return $this->hasMany(Package::class)->withTrashed();
    }
}
