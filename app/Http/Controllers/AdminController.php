<?php

namespace App\Http\Controllers;

use App\Support\AdminMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /** Opens the first page for staff that the user may see. */
    public function __invoke(Request $request): RedirectResponse
    {
        $groups = AdminMenu::for($request->user());
        abort_if($groups === [], 403);

        return redirect()->route($groups[0]['pages'][0]['route']);
    }
}
