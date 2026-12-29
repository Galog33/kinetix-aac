<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TwitchPartnerApplication extends Model
{
    public const STATUSES = ['pending' => 'In analysis', 'approved' => 'Approved', 'rejected' => 'Denied'];

    /** Mensagens prontas que a equipe pode mandar ao streamer (sugestões do campo Mensagem). */
    public const NOTES = [
        'Welcome to the partner program!',
        'Remember to keep the webcam in your lives.',
        'Refused: Lives need to have webcam.',
        'Denied: Lives must be exclusively from the server.',
        'Refused: no recent lives on the channel. You can sign up again later.',
        'Closed partnership: program rules are not being followed.',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'decided_by');
    }

    public function statusVariant(): string
    {
        return ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$this->status] ?? 'neutral';
    }
}
