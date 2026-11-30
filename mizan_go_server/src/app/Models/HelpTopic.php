<?php

namespace App\Models;

use App\Push\Audience;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HelpTopic extends Model
{
    protected $fillable = ['name_en', 'name_id', 'icon', 'audience', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['audience' => 'array', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(HelpArticle::class, 'topic_id');
    }

    public function audienceOf(): Audience
    {
        return Audience::fromArray($this->audience ?? []);
    }

    /** The name in $lang, or the other language when that one is empty. */
    public function name(string $lang = 'en'): string
    {
        return (string) ($lang === 'id' ? ($this->name_id ?: $this->name_en) : ($this->name_en ?: $this->name_id));
    }
}
