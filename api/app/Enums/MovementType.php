<?php

namespace App\Enums;

enum MovementType: string
{
    case Entrada = 'entrada';
    case Saida = 'saida';

    public function opposite(): self
    {
        return $this === self::Entrada ? self::Saida : self::Entrada;
    }

    public function label(): string
    {
        return $this === self::Entrada ? 'Entrada' : 'Saída';
    }
}
