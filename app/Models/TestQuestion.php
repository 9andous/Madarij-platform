<?php

namespace App\Models;

use Database\Factories\TestQuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A true/false statement from the pass-test bank. The answer never leaves the server.
 */
class TestQuestion extends Model
{
    /** @use HasFactory<TestQuestionFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $hidden = ['answer'];

    protected function casts(): array
    {
        return ['answer' => 'boolean', 'is_active' => 'boolean'];
    }
}
