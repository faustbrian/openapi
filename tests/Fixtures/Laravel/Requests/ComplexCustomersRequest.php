<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ComplexCustomersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'uuid'],
            'status' => ['nullable', 'in:active,inactive'],
            'filter.token_id' => ['required', 'integer'],
            'filters' => ['array'],
            'filters.*.name' => ['required', 'string', 'max:20'],
            'filters.*.score' => ['numeric', 'min:1', 'max:10'],
            'email' => ['email'],
            'website' => ['url'],
            'published_at' => ['date'],
            'user_id' => $this->route('user'),
        ];
    }
}
