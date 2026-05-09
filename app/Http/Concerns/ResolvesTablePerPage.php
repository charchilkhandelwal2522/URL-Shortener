<?php

namespace App\Http\Concerns;

use Illuminate\Http\Request;

trait ResolvesTablePerPage
{
    protected function tablePerPage(Request $request): int
    {
        $n = $request->integer('per_page', 10);

        return in_array($n, [10, 25, 50, 100], true) ? $n : 10;
    }
}
