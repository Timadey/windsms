<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A list of contacts read from a paste, a file or a phone book, not saved yet.
 */
class ContactImport extends Model
{
    protected $fillable = ['user_id', 'source', 'people', 'problems', 'repeats', 'tag_id'];

    protected $casts = [
        // phone => name
        'people' => 'array',
        // [{raw, name, problem}]
        'problems' => 'array',
        'repeats' => 'integer',
    ];
}
