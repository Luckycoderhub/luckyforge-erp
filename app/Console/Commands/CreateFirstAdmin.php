<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateFirstAdmin extends Command
{
    protected $signature = 'luckyforge:admin';
    protected $description = 'Initialize roles and create the first administrator on an empty installation';

    public function handle(): int
    {
        if (User::exists()) {
            $this->error('Users already exist. Manage accounts through the application.');
            return self::FAILURE;
        }

        $data = Validator::make([
            'name' => $this->ask('Full name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (12 or more characters)'),
        ], ['name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'password' => 'required|string|min:12|max:72'])->validate();

        DB::transaction(function () use ($data) {
            app(RbacSeeder::class)->run();
            $data['password'] = Hash::make($data['password']);
            $user = User::create($data + ['role' => Role::ADMIN, 'is_active' => true]);
            $user->roles()->sync(\App\Models\Role::where('slug', 'admin')->firstOrFail()->id);
        });

        $this->info('Administrator created.');
        return self::SUCCESS;
    }
}
