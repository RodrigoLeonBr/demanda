<?php
declare(strict_types=1);

namespace Services;

final class Delegacoes
{
    public const MSG_PRAZO = 'Informe o prazo de retorno.';
    public const MSG_RESPONSAVEL = 'Escolha quem recebe a delegação.';

    public static function criar(int $demandaId, array $entrada, array $usuario, string $ip): int
    {
        $paraBruto = $entrada['para_usuario_id'] ?? null;
        if ($paraBruto === null || $paraBruto === '') {
            throw new \InvalidArgumentException(self::MSG_RESPONSAVEL);
        }
        $paraId = (int) $paraBruto;
        $stPara = db()->prepare('SELECT 1 FROM usuario WHERE id = ? AND ativo = 1');
        $stPara->execute([$paraId]);
        if ($stPara->fetchColumn() === false) {
            throw new \InvalidArgumentException(self::MSG_RESPONSAVEL);
        }

        $prazo = $entrada['prazo_retorno'] ?? null;
        if ($prazo === null || $prazo === '' || !self::dataIso($prazo)) {
            throw new \InvalidArgumentException(self::MSG_PRAZO);
        }
        $prazoRetorno = (string) $prazo;

        $stDemanda = db()->prepare('SELECT 1 FROM demanda WHERE id = ?');
        $stDemanda->execute([$demandaId]);
        if ($stDemanda->fetchColumn() === false) {
            throw new \RuntimeException('Demanda não encontrada.');
        }

        $deId = (int) $usuario['id'];

        db()->prepare(
            'INSERT INTO delegacao (
                demanda_id, de_usuario_id, para_usuario_id, prazo_retorno, status_cobranca, proxima_cobranca_em
            ) VALUES (?,?,?,?,?,?)'
        )->execute([
            $demandaId,
            $deId,
            $paraId,
            $prazoRetorno,
            'pendente',
            $prazoRetorno,
        ]);

        $id = (int) db()->lastInsertId();
        Auditoria::registrar('delegacao', $id, 'criada', null, (string) $id, $deId, $ip);

        return $id;
    }

    private static function dataIso(mixed $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', (string) $valor);

        return $dt !== false && $dt->format('Y-m-d') === (string) $valor;
    }
}