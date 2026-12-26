@if (!empty($destination->category_attributes['services']))
    <p class="my-3 break-words"><strong>{{ __('business.services') }}</strong> · {{ $destination->category_attributes['services'] }}</p>
@endif
@if (!empty($destination->category_attributes['social']) && str_starts_with($destination->category_attributes['social'],'https://'))
    <a class="text-forest underline" href="{{ $destination->category_attributes['social'] }}" rel="noopener noreferrer nofollow">{{ __('business.social') }}</a>
@endif
@if ($businessPhotos->isNotEmpty())
    <div class="my-4 flex flex-wrap gap-3">
        @foreach ($businessPhotos as $image)
            <img class="max-h-72 max-w-full rounded-lg object-contain" loading="lazy" src="{{ route('business.photo',$image->id) }}" alt="{{ json_decode($image->proposal)->caption ?? $destination->official_name }}">
        @endforeach
    </div>
@endif
