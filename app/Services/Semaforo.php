<?php
declare(strict_types=1);

namespace Services;

/**
 * Urgência calculada na hora da consulta: semáforo de prazo, dias sem movimentação e travada.
 * Nada é gravado e nada depende de cron. Dias corridos, sem feriados, fuso America/Sao_Paulo.
 */
final class Semaforo
{
    /** Limiares usados quando a chave não existe em configuracao. */
    public const PADRAO = ['atencao' => 7, 'critico' => 3, 'travada' => 3];

    /** Ordem: prioridade manual (alta→baixa→sem), depois prazo definido antes, data mais antiga. */
    public const ORDEM_SQL = "CASE d.prioridade WHEN 'alta' THEN 0 WHEN 'media' THEN 1 WHEN 'baixa' THEN 2 ELSE 3 END, CASE WHEN d.prazo_status = 'definido' THEN 0 ELSE 1 END, d.prazo_data, d.id";

    /** Status em que ficar parado trava a demanda. Aguardando terceiros tem a própria data de cobrança. */
    public const TRAVAVEIS = ['entrada', 'triagem', 'em_execucao', 'em_revisao'];

    private const CHAVES = ['dias_prazo_atencao' => 'atencao', 'dias_prazo_critico' => 'critico', 'dias_estagnacao' => 'travada'];

    public static function hoje(): string
    {
        return date('Y-m-d');
    }

    /** @return array{atencao:int,critico:int,travada:int} */
    public static function limites(): array
    {
        $limites = self::PADRAO;
        $st = db()->query(
            "SELECT chave, valor FROM configuracao WHERE chave IN ('dias_prazo_atencao', 'dias_prazo_critico', 'dias_estagnacao')"
        );
        foreach ($st->fetchAll(\PDO::FETCH_KEY_PAIR) as $chave => $valor) {
            $limites[self::CHAVES[$chave]] = (int) $valor;
        }

        return $limites;
    }

    /** Dias corridos de $de até $ate; só a parte da data conta. */
    public static function diasEntre(string $de, string $ate): int
    {
        $a = new \DateTimeImmutable(substr($de, 0, 10));
        $b = new \DateTimeImmutable(substr($ate, 0, 10));

        return (int) $a->diff($b)->format('%r%a');
    }

    public static function emDias(int $n): string
    {
        return $n === 1 ? '1 dia' : $n . ' dias';
    }

    /**
     * @param array{atencao:int,critico:int,travada:int} $limites
     * @return array{nivel:string,dias:?int,marca:string,rotulo:string,classe:string}
     */
    public static function nivel(string $prazoStatus, ?string $prazoData, string $hoje, array $limites = self::PADRAO): array
    {
        if ($prazoStatus !== 'definido' || $prazoData === null || $prazoData === '') {
            return [
                'nivel' => 'neutro',
                'dias' => null,
                'marca' => '',
                'rotulo' => Prazo::rotulo($prazoStatus, null),
                'classe' => 'sem-sem-prazo',
            ];
        }

        $dias = self::diasEntre($hoje, $prazoData);
        $ddmm = substr($prazoData, 8, 2) . '/' . substr($prazoData, 5, 2);
        [$nivel, $marca, $rotulo] = match (true) {
            $dias < 0 => ['atrasado', 'Atrasada ' . self::emDias(-$dias), 'Atrasada ' . self::emDias(-$dias)],
            $dias === 0 => ['critico', 'Hoje', 'Hoje'],
            $dias <= $limites['critico'] => ['critico', 'D-' . $dias, 'D-' . $dias . ' · ' . $ddmm],
            $dias <= $limites['atencao'] => ['atencao', 'D-' . $dias, 'D-' . $dias . ' · ' . $ddmm],
            default => ['neutro', '', Prazo::rotulo('definido', $prazoData)],
        };

        return ['nivel' => $nivel, 'dias' => $dias, 'marca' => $marca, 'rotulo' => $rotulo, 'classe' => 'sem-' . $nivel];
    }

    public static function parada(int $dias): string
    {
        return $dias <= 0 ? 'movimentada hoje' : self::emDias($dias) . ' sem movimentação';
    }

    public static function travada(string $status, int $diasParada, int $limite): bool
    {
        // ponytail: "mais de N dias", como o mockup e a US-040. Se o PO escolher a US-047 literal, troque > por >= (Perguntas ao PO, item 3).
        return in_array($status, self::TRAVAVEIS, true) && $diasParada > $limite;
    }
}