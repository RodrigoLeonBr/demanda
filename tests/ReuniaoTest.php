<?php
declare(strict_types=1);

function test_m012_seis_roteiros_e_descarte(): void
{
    $n = (int) db()->query('SELECT COUNT(*) FROM template_quebra')->fetchColumn();
    igual(6, $n);
    confere(colunaExiste('ata_item', 'descarte_motivo'), 'falta ata_item.descarte_motivo');
    $st = db()->prepare('SELECT etapas_json FROM template_quebra WHERE nome = ?');
    $st->execute(['Contrato']);
    $etapas = json_decode((string) $st->fetchColumn(), true);
    igual(3, count($etapas));
    igual('Ler o pedido', $etapas[0]['descricao']);
}