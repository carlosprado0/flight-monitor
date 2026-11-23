<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;

final class CheckMigrations extends Command
{
    protected $signature = 'migrations:check';

    protected $description = 'Falha quando há migrations pendentes no banco configurado';

    public function handle(Migrator $migrator): int
    {
        $ran = $migrator->getRepository()->getRan();
        $pending = array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $ran);
        if ($pending === []) {
            $this->info('Schema atualizado.');

            return self::SUCCESS;
        }

        $this->error('Migrations pendentes: '.implode(', ', $pending));

        return self::FAILURE;
    }
}
