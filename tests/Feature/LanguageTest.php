<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Canary\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_portuguese_is_preserved_and_english_can_be_selected(): void
    {
        config(['app.locale' => 'pt_BR', 'app.fallback_locale' => 'en']);
        $this->get(route('login'))->assertOk()
            ->assertSee('lang="pt-BR"', false)->assertSee('Conta ou e-mail')->assertSee('Senha');

        $this->from(route('login'))->post(route('language.update'), ['locale' => 'en'])
            ->assertRedirect(route('login'))->assertSessionHas('locale', 'en');
        $this->get(route('login'))->assertOk()->assertSee('lang="en"', false)
            ->assertSee('Log in')->assertSee('Password');
        $this->get(route('news'))->assertOk()->assertSee('News and Updates')->assertSee('Community');

        $this->from(route('login'))->post(route('language.update'), ['locale' => 'pt_BR'])
            ->assertRedirect(route('login'))->assertSessionHas('locale', 'pt_BR');
        $this->get(route('login'))->assertOk()->assertSee('Conta ou e-mail')->assertSee('Senha');
    }

    public function test_topbar_flags_mark_the_current_language(): void
    {
        foreach (['pt_BR' => 'Português', 'en' => 'English'] as $locale => $label) {
            $this->withSession(['locale' => $locale])->get(route('login'))->assertOk()
                ->assertSee('value="'.$locale.'" aria-label="'.$label.'" data-tooltip="'.$label.'" aria-pressed="true"', false)
                ->assertDontSee('Español');
        }
    }

    public function test_language_is_kept_after_logging_out(): void
    {
        $account = Account::create(['name' => 'keeps-language', 'email' => 'keeps@example.test', 'password' => sha1('test'), 'creation' => time()]);
        $this->actingAs($account)->post(route('language.update'), ['locale' => 'en'])->assertCookie(SetLocale::COOKIE, 'en');

        $this->withCookie(SetLocale::COOKIE, 'en')->post(route('logout'))->assertSessionMissing('locale');
        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee('lang="en"', false);
    }

    public function test_an_unsupported_language_in_the_cookie_is_ignored(): void
    {
        $this->withCookie(SetLocale::COOKIE, 'de_DE')->get(route('login'))->assertOk()->assertSee('lang="pt-BR"', false);
    }

    public function test_an_unsupported_language_does_not_change_the_session(): void
    {
        $this->withSession(['locale' => 'pt_BR'])->from(route('login'))
            ->post(route('language.update'), ['locale' => 'de_DE'])
            ->assertSessionHasErrors('locale')->assertSessionHas('locale', 'pt_BR');
    }

    public function test_language_change_does_not_redirect_to_an_external_referer(): void
    {
        $this->from('https://example.invalid/path')->post(route('language.update'), ['locale' => 'en'])
            ->assertRedirect(route('home'))->assertSessionHas('locale', 'en');
    }

    public function test_english_renders_public_pages_and_preserves_character_names(): void
    {
        $this->withSession(['locale' => 'en']);
        foreach (['register', 'serverinfo', 'guide', 'characters'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('lang="en"', false);
        }

        $account = Account::create(['name' => 'english-view', 'email' => 'english@example.test', 'password' => sha1('test'), 'creation' => time()]);
        DB::connection('canary')->table('players')->insert([
            'name' => 'Notícias', 'account_id' => $account->id, 'level' => 8,
            'vocation' => 4, 'deletion' => 0, 'conditions' => '',
        ]);
        $this->actingAs($account)->get(route('account'))
            ->assertOk()->assertSee('My Account')->assertSee('Notícias')
            ->assertViewHas('players', fn ($players) => $players->first()->name === 'Notícias');
    }

    public function test_english_apostrophes_are_not_escaped_twice_in_components(): void
    {
        $views = collect(File::allFiles(resource_path('views')))->mapWithKeys(fn ($file) => [$file->getRelativePathname() => $file->getContents()]);
        $english = json_decode(File::get(lang_path('en.json')), true);

        foreach ($views as $path => $view) {
            preg_match_all("/\\s(title|hint|description|label|subtitle|summary)=\"\\{\\{ __\\('([^']*)'\\) \\}\\}\"/", $view, $matches);
            foreach ($matches[2] as $key) {
                $this->assertDoesNotMatchRegularExpression('/[\'"&]/', $english[$key] ?? '', "{$path}: use :prop=\"__('{$key}')\"");
            }
        }
    }
}
