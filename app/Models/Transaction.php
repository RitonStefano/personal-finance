<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = ['user_id', 'category_id', 'type', 'description', 'amount', 'transaction_date', 'notes', 'spending_percentage_snapshot'];
    protected function casts(): array { return ['transaction_date' => 'date', 'amount' => 'integer', 'spending_percentage_snapshot' => 'float']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
}
