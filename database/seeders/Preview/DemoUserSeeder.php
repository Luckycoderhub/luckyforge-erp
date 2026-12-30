<?php

namespace Database\Seeders\Preview;

use App\Services\DemoCatalog;
use Illuminate\Support\Facades\Hash;
use PDO;

final class DemoUserSeeder
{
    public function run(PDO $db): void
    {
        $existing = $db->query('SELECT handle FROM demo_users')->fetchAll(PDO::FETCH_COLUMN);
        $insert = $db->prepare('INSERT INTO demo_users (handle, role, email, password, is_demo) VALUES (?, ?, ?, ?, 1)');
        foreach (DemoCatalog::profiles() as $handle => $profile) {
            if (!in_array($handle, $existing, true)) {
                $insert->execute([$handle, $profile['role'], $profile['email'], Hash::make(DemoCatalog::PASSWORD)]);
            }
        }
    }
}
