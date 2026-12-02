<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    protected function perPage(Request $request, int $default = 10): int
    {
        return min(max((int) $request->query('per_page', $default), 1), 100);
    }
}
