<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ot.admin.require_two_factor' => false, 'ot.tickets.report_hot' => 3,
            'ot.worlds.list' => [['id' => 1, 'slug' => 'auroria', 'name' => 'Auroria']],
        ]);
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
    }

    private function staff(StaffRole $role = StaffRole::Support): Account
    {
        $account = $this->account('staffer');
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    private function report(Account $reporter, string $reported, string $violation = 'bot', string $status = 'open', string $body = 'Está de cavebot'): Ticket
    {
        $ticket = Ticket::create([
            'account_id' => $reporter->id, 'category' => 'report', 'subject' => "Denúncia: {$reported}", 'status' => $status,
            'priority' => 'normal', 'reported_name' => $reported, 'details' => ['violation' => $violation], 'last_reply_at' => now(),
        ]);
        $ticket->messages()->create(['from_staff' => false, 'author' => $reporter->name, 'body' => $body]);

        return $ticket;
    }

    public function test_queue_groups_open_reports_by_reported_character_with_most_reporters_first(): void
    {
        $target = $this->account('target');
        DB::connection('canary')->table('players')->insert(['name' => 'Bot Master', 'account_id' => $target->id, 'level' => 120, 'conditions' => '']);
        foreach (['ana', 'bia', 'caio'] as $name) {
            $this->report($this->account($name), 'Bot Master');
        }
        $this->report(Account::where('name', 'ana')->first(), 'bot master', 'statement');
        $this->report($this->account('davi'), 'Xingador', 'statement');
        $this->report($this->account('eva'), 'Bot Master', 'bot', 'closed');

        $this->actingAs($this->staff())->get(route('admin.reports'))->assertOk()
            ->assertSeeInOrder(['Bot Master', 'from 3 people', 'Bot, macro or unauthorised program · 3', 'Offense, threat or spam · 1', '1 complaint(s) already closed', 'Xingador'])
            ->assertSee('Character no longer exists');

        $this->get(route('admin.reports', ['violation' => 'bot']))->assertSee('Bot Master')->assertDontSee('Xingador');
    }

    public function test_case_page_shows_each_report_and_punish_shortcuts_only_for_moderators(): void
    {
        $target = $this->account('target');
        DB::connection('canary')->table('players')->insert(['name' => 'Bot Master', 'account_id' => $target->id, 'level' => 120, 'conditions' => '']);
        $ticket = $this->report($this->account('ana'), 'Bot Master', 'bot', 'open', 'Vi ele caçando sozinho 5 horas');

        $this->actingAs($this->staff())->get(route('admin.reports.show', ['name' => 'Bot Master']))->assertOk()
            ->assertSee('Vi ele caçando sozinho 5 horas')->assertSee("ticket #{$ticket->id}")
            ->assertDontSee('Ban account');

        $moderator = $this->account('moderator');
        StaffMember::create(['account_id' => $moderator->id, 'role' => StaffRole::GameMaster]);
        $this->actingAs($moderator)->get(route('admin.reports.show', ['name' => 'Bot Master']))->assertOk()
            ->assertSee(route('admin.players.show', ['account' => $target->id, 'tab' => 'security', 'reason' => 'bot', 'ticket' => $ticket->id]).'#banir');

        $this->get(route('admin.reports.show', ['name' => 'Ninguem']))->assertRedirect(route('admin.reports'));
    }

    public function test_resolving_a_case_answers_and_closes_every_open_report(): void
    {
        $first = $this->report($this->account('ana'), 'Bot Master');
        $second = $this->report($this->account('bia'), 'bot master');
        $other = $this->report($this->account('caio'), 'Outro Alguem');
        $this->actingAs($this->staff());

        $this->post(route('admin.reports.resolve'), ['name' => 'Bot Master', 'outcome' => 'punished'])
            ->assertRedirect(route('admin.reports'))
            ->assertSessionHas('status', 'Case of Bot Master closed: 2 complaint(s) answered and closed.');

        foreach ([$first, $second] as $ticket) {
            $this->assertSame('closed', $ticket->fresh()->status);
            $this->assertSame('Thanks for the complaint! The staff analyzed the case of Bot Master and took the appropriate measures. For privacy, we did not inform what the punishment was.',
                $ticket->messages()->where('from_staff', true)->sole()->body);
        }
        $this->assertSame('open', $other->fresh()->status);
        $this->assertSame('There\'s been a rape.', StaffAuditLog::where('action', 'report.resolve')->sole()->reason);
    }

    public function test_resolving_with_a_custom_message_and_invalid_outcome(): void
    {
        $ticket = $this->report($this->account('ana'), 'Bot Master');
        $this->actingAs($this->staff());

        $this->post(route('admin.reports.resolve'), ['name' => 'Bot Master', 'outcome' => 'maybe'])->assertSessionHasErrors('outcome');
        $this->post(route('admin.reports.resolve'), ['name' => 'Bot Master', 'outcome' => 'no_violation', 'message' => 'Olhamos as gravações e estava tudo certo.']);

        $this->assertSame('Olhamos as gravações e estava tudo certo.', $ticket->messages()->where('from_staff', true)->sole()->body);
    }

    public function test_report_ticket_links_to_the_queue_and_players_cannot_open_it(): void
    {
        $ticket = $this->report($this->account('ana'), 'Bot Master');
        $this->report($this->account('bia'), 'Bot Master');

        $this->actingAs($this->staff())->get(route('admin.tickets.show', $ticket))->assertOk()->assertSee('View 2 reports in the queue');

        $this->actingAs($this->account('player'))->get(route('admin.reports'))->assertForbidden();
    }
}
