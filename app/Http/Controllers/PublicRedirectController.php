<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PublicRedirectController extends Controller
{
    public function follow(string $slug): RedirectResponse
    {
        $redirect = DB::table('redirects')
            ->where('slug', strtolower($slug))
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->first(['id', 'url']);

        abort_if($redirect === null, 404);

        try {
            DB::table('redirects')->where('id', $redirect->id)->increment('clicks', 1, [
                'last_clicked_at' => now()->toDateTimeString(),
            ]);
        } catch (QueryException $exception) {
            Log::warning('Could not update redirect click tracking.', [
                'redirect_id' => $redirect->id,
                'exception' => $exception->getMessage(),
            ]);
        }

        return redirect()->away($redirect->url, 302)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
