<?php

namespace App\Models;

use Timadey\LazySettings\SettingsStore;

class AppSettings extends SettingsStore
{
    protected static string $table = 'settings';

    protected static string $enum = AppSettingsEnum::class;
}
