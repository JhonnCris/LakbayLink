<?php

namespace App\Http\Requests;

use App\Domains\Destinations\ResearchCity;
use App\Domains\Shared\Security\SafeUrlValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class BusinessSubmissionRequest extends FormRequest
{
    public function rules(): array
    {
        $base = [
            'kind' => ['required', 'in:new,claim,revision'],
            'destination_id' => ['required_unless:kind,new', 'prohibited_if:kind,new', 'nullable', 'integer', 'min:1'],
            'version' => ['required_if:kind,revision', 'nullable', 'string', 'size:64'],
            'proof' => ['required_unless:kind,revision', 'prohibited_if:kind,revision', 'nullable', 'file', 'mimetypes:image/png', 'extensions:png', 'max:900'],
            'declaration' => ['accepted'],
        ];
        if ($this->input('kind') === 'claim') {
            return $base + ['photo' => ['prohibited']];
        }

        return $base + [
            'official_name' => ['required', 'string', 'max:180', 'regex:/[\pL\pN]/u'],
            'primary_category_id' => ['required', 'integer', 'exists:destination_categories,id,is_active,1'],
            'address_line' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'contact_phone' => ['nullable', 'string', 'max:64', 'regex:/^[0-9 +().-]+$/'],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'official_website_url' => ['nullable', 'url:https', 'max:500'],
            'social' => ['nullable', 'url:https', 'max:500'],
            'services' => ['nullable', 'string', 'max:700'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90', 'decimal:0,6'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180', 'decimal:0,6'],
            'amenities' => ['nullable', 'array', 'max:80'],
            'amenities.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'replace_amenities' => ['sometimes', 'accepted'],
            'price_min' => ['nullable', 'required_with:price_max', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'price_max' => ['nullable', 'numeric', 'decimal:0,2', 'gte:price_min', 'max:99999999.99'],
            'unit' => ['nullable', 'required_with:price_min', 'integer', 'exists:price_units,id'],
            'rate_label' => ['nullable', 'required_with:price_min', 'string', 'max:120'],
            'hours' => ['nullable', 'array:0,1,2,3,4,5,6'],
            'hours.*' => ['nullable', 'string', 'regex:/^(closed|24h|([01][0-9]|2[0-3]):[0-5][0-9]-([01][0-9]|2[0-3]):[0-5][0-9])$/'],
            'photo' => ['nullable', 'file', 'mimetypes:image/png', 'extensions:png', 'max:900'],
            'caption' => ['nullable', 'required_with:photo', 'string', 'max:150'],
            'rights' => ['sometimes', 'accepted'],
            'remove_photo' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function proposal(): array
    {
        if ($this->input('kind') === 'claim') {
            return [];
        }
        $payload = $this->safe()->except(['kind', 'destination_id', 'version', 'proof', 'photo', 'declaration', 'rights']);
        if (! ResearchCity::fromAddress($payload['address_line'])) {
            throw ValidationException::withMessages(['address_line' => __('business.scope')]);
        }
        foreach (['social', 'official_website_url'] as $field) {
            if (! empty($payload[$field]) && ! app(SafeUrlValidator::class)->isAllowed($payload[$field])) {
                throw ValidationException::withMessages([$field => __('business.invalid_url')]);
            }
        }
        foreach ($payload['hours'] ?? [] as $range) {
            if ($range && str_contains($range, '-') && substr($range, 0, 5) >= substr($range, 6)) {
                throw ValidationException::withMessages(['hours' => __('business.hours_help')]);
            }
        }
        if ($this->hasFile('photo') && ! $this->boolean('rights')) {
            throw ValidationException::withMessages(['photo' => __('business.rights')]);
        }

        return $payload;
    }
}
