<?php
declare(strict_types=1);

namespace Services;

final class Demandas
{
    public const MSG_PRAZO_DATA = 'Informe a data do prazo.';
    public const MSG_ORIGEM = 'Informe a origem.';
    public const MSG_BLOCO = 'Escolha o bloco.';
    public const MSG_ESFORCO = 'Acima de 60 min, informe uma próxima ação de até 30 min.';
    public const MSG_DUPLICADO = 'Já existe uma demanda com este protocolo.';

    /** @return list<string> */
    public static function codigosOrigem(): array
    {
        return ['1doc', 'email', 'whatsapp', 'presencial', 'reuniao', 'interno', 'outro'];
    }

    public static function origemValida(string $codigo): bool
    {
        return in_array($codigo, self::codigosOrigem(), true);
    }

    public static function digitos(string $texto): string
    {
        return preg_replace('/\D/', '', $texto) ?? '';
    }

    /** @return list<array{id:int}> */
    public static function buscar(string $termo, array $usuario): array
    {
        $busca = self::digitos($termo);
        if ($busca === '') {
            return [];
        }

        $papel = (string) ($usuario['papel'] ?? '');
        if ($papel === 'diretor') {
            $st = db()->query('SELECT id, protocolo, referencia_origem FROM demanda');
        } else {
            $visiveis = Acesso::blocosVisiveis($usuario);
            if ($visiveis === []) {
                return [];
            }
            $marcadores = implode(',', array_fill(0, count($visiveis), '?'));
            $st = db()->prepare(
                "SELECT id, protocolo, referencia_origem FROM demanda
                 WHERE restrita_diretor = 0 AND bloco_id IN ($marcadores)"
            );
            $st->execute($visiveis);
        }

        $achados = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $proto = self::digitos((string) ($linha['protocolo'] ?? ''));
            $ref = self::digitos((string) ($linha['referencia_origem'] ?? ''));
            if ($proto === $busca || $ref === $busca) {
                $achados[] = ['id' => (int) $linha['id']];
            }
        }

        return $achados;
    }

    /** @return array{id:?int, aviso:?string} */
    public static function criar(array $entrada, array $usuario, string $ip): array
    {
        $titulo = trim((string) ($entrada['titulo'] ?? ''));
        if ($titulo === '') {
            throw new \InvalidArgumentException('Informe o título.');
        }

        $canal = trim((string) ($entrada['canal_origem'] ?? ''));
        if ($canal === '' || !self::origemValida($canal)) {
            throw new \InvalidArgumentException(self::MSG_ORIGEM);
        }

        $prazo = Prazo::resolver(
            (string) ($entrada['prazo_status'] ?? ''),
            isset($entrada['prazo_data']) ? (string) $entrada['prazo_data'] : null
        );

        $blocoId = self::resolverBloco($entrada, $usuario);

        $esforco = $entrada['esforco_estimado_min'] ?? null;
        if ($esforco !== null && (int) $esforco > 60) {
            $proximaAcao = trim((string) ($entrada['proxima_acao'] ?? ''));
            if ($proximaAcao === '') {
                throw new \InvalidArgumentException(self::MSG_ESFORCO);
            }
        }

        $referencia = trim((string) ($entrada['referencia_origem'] ?? ''));
        $aviso = null;
        $digitosRef = self::digitos($referencia);
        if ($canal === '1doc' && $digitosRef !== '') {
            if (self::protocoloJaExiste($digitosRef)) {
                if (($entrada['confirmar_duplicidade'] ?? 0) != 1) {
                    return ['id' => null, 'aviso' => self::MSG_DUPLICADO];
                }
                $aviso = self::MSG_DUPLICADO;
            }
        }

        $protocolo = ($canal === '1doc' && $referencia !== '') ? $referencia : null;
        $referenciaGravar = $referencia !== '' ? $referencia : null;

        $usuarioId = (int) $usuario['id'];
        $proximaAcaoVal = trim((string) ($entrada['proxima_acao'] ?? ''));
        $proximaAcao = $proximaAcaoVal !== '' ? $proximaAcaoVal : null;
        $proximaData = isset($entrada['proxima_acao_data']) && $entrada['proxima_acao_data'] !== ''
            ? (string) $entrada['proxima_acao_data']
            : null;
        $esforcoGravar = $esforco !== null ? (int) $esforco : null;

        db()->prepare(
            'INSERT INTO demanda (
                titulo, bloco_id, canal_origem, protocolo, referencia_origem,
                prazo_status, prazo_data, status, criado_por,
                proxima_acao, proxima_acao_data, esforco_estimado_min
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $titulo,
            $blocoId,
            $canal,
            $protocolo,
            $referenciaGravar,
            $prazo['status'],
            $prazo['data'],
            'entrada',
            $usuarioId,
            $proximaAcao,
            $proximaData,
            $esforcoGravar,
        ]);

        $id = (int) db()->lastInsertId();

        Auditoria::registrar('demanda', $id, 'titulo', null, $titulo, $usuarioId, $ip);
        if ($referenciaGravar !== null) {
            Auditoria::registrar('demanda', $id, 'referencia_origem', null, $referenciaGravar, $usuarioId, $ip);
        }

        return ['id' => $id, 'aviso' => $aviso];
    }

    private static function resolverBloco(array $entrada, array $usuario): int
    {
        $bruto = $entrada['bloco_id'] ?? null;
        if ($bruto === null || $bruto === '') {
            if (($usuario['papel'] ?? '') === 'diretor') {
                return (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar' LIMIT 1")->fetchColumn();
            }

            $visiveis = Acesso::blocosVisiveis($usuario);
            if (count($visiveis) === 1) {
                return $visiveis[0];
            }

            throw new \InvalidArgumentException(self::MSG_BLOCO);
        }

        $blocoId = (int) $bruto;
        if (!Acesso::podeEditar($usuario, $blocoId)) {
            throw new \InvalidArgumentException('Sem permissão.');
        }

        return $blocoId;
    }

    private static function protocoloJaExiste(string $digitosRef): bool
    {
        $st = db()->query(
            'SELECT protocolo, referencia_origem FROM demanda
             WHERE protocolo IS NOT NULL OR referencia_origem IS NOT NULL'
        );

        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            if (self::digitos((string) ($linha['protocolo'] ?? '')) === $digitosRef) {
                return true;
            }
            if (self::digitos((string) ($linha['referencia_origem'] ?? '')) === $digitosRef) {
                return true;
            }
        }

        return false;
    }
}