<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Read and written through App\Support\Settings, which owns the cache.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const CREATED_AT = null;
}
