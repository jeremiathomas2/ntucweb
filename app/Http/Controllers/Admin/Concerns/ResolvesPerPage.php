<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;

trait ResolvesPerPage
{
    /**
     * Resolve a validated rows-per-page value from the request.
     *
     * Falls back to the supplied default whenever the requested value is
     * missing or outside the supported set.
     */
    protected function perPage(Request $request, int $default = 25): int
    {
        $value = (int) $request->query('per_page', $default);

        return in_array($value, [10, 25, 50, 100], true) ? $value : $default;
    }
}
