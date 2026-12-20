<?php

declare(strict_types=1);

namespace App\Features\Profiles\Http\Requests;

use App\Features\Profiles\DTOs\ProfileListInput;
use Illuminate\Foundation\Http\FormRequest;

final class ListProfilesRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toData(): ProfileListInput
    {
        $q = $this->validated('q');

        return new ProfileListInput(is_string($q) && $q !== '' ? $q : null, $this->integer('page', 1));
    }
}
