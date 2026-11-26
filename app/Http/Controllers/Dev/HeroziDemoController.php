<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Serves the original Herozi demo pages (resources/views/herozi) as a visual
 * reference while the app is being built.
 *
 * Registered only in the local environment (routes/dev.php). The route
 * constraint allows letters, digits and dashes only, so partials such as
 * "herozi.partials.header" can't be requested directly.
 *
 * Delete this controller, routes/dev.php's demo route and resources/views/herozi
 * before going to production.
 */
class HeroziDemoController extends Controller
{
    public function __invoke(string $page = 'index'): View
    {
        abort_unless(view()->exists("herozi.{$page}"), 404);

        return view("herozi.{$page}");
    }
}
