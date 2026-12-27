<?php

namespace App\Domains\Administration;

use App\Domains\Business\BusinessAccess;
use App\Domains\Destinations\Models\City;
use App\Domains\Destinations\Models\Destination;
use App\Domains\Destinations\Models\DestinationCategory;
use App\Domains\Destinations\ResearchCity;
use App\Http\Controllers\Controller;
use App\Services\FirebasePush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogEditorController extends Controller
{
    public function edit(?Destination $destination = null): View
    {
        $this->ensureEditable($destination);

        return view('admin.catalog-editor', [
            'place' => $destination,
            'version' => $destination ? $this->version($destination) : null,
            'categories' => DestinationCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function save(Request $request, AuditLogger $audit, ?Destination $destination = null): RedirectResponse
    {
        $this->ensureEditable($destination);
        $data = $request->validate([
            'official_name' => ['required', 'string', 'max:180'],
            'address_line' => ['required', 'string', 'max:255'],
            'primary_category_id' => ['required', 'integer', 'exists:destination_categories,id,is_active,1'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['required', 'string', 'max:1000'],
            'version' => [$destination ? 'required' : 'nullable', 'string'],
        ]);
        $city = City::where('slug', ResearchCity::fromAddress($data['address_line']))->where('is_active', true)->first();
        if (! $city || ($destination && $city->id !== $destination->city_id)) {
            throw ValidationException::withMessages(['address_line' => 'Include Davao City or Samal in the address and keep the original city.']);
        }

        $id = DB::transaction(function () use ($request, $audit, $destination, $data, $city): int {
            $city->newQuery()->whereKey($city->id)->lockForUpdate()->firstOrFail();
            $place = $destination ? Destination::lockForUpdate()->findOrFail($destination->id) : new Destination;
            if ($destination) {
                BusinessAccess::authorizeCatalogChange($request, $place->id);
                $this->ensureEditable($place);
                abort_unless($this->version($place) === $data['version'], 409, 'Draft changed. Reload before editing.');
                if ($place->hasUsableCoordinates() && $place->address_line !== $data['address_line']) {
                    throw ValidationException::withMessages(['address_line' => 'Review the existing map pin before changing this address.']);
                }
            }
            $matches = Destination::where('city_id', $city->id)->where('is_sample_data', false)
                ->whereRaw('lower(trim(official_name)) = ?', [mb_strtolower($data['official_name'])]);
            if ($destination) {
                $matches->whereKeyNot($place->id);
            }
            if ($matches->exists()) {
                throw ValidationException::withMessages(['official_name' => 'Review the existing listing or include the specific branch name.']);
            }
            $previousCategory = $place->primary_category_id;
            if (! $destination) {
                $place->slug = substr(Str::slug($data['official_name']), 0, 160).'-'.Str::lower(Str::random(10));
                $place->city_id = $city->id;
                $place->publication_status = 'draft';
                $place->operating_status = 'unconfirmed';
            }
            $place->fill(collect($data)->only(['official_name', 'address_line', 'primary_category_id', 'summary'])->all());
            $place->verification_status = 'unverified';
            $changed = array_keys($place->getDirty());
            $place->save();
            if ($place->publication_status === 'draft' && $changed) {
                FirebasePush::staff(true);
            }
            if ($previousCategory && $previousCategory !== $place->primary_category_id) {
                $place->categories()->detach($previousCategory);
            }
            $place->categories()->syncWithoutDetaching([$place->primary_category_id]);
            DB::table('verification_records')->insert([
                'destination_id' => $place->id, 'reviewer_id' => $request->user()->id,
                'status' => 'needs_update', 'evidence_notes' => $data['evidence'],
                'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $audit->log($destination ? 'draft.updated' : 'draft.created', Destination::class, $place->id, ['fields' => $changed], $request);

            return $place->id;
        });

        return redirect(route('admin.queue').'#review-'.$id)->with('status', 'Draft saved for review.');
    }

    private function ensureEditable(?Destination $place): void
    {
        abort_if($place && (! in_array($place->publication_status, ['draft', 'pending_review'], true)
            || $place->is_sample_data || $place->verification_status === 'disputed'), 409, 'Only undisputed catalog drafts can be edited.');
    }

    private function version(Destination $place): string
    {
        return hash('sha256', json_encode($place->getRawOriginal(), JSON_THROW_ON_ERROR));
    }
}
