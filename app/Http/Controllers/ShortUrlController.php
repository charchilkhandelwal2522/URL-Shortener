<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreShortUrlRequest;
use App\Models\ShortUrl;
use Illuminate\Support\Str;

class ShortUrlController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = ShortUrl::query()->with(['company', 'creator'])->latest();

        if ($user->hasRole(Role::SuperAdmin)) {
            abort(403, 'SuperAdmin cannot see all short urls.');
        }

        if ($user->hasRole(Role::Admin)) {
            $query->where('company_id', '!=', $user->company_id);
        } elseif ($user->hasRole(Role::Member)) {
            $query->where('created_by', '!=', $user->id);
        }

        return view('short-urls.index', ['shortUrls' => $query->get()]);
    }

    public function store(StoreShortUrlRequest $request)
    {
        $user = auth()->user();

        if (
            $user->hasRole(Role::Admin)
            || $user->hasRole(Role::Member)
            || $user->hasRole(Role::SuperAdmin)
        ) {
            abort(403, 'Not allowed to create short URLs.');
        }

        $code = Str::lower(Str::random(8));
        while (ShortUrl::where('code', $code)->exists()) {
            $code = Str::lower(Str::random(8));
        }

        ShortUrl::create([
            'company_id' => $user->company_id,
            'created_by' => $user->id,
            'code' => $code,
            'original_url' => $request->validated('original_url'),
        ]);

        return back()->with('status', 'Short URL created.');
    }

    public function resolve(string $code)
    {
        $shortUrl = ShortUrl::where('code', $code)->firstOrFail();
        $shortUrl->increment('hits');

        return redirect()->away($shortUrl->original_url);
    }
}
