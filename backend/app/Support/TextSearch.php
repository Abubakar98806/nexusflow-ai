<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * "Contains" search that treats % and _ in the input as plain characters. The
 * escape character is named in the SQL, because databases differ in the default.
 */
class TextSearch
{
    /**
     * @param  list<string>  $columns  Trusted column names.
     */
    public static function apply(Builder $query, array $columns, string $needle): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $needle).'%';

        $query->where(function (Builder $group) use ($columns, $pattern): void {
            foreach ($columns as $column) {
                $group->orWhereRaw("{$column} like ? escape '!'", [$pattern]);
            }
        });
    }
}
