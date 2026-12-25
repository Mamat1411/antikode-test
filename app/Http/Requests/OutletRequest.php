<?php

namespace App\Http\Requests;

use App\Models\Outlet;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class OutletRequest extends FormRequest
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
        return [
            'brand_id' => ['required', 'uuid', 'exists:brands,id'],
            'name' => [
                'bail',
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) {
                    $brandId = $this->input('brand_id');

                    if (! Str::isUuid($brandId)) {
                        return;
                    }

                    $isTaken = Outlet::query()
                        ->where('brand_id', $brandId)
                        ->whereRaw('lower(name) = ?', [Str::lower($value)])
                        ->when($this->route('outlet'), fn ($query, $id) => $query->whereKeyNot($id))
                        ->exists();

                    if ($isTaken) {
                        $fail('The name has already been taken.');
                    }
                },
            ],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ];
    }
}
