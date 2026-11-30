<?php

namespace App\Models;

use App\Dashboard\CategoryColor;
use App\Dashboard\CategoryIcon;
use Illuminate\Database\Eloquent\Model;

class DashboardCategory extends Model
{
    protected $fillable = ['name', 'icon', 'color', 'sort_order'];

    protected function casts(): array
    {
        return ['icon' => CategoryIcon::class, 'color' => CategoryColor::class, 'sort_order' => 'integer'];
    }
}
