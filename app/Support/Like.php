<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder as BuilderContract;

/**
 * "Contains" searches where % and _ typed by the user are matched literally.
 * "!" is used as the LIKE escape character because it behaves the same on SQLite, MySQL and
 * PostgreSQL (a backslash is not an escape character in SQLite unless declared).
 */
final class Like
{
    public static function pattern(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }

    /** $column must be a trusted column name, never user input. */
    public static function where(BuilderContract $query, string $column, string $term, string $boolean = 'and'): BuilderContract
    {
        return $query->whereRaw($column." LIKE ? ESCAPE '!'", [self::pattern($term)], $boolean);
    }

    public static function orWhere(BuilderContract $query, string $column, string $term): BuilderContract
    {
        return self::where($query, $column, $term, 'or');
    }
}
