@extends('layouts.app')

@section('title', 'Manage Account')

@php
    $fmt = fn ($ts) => \Illuminate\Support\Carbon::createFromTimestamp($ts)->locale('en')->translatedFormat('M j, Y, H:i:s');
@endphp

@section('content')
    {{-- Informações Gerais --}}
    <x-panel title="General Information" icon="user">
        <x-status />
        <x-account.freeze-notice :freeze="$accountFreeze" />
        <x-account.requirements-notice :requirements="$pendingRequirements" />
        <x-back-link :href="route('account')" class="mb-3">Back to Account</x-back-link>

        <x-table variant="info">
            <tbody>
                <tr><th><x-icon name="mail" class="w-3 h-3" />Email Address</th>
                    <td class="flex items-center justify-between gap-2">{{ $account->email }}<a href="{{ route('account.email') }}" class="text-muted hover:text-link" title="Alterar E-mail" aria-label="Alterar E-mail"><x-icon name="square-pen" class="w-3.5 h-3.5" /></a></td>
                </tr>
                <tr><th><x-icon name="user" class="w-3 h-3" />Account Name</th><td>{{ $account->name }}</td></tr>
                <tr><th><x-icon name="cake" class="w-3 h-3" />Date of Birth</th><td>{{ $birthDate ?? '—' }}</td></tr>
                <tr><th><x-icon name="calendar" class="w-3 h-3" />Created</th><td>{{ $account->creation ? $fmt($account->creation) : '—' }}</td></tr>
                <tr><th><x-icon name="clock" class="w-3 h-3" />Last Login (Website)</th><td>{{ $lastWebLogin ? $fmt(\Illuminate\Support\Carbon::parse($lastWebLogin)->timestamp) : '—' }}</td></tr>
                <tr><th><x-icon name="crown" class="w-3 h-3" />Account Status</th>
                    <td>
                        {{ $vip['active'] ? 'VIP Account' : 'Free Account' }}
                        @if ($vip['active'] && $vip['ends_at']?->isFuture())<span class="text-muted">(up to {{ $fmt($vip['ends_at']->timestamp) }})</span>@endif
                    </td>
                </tr>
                <tr><th><x-icon name="coins" class="w-3 h-3" />Coins</th>
                    <td class="inline-flex flex-wrap items-center gap-1">
                        <strong class="text-coin"><x-number :value="$account->totalCoins()" /></strong><x-coin :transferable="false" />
                        <span class="text-[10px] text-muted">(Incluindo: <strong class="text-purple"><x-number :value="$account->coins_transferable" /></strong> <x-coin /> transferable)</span>
                    </td>
                </tr>
                <tr><th><x-icon name="star" class="w-3 h-3" />Loyalty Points</th><td><strong class="text-coin"><x-number :value="$loyalty" /></strong></td></tr>
                <tr><th><x-coin cosmetic class="mr-1.5" />Cosmetic Tokens</th>
                    <td>
                        <span class="inline-flex items-center gap-1"><strong class="text-purple"><x-number :value="$cosmeticTokens" /></strong><x-coin cosmetic /></span>
                        <span class="block text-[10px] text-muted">The tokens belong to each character and are obtained from the Reward Calendar.</span>
                    </td>
                </tr>
            </tbody>
        </x-table>

        <div class="mt-3 border-t border-line pt-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon name="star" class="w-3.5 h-3.5" />Account Badges</p>
                    <p class="text-[10px] text-muted">The following badges of the account are displayed if other players look for your character.</p>
                </div>
                <x-button variant="secondary" size="sm" icon="square-pen" :href="route('account.badges')">Edit</x-button>
            </div>
            @if ($badges)
                <div class="mt-2 flex flex-wrap gap-1.5">@foreach ($badges as $id)<x-badge variant="gold" soft pill icon="award">{{ \App\Support\AccountBadges::BADGES[$id][0] }}</x-badge>@endforeach</div>
            @else
                <p class="mt-1 text-[11px] text-muted">No badge unlocked yet.</p>
            @endif
        </div>

        <div class="mt-3 border-t border-line pt-3">
            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold"><x-icon name="shield" class="w-3.5 h-3.5" />Security</p>
            <div class="flex flex-wrap gap-1.5">
                <x-button variant="secondary" size="sm" icon="key-round" :href="route('account.password')">Change Password</x-button>
                <x-button variant="secondary" size="sm" icon="clock" :href="route('account.temp-password')">Temporary Password</x-button>
                <x-button variant="secondary" size="sm" icon="mail" :href="route('account.email')">Alterar E-mail</x-button>
                <x-button variant="secondary" size="sm" icon="shield" :href="route('account.sessions')">Active Sessions</x-button>
                <x-button variant="secondary" size="sm" icon="link" :href="route('account.connections')">Connected Accounts</x-button>
            </div>
        </div>
    </x-panel>

    {{-- Autenticação de dois fatores --}}
    @php
        $step = session('2fa_step');
        $secret = session('2fa_secret');
    @endphp
    <x-panel title="Two Factor Authentication" icon="shield" id="2fa">
        <x-alert error="twofa" class="mb-3 text-center" />
        @if (! $twofa && ($step === 'app_key' || ($step === 'app_qr' && $secret)))
            <x-steps :steps="['Recovery Key', 'Escanear o QR code', '2FA active']" :current="$step === 'app_key' ? 1 : 2" label="Steps to activate 2FA" class="mx-auto mb-4 max-w-md" />
        @endif

        @if ($twofa)
            <div class="mb-3 flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-full border border-success bg-surface text-success"><x-icon :name="$twofa === 'app' ? 'lock' : 'mail'" class="w-4 h-4" /></span>
                <div>
                    <p class="text-xs font-semibold text-success">2FA Activated</p>
                    <p class="text-[10px] text-muted">{{ $twofa === 'app' ? 'The login requests the authenticator app code.' : 'Log in asks for a code sent to '.$account->email.'.' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('account.2fa.disable') }}" class="tf-form">
                @csrf
                <p class="text-xs font-semibold">Disable 2FA</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <x-field name="password" id="tf-disable-password" type="password" required autocomplete="current-password" placeholder="Account password" aria-label="Account password" />
                    <x-field name="code" id="tf-disable-code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="text-center tracking-[.3em]" :placeholder="$twofa === 'app' ? 'App code' : 'Email code'" :aria-label="$twofa === 'app' ? 'App code' : 'Email code'" />
                </div>
                <div class="flex justify-center gap-2">
                    @if ($twofa === 'email')<x-button variant="secondary" size="sm" form="tf-disable-request">Send code</x-button>@endif
                    <x-button variant="danger" size="sm">Disable</x-button>
                </div>
            </form>
            @if ($twofa === 'email')<form id="tf-disable-request" method="POST" action="{{ route('account.2fa.disable.request') }}">@csrf</form>@endif

        @elseif ($step === 'app_key')
            @if ($hasRecoveryKey)
                <form method="POST" action="{{ route('account.2fa.app.key') }}" class="text-center" data-rk-form>
                    @csrf
                    <p class="mb-4 text-left text-xs">Enter your Recovery Key to configure two-factor authentication.</p>
                    <div class="mb-5 flex items-center justify-center gap-2 sm:gap-3">
                        @for ($i = 0; $i < 4; $i++)
                            @if ($i)<span class="text-muted">-</span>@endif
                            <x-code-input name="key[]" :digits="false" maxlength="5" :autofocus="! $i" placeholder="XXXXX" aria-label="Parte {{ $i + 1 }} da Recovery Key" />
                        @endfor
                    </div>
                    <div class="flex justify-center gap-2">
                        <x-button variant="secondary" form="tf-cancel">Cancel</x-button>
                        <x-button disabled data-rk-submit>Continue</x-button>
                    </div>
                </form>
            @else
                <div class="py-2 text-center text-xs">
                    <p class="mb-3">To use an authenticator app, the account needs a Recovery Key. It is with it that you recover the account if you lose your mobile phone.</p>
                    <div class="flex justify-center gap-2">
                        <x-button variant="secondary" form="tf-cancel">Cancel</x-button>
                        <x-button :href="route('account.recovery-key')">Buy Recovery Key</x-button>
                    </div>
                </div>
            @endif

        @elseif ($step === 'app_qr' && $secret)
            <form method="POST" action="{{ route('account.2fa.app.confirm') }}" class="tf-form text-center">
                @csrf
                @php $otpUri = \App\Support\Totp::uri($secret, $account->name, config('ot.name')); @endphp
                <p class="text-xs">1. No aplicativo autenticador (Google Authenticator, Authy, Microsoft Authenticator), escaneie o QR code:</p>
                <div class="tf-qr" data-qr="{{ $otpUri }}" role="img" aria-label="QR code para o aplicativo autenticador"></div>
                <p class="text-[11px] text-muted">Can't you scan? <strong>digitar a chave</strong> no aplicativo, ou no celular <a href="{{ $otpUri }}" class="rt-link">abra direto no aplicativo</a>.</p>
                <p class="rk-key rk-key-sm">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
                <p class="text-xs">2. Enter the 6 digit code that the application shows:</p>
                <x-code-input autofocus />
                <div class="flex justify-center gap-2">
                    <x-button variant="secondary" form="tf-cancel">Cancel</x-button>
                    <x-button>Enable</x-button>
                </div>
            </form>

        @elseif ($step === 'email_intro' || $step === 'email_code')
            <div class="text-center">
                <x-icon name="mail" class="mx-auto mb-2 w-9 h-9 text-gold" />
                <p class="text-sm font-semibold">Enable 2FA by Email</p>
                @if ($step === 'email_intro')
                    <p class="mx-auto mt-1 max-w-lg text-xs text-muted">Activate email code authentication to your account! As a first step, click "Request" to receive an email verification code.</p>
                    <form method="POST" action="{{ route('account.2fa.email.request') }}" class="mt-4 flex justify-center gap-2">
                        @csrf
                        <x-button variant="secondary" form="tf-cancel">Cancel</x-button>
                        <x-button>Solicitar</x-button>
                    </form>
                @else
                    <p class="mx-auto mt-1 max-w-lg text-xs text-muted">Enter the 6-digit code we sent to <strong>{{ $account->email }}</strong>. Ele vale por 10 minutos.</p>
                    <form method="POST" action="{{ route('account.2fa.email.confirm') }}" class="mt-3 space-y-3">
                        @csrf
                        <x-code-input autofocus />
                        <div class="flex justify-center gap-2">
                            <x-button variant="secondary" form="tf-cancel">Cancel</x-button>
                            <x-button variant="secondary" form="tf-resend">Reenviar</x-button>
                            <x-button>Enable</x-button>
                        </div>
                    </form>
                    <form id="tf-resend" method="POST" action="{{ route('account.2fa.email.request') }}">@csrf</form>
                @endif
            </div>

        @else
            <div class="mb-3 flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-full bg-surface"><x-icon name="shield" class="w-5 h-5" /></span>
                <div>
                    <p class="text-xs font-semibold">2FA Disabled</p>
                    <p class="text-[10px] text-muted">Add an extra layer of security to your account.</p>
                </div>
            </div>
            <div class="space-y-2 border-t border-line pt-3">
                @foreach ([['app', 'smartphone', 'Aplicativo Autenticador', 'Use apps like Google Authenticator or Authy'], ['email', 'mail', 'Email Authentication', 'Receive a code by email when logging in']] as [$method, $ico, $title, $desc])
                    <form method="POST" action="{{ route('account.2fa.start') }}" class="mng-row">
                        @csrf
                        <input type="hidden" name="method" value="{{ $method }}">
                        <x-icon :name="$ico" class="w-5 h-5 shrink-0 text-goldenrod" />
                        <div class="flex-1"><p class="text-xs font-semibold">{{ $title }}</p><p class="text-[10px] text-muted">{{ $desc }}</p></div>
                        <x-button size="sm" class="w-[64px]">Enable</x-button>
                    </form>
                @endforeach
            </div>
        @endif
        <form id="tf-cancel" method="POST" action="{{ route('account.2fa.cancel') }}">@csrf</form>
    </x-panel>

    {{-- Informações pessoais --}}
    @php
        $editing = $errors->hasAny(['full_name', 'country', 'phone', 'birth_date']) || ! $profile;
    @endphp
    <x-panel title="Personal Information" icon="home" id="perfil">
        <x-slot:actions>
            <button type="button" class="pi-toggle" data-collapse="#perfil-body" aria-expanded="true" aria-label="Recolher"><x-icon name="chevron-down" class="w-4 h-4 rotate-180" /></button>
        </x-slot:actions>
        <div id="perfil-body">
            <x-form.error name="profile" class="mb-2 text-center" />
            @if (! $editing)
                <x-table variant="info">
                    <tbody>
                        <tr><th><x-icon name="user" class="w-3 h-3" />Full Name</th><td>{{ $profile->full_name }}</td></tr>
                        <tr><th><x-icon name="globe" class="w-3 h-3" />Country</th><td>{{ $profile->country }}</td></tr>
                        <tr><th><x-icon name="phone" class="w-3 h-3" />Telefone</th><td>{{ $profile->phone ?: '—' }}</td></tr>
                        <tr><th><x-icon name="cake" class="w-3 h-3" />Date of Birth</th><td>{{ $birthDate ?? '—' }}</td></tr>
                    </tbody>
                </x-table>
                @if ($nextEdit)
                    <x-alert type="info" icon="info" class="mt-3">You can edit your information every 30 days. Next edition available at <x-date :value="$nextEdit" format="date" />.</x-alert>
                @else
                    <details class="mt-3">
                        <x-button as="summary" variant="secondary" size="sm" class="list-none">Edit</x-button>
                        <x-account.profile-form :profile="$profile" />
                    </details>
                @endif
            @else
                <p class="mb-2 text-xs">Fill out your data. They only appear to you and help the staff confirm that the account is yours in a service.</p>
                <x-account.profile-form :profile="$profile" />
            @endif
        </div>
    </x-panel>

    {{-- Produtos disponíveis --}}
    <x-panel title="Products Available" icon="shopping-bag">
        <div class="space-y-2">
            @foreach ([
                ['refresh-cw', 'My Signatures', 'See the status of your VIP subscription and manage or cancel.', 'Manage', route('account.subscriptions')],
                ['key-round', 'Extra services', 'Request a Recovery Key if you need a new one.', 'Buy Recovery Key', route('account.recovery-key')],
                ['gift', 'Usar Game Code', 'Rescue a game code for VIP or Coins days.', 'Rescue Code', route('account.game-code')],
            ] as [$ico, $title, $desc, $btn, $href])
                <div class="mng-row">
                    <div class="flex-1">
                        <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon :name="$ico" class="w-3.5 h-3.5" />{{ $title }}</p>
                        <p class="text-[10px] text-muted">{{ $desc }}</p>
                    </div>
                    <x-button size="sm" :href="$href" :disabled="$href === '#'" :title="$href === '#' ? 'Em breve' : null" class="w-[132px]">{{ $btn }}</x-button>
                </div>
            @endforeach
        </div>
    </x-panel>

    {{-- Histórico --}}
    <x-panel title="History" icon="history">
        <div class="space-y-2">
            @foreach ([['History of Payments', 'It contains all the historical data of your payments.'], ['Shop History', 'Contains all historical data about your purchases, including Coins and VIP.']] as [$title, $desc])
                <div class="mng-row">
                    <div class="flex-1"><p class="text-xs font-semibold">{{ $title }}</p><p class="text-[10px] text-muted">{{ $desc }}</p></div>
                    <x-button size="sm" href="{{ route('shop') }}#historico" class="w-[96px]">View History</x-button>
                </div>
            @endforeach
        </div>
    </x-panel>

    {{-- Histórico de punições (account_bans / account_ban_history do Canary) --}}
    <x-panel title="Punishment History" icon="ban">
        @if ($punishments->isEmpty())
            <x-empty icon="circle-check" tone="success">
                Your account has no registered punishments.
            </x-empty>
        @else
            <x-table>
                <thead><tr><th>Reason</th><th>Aplicada em</th><th>Termina em</th><th class="text-right">Situation</th></tr></thead>
                <tbody>
                    @foreach ($punishments as $p)
                        <tr>
                            <td>{{ $p->reason }}</td>
                            <td>{{ $fmt($p->banned_at) }}</td>
                            <td>{{ $p->ends_at > 0 ? $fmt($p->ends_at) : 'Permanente' }}</td>
                            <td class="text-right font-semibold {{ $p->active ? 'text-danger' : 'text-muted' }}">{{ $p->active ? 'Active' : 'Encerrada' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-panel>

    {{-- Exclusão de conta --}}
    <x-panel title="Account Deletion" icon="user-x">
        <div class="mng-row">
            <div class="flex-1">
                <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon name="triangle-alert" class="w-3.5 h-3.5 text-danger" />Delete Account</p>
                <p class="text-[10px] text-muted">
                    @if ($deletion)<span class="font-semibold text-danger">Scheduled deletion for <x-date :value="$deletion->delete_at" />.</span>@else Permanently delete your account and all associated data.@endif
                </p>
            </div>
            <x-button variant="danger" size="sm" :href="route('account.terminate')" class="w-[132px]">{{ $deletion ? 'View Exclusion' : 'Request Deletion' }}</x-button>
        </div>
    </x-panel>
@endsection
