<?php

namespace Tests\Feature;

use App\Http\Controllers\LegalController;
use App\Models\Canary\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupportPagesTest extends TestCase
{
    use RefreshDatabase;

    private function player(string $name, int $group = 1): int
    {
        $acc = Account::create(['name' => 'acc'.$name, 'email' => "{$group}{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);

        return (int) DB::connection('canary')->table('players')->insertGetId(['name' => $name, 'account_id' => $acc->id, 'group_id' => $group, 'deletion' => 0, 'conditions' => '']);
    }

    public function test_team_page_groups_staff(): void
    {
        $this->player('Admin Guy', 6);
        $gm = $this->player('Gm Guy', 4);
        $this->player('Tutor Guy', 2);
        $this->player('Normal Guy', 1);
        DB::connection('canary')->table('players_online')->insert(['player_id' => $gm]);

        $this->get('/team')->assertOk()
            ->assertSeeInOrder(['Administradores', 'Admin Guy', 'Gamemasters', 'Gm Guy', 'Tutors', 'Tutor Guy'])
            ->assertDontSee('Normal Guy')->assertSee('rt-online is-online', false);
    }

    public function test_legal_pages(): void
    {
        $this->get('/legal')->assertOk()->assertSee('Cookie Policy')->assertSee('/legal/rules', false)
            ->assertSee('Electronic Adherence Agreement')->assertSee('Live Partners Rules');
        foreach (LegalController::DOCUMENTS as $slug) {
            $this->get("/legal/{$slug}")->assertOk()->assertSee('Back');
        }
        $this->get('/legal/rules')->assertSee('1 - Names')->assertSee('<details class="rt-disclosure">', false)->assertSee('A) Exploiting bugs')->assertSee('6 - Staff and Legal Issues');
        $this->get('/legal/agreement')->assertSee('1 - Introduction')->assertSee('<strong>1.1.</strong>', false);
        $this->get('/legal/live-partners')->assertSee('Mandatory')->assertSee('Not allowed');
        $this->get('/legal/nope')->assertNotFound();
    }

    public function test_support_menu_only_for_logged_users(): void
    {
        $this->get('/legal')->assertDontSee('Contact Support');
        $this->get('/support')->assertRedirect('/login');
    }

    public function test_killstats_counts_player_deaths_by_creature(): void
    {
        $p = $this->player('Victim');
        $rows = [['a dragon', 0, time() - 3600], ['a dragon', 0, time() - 3 * 86400], ['Bad Guy', 1, time() - 60], ['a rat', 0, time() - 10 * 86400]];
        foreach ($rows as [$killer, $isPlayer, $time]) {
            DB::connection('canary')->table('player_deaths')->insert(['player_id' => $p, 'time' => $time, 'level' => 10, 'killed_by' => $killer, 'is_player' => $isPlayer, 'mostdamage_by' => $killer, 'mostdamage_is_player' => $isPlayer, 'participants' => '']);
        }

        $this->get('/killstats')->assertOk()
            ->assertSeeInOrder(['Players', 'A Dragon', '1', '2', 'Total', '2', '3'])
            ->assertDontSee('A Rat')->assertDontSee('Bad Guy');
    }
}
