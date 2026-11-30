<?php

namespace App\Models;

use App\Customers\CustomerColumns;
use Illuminate\Database\Eloquent\Model;

/** How to read one sheet of the customer data. */
class CustomerFormat extends Model
{
    protected $fillable = ['source', 'sheet', 'label', 'position', 'columns', 'updated_by'];

    protected function casts(): array
    {
        return ['columns' => 'array', 'position' => 'integer'];
    }

    public function matchesSheet(string $name): bool
    {
        return CustomerColumns::key($name) === CustomerColumns::key($this->sheet);
    }
}
