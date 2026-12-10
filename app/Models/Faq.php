<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $guarded = ['*'];

    /**
     * Questions managed by the administration, or the settled ones from
     * config until the first is added.
     *
     * @return list<array{q: string, a: string}>
     */
    public static function forHome(): array
    {
        $items = static::query()->orderBy('position')->orderBy('id')->get();

        return $items->isEmpty()
            ? array_values((array) config('madarij.faq'))
            : $items->map(fn (Faq $f) => ['q' => $f->question, 'a' => $f->answer])->all();
    }
}
