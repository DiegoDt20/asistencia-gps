<?php

namespace App\Console\Commands;

use App\Models\Urgencia;
use Illuminate\Console\Command;

class MarcarUrgenciasVencidas extends Command
{
    protected $signature = 'urgencias:vencidas';
    protected $description = 'Marca como NO JUSTIFICADA las urgencias cuyo plazo venció (RF 7.3)';

    public function handle(): int
    {
        $afectadas = Urgencia::where('estado', 'pendiente')
            ->whereDate('fecha_limite', '<', now()->toDateString())
            ->update(['estado' => 'no_justificada']);

        $this->info("Urgencias marcadas como NO JUSTIFICADA: {$afectadas}");

        return self::SUCCESS;
    }
}
