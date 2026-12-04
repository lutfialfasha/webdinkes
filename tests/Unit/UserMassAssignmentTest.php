<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserMassAssignmentTest extends TestCase
{
    public function test_mass_assignment_does_not_change_role_or_activity_status(): void
    {
        $user = new User;
        $user->role = 'student';
        $user->is_active = true;

        $user->fill([
            'role' => 'admin',
            'is_active' => false,
        ]);

        $this->assertSame('student', $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_trusted_direct_assignment_can_set_role_and_activity_status(): void
    {
        $user = new User;
        $user->role = 'admin';
        $user->is_active = false;

        $this->assertSame('admin', $user->role);
        $this->assertFalse($user->is_active);
    }
}
