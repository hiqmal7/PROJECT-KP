<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => Role::Owner]);
    }

    private function makeKasir(): User
    {
        return User::factory()->create(['role' => Role::Kasir]);
    }

    public function test_daftar_pengguna_hanya_owner(): void
    {
        $this->actingAs($this->owner())
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Kelola Pengguna');

        $this->actingAs(User::factory()->create(['role' => Role::Kasir]))
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_owner_dapat_melihat_form_tambah_dan_edit(): void
    {
        $kasir = $this->makeKasir();

        $this->actingAs($this->owner())
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('Tambah Akun');

        $this->actingAs($this->owner())
            ->get(route('users.edit', $kasir))
            ->assertOk()
            ->assertSee('Ubah data akun atau reset password');
    }

    public function test_owner_dapat_tambah_akun(): void
    {
        $this->actingAs($this->owner())
            ->post(route('users.store'), [
                'name' => 'Kasir Baru',
                'email' => 'kasir.baru@example.com',
                'role' => 'kasir',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'kasir.baru@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('kasir', $user->role->value);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_owner_dapat_edit_role_dan_reset_password(): void
    {
        $kasir = $this->makeKasir();

        $this->actingAs($this->owner())
            ->put(route('users.update', $kasir), [
                'name' => 'Kasir Lama',
                'email' => $kasir->email,
                'role' => 'pramuniaga',
                'password' => 'password-baru-99',
            ])
            ->assertRedirect(route('users.index'));

        $kasir->refresh();

        $this->assertSame('pramuniaga', $kasir->role->value);
        $this->assertTrue(Hash::check('password-baru-99', $kasir->password));
    }

    public function test_edit_tanpa_password_tidak_mengubah_password(): void
    {
        $kasir = $this->makeKasir();
        $old = $kasir->password;

        $this->actingAs($this->owner())
            ->put(route('users.update', $kasir), [
                'name' => 'Nama Diubah',
                'email' => $kasir->email,
                'role' => 'kasir',
                'password' => '',
            ])
            ->assertRedirect(route('users.index'));

        $kasir->refresh();

        $this->assertSame('Nama Diubah', $kasir->name);
        $this->assertSame($old, $kasir->password);
    }

    public function test_email_duplikat_ditolak(): void
    {
        $kasir = $this->makeKasir();

        $this->actingAs($this->owner())
            ->post(route('users.store'), [
                'name' => 'Duplikat',
                'email' => $kasir->email,
                'role' => 'kasir',
                'password' => 'rahasia123',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_owner_dapat_nonaktifkan_dan_aktifkan_akun(): void
    {
        $kasir = $this->makeKasir();

        $this->actingAs($this->owner())
            ->delete(route('users.destroy', $kasir))
            ->assertRedirect(route('users.index'));

        $this->assertFalse($kasir->refresh()->is_active);

        $this->actingAs($this->owner())
            ->patch(route('users.activate', $kasir))
            ->assertRedirect(route('users.index'));

        $this->assertTrue($kasir->refresh()->is_active);
    }

    public function test_owner_tidak_bisa_nonaktifkan_akun_sendiri(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->delete(route('users.destroy', $owner))
            ->assertRedirect(route('users.index'));

        $this->assertTrue($owner->refresh()->is_active);
    }

    public function test_owner_tidak_bisa_mengubah_role_akun_sendiri(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->put(route('users.update', $owner), [
                'name' => $owner->name,
                'email' => $owner->email,
                'role' => 'kasir',
                'password' => '',
            ])
            ->assertRedirect(route('users.edit', $owner))
            ->assertSessionHas('error');

        $this->assertSame(Role::Owner, $owner->refresh()->role);
    }

    public function test_owner_masih_bisa_edit_akun_sendiri_tanpa_mengubah_role(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->put(route('users.update', $owner), [
                'name' => 'Owner Baru',
                'email' => $owner->email,
                'role' => 'owner',
                'password' => '',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame('Owner Baru', $owner->refresh()->name);
        $this->assertSame(Role::Owner, $owner->role);
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $kasir = User::factory()->create([
            'role' => Role::Kasir,
            'password' => 'rahasia123',
            'is_active' => false,
        ]);

        $this->post(route('login'), [
            'email' => $kasir->email,
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_yang_sudah_login_kehilangan_akses(): void
    {
        $kasir = User::factory()->create([
            'role' => Role::Kasir,
            'is_active' => false,
        ]);

        $this->actingAs($kasir)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_halaman_login_menampilkan_link_lupa_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa Password?')
            ->assertSee(route('password.request'));
    }

    public function test_permintaan_reset_mengirim_email(): void
    {
        Notification::fake();
        $kasir = $this->makeKasir();

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => $kasir->email])
            ->assertSessionHas('status');

        Notification::assertSentTo(
            $kasir,
            ResetPassword::class,
        );
    }

    public function test_reset_password_penuh(): void
    {
        $kasir = $this->makeKasir();
        $token = app('auth.password.broker')->createToken($kasir);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $kasir->email,
            'password' => 'password-reset-1',
            'password_confirmation' => 'password-reset-1',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($kasir);
        $this->assertTrue(Hash::check('password-reset-1', $kasir->refresh()->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }
}
