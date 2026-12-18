<?php

// handles 301 redirects for links from the old plain PHP site that need a
// database lookup. The simple ones (review.php, movies.php, ...) live in
// public/.htaccess; profile.php?id=X and watchlist.php?id=X carry the old
// user id, and new profile URLs use the username.

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class LegacyRedirectController extends Controller
{
    public function profile(Request $request)
    {
        // user ids were kept when the old users were imported
        $user = User::find((int) $request->query('id'));

        if (!$user) {
            return redirect()->route('users.index', [], 301);
        }

        return redirect()->route('users.show', $user->username, 301);
    }
}
