<?php

namespace App\Http\Requests;

use App\Models\UserSkillListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExchangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('requestExchange', $this->route('listing'));
    }

    public function rules(): array
    {
        return [
            'offered_skill_id' => [
                'required',
                'integer',
                Rule::exists('user_skill_listings', 'skill_id')
                    ->where('user_id', $this->user()->id)
                    ->where('listing_type', UserSkillListing::TYPE_OFFER),
            ],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
