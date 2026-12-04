<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Publik extends Model
{
    protected $table = 'publik';

    protected $fillable = ['key', 'data'];
}
