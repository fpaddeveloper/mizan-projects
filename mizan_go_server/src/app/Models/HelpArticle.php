<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpArticle extends Model
{
    protected $fillable = ['topic_id', 'question_en', 'question_id', 'answer_en', 'answer_id', 'keywords', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(HelpTopic::class, 'topic_id');
    }

    public function question(string $lang = 'en'): string
    {
        return (string) ($lang === 'id' ? ($this->question_id ?: $this->question_en) : ($this->question_en ?: $this->question_id));
    }
}
