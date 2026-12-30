<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailDispatchCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_dispatch_command_rejects_invalid_recipient_before_connecting(): void
    {
        $this->artisan('mail:test-dispatch', ['email' => 'not-an-email'])
            ->expectsOutput('Provide a valid recipient email address.')
            ->assertExitCode(2);
    }
}
