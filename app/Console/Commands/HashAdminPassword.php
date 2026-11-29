<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

class HashAdminPassword extends Command
{
    protected $signature = 'admin:hash-password';

    protected $description = 'Gera um hash para a senha inicial do administrador';

    public function handle(): int
    {
        $value = password('Senha do administrador');

        if (strlen($value) < 12) {
            $this->error('A senha deve ter pelo menos 12 caracteres.');

            return self::FAILURE;
        }

        $this->line(Hash::make($value));

        return self::SUCCESS;
    }
}
