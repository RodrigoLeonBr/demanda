<?php
declare(strict_types=1);

function reuniaoCalendario(string $destino, string $titulo): int
{
    $diretor = [
        'id' => criarUsuario('dir-cal-' . bin2hex(random_bytes(4)) . '@teste.local', 'diretor'),
        'papel' => 'diretor',
    ];

    return Services\Reunioes::criar([
        'titulo' => $titulo,
        'data_hora' => '2026-12-01 09:00:00',
        'calendario_destino' => $destino,
    ], $diretor, '127.0.0.1');
}

function test_us065_falha_registra_para_reprocessar(): void
{
    $titulo = 'Reunião US065 ' . bin2hex(random_bytes(4));
    $reuniaoId = reuniaoCalendario('compartilhado', $titulo);

    $cliente = new class implements Services\AppsScript {
        public function criarEvento(string $titulo, string $inicioIso, string $calendario): string
        {
            throw new RuntimeException('HTTP 500');
        }
    };

    $lançou = false;
    try {
        Services\Reunioes::sincronizarCalendario($reuniaoId, $cliente);
    } catch (RuntimeException) {
        $lançou = true;
    }
    confere($lançou, 'sincronizarCalendario deveria relançar a falha');

    $st = db()->prepare('SELECT evento_google_id FROM reuniao WHERE id = ?');
    $st->execute([$reuniaoId]);
    igual(null, $st->fetchColumn());

    $stMov = db()->prepare(
        'SELECT 1 FROM movimentacao WHERE entidade = ? AND entidade_id = ? AND campo = ?'
    );
    $stMov->execute(['reuniao', $reuniaoId, 'calendario_falha']);
    confere($stMov->fetchColumn() !== false, 'falta movimentacao calendario_falha');
}

function test_us066_destino_ambos_dois_eventos(): void
{
    $titulo = 'Reunião US066 ' . bin2hex(random_bytes(4));
    $reuniaoId = reuniaoCalendario('ambos', $titulo);

    $estado = (object) ['chamadas' => 0, 'calendarios' => []];

    $cliente = new class($estado) implements Services\AppsScript {
        public function __construct(private object $estado)
        {
        }

        public function criarEvento(string $titulo, string $inicioIso, string $calendario): string
        {
            $this->estado->chamadas++;
            $this->estado->calendarios[] = $calendario;

            return $this->estado->chamadas === 1 ? 'evt-1' : 'evt-2';
        }
    };

    Services\Reunioes::sincronizarCalendario($reuniaoId, $cliente);

    igual(2, $estado->chamadas);
    igual(['compartilhado', 'pessoal'], $estado->calendarios);

    $st = db()->prepare('SELECT evento_google_id, evento_google_id_2 FROM reuniao WHERE id = ?');
    $st->execute([$reuniaoId]);
    $linha = $st->fetch(\PDO::FETCH_ASSOC);
    confere($linha !== false, 'reunião');
    igual('evt-1', $linha['evento_google_id']);
    igual('evt-2', $linha['evento_google_id_2']);
}