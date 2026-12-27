<?php

namespace App\Domains\TripPlanning;

use App\Domains\Destinations\Models\Destination;
use App\Domains\TripPlanning\Models\Itinerary;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SavedDestinationController extends Controller
{
    public function index(Request $request): View
    {
        $recent = $request->routeIs('recent.index');
        $savedIds = $recent ? collect($request->session()->get('recent_places.'.$request->user()->id, [])) : DB::table('saved_destinations')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('saved_at')
            ->pluck('destination_id');

        $destinations = Destination::query()
            ->with(['city', 'primaryCategory', 'media', 'prices.unit'])
            ->whereIn('id', $savedIds)
            ->when($recent, fn ($query) => $query->published())
            ->get()->sortBy(fn ($place) => $savedIds->search($place->id))->values();

        $trips = $request->user()
            ? Itinerary::query()
                ->where('user_id', $request->user()->id)
                ->where('is_archived', false)
                ->orderByDesc('updated_at')
                ->get()
            : collect();

        return view('saved.index', [
            'destinations' => $destinations,
            'recent' => $recent,
            'trips' => $trips,
        ]);
    }

    public function forgetRecent(Request $request, ?int $id = null): RedirectResponse|JsonResponse
    {
        $key = 'recent_places.'.$request->user()->id;
        $ids = $request->session()->get($key, []);
        $request->session()->put($key, $id ? array_values(array_diff($ids, [$id])) : []);

        if ($request->expectsJson()) {
            return response()->json(['removed' => true]);
        }

        return redirect()->route('recent.index')->with('status', $id ? 'Removed from recently viewed.' : 'Viewing history cleared.');
    }

    public function toggle(Request $request, string $slug): JsonResponse
    {
        $dest = Destination::query()->published()->where('slug', $slug)->firstOrFail();
        $userId = $request->user()->id;

        $exists = DB::table('saved_destinations')
            ->where('user_id', $userId)
            ->where('destination_id', $dest->id)
            ->exists();

        if ($exists) {
            DB::table('saved_destinations')
                ->where('user_id', $userId)
                ->where('destination_id', $dest->id)
                ->delete();

            return response()->json(['saved' => false, 'slug' => $slug]);
        }

        DB::table('saved_destinations')->insertOrIgnore([
            'user_id' => $userId,
            'destination_id' => $dest->id,
            'saved_at' => now(),
        ]);

        return response()->json(['saved' => true, 'slug' => $slug]);
    }

    public function mergeGuest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'slugs' => ['required', 'array', 'max:50'],
            'slugs.*' => ['string', 'max:200'],
        ]);

        $destIds = Destination::query()
            ->published()
            ->whereIn('slug', $validated['slugs'])
            ->pluck('id');

        $userId = $request->user()->id;
        $added = 0;

        foreach ($destIds as $id) {
            $inserted = DB::table('saved_destinations')->insertOrIgnore([
                'user_id' => $userId,
                'destination_id' => $id,
                'saved_at' => now(),
            ]);
            $added += $inserted;
        }

        return response()->json(['merged' => $added]);
    }

    public function destroy(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $dest = Destination::query()->where('slug', $slug)->first();
        if ($dest) {
            DB::table('saved_destinations')
                ->where('user_id', $request->user()->id)
                ->where('destination_id', $dest->id)
                ->delete();
        }

        if ($request->expectsJson()) {
            return response()->json(['removed' => true]);
        }

        return back()->with('status', 'Removed from saved places.');
    }
}
