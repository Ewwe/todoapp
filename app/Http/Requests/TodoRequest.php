<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use App\Models\Todo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TodoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $todo = $this->route('todo');

        if ($todo instanceof Todo) {
            return (bool) $this->user()?->can('update', $todo);
        }

        return (bool) $this->user()?->can('create', Todo::class);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $body = $this->input('body');

        $this->merge([
            'completed' => $this->boolean('completed'),
            'due_date' => $this->input('due_date') === '' ? null : $this->input('due_date'),
            'body' => is_string($body) && trim($body) === '' ? null : $body,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'priority' => ['required', Rule::enum(Priority::class)],
            'due_date' => ['nullable', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'completed' => ['required', 'boolean'],
        ];
    }
}
