<?php
declare(strict_types=1);

return [
    'entrada' => ['triagem', 'arquivada'],
    'triagem' => ['em_execucao', 'arquivada'],
    'em_execucao' => ['aguardando_terceiros', 'em_revisao', 'concluida'],
    'aguardando_terceiros' => ['em_execucao', 'arquivada'],
    'em_revisao' => ['em_execucao', 'concluida'],
    'concluida' => [],
    'arquivada' => [],
];