<?php

namespace App\Services;

use Database\Seeders\Preview\DemoDataSeeder;
use Database\Seeders\Preview\DemoUserSeeder;
use PDO;
use RuntimeException;
use Throwable;

final class DemoWorkspace
{
    private const MARKER = 1279673393;

    private function path(): string
    {
        $directory = realpath(storage_path('framework'));
        if (!$directory || $directory !== realpath(storage_path()).DIRECTORY_SEPARATOR.'framework') {
            throw new RuntimeException('Invalid demo directory.');
        }

        $file = $directory.DIRECTORY_SEPARATOR.'luckyforge-preview-v1.sqlite';
        if (is_link($file) || (file_exists($file) && (!is_file($file) || stat($file)['nlink'] !== 1))) {
            throw new RuntimeException('Unsafe demo path.');
        }
        foreach (config('database.connections') as $connection) {
            if (($connection['driver'] ?? null) === 'sqlite') {
                $database = $connection['database'] ?? '';
                if (strcasecmp(realpath($database) ?: $database, $file) === 0) {
                    throw new RuntimeException('Demo storage cannot be an application database.');
                }
            }
        }

        return $file;
    }

    private function connect(string $path, bool $write = false): PDO
    {
        $db = new PDO('sqlite:'.$path, null, null, [
            PDO::SQLITE_ATTR_OPEN_FLAGS => $write ? PDO::SQLITE_OPEN_READWRITE : PDO::SQLITE_OPEN_READONLY,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if (!$write) {
            $db->exec('PRAGMA query_only = ON');
        }

        return $db;
    }

    private function verify(PDO $db): void
    {
        if ((int) $db->query('PRAGMA application_id')->fetchColumn() !== self::MARKER) {
            throw new RuntimeException('Unrecognized database.');
        }
    }

    public function setup(): void
    {
        if (config('demo.mode') !== true || config('demo.read_only') !== true) {
            throw new RuntimeException('Disabled or unsafe demo settings.');
        }

        $path = $this->path();
        $new = !file_exists($path);
        if ($new) {
            $handle = fopen($path, 'xb');
            if (!$handle) {
                throw new RuntimeException('Cannot reserve demo file.');
            }
            fclose($handle);
            chmod($path, 0600);
        } else {
            $this->verify($this->connect($path));
        }

        $db = $this->connect($path, true);
        $db->beginTransaction();
        if ($new) {
            $db->exec('PRAGMA application_id = '.self::MARKER);
            $db->exec('CREATE TABLE demo_users (handle TEXT PRIMARY KEY, role TEXT UNIQUE, email TEXT UNIQUE, password TEXT, is_demo INTEGER NOT NULL CHECK(is_demo = 1))');
            $db->exec('CREATE TABLE demo_records (code TEXT PRIMARY KEY, module TEXT NOT NULL, item TEXT, context TEXT, status TEXT, amount INTEGER)');
        }
        $this->verify($db);
        (new DemoUserSeeder)->run($db);
        (new DemoDataSeeder)->run($db);
        $this->checkContents($db);
        $db->commit();
    }

    private function checkContents(PDO $db): array
    {
        $accounts = $db->query('SELECT * FROM demo_users WHERE is_demo = 1')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $modules = $db->query('SELECT DISTINCT module FROM demo_records')->fetchAll(PDO::FETCH_COLUMN);
        foreach (DemoCatalog::profiles() as $handle => $profile) {
            $user = $accounts[$handle] ?? null;
            if (!$user || $user['role'] !== $profile['role'] || $user['email'] !== $profile['email']
                || array_diff(array_keys($profile['modules']), $modules)) {
                throw new RuntimeException('Incomplete demo data.');
            }
        }

        return $accounts;
    }

    public function open(): ?PDO
    {
        if (config('demo.mode') !== true || config('demo.login') !== true || config('demo.read_only') !== true) {
            return null;
        }
        try {
            $file = $this->path();
            if (!is_file($file)) {
                return null;
            }
            $db = $this->connect($file);
            $this->verify($db);
            $this->checkContents($db);

            return $db;
        } catch (Throwable) {
            return null;
        }
    }

    public function account(string $handle): ?array
    {
        $db = $this->open();
        if (!$db || !isset(DemoCatalog::profiles()[$handle])) {
            return null;
        }
        $query = $db->prepare('SELECT * FROM demo_users WHERE handle = ? AND is_demo = 1');
        $query->execute([$handle]);

        return $query->fetch() ?: null;
    }
}
