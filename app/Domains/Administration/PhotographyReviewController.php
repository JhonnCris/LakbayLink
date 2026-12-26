<?php

namespace App\Domains\Administration;

use App\Domains\Destinations\Models\Destination;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PhotographyReviewController extends Controller
{
    public function index(): View
    {
        $photos = $this->candidates();
        $history = DB::table('audit_logs')->whereIn('entity_type', array_keys($photos))
            ->orderByDesc('id')->get()->groupBy('entity_type');

        $missing = Destination::published()
            ->where('is_sample_data', false)
            ->whereDoesntHave('media', fn ($query) => $query->where('is_illustrative', false)->whereNotNull('media_license_id'))
            ->whereNotIn('id', DB::table('business_requests')->where('status', 'approved')->whereNotNull('destination_id')->whereNotNull('photo')->select('destination_id'))
            ->orderBy('official_name')->paginate(20, ['official_name', 'slug', 'address_line']);

        $reviewNotes = json_decode((string) file_get_contents(resource_path('photo-review.json')), true, flags: JSON_THROW_ON_ERROR);

        return view('admin.photography', compact('photos', 'history', 'missing', 'reviewNotes'));
    }

    public function review(Request $request, string $key, AuditLogger $audit): RedirectResponse
    {
        $photo = $this->candidates()[$key] ?? null;
        abort_unless($photo, 409, 'Candidate changed. Reload the manifest.');
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'reason' => ['required', 'string', 'max:1000'],
            'rights' => ['accepted_if:decision,approve'],
            'revision' => ['required', 'integer', 'min:0'],
        ]);
        DB::transaction(function () use ($key, $photo, $data, $request, $audit): void {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::selectOne("select pg_advisory_xact_lock(hashtext('photography'), hashtext(?))", [$key]);
            }
            $revision = DB::table('audit_logs')->where('entity_type', $key)->max('id');
            abort_if((int) $revision !== (int) $data['revision'], 409, 'Review changed. Reload before deciding.');
            $audit->log('photography.'.$data['decision'], $key, null, [
                'candidate' => $photo, 'reason' => $data['reason'],
                'rights_checked' => $request->boolean('rights'),
            ], $request);
        });

        return redirect()->route('admin.photos')->with('status', 'Decision recorded. Public images remain unchanged.');
    }

    private function candidates(): array
    {
        $photos = [];
        foreach (['lakbaylink_master_research.json' => 'media_manifest', 'lakbaylink_research_batch09.json' => 'records'] as $file => $field) {
            $path = base_path('research/'.$file);
            if (! is_file($path)) {
                continue;
            }
            $manifest = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            foreach ($manifest[$field] ?? [] as $photo) {
                foreach (['target', 'author', 'license', 'source_url', 'license_url', 'scope'] as $required) {
                    if (! is_string($photo[$required] ?? null) || trim($photo[$required]) === '') {
                        continue 2;
                    }
                }
                if (! preg_match('~^https://commons\.wikimedia\.org/wiki/File:[^\s]+$~i', $photo['source_url'])
                    || ! preg_match('~^https://creativecommons\.org/(licenses|publicdomain)/[^\s]+$~i', $photo['license_url'])
                    || ! in_array($photo['scope'], ['destination', 'collection'], true)) {
                    continue;
                }
                $photos['photo-'.hash('sha256', json_encode($photo, JSON_THROW_ON_ERROR))] = $photo;
            }
        }

        return $photos;
    }
}
