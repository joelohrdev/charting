<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * The column a list is sorted by, taken from the `sort_by` query string
     * only when it names one of the list's own sortable columns. Anything
     * else falls back to the default, so a request can never order by a
     * hidden column such as a password hash.
     *
     * @param  list<string>  $sortableColumns
     */
    protected function sortColumn(Request $request, array $sortableColumns, string $default): string
    {
        $sortBy = $request->string('sort_by')->toString();

        return in_array($sortBy, $sortableColumns, true) ? $sortBy : $default;
    }
}
