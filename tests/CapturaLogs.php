<?php

namespace Tests;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

trait CapturaLogs
{
    protected array $registros = [];

    protected function capturarLogs(): void
    {
        Event::listen(MessageLogged::class, function (MessageLogged $registro): void {
            $this->registros[] = $registro;
        });
    }

    protected function registro(string $mensaje): ?MessageLogged
    {
        foreach ($this->registros as $registro) {
            if ($registro->message === $mensaje) {
                return $registro;
            }
        }

        return null;
    }
}
