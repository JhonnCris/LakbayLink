<?php

namespace App\Domains\Administration;

use App\Console\Commands\ImportResearchBatchCommand;
use App\Domains\Destinations\ResearchCity;
use App\Domains\Shared\Security\SafeUrlValidator;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResearchImportController extends Controller
{
    public function index(): View
    {
        return view('admin.research-import');
    }

    public function preview(Request $request, ImportResearchBatchCommand $importer, SafeUrlValidator $urls): View
    {
        $request->session()->forget('draft_preview');
        $request->validate(['dataset' => ['required', 'file', 'extensions:json', 'max:256']]);
        $input = json_decode($request->file('dataset')->get(), true, 16);
        $data = Validator::make(is_array($input) ? $input : [], [
            'schema_version' => ['required', 'string', 'in:2.0'],
            'records' => ['required', 'array', 'list', 'max:100'],
        ])->validate();
        $rows = [];
        foreach ($data['records'] as $index => $row) {
            $row = is_array($row) ? Arr::only($row, ['name', 'category', 'address', 'city', 'sources']) : [];
            $fields = Validator::make($row, [
                'name' => ['required', 'string', 'max:180', 'regex:/[\p{L}\p{N}]/u'],
                'category' => ['required', 'string', 'max:100', 'exists:destination_categories,slug,is_active,1'],
                'address' => ['required', 'string', 'max:255'],
                'sources' => ['required', 'array', 'list', 'max:5'],
                'sources.*' => ['required', 'string', 'url:http,https', 'max:255'],
            ]);
            if ($fields->fails() || str_contains(json_encode($row), '\u0000')
                || ! ($city = ResearchCity::fromAddress($row['address'])) || ($row['city'] ?? $city) !== $city
                || ! collect($row['sources'])->every(fn ($url) => $urls->isAllowed($url))) {
                throw ValidationException::withMessages(['dataset' => 'Check record '.($index + 1).' for invalid fields, city or source URLs.']);
            }
            $rows[] = Arr::except($row, ['city']);
        }
        $report = $importer->reviewDrafts($rows, true);
        $token = Str::random(40);
        if ($report['inserted'] && ! $report['invalid_records']) {
            $request->session()->put('draft_preview', [
                'owner' => $request->user()->id, 'token' => $token, 'rows' => $rows,
                'expires' => now()->addMinutes(10)->timestamp,
            ]);
        }

        return view('admin.research-import', compact('report', 'token', 'rows'));
    }

    public function confirm(Request $request, ImportResearchBatchCommand $importer, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['token' => ['required', 'string'], 'confirm' => ['accepted']]);
        $preview = $request->session()->get('draft_preview');
        abort_unless($preview && $preview['owner'] === $request->user()->id
            && $preview['expires'] > now()->timestamp && hash_equals($preview['token'], $request->input('token')), 409, 'Preview expired. Upload again.');

        try {
            $report = DB::transaction(function () use ($preview, $importer, $audit, $request) {
                $report = $importer->reviewDrafts($preview['rows'], false);
                if ($report['invalid_records']) {
                    throw new \DomainException('Catalog changed. Preview again.');
                }
                $audit->log('research.imported', 'dataset', null, Arr::only($report, ['processed', 'inserted', 'duplicates_prevented']), $request);

                return $report;
            });
        } catch (\DomainException $error) {
            abort(409, $error->getMessage());
        }
        $request->session()->forget('draft_preview');

        return redirect()->route('admin.research')->with('status', "New drafts created: {$report['inserted']}. Existing matches skipped: {$report['duplicates_prevented']}.");
    }
}
