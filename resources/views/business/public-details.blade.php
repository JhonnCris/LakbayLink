@if (!empty($destination->category_attributes['services']))
    <p class="my-3 break-words"><strong>{{ __('business.services') }}</strong> · {{ $destination->category_attributes['services'] }}</p>
@endif
@if (!empty($destination->category_attributes['social']) && str_starts_with($destination->category_attributes['social'],'https://'))
    <a class="text-forest underline" href="{{ $destination->category_attributes['social'] }}" rel="noopener noreferrer nofollow">{{ __('business.social') }}</a>
@endif
