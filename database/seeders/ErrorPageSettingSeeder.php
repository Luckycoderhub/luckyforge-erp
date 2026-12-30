<?php

namespace Database\Seeders;

use App\Models\ErrorPageSetting;
use Illuminate\Database\Seeder;

class ErrorPageSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defs = ErrorPageSetting::defaultDefinitions();

        foreach ($defs as $code => $data) {
            ErrorPageSetting::updateOrCreate(
                ['status_code' => $code],
                $data
            );
        }
    }
}
