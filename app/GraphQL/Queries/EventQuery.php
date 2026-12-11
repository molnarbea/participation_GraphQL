<?php

namespace App\GraphQL\Queries;

use App\Models\Event;
use Illuminate\Support\Facades\DB;

final class EventQuery
{
    public function byTitle(null $_, array $args): ?Event
    {
        $rows = DB::select(
            'SELECT * FROM events WHERE title = ? LIMIT 1',
            [$args['title']],
        );

        return Event::hydrate($rows)->first();
    }
}
