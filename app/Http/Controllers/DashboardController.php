<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const RESERVED_SLUGS = [
        'login', 'logout', 'dashboard', 'redirects', 'users', 'account',
        'assets', 'admin', 'api',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $query = DB::table('redirects as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.created_by')
            ->whereNull('r.deleted_at')
            ->select('r.*', 'u.name as creator_name')
            ->orderByDesc('r.created_at');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('r.slug', 'like', '%'.$search.'%')
                    ->orWhere('r.application_name', 'like', '%'.$search.'%')
                    ->orWhere('r.url', 'like', '%'.$search.'%');
            });
        }

        $redirects = $query->paginate(25)->withQueryString();
        $stats = DB::table('redirects')
            ->whereNull('deleted_at')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS disabled')
            ->first();

        return view('dashboard.index', compact('redirects', 'search', 'stats'));
    }

    public function createForm(): View
    {
        return view('redirects.form');
    }

    public function editForm(int $id): View
    {
        $redirect = DB::table('redirects as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.created_by')
            ->where('r.id', $id)
            ->whereNull('r.deleted_at')
            ->select('r.*', 'u.name as creator_name')
            ->first();

        abort_if($redirect === null, 404);

        return view('redirects.form', compact('redirect'));
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $this->validatedRedirect($request, true);

        if ($this->isOwnHost($request, $data['url'])) {
            return back()->withInput()->withErrors(['url' => 'URL cannot point to your own domain.']);
        }

        if (DB::table('redirects')->where('slug', $data['slug'])->exists()) {
            return back()->withInput()->withErrors(['slug' => 'That slug is already taken.']);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = Storage::disk('public')->putFile('redirect-icons', $request->file('image'));
            if ($imagePath === false) {
                throw new \RuntimeException('The uploaded image could not be saved.');
            }
        }

        DB::table('redirects')->insert([
            'slug' => $data['slug'],
            'url' => $data['url'],
            'application_name' => $data['application_name'],
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active'),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
            'created_at' => now()->toDateTimeString(),
        ]);

        return redirect()->route('dashboard')->with('status', 'Redirect created.')
            ->with('status_type', 'success');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $this->validatedRedirect($request, true);

        if ($this->isOwnHost($request, $data['url'])) {
            return back()->withInput()->withErrors(['url' => 'URL cannot point to your own domain.']);
        }

        $redirect = DB::table('redirects')->where('id', $id)->whereNull('deleted_at')->first();
        abort_if($redirect === null, 404);

        $duplicate = DB::table('redirects')->where('slug', $data['slug'])
            ->where('id', '!=', $id)->exists();
        if ($duplicate) {
            return back()->withInput()->withErrors(['slug' => 'That slug is already taken.']);
        }

        $imagePath = $redirect->image_path;
        if ($request->hasFile('image')) {
            $imagePath = Storage::disk('public')->putFile('redirect-icons', $request->file('image'));
            if ($imagePath === false) {
                throw new \RuntimeException('The uploaded image could not be saved.');
            }
        }

        DB::table('redirects')->where('id', $id)->update([
            'application_name' => $data['application_name'],
            'description' => $data['description'] ?? null,
            'slug' => $data['slug'],
            'url' => $data['url'],
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active'),
            'updated_by' => $request->user()->id,
            'updated_at' => now()->toDateTimeString(),
        ]);

        if ($imagePath !== $redirect->image_path && $redirect->image_path !== null) {
            Storage::disk('public')->delete($redirect->image_path);
        }

        return redirect()->route('dashboard')->with('status', 'Redirect updated.')
            ->with('status_type', 'success');
    }

    public function manage(Request $request): RedirectResponse
    {
        $action = $request->input('action');
        $id = $request->integer('id');

        if ($action === 'edit') {
            $data = $this->validatedRedirect($request);

            if ($this->isOwnHost($request, $data['url'])) {
                return back()->withInput()->withErrors(['url' => 'URL cannot point to your own domain.']);
            }

            $redirect = DB::table('redirects')->where('id', $id)->whereNull('deleted_at')->first();
            if ($redirect === null) {
                return back()->with('status', 'Redirect not found.')->with('status_type', 'error');
            }

            $duplicate = DB::table('redirects')->where('slug', $data['slug'])
                ->where('id', '!=', $id)->exists();
            if ($duplicate) {
                return back()->withInput()->withErrors(['slug' => 'That slug is already taken.']);
            }

            DB::table('redirects')->where('id', $id)->update([
                'slug' => $data['slug'],
                'url' => $data['url'],
                'is_active' => $request->boolean('is_active'),
                'updated_by' => $request->user()->id,
                'updated_at' => now()->toDateTimeString(),
            ]);

            return redirect()->route('dashboard')->with('status', 'Redirect updated.')
                ->with('status_type', 'success');
        }

        $redirect = DB::table('redirects')->where('id', $id)->whereNull('deleted_at')->first();
        if ($redirect === null) {
            return back()->with('status', 'Redirect not found.')->with('status_type', 'error');
        }

        if ($action === 'toggle') {
            $enabled = ! (bool) $redirect->is_active;
            DB::table('redirects')->where('id', $id)->update([
                'is_active' => $enabled,
                'updated_by' => $request->user()->id,
                'updated_at' => now()->toDateTimeString(),
            ]);

            return back()->with('status', 'Redirect '.($enabled ? 'enabled' : 'disabled').'.')
                ->with('status_type', 'success');
        }

        if ($action === 'delete') {
            DB::table('redirects')->where('id', $id)->update([
                'deleted_at' => now()->toDateTimeString(),
                'updated_by' => $request->user()->id,
            ]);

            return back()->with('status', 'Redirect deleted (soft).')
                ->with('status_type', 'success');
        }

        abort(422, 'Invalid redirect action.');
    }

    private function validatedRedirect(Request $request, bool $includeApplicationDetails = false): array
    {
        $slug = strtolower(trim((string) $request->input('slug', '')));
        $request->merge(['slug' => $slug]);

        $rules = [
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_-]+$/'],
            'url' => ['required', 'url:http,https', 'max:2048'],
        ];
        if ($includeApplicationDetails) {
            $rules += [
                'application_name' => ['required', 'string', 'max:150'],
                'description' => ['nullable', 'string', 'max:2000'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ];
        }

        $data = $request->validate($rules);

        if (in_array($data['slug'], self::RESERVED_SLUGS, true)) {
            throw ValidationException::withMessages([
                'slug' => 'That slug is reserved.',
            ]);
        }

        return $data;
    }

    private function isOwnHost(Request $request, string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        $ownHost = $request->getHost();

        return is_string($host) && is_string($ownHost) && strcasecmp($host, $ownHost) === 0;
    }
}
