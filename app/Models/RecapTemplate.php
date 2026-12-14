<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecapTemplate extends Model
{
    protected $fillable = ['nama_template', 'judul_default', 'columns'];

    protected $casts = ['columns' => 'array'];
}