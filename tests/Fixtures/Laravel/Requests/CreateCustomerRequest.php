<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CreateCustomerRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'is_active' => ['boolean'],
            'tags' => ['array'],
            'tags.*' => ['string'],
        ];
    }
}
