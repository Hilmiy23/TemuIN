<?php

namespace App\Http;

use Illuminate\Http\Request;

class ItemSearch
{
    /**
     * @return array<string, string|int|null>
     */
    public static function filters(Request $request): array
    {
        return [
            'q' => $request->string('q')->trim()->toString(),
            'type' => in_array($request->query('type'), ['lost', 'found'], true) ? $request->query('type') : '',
            'category' => $request->integer('category') ?: null,
            'location' => $request->integer('location') ?: null,
            'status' => in_array($request->query('status'), ['open', 'in_verification'], true) ? $request->query('status') : '',
            'sort' => $request->query('sort') === 'oldest' ? 'oldest' : '',
        ];
    }

    /**
     * @return array<string, string|int>
     */
    public static function context(Request $request): array
    {
        $search = array_filter(self::filters($request), 'filled');
        if ($request->integer('page') > 1) {
            $search['page'] = $request->integer('page');
        }

        return $search;
    }
}
