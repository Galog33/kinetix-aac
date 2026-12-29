<?php

namespace App\Http\Controllers;

use App\Models\CharacterDeletion;
use App\Models\GuildEvent;
use App\Policies\GuildPolicy;
use App\Support\Guilds;
use App\Support\GuildWars;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Passar a liderança e dissolver a guilda (só o líder, com a senha da conta). Erros vão para o bag `leadership`. */
class GuildLeadershipController extends Controller
{
    public function transfer(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.leadership', $guild);
        $data = $request->validateWithBag('leadership', [
            'player' => ['required', 'integer'],
            'password' => ['required', 'string'],
        ]);
        $fail = fn (string $message) => back()->withErrors(['leadership' => $message], 'leadership');

        if (! $request->user()->checkPassword($data['password'])) {
            return $fail('Incorrect password.');
        }
        $members = Guilds::members($guild->id);
        $heir = $members->firstWhere('id', (int) $data['player']);
        if (! $heir || $heir->rank_level !== GuildPolicy::VICE) {
            return $fail('Choose a guild\'s vice-leader. Promote the character to vice-leader first if you need to.');
        }
        if (CharacterDeletion::where('player_id', $heir->id)->exists()) {
            return $fail("{$heir->name} está agendado para exclusão e não pode liderar a guilda.");
        }

        $oldLeader = Guilds::db()->table('players')->where('id', $guild->ownerid)->value('name');
        Guilds::transferLeadership($guild, $heir->id);
        GuildEvent::record($guild->id, 'leadership', $heir->name, actor: $oldLeader);
        $online = $heir->online || ($members->firstWhere('id', (int) $guild->ownerid)?->online ?? false);

        return redirect()->route('guilds.show', $guild->name)->with('status', "{$heir->name} agora é o líder de {$guild->name}."
            .($online ? ' For those who are online, the new rank is valid in the next login.' : ''));
    }

    public function dissolve(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.leadership', $guild);
        $data = $request->validateWithBag('leadership', ['password' => ['required', 'string']]);
        $fail = fn (string $message) => back()->withErrors(['leadership' => $message], 'leadership');

        if (! $request->user()->checkPassword($data['password'])) {
            return $fail('Incorrect password.');
        }
        if (GuildWars::hasOpenWarsFor($guild->id)) {
            return $fail('The guild has active war or pending war invitation. Finish, cancel or refuse before dissolving.');
        }
        if (Guilds::members($guild->id)->contains('online', true)) {
            return $fail('All members need to be out of the game to dissolve the guild.');
        }

        Guilds::dissolve($guild);

        return redirect()->route('guilds')->with('status', "A guilda {$guild->name} foi dissolvida.");
    }
}
