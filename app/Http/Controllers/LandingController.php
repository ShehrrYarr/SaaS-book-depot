<?php

namespace App\Http\Controllers;

use App\Support\Demo;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;

/**
 * The public landing page: what BookDepot does, who uses it (with a "Try as …"
 * button per role when a demo site is set up), and a WhatsApp contact.
 */
class LandingController extends Controller
{
    public function __invoke(): View
    {
        return view('landing', [
            // role key => the demo sign-in link, or null when there's no demo to try
            'try' => collect(Demo::ROLES)->mapWithKeys(fn (string $name, string $key) => [$key => Demo::tryUrl($key)]),
            'whatsapp' => WhatsApp::contact(),
        ]);
    }
}
