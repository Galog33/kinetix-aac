<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountConnection extends Model
{
    public const PROVIDERS = ['google' => 'Google Account', 'discord' => 'Discord Account', 'twitch' => 'Twitch Account'];

    protected $guarded = [];

    public static function configured(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id")) && filled(config("services.{$provider}.client_secret"));
    }
}
