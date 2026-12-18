<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

class DemoModeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_demo_is_public_without_authenticating_or_reading_registry(): void
    {
        config(['app.demo_enabled' => true]);
        $before = DB::table('households')->count();
        $this->get('/demo')->assertOk()
            ->assertSee('بيئة تجريبية آمنة')
            ->assertSee('التبديل بين الصفات')
            ->assertSee('لا تدخل بيانات شخصية حقيقية')
            ->assertSee('demo.js');
        $this->assertGuest();
        $this->get('/households')->assertRedirect(route('login'));
        $this->post('/households',['head_name'=>'blocked demo request'])->assertRedirect(route('login'));
        $this->assertSame($before, DB::table('households')->count());
        $this->get('/login')->assertRedirect(route('demo'));
        $this->get('/login?official=1')->assertOk()->assertSee('تسجيل الدخول');
    }

    public function test_disabling_demo_restores_login_and_blocks_preview(): void
    {
        config(['app.demo_enabled'=>false]);
        $this->get('/demo')->assertNotFound();
        $this->get('/login')->assertOk()->assertSee('تسجيل الدخول');
        $this->assertGuest();
    }
}
