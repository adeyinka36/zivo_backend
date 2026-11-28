<?php

namespace App\Http\Requests\Media;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class MarkAsWatchedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
