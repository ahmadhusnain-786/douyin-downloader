<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'site_name',            'value' => 'Douyin Downloader',       'type' => 'string'],
            ['key' => 'site_description',     'value' => 'Download publicly available Douyin videos in the best available quality.', 'type' => 'string'],
            ['key' => 'contact_email',        'value' => 'contact@example.com',      'type' => 'string'],
            ['key' => 'downloader_enabled',   'value' => '1',                        'type' => 'bool'],
            ['key' => 'maintenance_mode',     'value' => '0',                        'type' => 'bool'],
            ['key' => 'rate_limit_resolve',   'value' => '10',                       'type' => 'int'],
            ['key' => 'rate_limit_download',  'value' => '20',                       'type' => 'int'],
            ['key' => 'cache_ttl',            'value' => '600',                      'type' => 'int'],
            ['key' => 'max_file_size',        'value' => '524288000',                'type' => 'int'],
            ['key' => 'download_token_ttl',   'value' => '600',                      'type' => 'int'],
        ];

        foreach ($defaults as $row) {
            Setting::updateOrCreate(
                ['key' => $row['key']],
                ['value' => $row['value'], 'type' => $row['type']],
            );
        }
    }
}