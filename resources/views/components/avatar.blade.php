@php($person = auth()->user())
<span aria-hidden="true" class="ll-avatar">
    @if($person->founder_portrait)
        <img src="{{ asset('images/founder.webp') }}" alt="">
    @else
        {{ collect(preg_split('/\s+/u', trim($person->name)))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->join('') ?: '•' }}
    @endif
</span>
