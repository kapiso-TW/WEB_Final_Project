<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'team',
    'opponent_name',
    'sets_count',
    'our_score',
    'opponent_score',
    'players_stats',
])]
class MatchRecord extends Model
{
    protected function casts(): array
    {
        return [
            'players_stats' => 'array',
        ];
    }
}