<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\HasTestRoles;

class UserPolicyUnitTest extends TestCase
{
    use HasTestRoles, RefreshDatabase;

    private UserPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new UserPolicy;
        $this->setUpRoles();
    }

    public function test_admin_and_manager_can_view_any_users()
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $manager = $this->createUserWithRole($this->managerRole);
        $user = $this->createUserWithRole($this->userRole);

        $this->assertTrue($this->policy->viewAny($admin));
        $this->assertTrue($this->policy->viewAny($manager));
        $this->assertFalse($this->policy->viewAny($user));
    }

    public function test_any_user_can_view_other_user()
    {
        $user = $this->createUserWithRole($this->userRole);
        $other = $this->createUserWithRole($this->userRole);

        $this->assertFalse($this->policy->view($user, $other));
    }

    public function test_admin_can_update_any_user()
    {
        $admin = $this->createUserWithRole($this->adminRole);
        $user = $this->createUserWithRole($this->userRole);

        $this->assertTrue($this->policy->update($admin, $user));
    }

    public function test_user_can_update_only_self()
    {
        $user = $this->createUserWithRole($this->userRole);
        $other = $this->createUserWithRole($this->userRole);

        $this->assertTrue($this->policy->update($user, $user));
        $this->assertFalse($this->policy->update($user, $other));
    }
}
