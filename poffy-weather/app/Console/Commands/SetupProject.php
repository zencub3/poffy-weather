<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SetupProject extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Prepare the local app key, database, and Cagayan location data';

    public function handle(): int
    {
        if (! $this->laravel->environment(['local', 'testing'])) {
            $this->components->error('Project setup is only available in local and testing environments.');

            return self::FAILURE;
        }

        if (! File::exists($this->laravel->environmentFilePath())) {
            $this->components->error('Create .env from .env.example first, or run composer setup.');

            return self::FAILURE;
        }

        if (blank(config('app.key')) && $this->call('key:generate', ['--no-interaction' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $connection = DB::connection();
        $database = $connection->getDatabaseName();

        if ($connection instanceof SQLiteConnection && $database !== ':memory:' && ! File::exists($database)) {
            File::ensureDirectoryExists(dirname($database));
            File::put($database, '');
        }

        return $this->call('migrate', ['--seed' => true, '--no-interaction' => true]);
    }
}
