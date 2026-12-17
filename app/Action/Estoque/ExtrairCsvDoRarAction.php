<?php

namespace App\Action\Estoque;

use DomainException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class ExtrairCsvDoRarAction
{
    public function execute(string $rar, string $destino): string
    {
        // Comando em array: o Laravel escapa cada parte, sem risco de injeção.
        // e   = extrai ignorando as pastas internas do RAR
        // -o+ = sobrescreve se já existir | -p- = não pede senha | -inul = sem mensagens
        $resultado = Process::timeout(600)->run([
            config('services.unrar.path'),
            'e', '-o+', '-p-', '-inul',
            $rar,
            $destino . DIRECTORY_SEPARATOR,
        ]);

        if ($resultado->failed()) {
            throw new DomainException('Não foi possível extrair o RAR (corrompido ou com senha?).');
        }

        foreach (File::files($destino) as $arquivo) {
            if (strtolower($arquivo->getExtension()) === 'csv') {
                return $arquivo->getPathname();
            }
        }

        throw new DomainException('Nenhum CSV encontrado dentro do RAR.');
    }
}
