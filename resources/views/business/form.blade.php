@extends('layouts.app')
@section('title', __('business.'.$kind))
@section('content')
<div class="mx-auto max-w-3xl space-y-5 px-5 py-8">
    <a href="{{ route('business.index') }}" class="text-forest underline">{{ __('business.title') }}</a>
    <h1 class="font-serif text-3xl">{{ __('business.'.$kind) }}</h1>
    @if($place)<p>{{ $place->official_name }} · {{ $place->address_line }}</p>@endif
    @if($errors->any())<ul class="text-red-800" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="post" enctype="multipart/form-data" action="{{ route('business.submit') }}" class="space-y-6 [&_fieldset]:min-w-0 [&_legend]:mb-3 [&_legend]:font-semibold [&_label]:block">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        @if($place)<input type="hidden" name="destination_id" value="{{ $place->id }}">@endif
        @php($input='block min-h-11 w-full rounded border border-border-strong bg-surface px-3 py-2')
        @if($kind==='revision')<input type="hidden" name="version" value="{{ $version }}">@endif
        @if($kind!=='claim')
            <label>{{ __('business.official_name') }}<input required name="official_name" class="{{ $input }}" value="{{ old('official_name',$initial['official_name']??'') }}"></label>
            <label>{{ __('business.category') }}<select class="{{ $input }}" name="primary_category_id" required>
                <option value="">—</option>
                @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('primary_category_id',$initial['primary_category_id']??null)==$category->id)>{{ $category->name }}</option>@endforeach
            </select></label>
            <p class="text-sm text-ink-muted">{{ __('business.types') }}</p>
            <label>{{ __('business.description') }}<textarea rows="4" name="description" class="{{ $input }}" required>{{ old('description',$initial['description']??'') }}</textarea></label>
            <label>{{ __('business.address_line') }}<input required name="address_line" class="{{ $input }}" value="{{ old('address_line',$initial['address_line']??'') }}"></label>
            <p class="text-sm">{{ __('business.scope') }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach(['latitude'=>'text','longitude'=>'text','contact_phone'=>'tel','contact_email'=>'email','official_website_url'=>'url','social'=>'url'] as $field=>$type)
                    <label>{{ __('business.'.$field) }}<input class="{{ $input }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field,$initial[$field]??'') }}"></label>
                @endforeach
            </div>
            <label>{{ __('business.services') }}<textarea class="{{ $input }}" name="services">{{ old('services',$initial['services']??'') }}</textarea></label>
            <fieldset>
                <legend>{{ __('business.amenities') }}</legend>
                @if($place)<label class="mb-2"><input type="checkbox" name="replace_amenities" value="1" @checked(old('replace_amenities',$initial['replace_amenities']??false))> {{ __('business.replace') }}</label>@endif
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach($amenities as $item)
                        <label><input type="checkbox" name="amenities[]" value="{{ $item->id }}" @checked(in_array($item->id,(array)old('amenities',$initial['amenities']??[])))> {{ $item->name }}</label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend>{{ __('business.hours') }}</legend>
                <p class="mb-3 text-sm">{{ __('business.hours_help') }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach(explode(',',__('business.days')) as $i=>$day)
                        <label>{{ $day }}<input class="{{ $input }}" name="hours[{{ $i }}]" placeholder="09:00-17:00" value="{{ old('hours.'.$i,$initial['hours'][$i]??'') }}"></label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend>{{ __('business.pricing') }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach(['price_min','price_max','rate_label'] as $key)
                        <label>{{ __('business.'.$key) }}<input class="{{ $input }}" name="{{ $key }}" value="{{ old($key,$initial[$key]??'') }}"></label>
                    @endforeach
                    <label>{{ __('business.unit') }}<select class="{{ $input }}" name="unit">
                        <option value="">—</option>
                        @foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('unit',$initial['unit']??null)==$unit->id)>{{ $unit->label }}</option>@endforeach
                    </select></label>
                </div>
            </fieldset>
            <fieldset class="space-y-3">
                <legend>{{ __('business.photo') }}</legend>
                <label>{{ __('business.photo') }}<input type="file" class="block w-full" name="photo" accept="image/png,image/jpeg"></label>
                <label>{{ __('business.caption') }}<input name="caption" class="{{ $input }}" value="{{ old('caption',$initial['caption']??'') }}"></label>
                <label><input type="checkbox" name="rights" value="1"> {{ __('business.rights') }}</label>
                @if(count($photos))
                    <label>{{ __('business.remove') }}<select class="{{ $input }}" name="remove_photo"><option value="">—</option>
                        @foreach($photos as $photo)<option value="{{ $photo->id }}">{{ json_decode($photo->proposal)->caption ?? $photo->id }}</option>@endforeach
                    </select></label>
                @endif
            </fieldset>
        @endif
        @if($kind!=='revision')
            <label class="font-semibold">{{ __('business.proof') }}<input class="mt-2 block w-full" type="file" required accept="image/png,image/jpeg" name="proof"></label>
            <p class="text-sm">{{ __('business.proof_help') }}</p>
        @endif
        <p class="text-sm text-ink-muted" role="status" id="upload-help" tabindex="-1">{{ __('business.invalid_image') }}</p>
        <label><input type="checkbox" name="declaration" required value="1"> {{ __('business.confirm') }}</label>
        <button class="min-h-11 rounded bg-forest px-6 text-white">{{ __('business.submit') }}</button>
    </form>
    <x-email-notice />
</div>
<script>
const help = document.getElementById('upload-help');
let converting = 0;
for (const input of help.closest('form').querySelectorAll('[type=file]')) {
    input.addEventListener('change', async () => {
        const file = input.files[0];
        if (!file) return;
        help.setAttribute('role','status');
        help.classList.remove('text-red-800');
        converting++;
        input.form.querySelector('button').disabled = true;
        let image;
        try {
            if (!['image/jpeg','image/png'].includes(file.type) || file.size > 10000000) throw Error();
            image = await createImageBitmap(file);
            const canvas = document.createElement('canvas');
            let scale = Math.min(1, 1750 / Math.max(image.width,image.height));
            let blob;
            do {
                canvas.width = Math.max(1, Math.round(image.width * scale));
                canvas.height = Math.max(1, Math.round(image.height * scale));
                canvas.getContext('2d').drawImage(image,0,0,canvas.width,canvas.height);
                blob = await new Promise(resolve => canvas.toBlob(resolve,'image/png'));
                scale *= .8;
            } while (blob && blob.size > 850000 && canvas.width > 120);
            if (!blob || blob.size > 900000) throw Error();
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob],input.name+'.png',{type:'image/png'}));
            if(input.files[0]===file) input.files = transfer.files;
        } catch {
            if (input.files[0] !== file) return;
            input.value = '';
            help.setAttribute('role','alert');
            help.classList.add('text-red-800');
            help.focus();
        } finally {
            image?.close();
            converting--;
            input.form.querySelector('button').disabled = converting > 0;
        }
    });
}
</script>
@endsection
