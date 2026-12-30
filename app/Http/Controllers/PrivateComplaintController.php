<?php

namespace App\Http\Controllers;

use App\Domains\Administration\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PrivateComplaintController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->only('topic', 'details', 'reply'), [
            'topic' => ['required', 'string', 'in:privacy,photo'],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
            'reply' => ['nullable', 'string', 'max:254', 'email:rfc'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('info.report')->withFragment('private-report')->withErrors($validator);
        }

        $data = $validator->validated();
        $id = DB::table('private_complaints')->insertGetId([
            'topic' => $data['topic'],
            'payload' => Crypt::encryptString(json_encode([
                'details' => $data['details'],
                'reply' => $data['reply'] ?? null,
            ], JSON_THROW_ON_ERROR)),
            'created_at' => now(),
        ]);

        return redirect()->route('info.report')->with('status', __('privacy.received', ['id' => $id]));
    }

    public function index(Request $request, AuditLogger $audit): View
    {
        $reports = DB::table('private_complaints')->where('created_at', '>', now()->subDays(90))
            ->orderBy('id')->simplePaginate(10);

        foreach ($reports as $report) {
            $report->content = json_decode(Crypt::decryptString($report->payload), true, flags: JSON_THROW_ON_ERROR);
            $audit->log('complaint.viewed', 'private_complaint', $report->id, null, $request);
        }

        return view('admin.complaints', compact('reports'));
    }

    public function resolve(Request $request, int $id, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'outcome' => ['required', 'string', 'in:action_taken,no_action,duplicate'],
            'confirmed' => 'accepted',
        ]);

        DB::transaction(function () use ($request, $id, $data, $audit): void {
            $deleted = DB::table('private_complaints')->where('id', $id)
                ->where('created_at', '>', now()->subDays(90))->delete();
            abort_unless($deleted === 1, 404);
            $audit->log('complaint.'.$data['outcome'], 'private_complaint', $id, null, $request);
        });

        return redirect()->route('admin.complaints')->with('status', "Report #{$id} closed. Private details deleted.");
    }
}
