<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property string $slug */
class Tool extends Model
{
    protected $fillable = ['slug'];
}
