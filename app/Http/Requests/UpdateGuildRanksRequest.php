<?php

namespace App\Http\Requests;

use App\Support\Guilds;
use Illuminate\Foundation\Http\FormRequest;

/** Nomes dos ranks da guilda (names[id] => nome). A permissão é checada no controller (GuildPolicy). */
class UpdateGuildRanksRequest extends FormRequest
{
    protected $errorBag = 'ranks';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'names' => ['required', 'array'],
            'names.*' => ['required', 'string', 'max:'.Guilds::RANK_NAME_MAX, 'regex:/^[A-Za-z0-9 -]+$/', 'distinct:ignore_case'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'names.*.regex' => 'Use only letters without accent, numbers, spaces and hyphen in rank names.',
            'names.*.distinct' => 'Two rank can\'t have the same name.',
        ];
    }
}
