<?php
declare(strict_types=1);

namespace Services;

interface AppsScript
{
    public function criarEvento(string $titulo, string $inicioIso, string $calendario): string;
}