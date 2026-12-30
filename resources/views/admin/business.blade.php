@extends('layouts.admin')
@section('title','Business review')
@section('content')
<div class="space-y-8 break-words [&_select]:min-h-11 [&_select]:max-w-full [&_select]:rounded [&_select]:border [&_select]:p-2 [&_input]:max-w-full [&_button]:min-h-11 [&_button]:rounded [&_button]:bg-forest [&_button]:px-4 [&_button]:text-white">
    <h1 class="text-2xl font-semibold">Business review</h1>
    <form method="get" class="flex flex-wrap items-end gap-3">
        <label>Owner or establishment<input name="q" class="block min-h-11 w-full rounded border px-3" value="{{ $q }}"></label>
        @foreach(['kind'=>['new','claim','revision'],'status'=>['pending','disputed','changes_requested','rejected','approved','expired']] as $key=>$options)
            <label>Request {{ $key }}<select name="{{ $key }}" class="block">
                <option value="">All</option>
                @foreach($options as $option)<option value="{{ $option }}" @selected(request($key)===$option)>{{ str_replace('_',' ',$option) }}</option>@endforeach
            </select></label>
        @endforeach
        <button>Filter</button>
    </form>
    <section>
        <h2 class="text-xl font-semibold">Submissions</h2>
        <p class="text-sm">Compare the catalog and the duplicate queue. Check branch identity, current operation, evidence and any proposed changes. Resolve other claims before approval. Never copy private documents into feedback.</p>
        <a href="{{ route('admin.catalog') }}" class="underline">Search catalog</a>
        @forelse($requests as $row)
            @php($data=json_decode($row->proposal,true))
            <article class="space-y-3 border-b border-border-subtle py-5">
                <h3 class="font-semibold">#{{ $row->id }} · {{ $row->kind }} · {{ $data['official_name']??$row->official_name }} · {{ str_replace('_',' ',$row->status) }}</h3>
                <p>{{ $row->created_at }} · {{ $row->name }} · {{ $row->email }} · {{ $row->business_contact }}</p>
                @if($row->destination_id)
                    <p>Existing listing #{{ $row->destination_id }} · {{ $row->official_name }} · {{ $row->address_line }} · Manager {{ $row->incumbent??'unassigned' }}</p>
                @endif
                @if($row->feedback)<p>Feedback · {{ $row->feedback }}</p>@endif
                <dl class="grid gap-2 text-sm sm:grid-cols-[10rem_1fr]">
                @foreach($data as $field=>$value)
                    @continue($value===null || $value===[])
                    <dt class="font-medium">{{ str_replace('_',' ',$field) }}</dt>
                    <dd class="min-w-0 break-words">
                        @switch($field)
                            @case('primary_category_id') {{ $categories[$value]??'Missing category' }} @break
                            @case('unit') {{ $units[$value]??'Missing unit' }} @break
                            @case('amenities') {{ $amenities->only($value)->implode(', ') }} @break
                            @case('hours')
                                @foreach($value as $day=>$range)
                                    @if($range){{ explode(',',__('business.days'))[$day] }} {{ $range }}<br>@endif
                                @endforeach
                                @break
                            @default {{ is_array($value)?json_encode($value):$value }}
                        @endswitch
                    </dd>
                @endforeach
                </dl>
                @if(in_array($row->status,['pending','disputed']) && $row->user_id!==auth()->id())
                    @foreach(['proof'=>'Private ownership evidence','photo'=>'Proposed photo'] as $type=>$label)
                        @if($row->{'has_'.$type})
                            <a class="mr-4 inline-block py-2 text-forest underline" rel="noopener noreferrer" target="_blank" href="{{ route('admin.business.evidence',[$row->id,$type]) }}">{{ $label }}</a>
                        @endif
                    @endforeach
                    <form data-confirm="Record this decision and notify the applicant?" class="space-y-3" action="{{ route('admin.business.decide',$row->id) }}" method="post">
                        @csrf
                        <label class="block">Feedback for applicant<textarea name="feedback" class="block w-full rounded border p-2" required maxlength="800"></textarea></label>
                        <label class="block"><input name="confirmed" value="1" type="checkbox"> I verified authority, eligibility and rights. Any proof is a permit or authorization letter with unrelated personal and financial details redacted.</label>
                        @if($row->kind==='claim' && $row->incumbent)
                            <label class="block"><input type="checkbox" name="transfer" value="1"> Resolve the dispute by transferring management from user #{{ $row->incumbent }} to #{{ $row->user_id }} and cancel outstanding edits.</label>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            <label>Decision <select name="decision" required>
                                <option value="">Select</option>
                                @if(!$row->business_suspended_at && !$row->suspended_at)<option value="approve">Approve {{ $row->kind==='new'?'and publish':'' }}</option>@endif
                                <option value="reject">Reject</option><option value="revise">Request revisions</option><option value="dispute">Flag dispute</option>
                            </select></label>
                            <button>Record decision</button>
                        </div>
                    </form>
                @endif
            </article>
        @empty
            <p>No matching submissions.</p>
        @endforelse
        {{ $requests->links() }}
    </section>
    @foreach(['account'=>$owners,'listing'=>$managed] as $target=>$items)
        <section>
            <h2 class="text-xl font-semibold">{{ $target==='account'?'Owner accounts':'Managed establishments' }}</h2>
            @foreach($items as $item)
                <form data-confirm="Apply this account or listing change?" action="{{ route('admin.business.control',[$target,$item->destination_id??$item->id]) }}" method="post" class="space-y-2 border-b py-4">
                    @csrf
                    @if($target==='account')
                        <h3>{{ $item->name }} · {{ $item->email }} · {{ $item->business_suspended_at?'Suspended':'Active' }}</h3>
                    @else
                        <h3>{{ $item->official_name }} · {{ $item->email }} · {{ $item->status }} · {{ $item->publication_status }}</h3>
                        <input type="hidden" name="revision" value="{{ $item->revision }}">
                    @endif
                    <div class="flex flex-wrap items-end gap-3">
                        <label>Action<select name="action" required class="block"><option value="">Select</option>
                            <option value="suspend">Suspend management</option><option value="restore">Restore management</option>
                            @if($target==='listing')<option value="revoke">Revoke ownership</option><option value="unpublish">Archive listing</option>@endif
                        </select></label>
                        <label>Reason<input class="block min-h-11 w-full rounded border px-3" required maxlength="400" name="reason"></label>
                        <button>Apply</button>
                    </div>
                </form>
            @endforeach
            {{ $items->links() }}
        </section>
    @endforeach
    <section>
        <h2 class="text-xl font-semibold">Business audit history</h2>
        @foreach($events as $event)
            <p class="border-b py-2 text-sm">{{ $event->created_at }} · User #{{ $event->actor_id }} · {{ $event->action }} · {{ $event->entity_type }} #{{ $event->entity_id }}</p>
        @endforeach
        {{ $events->links() }}
    </section>
</div>
@endsection
