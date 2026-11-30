<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A category in the customer pop-up, made by an admin, e.g. Layanan. */
class CustomerGroup extends Model
{
    protected $fillable = ['name', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function place(): string
    {
        return 'group:'.$this->id;
    }
}
