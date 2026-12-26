<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A browser someone has signed in with, recognised by a cookie. */
class KnownDevice extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'name'];
}
