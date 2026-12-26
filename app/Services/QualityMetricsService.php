<?php
declare(strict_types=1);

namespace app\Services;

use Config\Database;
use PDO;
use Throwable;

/**
 * Serviço de Métricas e Indicadores de Qualidade de Produto e Operação (ISO/IEC 25020 & ISO 9001).
 * Calcula em tempo real os indicadores consolidados a partir do banco de dados da DevSolutio.
 */
final class QualityMetricsService
{
    public static function coletarIndicadores(): array
    {
        $metrics = [
            'itsm_total_chamados'         => 0,
            'itsm_finalizados'            => 0,
            'itsm_taxa_resolucao_pct'     => 0.0,
            'itsm_tempo_medio_horas'      => 0.0,
            'orc_total'                   => 0,
            'orc_aprovados'               => 0,
            'orc_rejeitados'              => 0,
            'orc_taxa_aprovacao_pct'      => 0.0,
            'integracoes_total'           => 0,
            'integracoes_erros'           => 0,
            'integracoes_taxa_erro_pct'   => 0.0,
            'catalogo_total_produtos'     => 0,
            'catalogo_com_ncm'            => 0,
            'catalogo_conformidade_nfe'   => 0.0,
            'audit_logs_30d'              => 0,
            'projetos_com_requisitos_pct' => 0.0,
        ];

        try {
            $pdo = Database::connection();

            // 1. ITSM — Tempo médio de atendimento e taxa de resolução
            $rowItsm = $pdo->query("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'finalizado' THEN 1 ELSE 0 END) AS finalizados,
                    AVG(CASE WHEN status = 'finalizado' AND closed_at IS NOT NULL AND created_at IS NOT NULL
                             THEN GREATEST(0, TIMESTAMPDIFF(MINUTE, created_at, closed_at))
                             ELSE NULL END) AS media_min
                FROM tickets
            ")->fetch(PDO::FETCH_ASSOC) ?: [];

            $metrics['itsm_total_chamados'] = (int)($rowItsm['total'] ?? 0);
            $metrics['itsm_finalizados'] = (int)($rowItsm['finalizados'] ?? 0);
            if ($metrics['itsm_total_chamados'] > 0) {
                $metrics['itsm_taxa_resolucao_pct'] = round(($metrics['itsm_finalizados'] / $metrics['itsm_total_chamados']) * 100, 1);
            }
            $metrics['itsm_tempo_medio_horas'] = round(((float)($rowItsm['media_min'] ?? 0)) / 60, 2);

            // 2. Orçamentos — Taxa de aprovação
            $rowOrc = $pdo->query("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'aprovado' THEN 1 ELSE 0 END) AS aprovados,
                    SUM(CASE WHEN status = 'rejeitado' THEN 1 ELSE 0 END) AS rejeitados
                FROM budgets
            ")->fetch(PDO::FETCH_ASSOC) ?: [];

            $metrics['orc_total'] = (int)($rowOrc['total'] ?? 0);
            $metrics['orc_aprovados'] = (int)($rowOrc['aprovados'] ?? 0);
            $metrics['orc_rejeitados'] = (int)($rowOrc['rejeitados'] ?? 0);
            $decididos = $metrics['orc_aprovados'] + $metrics['orc_rejeitados'];
            if ($decididos > 0) {
                $metrics['orc_taxa_aprovacao_pct'] = round(($metrics['orc_aprovados'] / $decididos) * 100, 1);
            } elseif ($metrics['orc_total'] > 0) {
                $metrics['orc_taxa_aprovacao_pct'] = round(($metrics['orc_aprovados'] / $metrics['orc_total']) * 100, 1);
            }

            // 3. Integrações (Notificações + Webhooks Mercado Pago) — Taxa de erro
            $intTotal = 0;
            $intErros = 0;
            try {
                $rNotif = $pdo->query("
                    SELECT COUNT(*) AS tot,
                           SUM(CASE WHEN status IN ('erro', 'falha', 'failed') THEN 1 ELSE 0 END) AS errs
                    FROM notificacoes_log
                ")->fetch(PDO::FETCH_ASSOC) ?: [];
                $intTotal += (int)($rNotif['tot'] ?? 0);
                $intErros += (int)($rNotif['errs'] ?? 0);
            } catch (Throwable $e) {
                // ignora se tabela não existir
            }
            try {
                $rWh = $pdo->query("
                    SELECT COUNT(*) AS tot,
                           SUM(CASE WHEN processado_ok = 0 THEN 1 ELSE 0 END) AS errs
                    FROM mp_webhook_logs
                ")->fetch(PDO::FETCH_ASSOC) ?: [];
                $intTotal += (int)($rWh['tot'] ?? 0);
                $intErros += (int)($rWh['errs'] ?? 0);
            } catch (Throwable $e) {
                // ignora se tabela não existir
            }
            $metrics['integracoes_total'] = $intTotal;
            $metrics['integracoes_erros'] = $intErros;
            if ($intTotal > 0) {
                $metrics['integracoes_taxa_erro_pct'] = round(($intErros / $intTotal) * 100, 1);
            }

            // 4. Conformidade Fiscal NF-e do Catálogo de Produtos
            try {
                $rCat = $pdo->query("
                    SELECT COUNT(*) AS tot,
                           SUM(CASE WHEN ncm IS NOT NULL AND TRIM(ncm) <> '' THEN 1 ELSE 0 END) AS com_ncm
                    FROM catalogo_itens
                    WHERE tipo = 'produto' AND ativo = 1
                ")->fetch(PDO::FETCH_ASSOC) ?: [];
                $metrics['catalogo_total_produtos'] = (int)($rCat['tot'] ?? 0);
                $metrics['catalogo_com_ncm'] = (int)($rCat['com_ncm'] ?? 0);
                if ($metrics['catalogo_total_produtos'] > 0) {
                    $metrics['catalogo_conformidade_nfe'] = round(($metrics['catalogo_com_ncm'] / $metrics['catalogo_total_produtos']) * 100, 1);
                }
            } catch (Throwable $e) {
                // ignora
            }

            // 5. Trilha de Auditoria (ISO/IEC 33000) — últimos 30 dias
            try {
                $metrics['audit_logs_30d'] = (int)$pdo->query("
                    SELECT COUNT(*) FROM audit_logs
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                ")->fetchColumn();
            } catch (Throwable $e) {
                // ignora
            }

            // 6. Rastreabilidade de Requisitos ISO/IEC/IEEE 29148 em Projetos
            try {
                $rProj = $pdo->query("
                    SELECT COUNT(*) AS tot,
                           SUM(CASE WHEN (requisitos_partes_interessadas IS NOT NULL AND TRIM(requisitos_partes_interessadas) <> '')
                                      OR (requisitos_sistema IS NOT NULL AND TRIM(requisitos_sistema) <> '')
                                      OR (criterios_aceite IS NOT NULL AND TRIM(criterios_aceite) <> '')
                                    THEN 1 ELSE 0 END) AS com_req
                    FROM projetos_software
                    WHERE deleted_at IS NULL
                ")->fetch(PDO::FETCH_ASSOC) ?: [];
                $totP = (int)($rProj['tot'] ?? 0);
                $comP = (int)($rProj['com_req'] ?? 0);
                if ($totP > 0) {
                    $metrics['projetos_com_requisitos_pct'] = round(($comP / $totP) * 100, 1);
                }
            } catch (Throwable $e) {
                // ignora
            }
        } catch (Throwable $e) {
            error_log('[QualityMetricsService::coletarIndicadores] ' . $e->getMessage());
        }

        return $metrics;
    }
}
