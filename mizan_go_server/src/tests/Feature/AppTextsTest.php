<?php

namespace Tests\Feature;

use App\Access\Permission;
use App\Enums\Role;
use App\Livewire\AppTexts\Index;
use App\Models\Group;
use App\Models\User;
use App\Models\UserGroup;
use App\Texts\AppTexts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AppTextsTest extends TestCase
{
    use RefreshDatabase;

    private const EN = [
        '@@locale' => 'en',
        'loginButton' => 'Log in',
        '@loginButton' => ['description' => 'Login button'],
        'homeRaceToday' => 'Your race today',
        'homeHello' => 'Hello {name}',
        'homeNewReplies' => '{count, plural, =1{1 new reply} other{{count} new replies}}',
    ];

    private const ID = [
        '@@locale' => 'id',
        'loginButton' => 'Masuk',
        'homeRaceToday' => 'Race kamu hari ini',
        'homeHello' => 'Halo {name}',
        'homeNewReplies' => '{count, plural, =1{1 balasan baru} other{{count} balasan baru}}',
    ];

    private function texts(): AppTexts
    {
        return app(AppTexts::class);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function shipped(): void
    {
        $this->texts()->importArb('en', json_encode(self::EN), true, null);
        $this->texts()->importArb('id', json_encode(self::ID), true, null);
    }

    public function test_the_app_gets_only_the_texts_set_here(): void
    {
        $this->shipped();
        $this->getJson('/api/app/texts')->assertOk()
            ->assertJsonPath('languages', [['code' => 'en', 'name' => 'English'], ['code' => 'id', 'name' => 'Bahasa Indonesia']])
            ->assertJsonPath('texts', []);

        $this->texts()->set('id', 'homeRaceToday', 'Race hari ini', $this->admin());
        // The same as the app's own: nothing to send
        $this->texts()->set('id', 'loginButton', 'Masuk', $this->admin());

        $json = $this->getJson('/api/app/texts')->assertOk()->json();
        $this->assertSame(['id' => ['homeRaceToday' => 'Race hari ini']], $json['texts']);

        $this->getJson('/api/app/texts?version='.$json['version'])->assertExactJson(['version' => $json['version'], 'unchanged' => true]);
    }

    public function test_the_texts_survive_a_cache_that_serializes(): void
    {
        // Like the database cache on the servers, which doesn't unserialize objects
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');
        $this->shipped();
        $this->getJson('/api/app/texts');
        $this->assertStringContainsString('"texts":{}', $this->getJson('/api/app/texts')->getContent());

        $this->texts()->set('id', 'homeRaceToday', 'Race hari ini', $this->admin());
        $this->getJson('/api/app/texts');
        $this->getJson('/api/app/texts')->assertOk()
            ->assertJsonPath('texts', ['id' => ['homeRaceToday' => 'Race hari ini']]);
    }

    public function test_a_text_keeps_its_placeholders(): void
    {
        $this->shipped();
        $this->texts()->set('id', 'homeHello', 'Selamat datang, {name}', null);

        foreach (['Selamat datang' => 'Keep {name}.', 'Halo {nama}' => 'Keep {name}.', 'Halo {name' => 'A { or } is missing.'] as $text => $error) {
            try {
                $this->texts()->set('id', 'homeHello', $text, null);
                $this->fail("$text was taken");
            } catch (ValidationException $e) {
                $this->assertSame($error, $e->errors()['text'][0]);
            }
        }
        $this->texts()->set('id', 'homeNewReplies', '{count, plural, =1{Satu balasan} other{{count} balasan}}', null);

        $this->assertSame(['homeHello' => 'Selamat datang, {name}', 'homeNewReplies' => '{count, plural, =1{Satu balasan} other{{count} balasan}}'], $this->texts()->forApp()['texts']->id);
    }

    public function test_a_new_language_from_an_arb_file(): void
    {
        $this->shipped();
        $this->texts()->addLanguage('MS', 'Bahasa Melayu');
        $count = $this->texts()->importArb('ms', json_encode(['loginButton' => 'Log masuk', 'homeHello' => 'Hai', 'unknownKey' => 'x', 'homeRaceToday' => '']), false, null);

        $this->assertSame(1, $count['saved']);
        $this->assertCount(2, $count['skipped']);
        $this->assertSame(['loginButton' => 'Log masuk'], $this->texts()->forApp()['texts']->ms);

        // Download: set texts, else English, for translators to finish
        $arb = json_decode($this->texts()->exportArb('ms'), true);
        $this->assertSame('Log masuk', $arb['loginButton']);
        $this->assertSame('Hello {name}', $arb['homeHello']);
        $this->assertSame(['description' => 'Login button'], $arb['@loginButton']);

        $this->texts()->removeLanguage('ms');
        $this->assertArrayNotHasKey('ms', (array) $this->texts()->forApp()['texts']);
    }

    public function test_a_new_app_version_drops_texts_it_now_ships(): void
    {
        $this->shipped();
        $this->texts()->set('id', 'homeRaceToday', 'Race hari ini', null);
        $this->texts()->importArb('id', json_encode(['homeRaceToday' => 'Race hari ini'] + self::ID), true, null);

        $this->assertSame([], (array) $this->texts()->forApp()['texts']);
    }

    public function test_admin_page_saves_a_text_when_its_field_is_left(): void
    {
        $page = Livewire::actingAs($this->admin())->test(Index::class)
            ->set('locale', 'en')
            ->set('asBase', true)->set('file', UploadedFile::fake()->createWithContent('app_en.arb', json_encode(self::EN)))->call('import')
            ->assertHasNoErrors()
            ->set('locale', 'id')
            ->set('asBase', true)->set('file', UploadedFile::fake()->createWithContent('app_id.arb', json_encode(self::ID)))->call('import')
            ->assertSee('Race kamu hari ini')
            ->set('edits.homeRaceToday', 'Race hari ini')
            ->assertHasNoErrors()
            ->set('edits.homeHello', 'Halo')
            ->assertHasErrors(['edits.homeHello']);

        $this->assertSame(['homeRaceToday' => 'Race hari ini'], $this->texts()->forApp()['texts']->id);

        $page->set('show', 'set')->assertSee('homeRaceToday')->assertSee('Set by Admin')->assertDontSee('loginButton')
            ->set('edits.homeRaceToday', '');
        $this->assertSame([], (array) $this->texts()->forApp()['texts']);
    }

    public function test_page_needs_its_permission(): void
    {
        $sales = User::create(['name' => 'Sales', 'email' => 'sales@test.id']);
        $this->actingAs($sales)->get(route('app-texts.index'))->assertForbidden();

        $group = Group::create(['name' => 'Texts']);
        $group->setPermissions([Permission::AppTextManage]);
        UserGroup::create(['user_id' => $sales->id, 'group_id' => $group->id]);
        $this->actingAs($sales->fresh())->get(route('app-texts.index'))->assertOk()->assertSee('App Texts');
    }
}
