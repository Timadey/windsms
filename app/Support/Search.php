<?php

namespace App\Support;

class Search
{
    /**
     * Rows whose column contains the text exactly as typed: % and _ would
     * otherwise match anything. The escape character is named because SQLite
     * has none of its own.
     */
    public static function contains($query, string $column, string $text, string $boolean = 'and')
    {
        $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $query->whereRaw(
            $query->getGrammar()->wrap($column)." {$like} ? escape '!'",
            ['%'.strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']).'%'],
            $boolean,
        );
    }
}
