<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Personal display and accessibility preferences. Available to every signed-in role,
     * including accounts that are still waiting for a role.
     */
    public function __invoke(Request $request): View
    {
        return view('settings.index', ['user' => $request->user()]);
    }
}
