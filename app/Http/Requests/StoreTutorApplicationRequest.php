<?php

namespace App\Http\Requests;

use App\Models\TutorApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Candidatura a tutor: um personagem da própria conta com o level mínimo e conta com a idade mínima. */
class StoreTutorApplicationRequest extends FormRequest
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
            'character_name' => ['required', 'string', Rule::exists('canary.players', 'name')
                ->where('account_id', $this->user()->id)->where('deletion', 0)->where(fn ($q) => $q->where('level', '>=', TutorApplication::MIN_LEVEL))],
            'hours_per_week' => ['required', 'integer', 'between:1,80'],
            'languages' => ['required', 'string', 'max:100'],
            'experience' => ['required', 'string', 'min:30', 'max:2000'],
            'motivation' => ['required', 'string', 'min:30', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['character_name.exists' => 'Choose a character of yours with level '.TutorApplication::MIN_LEVEL.' or more.'];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $creation = (int) $this->user()->creation;
            if ($creation > now()->subDays(TutorApplication::MIN_ACCOUNT_DAYS)->timestamp) {
                $validator->errors()->add('character_name', 'The account must have at least '.TutorApplication::MIN_ACCOUNT_DAYS.' days to apply.');
            }
            $existing = TutorApplication::where('account_id', $this->user()->id)->value('status');
            if ($existing && $existing !== 'rejected') {
                $validator->errors()->add('character_name', 'You already have an application '.($existing === 'approved' ? 'aprovada' : 'under analysis').'.');
            }
        }];
    }
}
