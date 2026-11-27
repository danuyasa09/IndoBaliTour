<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('password');
            $table->string('nama');
            $table->string('level');
        });
    }

    private function account(string $role, string $username): User
    {
        return User::create(['username' => $username, 'password' => Hash::make('OldPassword123'), 'nama' => ucfirst($role), 'level' => $role]);
    }

    public function test_superadmin_can_view_and_update_admin_and_finance_credentials(): void
    {
        $superadmin = $this->account('superadmin', 'owner');
        foreach (['admin', 'finance'] as $role) {
            $target = $this->account($role, $role);
            $this->actingAs($superadmin)->get(route('admin.users.index'))->assertOk()->assertSee($target->username);
            $this->get(route('admin.users.edit', $target))->assertOk()->assertDontSee($target->password);
            $this->put(route('admin.users.update', $target), [
                'username' => $role . '.new', 'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123', 'level' => 'superadmin',
            ])->assertRedirect(route('admin.users.index'));
            $target->refresh();
            $this->assertSame($role . '.new', $target->username);
            $this->assertSame($role, $target->level);
            $this->assertTrue(Hash::check('NewPassword123', $target->password));
        }
    }

    public function test_blank_password_preserves_existing_hash(): void
    {
        $owner = $this->account('superadmin', 'owner');
        $target = $this->account('admin', 'admin');
        $hash = $target->password;
        $this->actingAs($owner)->put(route('admin.users.update', $target), ['username' => 'admin.new', 'password' => ''])->assertSessionHasNoErrors();
        $this->assertSame($hash, $target->fresh()->password);
    }

    public function test_admin_and_finance_cannot_manage_accounts_even_via_direct_urls(): void
    {
        $target = $this->account('admin', 'target');
        foreach (['admin', 'finance'] as $role) {
            $actor = $this->account($role, $role);
            $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
            $this->get(route('admin.users.edit', $target))->assertForbidden();
            $this->put(route('admin.users.update', $target), ['username' => 'changed'])->assertForbidden();
        }
        $this->assertSame('target', $target->fresh()->username);
    }

    public function test_other_superadmin_accounts_cannot_be_edited(): void
    {
        $owner = $this->account('superadmin', 'owner');
        $other = $this->account('superadmin', 'other-owner');
        $this->actingAs($owner)->get(route('admin.users.edit', $other))->assertForbidden();
        $this->put(route('admin.users.update', $other), ['username' => 'changed'])->assertForbidden();
    }

    public function test_duplicate_username_and_invalid_password_are_rejected(): void
    {
        $owner = $this->account('superadmin', 'owner');
        $target = $this->account('finance', 'finance');
        $this->actingAs($owner)->put(route('admin.users.update', $target), [
            'username' => 'owner', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['username', 'password']);
        $this->assertSame('finance', $target->fresh()->username);
        $this->assertTrue(Hash::check('OldPassword123', $target->fresh()->password));
    }
}
