<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A text as the app ships it, from its .arb file. */
class AppTextBase extends Model
{
    protected $fillable = ['locale', 'key', 'text', 'description'];
}
