<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected ?User $defaultAdmin = null;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->shouldAuthenticateDefaultUser()) {
            $this->defaultAdmin = User::factory()->create([
                'name' => 'Test Suite Admin',
                'email' => 'admin_' . uniqid() . '@erp.local',
                'role' => Role::ADMIN,
            ]);

            $this->actingAs($this->defaultAdmin);
        }
    }

    /**
     * Determine whether the default test runner automatically authenticates an Admin.
     * Guest/unauthenticated test suites (like AuthAndRbacTest) override this to return false.
     */
    protected function shouldAuthenticateDefaultUser(): bool
    {
        return true;
    }
}

