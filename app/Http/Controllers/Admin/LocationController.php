<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        return view('admin.locations.index', [
            'locations' => Location::query()->withCount('items')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.locations.form', ['location' => null]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        Location::create([
            'name' => $request->validated('name'),
            'slug' => $this->uniqueSlug($request->validated('name')),
            'code' => Str::upper($request->validated('code')),
        ]);

        return redirect()->route('admin.locations.index')->with('status', 'Lokasi “'.$request->validated('name').'” ditambahkan.');
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.form', [
            'location' => $location,
        ]);
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update([
            'name' => $request->validated('name'),
            'slug' => $this->uniqueSlug($request->validated('name'), $location->id),
            'code' => Str::upper($request->validated('code')),
        ]);

        return redirect()->route('admin.locations.index')->with('status', 'Lokasi sudah diperbarui.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Location::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function destroy(Location $location): RedirectResponse
    {
        if ($location->items()->exists()) {
            return back()->withErrors([
                'location' => 'Ubah lokasi pada laporan yang masih memakai “'.$location->name.'” sebelum menghapusnya.',
            ]);
        }

        $location->delete();

        return back()->with('status', 'Lokasi “'.$location->name.'” dihapus.');
    }
}
