<?php

namespace App\Domains\TripPlanning;

use App\Domains\Destinations\Models\Destination;
use App\Domains\TripPlanning\Models\Itinerary;
use App\Domains\TripPlanning\Models\ItineraryActivity;
use App\Domains\TripPlanning\Models\ItineraryDay;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TripController extends Controller
{
    public function __construct(
        private readonly TripBudgetCalculator $budget,
    ) {}

    public function guest(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('trips.index');
        }

        $catalogDestinations = Destination::query()
            ->published()
            ->with(['city', 'primaryCategory', 'prices.unit'])
            ->orderBy('official_name')
            ->get()
            ->map(function (Destination $destination) {
                $price = $destination->primary_price;

                return [
                    'slug' => $destination->slug,
                    'name' => $destination->official_name,
                    'city' => $destination->city?->name ?? 'Davao Region',
                    'category' => $destination->primaryCategory?->name ?? 'Place',
                    'price_php' => $price?->amount_min_php,
                    'price_max_php' => $price?->amount_max_php,
                    'price_unit' => $price?->unit?->code,
                    'url' => route('destinations.show', $destination->slug),
                ];
            })
            ->values();

        return view('trips.guest', [
            'catalogDestinations' => $catalogDestinations,
        ]);
    }

    public function mergeGuest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'confirmed' => ['required', 'accepted'],
            'trips' => ['required', 'array', 'list', 'max:15'],
            'trips.*.title' => ['required', 'string', 'max:160'],
            'trips.*.travelers_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'trips.*.start_date' => ['nullable', 'date_format:Y-m-d'],
            'trips.*.end_date' => ['nullable', 'date_format:Y-m-d'],
            'trips.*.days' => ['nullable', 'array', 'list', 'max:30'],
            'trips.*.days.*.day_number' => ['required', 'integer', 'min:1', 'max:30'],
            'trips.*.days.*.title' => ['nullable', 'string', 'max:120'],
            'trips.*.days.*.items' => ['nullable', 'array', 'list', 'max:30'],
            'trips.*.days.*.items.*.slug' => ['nullable', 'string', 'max:160'],
            'trips.*.days.*.items.*.title' => ['nullable', 'string', 'max:160'],
            'trips.*.days.*.items.*.estimated_cost_php' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $userId = $request->user()->id;
        $mergedIndexes = [];

        DB::transaction(function () use ($validated, $userId, &$mergedIndexes) {
            // Two tabs can submit the same local draft before either tab removes it.
            DB::table('users')->where('id', $userId)->lockForUpdate()->firstOrFail();
            $existingTitles = Itinerary::query()
                ->where('user_id', $userId)
                ->pluck('title')
                ->map(fn (string $title) => mb_strtolower(trim($title)))
                ->all();
            $slugs = collect(data_get($validated, 'trips.*.days.*.items.*.slug'))->filter()->unique();
            $catalog = Destination::query()->published()->with(['prices.unit', 'primaryCategory', 'city'])
                ->whereIn('slug', $slugs)->get()->keyBy('slug');

            foreach ($validated['trips'] as $index => $draft) {
                $normalizedTitle = mb_strtolower(trim($draft['title']));
                if ($normalizedTitle === '' || in_array($normalizedTitle, $existingTitles, true)) {
                    continue;
                }

                $startDate = $draft['start_date'] ?? null;
                $endDate = $draft['end_date'] ?? null;
                if ($startDate && $endDate && $endDate < $startDate) {
                    continue;
                }
                foreach ($draft['days'] ?? [] as $day) {
                    foreach ($day['items'] ?? [] as $item) {
                        if (! $catalog->has($item['slug'] ?? '') && trim($item['title'] ?? '') === '') {
                            continue 3;
                        }
                    }
                }
                $nights = $startDate && $endDate
                    ? (new \DateTimeImmutable($startDate))->diff(new \DateTimeImmutable($endDate))->days
                    : null;

                $trip = Itinerary::create([
                    'user_id' => $userId,
                    'title' => trim($draft['title']),
                    'travelers_count' => $draft['travelers_count'] ?? 1,
                    'nights_count' => $nights && $nights <= 60 ? $nights : null,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'visibility' => 'private',
                ]);

                $days = $draft['days'] ?? [['day_number' => 1, 'title' => 'Day 1', 'items' => []]];
                if (empty($days)) {
                    $days = [['day_number' => 1, 'title' => 'Day 1', 'items' => []]];
                }

                foreach ($days as $dayIndex => $dayData) {
                    $day = ItineraryDay::create([
                        'itinerary_id' => $trip->id,
                        'day_number' => $dayIndex + 1,
                        'title' => $dayData['title'] ?? ('Day '.($dayIndex + 1)),
                    ]);

                    foreach (($dayData['items'] ?? []) as $itemIndex => $item) {
                        $destination = $catalog->get($item['slug'] ?? '');

                        $itemTitle = $destination?->official_name ?? trim((string) ($item['title'] ?? ''));
                        $costPhp = $item['estimated_cost_php'] ?? null;
                        $centavos = $costPhp !== null ? (int) round($costPhp * 100) : null;

                        ItineraryActivity::create([
                            'itinerary_day_id' => $day->id,
                            'destination_id' => $destination?->id,
                            'title' => $itemTitle,
                            ...($destination ? $this->destinationCosts($destination) : [
                                'estimated_cost_php' => $costPhp ?? 0,
                                'estimated_min_centavos' => $centavos,
                                'estimated_max_centavos' => $centavos,
                                'cost_source' => $centavos === null ? 'unknown' : 'custom',
                            ]),
                            'is_custom' => $destination === null,
                            'sort_order' => $itemIndex + 1,
                        ]);
                    }
                }

                $existingTitles[] = $normalizedTitle;
                $mergedIndexes[] = $index;
            }
        });

        return response()->json(['merged' => count($mergedIndexes), 'merged_indexes' => $mergedIndexes]);
    }

    /** @return array<string, mixed> */
    private function destinationCosts(Destination $destination, int $rooms = 1): array
    {
        $price = $destination->primary_price;
        $unit = $price?->unit?->code;
        $minimum = $price ? (int) round($price->amount_min_php * 100) : null;

        return [
            'location_text' => $destination->city?->name,
            'expense_category' => $destination->primaryCategory?->slug ?? 'activity',
            'price_unit' => $unit,
            'unit_quantity' => 1,
            'rooms_count' => $unit === 'per_night' ? $rooms : null,
            'estimated_cost_php' => $price?->amount_min_php ?? 0,
            'estimated_min_centavos' => $minimum,
            'estimated_max_centavos' => $price?->amount_max_php !== null ? (int) round($price->amount_max_php * 100) : $minimum,
            'cost_source' => $price ? ($price->is_estimated ? 'destination_estimated' : 'destination_verified') : 'unknown',
            'price_snapshot_at' => now(),
        ];
    }

    public function index(Request $request): View
    {
        $trips = Itinerary::query()
            ->where('user_id', $request->user()->id)
            ->with(['days.activities.destination.primaryCategory'])
            ->orderBy('is_archived')
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (Itinerary $trip) {
                $trip->setAttribute('budget_summary', $this->budget->calculate($trip));

                return $trip;
            });

        return view('trips.index', ['trips' => $trips]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'destination_area' => ['nullable', 'string', 'max:120'],
            'travelers_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'nights_count' => ['nullable', 'integer', 'min:0', 'max:60'],
            'budget_limit_php' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $trip = DB::transaction(function () use ($request, $validated) {
            $trip = Itinerary::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'destination_area' => $validated['destination_area'] ?? null,
                'travelers_count' => $validated['travelers_count'] ?? null,
                'nights_count' => $validated['nights_count'] ?? null,
                'budget_limit_php' => $validated['budget_limit_php'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'visibility' => 'private',
            ]);

            ItineraryDay::create([
                'itinerary_id' => $trip->id,
                'day_number' => 1,
                'title' => 'Day 1',
                'date' => $validated['start_date'] ?? null,
            ]);

            return $trip;
        });

        return redirect()->route('trips.show', $trip)->with('status', 'Trip created.');
    }

    public function show(Request $request, Itinerary $trip): View
    {
        $this->authorizeOwner($request, $trip);

        $trip->load(['days.activities.destination.city', 'days.activities.destination.primaryCategory', 'days.activities.destination.prices.unit', 'days.activities.destination.media']);
        $budgetSummary = $this->budget->calculate($trip);

        $savedIds = DB::table('saved_destinations')
            ->where('user_id', $request->user()->id)
            ->pluck('destination_id');

        $pickerDestinations = Destination::query()
            ->published()
            ->with(['city', 'primaryCategory', 'prices.unit'])
            ->orderByRaw('CASE WHEN id IN ('.($savedIds->isEmpty() ? '0' : $savedIds->implode(',')).') THEN 0 ELSE 1 END')
            ->orderBy('official_name')
            ->limit(24)
            ->get();

        return view('trips.show', [
            'trip' => $trip,
            'budget' => $budgetSummary,
            'pickerDestinations' => $pickerDestinations,
            'savedIds' => $savedIds->all(),
        ]);
    }

    public function update(Request $request, Itinerary $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'destination_area' => ['nullable', 'string', 'max:120'],
            'travelers_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'nights_count' => ['nullable', 'integer', 'min:0', 'max:60'],
            'budget_limit_php' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $trip->update($validated);

        return back()->with('status', 'Trip details updated.');
    }

    public function duplicate(Request $request, Itinerary $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $trip->load('days.activities');

        $copy = DB::transaction(function () use ($request, $trip) {
            $newTrip = Itinerary::create([
                'user_id' => $request->user()->id,
                'title' => $trip->title.' (Copy)',
                'destination_area' => $trip->destination_area,
                'start_date' => $trip->start_date,
                'end_date' => $trip->end_date,
                'travelers_count' => $trip->travelers_count,
                'nights_count' => $trip->nights_count,
                'budget_limit_php' => $trip->budget_limit_php,
                'notes' => $trip->notes,
                'visibility' => 'private',
            ]);

            foreach ($trip->days as $day) {
                $newDay = ItineraryDay::create([
                    'itinerary_id' => $newTrip->id,
                    'day_number' => $day->day_number,
                    'title' => $day->title,
                    'date' => $day->date,
                ]);
                foreach ($day->activities as $act) {
                    ItineraryActivity::create([
                        'itinerary_day_id' => $newDay->id,
                        'destination_id' => $act->destination_id,
                        'title' => $act->title,
                        'location_text' => $act->location_text,
                        'start_time' => $act->start_time,
                        'duration_minutes' => $act->duration_minutes,
                        'expense_category' => $act->expense_category,
                        'price_unit' => $act->price_unit,
                        'unit_quantity' => $act->unit_quantity,
                        'rooms_count' => $act->rooms_count,
                        'estimated_cost_php' => $act->estimated_cost_php,
                        'estimated_min_centavos' => $act->estimated_min_centavos,
                        'estimated_max_centavos' => $act->estimated_max_centavos,
                        'cost_source' => $act->cost_source,
                        'is_manual_override' => $act->is_manual_override,
                        'is_custom' => $act->is_custom,
                        'is_unscheduled' => $act->is_unscheduled,
                        'price_snapshot_at' => $act->price_snapshot_at,
                        'notes' => $act->notes,
                        'sort_order' => $act->sort_order,
                    ]);
                }
            }

            return $newTrip;
        });

        return redirect()->route('trips.show', $copy)->with('status', 'Trip duplicated.');
    }

    public function toggleArchive(Request $request, Itinerary $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $trip->update(['is_archived' => ! $trip->is_archived]);

        return back()->with('status', $trip->is_archived ? 'Trip archived.' : 'Trip restored.');
    }

    public function destroy(Request $request, Itinerary $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $trip->delete();

        return redirect()->route('trips.index')->with('status', 'Trip deleted.');
    }

    public function addDay(Request $request, Itinerary $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $nextNum = ((int) $trip->days()->max('day_number')) + 1;

        ItineraryDay::create([
            'itinerary_id' => $trip->id,
            'day_number' => $nextNum,
            'title' => "Day {$nextNum}",
        ]);

        return back()->with('status', "Day {$nextNum} added.");
    }

    public function addActivity(Request $request, Itinerary $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);

        $validated = $request->validate([
            'itinerary_day_id' => ['required', 'integer'],
            'destination_slug' => ['nullable', 'string', 'max:200'],
            'title' => ['required_without:destination_slug', 'nullable', 'string', 'max:160'],
            'location_text' => ['nullable', 'string', 'max:160'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'expense_category' => ['nullable', 'string', 'max:48'],
            'custom_cost_php' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'price_unit' => ['nullable', 'string', 'in:per_person,per_group'],
            'rooms_count' => ['nullable', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $day = ItineraryDay::query()->where('itinerary_id', $trip->id)->findOrFail($validated['itinerary_day_id']);
        $nextOrder = ((int) $day->activities()->max('sort_order')) + 1;

        if (! empty($validated['destination_slug'])) {
            $dest = Destination::query()->published()->with(['city', 'primaryCategory', 'prices.unit'])->where('slug', $validated['destination_slug'])->firstOrFail();

            ItineraryActivity::create([
                'itinerary_day_id' => $day->id,
                'destination_id' => $dest->id,
                'title' => $dest->official_name,
                'start_time' => $validated['start_time'] ?? null,
                ...$this->destinationCosts($dest, (int) ($validated['rooms_count'] ?? 1)),
                'is_custom' => false,
                'notes' => $validated['notes'] ?? null,
                'sort_order' => $nextOrder,
            ]);
        } else {
            $costPhp = isset($validated['custom_cost_php']) && $validated['custom_cost_php'] !== '' ? (float) $validated['custom_cost_php'] : null;
            $cents = $costPhp !== null ? (int) round($costPhp * 100) : null;

            ItineraryActivity::create([
                'itinerary_day_id' => $day->id,
                'destination_id' => null,
                'title' => (string) $validated['title'],
                'location_text' => $validated['location_text'] ?? null,
                'start_time' => $validated['start_time'] ?? null,
                'expense_category' => $validated['expense_category'] ?? 'custom',
                'price_unit' => $validated['price_unit'] ?? 'per_group',
                'unit_quantity' => 1,
                'estimated_cost_php' => $costPhp ?? 0,
                'estimated_min_centavos' => $cents,
                'estimated_max_centavos' => $cents,
                'cost_source' => $cents !== null ? 'custom' : 'unknown',
                'is_custom' => true,
                'notes' => $validated['notes'] ?? null,
                'sort_order' => $nextOrder,
            ]);
        }

        return back()->with('status', 'Added to itinerary.');
    }

    public function moveActivity(Request $request, Itinerary $trip, ItineraryActivity $activity): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $this->authorizeActivityInTrip($trip, $activity);

        $validated = $request->validate([
            'direction' => ['nullable', 'in:up,down'],
            'target_day_id' => ['nullable', 'integer'],
        ]);

        DB::transaction(function () use ($trip, $activity, $validated) {
            if (! empty($validated['target_day_id'])) {
                $targetDay = ItineraryDay::query()->where('itinerary_id', $trip->id)->findOrFail($validated['target_day_id']);
                $maxOrder = ((int) $targetDay->activities()->max('sort_order')) + 1;
                $activity->update([
                    'itinerary_day_id' => $targetDay->id,
                    'sort_order' => $maxOrder,
                ]);

                return;
            }

            $siblings = ItineraryActivity::query()
                ->where('itinerary_day_id', $activity->itinerary_day_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            $idx = $siblings->search(fn ($item) => $item->id === $activity->id);
            if ($idx === false) {
                return;
            }

            $swapIdx = ($validated['direction'] ?? '') === 'up' ? $idx - 1 : $idx + 1;
            if (! isset($siblings[$swapIdx])) {
                return;
            }

            $arr = $siblings->all();
            [$arr[$idx], $arr[$swapIdx]] = [$arr[$swapIdx], $arr[$idx]];

            foreach ($arr as $pos => $item) {
                $item->update(['sort_order' => $pos + 1]);
            }
        });

        return back();
    }

    public function overrideActivityCost(Request $request, Itinerary $trip, ItineraryActivity $activity): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $this->authorizeActivityInTrip($trip, $activity);

        $validated = $request->validate([
            'override_cost_php' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $cents = (int) round(((float) $validated['override_cost_php']) * 100);
        $activity->update([
            'estimated_cost_php' => (float) $validated['override_cost_php'],
            'estimated_min_centavos' => $cents,
            'estimated_max_centavos' => $cents,
            'cost_source' => 'user_override',
            'is_manual_override' => true,
        ]);

        return back()->with('status', 'Cost updated with manual override.');
    }

    public function removeActivity(Request $request, Itinerary $trip, ItineraryActivity $activity): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $this->authorizeActivityInTrip($trip, $activity);
        $activity->delete();

        return back()->with('status', 'Activity removed.');
    }

    public function updateShare(Request $request, Itinerary $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);

        $action = (string) $request->input('action', 'enable');
        if ($action === 'revoke') {
            $trip->revokeShare();

            return back()->with('status', 'Share link revoked. Your trip is now private.');
        }

        $trip->forceFill([
            'share_include_budget' => $request->boolean('include_budget'),
            'share_include_notes' => $request->boolean('include_notes'),
        ])->save();

        if (! $trip->isActivelyShared() || $action === 'regenerate') {
            $trip->generateShareToken();
        }

        return back()->with('status', 'Read-only share link updated.');
    }

    public function viewShared(string $token): Response
    {
        $trip = Itinerary::query()
            ->where('share_token', $token)
            ->where('visibility', 'link_only')
            ->whereNull('share_revoked_at')
            ->with(['days.activities.destination.city', 'days.activities.destination.primaryCategory', 'days.activities.destination.prices.unit'])
            ->firstOrFail();

        $budgetSummary = $trip->share_include_budget ? $this->budget->calculate($trip) : null;

        return response()
            ->view('trips.shared', [
                'trip' => $trip,
                'budget' => $budgetSummary,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function printView(Request $request, Itinerary $trip): View
    {
        $this->authorizeOwner($request, $trip);

        $trip->load(['days.activities.destination.city', 'days.activities.destination.primaryCategory', 'days.activities.destination.prices.unit']);
        $budgetSummary = $this->budget->calculate($trip);

        return view('trips.print', [
            'trip' => $trip,
            'budget' => $budgetSummary,
        ]);
    }

    private function authorizeOwner(Request $request, Itinerary $trip): void
    {
        abort_unless($trip->user_id === $request->user()->id, 403, 'You do not have permission to access this trip.');
    }

    private function authorizeActivityInTrip(Itinerary $trip, ItineraryActivity $activity): void
    {
        $dayIds = $trip->days()->pluck('id')->all();
        abort_unless(in_array($activity->itinerary_day_id, $dayIds, true), 404);
    }
}
