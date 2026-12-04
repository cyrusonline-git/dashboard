<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WerkplaatsToewijzing extends Model
{
    protected $table = 'werkplaats_toewijzingen';
    protected $guarded = [];
    protected $casts = ['gestart_op' => 'datetime'];
}
