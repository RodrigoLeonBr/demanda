<?php
declare(strict_types=1);

namespace Services;

final class Roteiros
{
    /** @return list<array{id:int,nome:string}> */
    public static function listar(): array
    {
        $st = db()->query('SELECT id, nome FROM template_quebra WHERE ativo = 1 ORDER BY nome');
        $lista = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $lista[] = [
                'id' => (int) $linha['id'],
                'nome' => (string) $linha['nome'],
            ];
        }

        return $lista;
    }

    public static function aplicar(int $demandaId, int $templateId, array $usuario, string $ip): int
    {
        $demanda = Demandas::porId($demandaId, $usuario, $ip);
        if ($demanda === null) {
            throw new \RuntimeException('Demanda não encontrada.');
        }

        $st = db()->prepare('SELECT id, etapas_json, ativo FROM template_quebra WHERE id = ?');
        $st->execute([$templateId]);
        $tpl = $st->fetch(\PDO::FETCH_ASSOC);
        if ($tpl === false || (int) $tpl['ativo'] !== 1) {
            throw new \InvalidArgumentException('Roteiro não encontrado.');
        }

        $etapas = json_decode((string) $tpl['etapas_json'], true);
        if (!is_array($etapas)) {
            throw new \InvalidArgumentException('Roteiro não encontrado.');
        }

        $criadas = 0;
        foreach ($etapas as $etapa) {
            if (!is_array($etapa) || !isset($etapa['descricao'])) {
                continue;
            }
            $entrada = ['descricao' => (string) $etapa['descricao']];
            if (array_key_exists('esforco_min', $etapa) && $etapa['esforco_min'] !== null && $etapa['esforco_min'] !== '') {
                $entrada['esforco_min'] = (int) $etapa['esforco_min'];
            }
            Subtarefas::adicionar($demandaId, $entrada, $usuario, $ip);
            $criadas++;
        }

        return $criadas;
    }
}