<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Someone in the sales race, identified by their sales code (marketing_name). */
class SalesPerson extends Model
{
    protected $table = 'sales_people';

    protected $fillable = ['marketing_name', 'sales_name', 'jabatan', 'kode_jabatan'];
}
