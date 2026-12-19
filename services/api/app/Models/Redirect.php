<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $fillable = ['source_path', 'destination_url', 'status_code', 'enabled'];

    protected $casts = ['enabled' => 'boolean'];
}
