<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Models\SiteNotice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Criar ou editar um aviso do topo do site. */
class SaveSiteNoticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(StaffPermission::NewsManage->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:5', 'max:300'],
            'type' => ['required', Rule::in(array_keys(SiteNotice::TYPES))],
            // Link do próprio site (/news/12) ou endereço completo http(s); nada de javascript: e afins.
            'link_url' => ['nullable', 'string', 'max:255', 'regex:#^(https?://[^\s]+|/[^\s/][^\s]*|/)$#i'],
            'link_label' => ['nullable', 'required_with:link_url', 'string', 'max:40'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', $this->filled('starts_at') ? 'after:starts_at' : 'after:now'],
            'dismissible' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'link_url.regex' => 'Use a site link (starting with /) or a complete address beginning with https://.',
            'link_label.required_with' => 'Write the link text (e.g. "Find out more").',
            'ends_at.after' => 'The end must be after the beginning (and cannot have passed yet).',
        ];
    }

    /**
     * Valores prontos para gravar: início vazio = agora; fim vazio = até alguém encerrar.
     *
     * @return array<string, mixed>
     */
    public function noticeData(): array
    {
        return [
            'message' => trim((string) $this->input('message')),
            'type' => $this->input('type'),
            'link_url' => $this->input('link_url') ?: null,
            'link_label' => $this->filled('link_url') ? $this->input('link_label') : null,
            'starts_at' => $this->date('starts_at') ?? now(),
            'ends_at' => $this->date('ends_at'),
            'dismissible' => $this->boolean('dismissible'),
        ];
    }
}
