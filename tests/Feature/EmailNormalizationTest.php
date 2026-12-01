<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 邮箱归一化：HTTP 入口由 NormalizeEmail 中间件、模型写入由 User 的 email setter 统一小写，
 * 使 unique 校验与登录查询在 SQLite 与 MySQL 上行为一致，不再依赖数据库排序规则。
 */
class EmailNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_email_in_lowercase(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Alice',
            'email' => 'Alice@Example.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', ['email' => 'alice@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'Alice@Example.COM']);
    }

    public function test_case_variant_of_existing_email_is_rejected_by_validation(): void
    {
        User::factory()->create(['email' => 'alice@example.com']);

        // 归一化发生在验证之前，unique 规则比较的是同一形式；
        // 若缺少中间件，SQLite 上会放行并最终在唯一索引处抛 QueryException
        $this->post(route('register.store'), [
            'name' => 'Imposter',
            'email' => 'ALICE@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_accepts_any_case_of_email(): void
    {
        User::factory()->create(['email' => 'alice@example.com']);

        $this->post(route('login.store'), [
            'email' => 'Alice@EXAMPLE.com',
            'password' => 'password',
        ])->assertRedirect(route('posts.index'));

        $this->assertAuthenticatedAs(User::first());
    }

    public function test_password_reset_link_accepts_any_case_of_email(): void
    {
        User::factory()->create(['email' => 'alice@example.com']);

        $this->post(route('password.email'), ['email' => 'ALICE@example.com'])
            ->assertSessionHas('status');
    }

    public function test_changing_email_to_case_variant_of_own_is_refused(): void
    {
        $user = User::factory()->create(['email' => 'alice@example.com']);

        // 只改大小写等于没改：SettingsController 用 strcasecmp 拦截（错误袋名为 email）
        $this->actingAs($user)
            ->put(route('settings.email.update'), [
                'email' => 'Alice@example.com',
                'current_password' => 'password',
            ])
            ->assertSessionHasErrors(['email'], null, 'email');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'alice@example.com']);
    }

    public function test_model_setter_lowercases_email_without_http(): void
    {
        // 绕过中间件的写入路径（工厂、tinker、命令）同样只能产生小写
        $user = User::factory()->create(['email' => 'MixedCase@Example.com']);

        $this->assertSame('mixedcase@example.com', $user->fresh()->email);

        $user->email = 'Another@CASE.com';
        $user->save();

        $this->assertSame('another@case.com', $user->fresh()->email);
    }
}
