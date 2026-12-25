<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $business = Business::create([
            'name' => 'Aarambh Billing',
            'legal_name' => 'Aarambh Billing Pvt Ltd',
            'gstin' => '24AABCA1234F1Z5',
            'pan' => 'AABCA1234F',
            'email' => 'ops@aarambhitsolution.in',
            'phone' => '+91 98250 10000',
            'address_line_1' => 'Plot 1',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'state_code' => '24',
            'postal_code' => '380001',
            'country' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'fiscal_year_start_month' => 4,
            'is_active' => true,
        ]);

        $branch = Branch::create([
            'business_id' => $business->id,
            'code' => 'HQ',
            'name' => 'Main Branch',
            'is_head_office' => true,
            'is_active' => true,
        ]);

        $role = Role::create([
            'business_id' => $business->id,
            'slug' => 'admin',
            'name' => 'Admin',
            'is_system' => true,
        ]);

        $user = User::create([
            'role_id' => $role->id,
            'name' => 'System Admin',
            'email' => 'aarambhit@gmail.com',
            'password' => Hash::make('OldPassword@1'),
            'is_active' => true,
        ]);

        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }

    public function test_guest_is_redirected_from_change_password_page(): void
    {
        $this->get(route('password.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_admin_can_change_password_with_valid_current_password(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Change Password');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'OldPassword@1',
                'password' => 'NewSecure@99',
                'password_confirmation' => 'NewSecure@99',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecure@99', $user->password));
        $this->assertFalse(Hash::check('OldPassword@1', $user->password));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'WrongPassword',
                'password' => 'NewSecure@99',
                'password_confirmation' => 'NewSecure@99',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('OldPassword@1', $user->password));
    }
}
