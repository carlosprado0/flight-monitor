<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

final class CreateOwner extends Command
{
    protected $signature = 'owner:create {email} {--name=}';

    protected $description = 'Create the sole Flight Monitor owner interactively.';

    public function handle(): int
    {
        if (User::exists()) {
            $this->error('Já existe uma conta proprietária.');

            return self::FAILURE;
        }$password = $this->secret('Senha');
        if (! $password) {
            $this->error('Senha obrigatória.');

            return self::INVALID;
        }User::create(['name' => $this->option('name') ?: 'Proprietário', 'email' => $this->argument('email'), 'password' => $password]);
        $this->info('Conta criada.');

        return self::SUCCESS;
    }
}
