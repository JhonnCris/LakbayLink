<?php

namespace App\Domains\Business;

use App\Domains\Administration\AuditLogger;
use App\Domains\Destinations\Models\Destination;
use App\Http\Requests\BusinessSubmissionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BusinessController
{
    public function join(Request $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit) {
            BusinessAccess::enroll($request->user()->id);
            $audit->log('business.enrolled', 'user', $request->user()->id, null, $request, null, 'business_owner');
        });

        return redirect()->route('business.index');
    }

    public function profile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'business_contact' => 'nullable|string|max:120']);
        DB::transaction(fn () => ListingWorkflow::account($request->user()->id)->forceFill($data)->save());

        return back()->with('status', __('business.saved'));
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $matches = $query !== '' ? Destination::published()->where('is_sample_data', false)->whereLike('official_name', '%'.$query.'%')->orderBy('official_name')->paginate(10, ['id', 'official_name', 'address_line'], 'places')->withQueryString() : null;
        $listings = DB::table('business_ownerships as b')->join('destinations as d', 'd.id', '=', 'b.destination_id')
            ->where('b.user_id', $user->id)->select('d.id', 'd.official_name', 'd.publication_status', 'd.verification_status', 'b.status')
            ->orderBy('d.official_name')->paginate(12, ['*'], 'managed')->withQueryString();
        $views = DB::table('analytics_events')->whereIn('destination_id', $listings->pluck('id'))
            ->where('event_type', 'destination_view')->where('occurred_at', '>=', now()->subDays(30))
            ->groupBy('destination_id')->selectRaw('destination_id, count(*) as total')->pluck('total', 'destination_id');
        $history = DB::table('business_requests as r')->leftJoin('destinations as d', 'd.id', '=', 'r.destination_id')->where('r.user_id', $user->id)
            ->select('r.id', 'r.kind', 'r.status', 'r.feedback', 'r.created_at', 'r.proposal', 'r.destination_id', 'd.official_name')->orderByDesc('r.id')->paginate(12)->withQueryString();

        return view('business.dashboard', compact('matches', 'listings', 'views', 'history', 'user', 'query'));
    }

    public function form(Request $request, ?int $id = null): View
    {
        $place = $id !== null ? Destination::published()->where('is_sample_data', false)->findOrFail($id) : null;
        $kind = ! $place ? 'new' : ($request->boolean('claim') ? 'claim' : 'revision');
        $owner = $place ? ListingWorkflow::ownership($id) : null;
        if ($kind === 'revision') {
            ListingWorkflow::assertOwner($owner, $request->user()->id);
        }
        $initial = $kind === 'revision' ? array_replace($place->toArray(), $place->category_attributes ?? [], ['amenities' => $place->amenities()->wherePivot('confirmation_status', 'confirmed_yes')->pluck('amenities.id')->all()]) : [];
        if ($request->filled('retry')) {
            $old = DB::table('business_requests')->where('user_id', $request->user()->id)->where('kind', $kind)->where('destination_id', $id)->where('status', 'changes_requested')->find($request->integer('retry'));
            abort_unless(is_object($old), 404);
            $initial = json_decode($old->proposal, true);
        }

        return view('business.form', compact('place', 'kind', 'initial') + [
            'version' => $place ? ListingWorkflow::version($place, $owner) : null,
            'categories' => DB::table('destination_categories')->where('is_active', true)->orderBy('name')->get(),
            'units' => DB::table('price_units')->orderBy('label')->get(),
            'amenities' => DB::table('amenities')->orderBy('name')->get(),
            'photos' => $place ? ListingPublisher::photos($id) : [],
        ]);
    }

    public function store(BusinessSubmissionRequest $request, ListingWorkflow $flow): RedirectResponse
    {
        $flow->submit($request);

        return redirect()->route('business.index')->with('status', __('business.sent'));
    }

    public function photo(int $id): Response
    {
        $photo = DB::table('business_requests as r')->join('destinations as d', 'd.id', '=', 'r.destination_id')
            ->where('r.id', $id)->where('r.status', 'approved')->where('d.publication_status', 'published')->where('d.is_sample_data', false)
            ->whereNull('d.deleted_at')->value('r.photo');
        abort_unless($photo, 404);

        return response(base64_decode($photo, true), 200, ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store']);
    }
}
