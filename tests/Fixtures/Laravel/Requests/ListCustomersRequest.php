<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListCustomersRequest extends FormRequest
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
        return [];
    }
}
