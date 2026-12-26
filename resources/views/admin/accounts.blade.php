@extends('layouts.admin')
@section('title','Accounts')
@section('content')
<h1 class="text-2xl font-semibold">Tourist and owner accounts</h1>
<p class="mt-2 text-sm">Suspension blocks all sign-ins. Use Business review to restrict only listing management. Staff accounts are excluded.</p>
<form method="get" class="my-5 flex flex-wrap items-end gap-3 [&_input]:min-h-11 [&_select]:min-h-11">
<label>Name or email<input type="search" name="q" value="{{ $q }}" class="block rounded border px-3"></label>
@foreach(['role'=>['traveler'=>'Tourist','business_owner'=>'Business owner'],'state'=>['active'=>'Active','suspended'=>'Suspended']] as $field=>$options)
<label>{{ ucfirst($field) }}<select class="block rounded border px-3" name="{{ $field }}"><option value="">All</option>
@foreach($options as $key=>$label)<option value="{{ $key }}" @selected(request($field)===$key)>{{ $label }}</option>@endforeach
</select></label>
@endforeach
<button class="min-h-11 rounded bg-forest px-4 text-white">Filter accounts</button>
</form>
@forelse($users as $person)
<article class="border-t border-border-subtle py-4 break-words">
<h2 class="font-semibold">{{ $person->name }} · {{ $person->owner_role ? 'Business owner' : 'Tourist' }}</h2>
<p>{{ $person->email }} · {{ $person->email_verified_at ? 'Verified email' : 'Unverified email' }}</p>
<p class="text-sm">{{ $person->suspended_at ? 'Suspended' : 'Active' }} · {{ $person->session_count }} active database sessions</p>
<details><summary class="cursor-pointer py-3 text-forest underline">Manage {{ $person->name }}</summary>
<form method="post" class="flex flex-wrap items-end gap-3" action="{{ route('admin.accounts.control',$person->id) }}" data-confirm="Apply this change and sign this account out on every device?">
@csrf
<label>Action<select name="action" required class="block min-h-11 rounded border px-2"><option value="">Choose action</option>
<option value="revoke">End sessions</option>
<option value="{{ $person->suspended_at?'reactivate':'suspend' }}">{{ $person->suspended_at?'Reactivate':'Suspend' }}</option></select></label>
<label>Reason for audit log<input required maxlength="400" name="reason" class="block min-h-11 rounded border px-2"></label>
<button class="min-h-11 rounded bg-forest px-4 text-white">Apply change</button>
</form></details>
</article>
@empty<p>No matching accounts.</p>@endforelse
{{ $users->links() }}
@endsection
