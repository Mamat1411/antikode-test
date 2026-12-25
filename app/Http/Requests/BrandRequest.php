<?php

namespace App\Http\Requests;

use App\Models\Brand;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class BrandRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH']);

        return [
            'name' => [
                'bail',
                $isUpdate ? 'sometimes' : 'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) {
                    $isTaken = Brand::query()
                        ->whereRaw('lower(name) = ?', [Str::lower($value)])
                        ->when($this->route('brand'), fn ($query, $id) => $query->whereKeyNot($id))
                        ->exists();

                    if ($isTaken) {
                        $fail('The name has already been taken.');
                    }
                },
            ],
        ];
    }
}
