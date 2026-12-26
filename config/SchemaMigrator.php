<?php
declare(strict_types=1);

namespace Config;

use PDO;
use Throwable;

/**
 * Aplicador idempotente do schema v3 via PDO (100% aditivo, sem perda de dados).
 * Garante que todas as tabelas dos novos módulos e colunas corrigidas existam no MySQL
 * mesmo que o administrador ainda não tenha importado o .sql manualmente no phpMyAdmin.
 */
final class SchemaMigrator
{
    private static bool $checkedInProcess = false;

    public static function ensureIfNeeded(): void
    {
        if (self::$checkedInProcess || !empty($_SESSION['__schema_v6_3_ready'])) {
            return;
        }
        self::$checkedInProcess = true;

        try {
            $pdo = Database::connection();
            if (self::isAlreadyMigrated($pdo)) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['__schema_v6_3_ready'] = true;
                }
                return;
            }

            self::migrate($pdo);

            if (self::isAlreadyMigrated($pdo) && session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['__schema_v6_3_ready'] = true;
            }
        } catch (Throwable $e) {
            error_log('[SchemaMigrator] Aviso ao verificar/migrar schema v6.3: ' . $e->getMessage());
        }
    }

    public static function isAlreadyMigrated(PDO $pdo): bool
    {
        $requiredTables = [
            'avulso_services', 'budgets', 'budget_items', 'projetos_software', 'financeiro_contabil', 'financeiro_config',
            'mkt_projetos', 'mkt_plataformas', 'mkt_documento_revisoes', 'mkt_etapas', 'mkt_comentarios', 'mkt_anexos', 'mkt_aprovacoes_log',
            'os_ordens', 'os_fotos', 'os_orcamento_itens', 'os_aprovacoes_log', 'os_mao_obra_catalogo',
            'mp_configuracoes', 'mp_config_auditoria', 'mp_pagamentos', 'mp_webhook_logs', 'notificacoes_log',
            'catalogo_itens', 'vendas', 'venda_itens', 'mensagens_automaticas_config', 'ticket_historico',
            'rede_catalogo_itens', 'rede_catalogo_kits_itens', 'rede_projetos_os', 'rede_orcamento_itens',
            'rede_diagnosticos', 'rede_topologia_nos', 'rede_racks', 'rede_rack_equipamentos',
            'rede_mapeamento_portas', 'rede_diario_fotos', 'audit_logs',
        ];

        $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ({$placeholders})
        ");
        $stmt->execute($requiredTables);
        if ((int)$stmt->fetchColumn() < count($requiredTables)) {
            return false;
        }

        return self::columnExists($pdo, 'users', 'observacoes_internas')
            && self::columnExists($pdo, 'users', 'informacoes_cliente')
            && self::columnExists($pdo, 'users', 'tipo_pessoa')
            && self::columnExists($pdo, 'users', 'parent_client_id')
            && self::columnExists($pdo, 'users', 'deleted_at')
            && self::columnExists($pdo, 'users', 'forcar_troca_senha')
            && self::columnExists($pdo, 'companies', 'papel_timbrado_url')
            && self::columnExists($pdo, 'assets', 'categoria')
            && self::columnExists($pdo, 'contracts', 'dia_vencimento')
            && self::columnExists($pdo, 'invoices', 'arquivo_xml_url')
            && self::columnExists($pdo, 'budgets', 'pagar_depois')
            && self::columnExists($pdo, 'budgets', 'pago')
            && self::columnExists($pdo, 'budgets', 'requisitos_escopo')
            && self::columnExists($pdo, 'budgets', 'criterios_aceite')
            && self::columnExists($pdo, 'avulso_services', 'mp_pagamento_id')
            && self::columnExists($pdo, 'tickets', 'prioridade')
            && self::columnExists($pdo, 'tickets', 'categoria')
            && self::columnExists($pdo, 'tickets', 'solicitante_nome')
            && self::columnExists($pdo, 'tickets', 'os_id')
            && self::columnExists($pdo, 'tickets', 'requisitos_solicitacao')
            && self::columnExists($pdo, 'tickets', 'criterios_aceite')
            && self::columnExists($pdo, 'projetos_software', 'requisitos_partes_interessadas')
            && self::columnExists($pdo, 'projetos_software', 'criterios_aceite')
            && self::columnExists($pdo, 'projetos_software', 'deleted_at')
            && self::columnExists($pdo, 'mp_pagamentos', 'baixa_plataforma')
            && self::columnExists($pdo, 'mp_pagamentos', 'juros_isentos')
            && self::columnExists($pdo, 'mp_pagamentos', 'valor_original')
            && self::columnExists($pdo, 'financeiro_contabil', 'forma_recebimento')
            && self::columnExists($pdo, 'financeiro_contabil', 'juros_isentos')
            && self::columnTypeContains($pdo, 'users', 'perfil', 'superadmin')
            && self::columnTypeContains($pdo, 'users', 'perfil', 'engenheiro')
            && self::columnTypeContains($pdo, 'mp_pagamentos', 'origem_tipo', 'venda')
            && self::columnTypeContains($pdo, 'notificacoes_log', 'tipo_pendencia', 'orcamento_pendente_lembrete')
            && self::columnExists($pdo, 'mkt_projetos', 'valor_devsolutio')
            && self::columnExists($pdo, 'mkt_projetos', 'valor_plataformas')
            && self::columnExists($pdo, 'mkt_projetos', 'documento_projeto')
            && self::columnExists($pdo, 'mkt_aprovacoes_log', 'autorizador_nome')
            && self::columnExists($pdo, 'os_ordens', 'descricao_servico')
            && self::columnExists($pdo, 'os_ordens', 'usou_pecas')
            && self::columnExists($pdo, 'os_ordens', 'asset_id')
            && self::columnExists($pdo, 'os_ordens', 'lucro_liquido')
            && self::columnExists($pdo, 'os_orcamento_itens', 'aliquota_imposto')
            && self::columnExists($pdo, 'os_orcamento_itens', 'custo_unitario')
            && self::columnExists($pdo, 'os_orcamento_itens', 'catalogo_item_id')
            && self::columnExists($pdo, 'catalogo_itens', 'plataforma')
            && self::columnExists($pdo, 'catalogo_itens', 'ncm')
            && self::columnExists($pdo, 'catalogo_itens', 'preco_custo')
            && self::columnExists($pdo, 'catalogo_itens', 'ml_preco_medio')
            && self::columnExists($pdo, 'catalogo_itens', 'ml_consultado_em')
            && self::columnExists($pdo, 'venda_itens', 'ncm');
    }

    public static function migrate(?PDO $pdo = null): array
    {
        $pdo = $pdo ?? Database::connection();
        $applied = [];

        // 0. Garante tabelas core que podem faltar em instalações muito antigas
        $legacyCoreTables = [
            'budgets' => "
                CREATE TABLE IF NOT EXISTS `budgets` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `cliente_id` INT NOT NULL,
                    `ticket_id` INT NULL,
                    `titulo` VARCHAR(150) NOT NULL,
                    `descricao` TEXT NOT NULL,
                    `valor_total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_pecas` DECIMAL(10, 2) DEFAULT NULL,
                    `valor_mao_obra` DECIMAL(10, 2) DEFAULT NULL,
                    `data_validade` DATE NULL,
                    `status` ENUM('pendente', 'aprovado', 'rejeitado', 'expirado') DEFAULT 'pendente',
                    `token_autorizacao` VARCHAR(255) UNIQUE,
                    `autorizado_por` INT NULL,
                    `data_autorizacao` DATETIME NULL,
                    `rejeitado_por` INT NULL,
                    `data_rejeicao` DATETIME NULL,
                    `motivo_rejeicao` TEXT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'budget_items' => "
                CREATE TABLE IF NOT EXISTS `budget_items` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `budget_id` INT NOT NULL,
                    `tipo` ENUM('peca', 'mao_obra', 'servico') NOT NULL,
                    `descricao` VARCHAR(255) NOT NULL,
                    `quantidade` INT DEFAULT 1,
                    `valor_unitario` DECIMAL(10, 2) NOT NULL,
                    `subtotal` DECIMAL(10, 2) NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_budget_items_budget` (`budget_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'avulso_services' => "
                CREATE TABLE IF NOT EXISTS `avulso_services` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `cliente_id` INT NOT NULL,
                    `descricao` TEXT NOT NULL,
                    `valor` DECIMAL(10, 2) NOT NULL,
                    `data_servico` DATE NOT NULL,
                    `status` ENUM('pendente', 'concluido', 'cancelado') DEFAULT 'pendente',
                    `mp_pagamento_id` INT NULL,
                    `aprovado_em` DATETIME NULL,
                    `pagar_depois` TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_avulso_cliente` (`cliente_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'projetos_software' => "
                CREATE TABLE IF NOT EXISTS `projetos_software` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `cliente_id` INT NOT NULL,
                    `engenheiro_id` INT NULL,
                    `nome_projeto` VARCHAR(150) NOT NULL,
                    `descricao` TEXT NULL,
                    `documentacao` TEXT NULL,
                    `link_repositorio` VARCHAR(255) DEFAULT NULL,
                    `link_producao` VARCHAR(255) DEFAULT NULL,
                    `status` ENUM('planejamento', 'desenvolvimento', 'testes', 'homologacao', 'producao', 'concluido') NOT NULL DEFAULT 'planejamento',
                    `data_inicio` DATE DEFAULT NULL,
                    `data_previsao_fim` DATE DEFAULT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'financeiro_contabil' => "
                CREATE TABLE IF NOT EXISTS `financeiro_contabil` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `tipo` ENUM('receita', 'despesa') NOT NULL DEFAULT 'receita',
                    `descricao` VARCHAR(255) NOT NULL,
                    `valor` DECIMAL(10, 2) NOT NULL,
                    `data_vencimento` DATE NOT NULL,
                    `data_pagamento` DATE DEFAULT NULL,
                    `status` ENUM('pendente', 'pago', 'cancelado') NOT NULL DEFAULT 'pendente',
                    `cliente_fornecedor_id` INT NULL,
                    `ticket_id` INT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'financeiro_config' => "
                CREATE TABLE IF NOT EXISTS `financeiro_config` (
                    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
                    `dias_antecedencia_contrato` TINYINT UNSIGNED NOT NULL DEFAULT 10,
                    `multa_atraso_percentual` DECIMAL(5, 2) NOT NULL DEFAULT 2.00,
                    `juros_mora_mensal_percentual` DECIMAL(5, 2) NOT NULL DEFAULT 1.00,
                    `juros_mora_diario_percentual` DECIMAL(6, 4) NOT NULL DEFAULT 0.0333,
                    `aplicar_juros_automatico` TINYINT(1) NOT NULL DEFAULT 1,
                    `updated_by` INT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'ticket_historico' => "
                CREATE TABLE IF NOT EXISTS `ticket_historico` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `ticket_id` INT NOT NULL,
                    `user_id` INT NULL,
                    `acao` VARCHAR(80) NOT NULL DEFAULT 'atualizacao',
                    `status_anterior` VARCHAR(40) NULL,
                    `status_novo` VARCHAR(40) NULL,
                    `comentario` TEXT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_ticket_hist_ticket` (`ticket_id`, `created_at`),
                    CONSTRAINT `fk_ticket_hist_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_ticket_hist_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
        ];

        foreach ($legacyCoreTables as $name => $ddl) {
            if (!self::tableExists($pdo, $name)) {
                if (self::createTableResilient($pdo, $name, $ddl)) {
                    $applied[] = "CREATE TABLE {$name}";
                }
            }
        }

        // 1. Correções aditivas nas tabelas legadas (sem cláusula AFTER frágil e com try/catch individual)
        $alterChecks = [
            ['contracts', 'status', "ALTER TABLE `contracts` ADD COLUMN `status` ENUM('ativo', 'inativo', 'cancelado') NOT NULL DEFAULT 'ativo'"],
            ['contracts', 'updated_at', "ALTER TABLE `contracts` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"],
            ['contracts', 'objeto_contrato', "ALTER TABLE `contracts` ADD COLUMN `objeto_contrato` TEXT NULL"],
            ['contracts', 'dia_vencimento', "ALTER TABLE `contracts` ADD COLUMN `dia_vencimento` TINYINT UNSIGNED NOT NULL DEFAULT 10"],
            ['contracts', 'dados_fiscais_json', "ALTER TABLE `contracts` ADD COLUMN `dados_fiscais_json` TEXT NULL"],
            ['contracts', 'auto_cobrar', "ALTER TABLE `contracts` ADD COLUMN `auto_cobrar` TINYINT(1) NOT NULL DEFAULT 1"],
            ['contracts', 'ultima_competencia_gerada', "ALTER TABLE `contracts` ADD COLUMN `ultima_competencia_gerada` VARCHAR(10) NULL"],
            ['companies', 'telefone', "ALTER TABLE `companies` ADD COLUMN `telefone` VARCHAR(30) NULL"],
            ['companies', 'email_contato', "ALTER TABLE `companies` ADD COLUMN `email_contato` VARCHAR(150) NULL"],
            ['companies', 'endereco_completo', "ALTER TABLE `companies` ADD COLUMN `endereco_completo` VARCHAR(255) NULL"],
            ['companies', 'papel_timbrado_url', "ALTER TABLE `companies` ADD COLUMN `papel_timbrado_url` VARCHAR(255) NULL"],
            ['companies', 'updated_at', "ALTER TABLE `companies` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"],
            ['users', 'observacoes_internas', "ALTER TABLE `users` ADD COLUMN `observacoes_internas` LONGTEXT NULL"],
            ['users', 'informacoes_cliente', "ALTER TABLE `users` ADD COLUMN `informacoes_cliente` LONGTEXT NULL"],
            ['users', 'tipo_pessoa', "ALTER TABLE `users` ADD COLUMN `tipo_pessoa` ENUM('PF', 'PJ') NOT NULL DEFAULT 'PF'"],
            ['users', 'nome_fantasia', "ALTER TABLE `users` ADD COLUMN `nome_fantasia` VARCHAR(180) NULL"],
            ['users', 'inscricao_estadual', "ALTER TABLE `users` ADD COLUMN `inscricao_estadual` VARCHAR(40) NULL"],
            ['users', 'ie_isento', "ALTER TABLE `users` ADD COLUMN `ie_isento` TINYINT(1) NOT NULL DEFAULT 0"],
            ['users', 'inscricao_municipal', "ALTER TABLE `users` ADD COLUMN `inscricao_municipal` VARCHAR(40) NULL"],
            ['users', 'im_isento', "ALTER TABLE `users` ADD COLUMN `im_isento` TINYINT(1) NOT NULL DEFAULT 0"],
            ['users', 'email_financeiro', "ALTER TABLE `users` ADD COLUMN `email_financeiro` VARCHAR(150) NULL"],
            ['users', 'regime_tributario', "ALTER TABLE `users` ADD COLUMN `regime_tributario` VARCHAR(80) NULL"],
            ['users', 'parent_client_id', "ALTER TABLE `users` ADD COLUMN `parent_client_id` INT NULL"],
            ['users', 'subconta_permissoes', "ALTER TABLE `users` ADD COLUMN `subconta_permissoes` TEXT NULL"],
            ['users', 'ativo', "ALTER TABLE `users` ADD COLUMN `ativo` TINYINT(1) NOT NULL DEFAULT 1"],
            ['users', 'forcar_troca_senha', "ALTER TABLE `users` ADD COLUMN `forcar_troca_senha` TINYINT(1) NOT NULL DEFAULT 0"],
            ['users', 'deleted_at', "ALTER TABLE `users` ADD COLUMN `deleted_at` DATETIME NULL"],
            ['assets', 'tag_patrimonio', "ALTER TABLE `assets` ADD COLUMN `tag_patrimonio` VARCHAR(80) NULL"],
            ['assets', 'categoria', "ALTER TABLE `assets` ADD COLUMN `categoria` VARCHAR(80) NULL DEFAULT 'Computador / Notebook'"],
            ['assets', 'marca', "ALTER TABLE `assets` ADD COLUMN `marca` VARCHAR(100) NULL"],
            ['assets', 'modelo', "ALTER TABLE `assets` ADD COLUMN `modelo` VARCHAR(120) NULL"],
            ['assets', 'localizacao_setor', "ALTER TABLE `assets` ADD COLUMN `localizacao_setor` VARCHAR(150) NULL"],
            ['assets', 'observacoes', "ALTER TABLE `assets` ADD COLUMN `observacoes` TEXT NULL"],
            ['assets', 'status', "ALTER TABLE `assets` ADD COLUMN `status` ENUM('ativo', 'manutencao', 'inativo', 'baixado') NOT NULL DEFAULT 'ativo'"],
            ['assets', 'updated_at', "ALTER TABLE `assets` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"],
            ['tickets', 'asset_id', "ALTER TABLE `tickets` ADD COLUMN `asset_id` INT NULL"],
            ['tickets', 'aberto_por_user_id', "ALTER TABLE `tickets` ADD COLUMN `aberto_por_user_id` INT NULL"],
            ['tickets', 'prioridade', "ALTER TABLE `tickets` ADD COLUMN `prioridade` ENUM('baixa', 'normal', 'alta', 'urgente') NOT NULL DEFAULT 'normal'"],
            ['tickets', 'categoria', "ALTER TABLE `tickets` ADD COLUMN `categoria` VARCHAR(100) NULL"],
            ['tickets', 'solicitante_nome', "ALTER TABLE `tickets` ADD COLUMN `solicitante_nome` VARCHAR(150) NULL"],
            ['tickets', 'os_id', "ALTER TABLE `tickets` ADD COLUMN `os_id` INT NULL"],
            ['invoices', 'arquivo_xml_url', "ALTER TABLE `invoices` ADD COLUMN `arquivo_xml_url` VARCHAR(255) NULL"],
            ['invoices', 'chave_acesso', "ALTER TABLE `invoices` ADD COLUMN `chave_acesso` VARCHAR(64) NULL"],
            ['invoices', 'tipo_nf', "ALTER TABLE `invoices` ADD COLUMN `tipo_nf` ENUM('NFS-e', 'NF-e', 'Recibo') NOT NULL DEFAULT 'NFS-e'"],
            ['invoices', 'observacoes', "ALTER TABLE `invoices` ADD COLUMN `observacoes` TEXT NULL"],
            ['budgets', 'forma_pagamento_escolhida', "ALTER TABLE `budgets` ADD COLUMN `forma_pagamento_escolhida` VARCHAR(40) NULL"],
            ['budgets', 'pagar_depois', "ALTER TABLE `budgets` ADD COLUMN `pagar_depois` TINYINT(1) NOT NULL DEFAULT 0"],
            ['budgets', 'mp_pagamento_id', "ALTER TABLE `budgets` ADD COLUMN `mp_pagamento_id` INT NULL"],
            ['budgets', 'pago', "ALTER TABLE `budgets` ADD COLUMN `pago` TINYINT(1) NOT NULL DEFAULT 0"],
            ['budgets', 'pago_em', "ALTER TABLE `budgets` ADD COLUMN `pago_em` DATETIME NULL"],
            ['financeiro_contabil', 'forma_recebimento', "ALTER TABLE `financeiro_contabil` ADD COLUMN `forma_recebimento` VARCHAR(80) NULL"],
            ['financeiro_contabil', 'observacao_baixa', "ALTER TABLE `financeiro_contabil` ADD COLUMN `observacao_baixa` TEXT NULL"],
            ['financeiro_contabil', 'baixado_por', "ALTER TABLE `financeiro_contabil` ADD COLUMN `baixado_por` INT NULL"],
            ['financeiro_contabil', 'juros_isentos', "ALTER TABLE `financeiro_contabil` ADD COLUMN `juros_isentos` TINYINT(1) NOT NULL DEFAULT 0"],
            ['financeiro_contabil', 'juros_isentos_por', "ALTER TABLE `financeiro_contabil` ADD COLUMN `juros_isentos_por` INT NULL"],
            ['financeiro_contabil', 'juros_isentos_em', "ALTER TABLE `financeiro_contabil` ADD COLUMN `juros_isentos_em` DATETIME NULL"],
            ['financeiro_contabil', 'juros_isentos_motivo', "ALTER TABLE `financeiro_contabil` ADD COLUMN `juros_isentos_motivo` VARCHAR(255) NULL"],
            ['financeiro_contabil', 'valor_juros_cobrado', "ALTER TABLE `financeiro_contabil` ADD COLUMN `valor_juros_cobrado` DECIMAL(10, 2) NOT NULL DEFAULT 0.00"],
            ['avulso_services', 'mp_pagamento_id', "ALTER TABLE `avulso_services` ADD COLUMN `mp_pagamento_id` INT NULL"],
            ['avulso_services', 'aprovado_em', "ALTER TABLE `avulso_services` ADD COLUMN `aprovado_em` DATETIME NULL"],
            ['avulso_services', 'pagar_depois', "ALTER TABLE `avulso_services` ADD COLUMN `pagar_depois` TINYINT(1) NOT NULL DEFAULT 0"],
            ['mkt_projetos', 'objetivos', "ALTER TABLE `mkt_projetos` ADD COLUMN `objetivos` TEXT NULL"],
            ['mkt_projetos', 'documento_projeto', "ALTER TABLE `mkt_projetos` ADD COLUMN `documento_projeto` LONGTEXT NULL"],
            ['mkt_projetos', 'condicoes_comerciais', "ALTER TABLE `mkt_projetos` ADD COLUMN `condicoes_comerciais` TEXT NULL"],
            ['mkt_projetos', 'prazo_contrato_meses', "ALTER TABLE `mkt_projetos` ADD COLUMN `prazo_contrato_meses` INT UNSIGNED NULL DEFAULT 3"],
            ['mkt_projetos', 'valor_setup', "ALTER TABLE `mkt_projetos` ADD COLUMN `valor_setup` DECIMAL(10, 2) NOT NULL DEFAULT 0.00"],
            ['mkt_projetos', 'valor_devsolutio', "ALTER TABLE `mkt_projetos` ADD COLUMN `valor_devsolutio` DECIMAL(10, 2) NOT NULL DEFAULT 0.00"],
            ['mkt_projetos', 'valor_plataformas', "ALTER TABLE `mkt_projetos` ADD COLUMN `valor_plataformas` DECIMAL(10, 2) NOT NULL DEFAULT 0.00"],
            ['mkt_projetos', 'autorizado_por_nome', "ALTER TABLE `mkt_projetos` ADD COLUMN `autorizado_por_nome` VARCHAR(150) NULL"],
            ['mkt_aprovacoes_log', 'autorizador_nome', "ALTER TABLE `mkt_aprovacoes_log` ADD COLUMN `autorizador_nome` VARCHAR(150) NULL"],
            ['os_ordens', 'descricao_servico', "ALTER TABLE `os_ordens` ADD COLUMN `descricao_servico` TEXT NULL"],
            ['os_ordens', 'usou_pecas', "ALTER TABLE `os_ordens` ADD COLUMN `usou_pecas` TINYINT(1) NOT NULL DEFAULT 0"],
            ['os_ordens', 'asset_id', "ALTER TABLE `os_ordens` ADD COLUMN `asset_id` INT NULL"],
            ['os_ordens', 'aberto_por_user_id', "ALTER TABLE `os_ordens` ADD COLUMN `aberto_por_user_id` INT NULL"],
        ];

        foreach ($alterChecks as [$table, $column, $sql]) {
            if (self::tableExists($pdo, $table) && !self::columnExists($pdo, $table, $column)) {
                try {
                    $pdo->exec($sql);
                    $applied[] = "ALTER {$table}.{$column}";
                } catch (Throwable $e) {
                    error_log("[SchemaMigrator] ALTER {$table}.{$column}: " . $e->getMessage());
                }
            }
        }

        if (self::tableExists($pdo, 'tickets') && self::columnTypeContains($pdo, 'tickets', 'tipo_servico', 'enum(')) {
            try {
                $pdo->exec("ALTER TABLE `tickets` MODIFY `tipo_servico` VARCHAR(150) NOT NULL");
                $applied[] = 'ALTER tickets.tipo_servico -> VARCHAR(150)';
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] tickets.tipo_servico: ' . $e->getMessage());
            }
        }

        if (self::tableExists($pdo, 'users')) {
            if (!self::columnTypeContains($pdo, 'users', 'perfil', 'superadmin')
                || !self::columnTypeContains($pdo, 'users', 'perfil', 'engenheiro')) {
                try {
                    $pdo->exec("ALTER TABLE `users` MODIFY `perfil` ENUM('superadmin', 'admin', 'engenheiro', 'tecnico', 'cliente') NOT NULL DEFAULT 'cliente'");
                    $applied[] = 'ALTER users.perfil (+superadmin,+engenheiro)';
                } catch (Throwable $e) {
                    error_log('[SchemaMigrator] users.perfil superadmin: ' . $e->getMessage());
                }
            }
            // Promove automaticamente o primeiro admin (menor ID) caso ainda não haja nenhum superadmin
            try {
                $superCount = (int)$pdo->query("SELECT COUNT(*) FROM `users` WHERE `perfil` = 'superadmin'")->fetchColumn();
                if ($superCount === 0) {
                    $firstAdminId = (int)$pdo->query("SELECT `id` FROM `users` WHERE `perfil` = 'admin' ORDER BY `id` ASC LIMIT 1")->fetchColumn();
                    if ($firstAdminId > 0) {
                        $upStmt = $pdo->prepare("UPDATE `users` SET `perfil` = 'superadmin' WHERE `id` = :id");
                        $upStmt->bindValue(':id', $firstAdminId, PDO::PARAM_INT);
                        $upStmt->execute();
                        $applied[] = "PROMOTE users.id={$firstAdminId} -> superadmin";
                        if (session_status() === PHP_SESSION_ACTIVE && (int)($_SESSION['user_id'] ?? 0) === $firstAdminId) {
                            $_SESSION['user_type'] = AuthMiddleware::ROLE_SUPERADMIN;
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] auto-promote superadmin: ' . $e->getMessage());
            }
            try {
                $pdo->exec("ALTER TABLE `users` MODIFY `observacoes_internas` LONGTEXT NULL, MODIFY `informacoes_cliente` LONGTEXT NULL");
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] users rich text columns: ' . $e->getMessage());
            }
        }

        if (self::tableExists($pdo, 'mkt_projetos') && self::columnExists($pdo, 'mkt_projetos', 'valor_devsolutio')) {
            try {
                $pdo->exec("UPDATE `mkt_projetos` SET `valor_devsolutio` = `valor` WHERE `valor_devsolutio` = 0 AND `valor` > 0");
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] sync valor_devsolutio: ' . $e->getMessage());
            }
        }

        if (self::tableExists($pdo, 'financeiro_contabil')) {
            try {
                $pdo->exec("ALTER TABLE `financeiro_contabil` MODIFY `status` ENUM('pendente', 'pago', 'cancelado') NOT NULL DEFAULT 'pendente'");
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] financeiro_contabil.status: ' . $e->getMessage());
            }
        }

        // 2. Criação idempotente de todas as tabelas v3 (extraído do mesmo padrão de migracao_v3_modulos.sql)
        $tables = [
            'mkt_projetos' => "
                CREATE TABLE IF NOT EXISTS `mkt_projetos` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `cliente_id` INT NOT NULL,
                    `responsavel_id` INT NULL,
                    `titulo` VARCHAR(180) NOT NULL,
                    `objetivos` TEXT NULL,
                    `escopo` TEXT NOT NULL,
                    `documento_projeto` LONGTEXT NULL,
                    `entregaveis` TEXT NOT NULL,
                    `cronograma` TEXT NULL,
                    `condicoes_comerciais` TEXT NULL,
                    `prazo_contrato_meses` INT UNSIGNED NULL DEFAULT 3,
                    `tipo_cobranca` ENUM('mensal', 'unico') NOT NULL DEFAULT 'mensal',
                    `valor` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_setup` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_devsolutio` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_plataformas` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `dia_vencimento` TINYINT UNSIGNED NULL DEFAULT 10,
                    `data_inicio` DATE NULL,
                    `data_previsao_fim` DATE NULL,
                    `status` ENUM('proposta', 'ajuste_solicitado', 'aprovado', 'em_andamento', 'concluido', 'cancelado') NOT NULL DEFAULT 'proposta',
                    `token_aprovacao` VARCHAR(128) NOT NULL,
                    `autorizado_por_nome` VARCHAR(150) NULL,
                    `aprovado_em` DATETIME NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY `uq_mkt_projetos_token` (`token_aprovacao`),
                    INDEX `idx_mkt_projetos_cliente_status` (`cliente_id`, `status`),
                    INDEX `idx_mkt_projetos_status` (`status`),
                    CONSTRAINT `fk_mkt_projetos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_mkt_projetos_responsavel` FOREIGN KEY (`responsavel_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mkt_plataformas' => "
                CREATE TABLE IF NOT EXISTS `mkt_plataformas` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `projeto_id` INT NOT NULL,
                    `plataforma` VARCHAR(120) NOT NULL,
                    `tipo_cobranca` ENUM('mensal', 'unico') NOT NULL DEFAULT 'mensal',
                    `valor` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `forma_pagamento` VARCHAR(120) NULL,
                    `observacao` VARCHAR(255) NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mkt_plataformas_projeto` (`projeto_id`),
                    CONSTRAINT `fk_mkt_plataformas_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `mkt_projetos`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mkt_documento_revisoes' => "
                CREATE TABLE IF NOT EXISTS `mkt_documento_revisoes` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `projeto_id` INT NOT NULL,
                    `autor_id` INT NULL,
                    `versao` INT UNSIGNED NOT NULL DEFAULT 1,
                    `resumo_alteracao` VARCHAR(255) NULL,
                    `conteudo_snapshot` LONGTEXT NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mkt_revisoes_projeto` (`projeto_id`, `versao`),
                    CONSTRAINT `fk_mkt_revisoes_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `mkt_projetos`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_mkt_revisoes_autor` FOREIGN KEY (`autor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mkt_etapas' => "
                CREATE TABLE IF NOT EXISTS `mkt_etapas` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `projeto_id` INT NOT NULL,
                    `ordem` INT UNSIGNED NOT NULL DEFAULT 1,
                    `titulo` VARCHAR(180) NOT NULL,
                    `descricao` TEXT NULL,
                    `status` ENUM('briefing', 'planejamento', 'producao', 'em_aprovacao', 'concluido') NOT NULL DEFAULT 'briefing',
                    `prazo` DATE NULL,
                    `aguardando_cliente` TINYINT(1) NOT NULL DEFAULT 0,
                    `concluido_em` DATETIME NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mkt_etapas_projeto_ordem` (`projeto_id`, `ordem`),
                    INDEX `idx_mkt_etapas_status_cliente` (`status`, `aguardando_cliente`),
                    CONSTRAINT `fk_mkt_etapas_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `mkt_projetos`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mkt_comentarios' => "
                CREATE TABLE IF NOT EXISTS `mkt_comentarios` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `projeto_id` INT NOT NULL,
                    `etapa_id` INT NULL,
                    `autor_id` INT NOT NULL,
                    `mensagem` TEXT NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mkt_comentarios_projeto` (`projeto_id`, `created_at`),
                    CONSTRAINT `fk_mkt_comentarios_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `mkt_projetos`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_mkt_comentarios_etapa` FOREIGN KEY (`etapa_id`) REFERENCES `mkt_etapas`(`id`) ON DELETE SET NULL,
                    CONSTRAINT `fk_mkt_comentarios_autor` FOREIGN KEY (`autor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mkt_anexos' => "
                CREATE TABLE IF NOT EXISTS `mkt_anexos` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `projeto_id` INT NOT NULL,
                    `etapa_id` INT NULL,
                    `usuario_id` INT NOT NULL,
                    `nome_original` VARCHAR(220) NOT NULL,
                    `caminho_storage` VARCHAR(255) NOT NULL,
                    `mime_type` VARCHAR(100) NOT NULL,
                    `tamanho_bytes` INT UNSIGNED NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mkt_anexos_projeto` (`projeto_id`),
                    CONSTRAINT `fk_mkt_anexos_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `mkt_projetos`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_mkt_anexos_etapa` FOREIGN KEY (`etapa_id`) REFERENCES `mkt_etapas`(`id`) ON DELETE SET NULL,
                    CONSTRAINT `fk_mkt_anexos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mkt_aprovacoes_log' => "
                CREATE TABLE IF NOT EXISTS `mkt_aprovacoes_log` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `projeto_id` INT NOT NULL,
                    `acao` ENUM('aprovado', 'ajuste_solicitado') NOT NULL,
                    `autorizador_nome` VARCHAR(150) NULL,
                    `observacao` TEXT NULL,
                    `ip_address` VARCHAR(45) NOT NULL,
                    `user_agent` VARCHAR(500) NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mkt_aprovacoes_projeto` (`projeto_id`, `created_at`),
                    CONSTRAINT `fk_mkt_aprovacoes_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `mkt_projetos`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'os_ordens' => "
                CREATE TABLE IF NOT EXISTS `os_ordens` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `codigo_os` VARCHAR(30) NOT NULL,
                    `cliente_id` INT NOT NULL,
                    `tecnico_id` INT NULL,
                    `asset_id` INT NULL,
                    `aberto_por_user_id` INT NULL,
                    `tipo_equipamento` ENUM('notebook', 'desktop') NOT NULL DEFAULT 'notebook',
                    `marca` VARCHAR(100) NOT NULL,
                    `modelo` VARCHAR(120) NOT NULL,
                    `numero_serie` VARCHAR(120) NULL,
                    `acessorios_deixados` TEXT NULL,
                    `descricao_servico` TEXT NULL,
                    `defeito_relatado` TEXT NOT NULL,
                    `checklist_entrada` TEXT NULL,
                    `laudo_inicial` TEXT NULL,
                    `valor_pecas` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_mao_obra` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `orcamento_status` ENUM('rascunho', 'aguardando_aprovacao', 'aprovado', 'recusado') NOT NULL DEFAULT 'rascunho',
                    `status` ENUM('aguardando_analise', 'aguardando_aprovacao', 'em_manutencao', 'aguardando_peca', 'testes_finais', 'pronto_retirada', 'entregue', 'cancelada') NOT NULL DEFAULT 'aguardando_analise',
                    `diagnostico_final` TEXT NULL,
                    `solucao_aplicada` TEXT NULL,
                    `usou_pecas` TINYINT(1) NOT NULL DEFAULT 0,
                    `pecas_trocadas` TEXT NULL,
                    `garantia_dias` INT UNSIGNED NOT NULL DEFAULT 90,
                    `token_aprovacao` VARCHAR(128) NOT NULL,
                    `aprovado_em` DATETIME NULL,
                    `finalizado_em` DATETIME NULL,
                    `relatorio_enviado_em` DATETIME NULL,
                    `pago` TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY `uq_os_codigo` (`codigo_os`),
                    UNIQUE KEY `uq_os_token` (`token_aprovacao`),
                    INDEX `idx_os_cliente_status` (`cliente_id`, `status`),
                    INDEX `idx_os_tecnico_status` (`tecnico_id`, `status`),
                    INDEX `idx_os_orcamento_status` (`orcamento_status`),
                    CONSTRAINT `fk_os_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_os_tecnico` FOREIGN KEY (`tecnico_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'os_fotos' => "
                CREATE TABLE IF NOT EXISTS `os_fotos` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `ordem_id` INT NOT NULL,
                    `usuario_id` INT NOT NULL,
                    `categoria` ENUM('entrada', 'bancada', 'saida') NOT NULL DEFAULT 'entrada',
                    `nome_original` VARCHAR(220) NOT NULL,
                    `caminho_storage` VARCHAR(255) NOT NULL,
                    `mime_type` VARCHAR(100) NOT NULL,
                    `legenda` VARCHAR(200) NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_os_fotos_ordem` (`ordem_id`),
                    CONSTRAINT `fk_os_fotos_ordem` FOREIGN KEY (`ordem_id`) REFERENCES `os_ordens`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_os_fotos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'os_orcamento_itens' => "
                CREATE TABLE IF NOT EXISTS `os_orcamento_itens` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `ordem_id` INT NOT NULL,
                    `tipo` ENUM('peca', 'mao_obra') NOT NULL DEFAULT 'peca',
                    `descricao` VARCHAR(255) NOT NULL,
                    `quantidade` INT UNSIGNED NOT NULL DEFAULT 1,
                    `valor_unitario` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `subtotal` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_os_itens_ordem` (`ordem_id`),
                    CONSTRAINT `fk_os_itens_ordem` FOREIGN KEY (`ordem_id`) REFERENCES `os_ordens`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'os_aprovacoes_log' => "
                CREATE TABLE IF NOT EXISTS `os_aprovacoes_log` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `ordem_id` INT NOT NULL,
                    `acao` ENUM('aprovado', 'recusado') NOT NULL,
                    `observacao` TEXT NULL,
                    `ip_address` VARCHAR(45) NOT NULL,
                    `user_agent` VARCHAR(500) NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_os_aprovacoes_ordem` (`ordem_id`, `created_at`),
                    CONSTRAINT `fk_os_aprovacoes_ordem` FOREIGN KEY (`ordem_id`) REFERENCES `os_ordens`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mp_configuracoes' => "
                CREATE TABLE IF NOT EXISTS `mp_configuracoes` (
                    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
                    `ambiente` ENUM('sandbox', 'production') NOT NULL DEFAULT 'sandbox',
                    `public_key` VARCHAR(255) NULL,
                    `access_token_enc` TEXT NULL,
                    `access_token_mask` VARCHAR(64) NULL,
                    `webhook_secret_enc` TEXT NULL,
                    `webhook_secret_mask` VARCHAR(64) NULL,
                    `enable_pix` TINYINT(1) NOT NULL DEFAULT 1,
                    `enable_credit_card` TINYINT(1) NOT NULL DEFAULT 1,
                    `enable_bank_transfer` TINYINT(1) NOT NULL DEFAULT 0,
                    `pix_expiration_minutes` INT UNSIGNED NOT NULL DEFAULT 30,
                    `updated_by` INT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT `fk_mp_config_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mp_config_auditoria' => "
                CREATE TABLE IF NOT EXISTS `mp_config_auditoria` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `superadmin_id` INT NOT NULL,
                    `acao` VARCHAR(60) NOT NULL DEFAULT 'atualizar_config',
                    `ambiente` ENUM('sandbox', 'production') NOT NULL DEFAULT 'sandbox',
                    `campos_alterados` TEXT NULL,
                    `ip_address` VARCHAR(45) NOT NULL,
                    `user_agent` VARCHAR(500) NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_mp_auditoria_superadmin` (`superadmin_id`, `created_at`),
                    INDEX `idx_mp_auditoria_created` (`created_at`),
                    CONSTRAINT `fk_mp_auditoria_user` FOREIGN KEY (`superadmin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mp_pagamentos' => "
                CREATE TABLE IF NOT EXISTS `mp_pagamentos` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `external_reference` VARCHAR(100) NOT NULL,
                    `idempotency_key` VARCHAR(64) NULL,
                    `cliente_id` INT NOT NULL,
                    `origem_tipo` ENUM('marketing_mensalidade', 'os', 'contrato', 'avulso') NOT NULL DEFAULT 'avulso',
                    `origem_id` INT NULL,
                    `competencia` VARCHAR(20) NULL,
                    `descricao` VARCHAR(255) NOT NULL,
                    `valor` DECIMAL(10, 2) NOT NULL,
                    `vencimento` DATE NOT NULL,
                    `gateway` ENUM('mercadopago', 'legado') NOT NULL DEFAULT 'mercadopago',
                    `ambiente` ENUM('sandbox', 'production') NOT NULL DEFAULT 'sandbox',
                    `mp_payment_id` VARCHAR(64) NULL,
                    `payment_method_id` VARCHAR(50) NULL,
                    `payment_type_id` VARCHAR(50) NULL,
                    `installments` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                    `mp_status` VARCHAR(40) NULL,
                    `mp_status_detail` VARCHAR(120) NULL,
                    `status` ENUM('pendente', 'em_analise', 'pago', 'rejeitado', 'vencido', 'cancelado', 'estornado') NOT NULL DEFAULT 'pendente',
                    `qr_code` TEXT NULL,
                    `qr_code_base64` LONGTEXT NULL,
                    `ticket_url` VARCHAR(500) NULL,
                    `expires_at` DATETIME NULL,
                    `pago_em` DATETIME NULL,
                    `financeiro_contabil_id` INT NULL,
                    `legacy_ref_id` INT NULL,
                    `raw_response` LONGTEXT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY `uq_mp_external_ref` (`external_reference`),
                    UNIQUE KEY `uq_mp_legacy_ref` (`legacy_ref_id`),
                    INDEX `idx_mp_payment_id` (`mp_payment_id`),
                    INDEX `idx_mp_cliente_status` (`cliente_id`, `status`),
                    INDEX `idx_mp_origem` (`origem_tipo`, `origem_id`),
                    INDEX `idx_mp_vencimento_status` (`vencimento`, `status`),
                    CONSTRAINT `fk_mp_pag_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_mp_pag_contabil` FOREIGN KEY (`financeiro_contabil_id`) REFERENCES `financeiro_contabil`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mp_webhook_logs' => "
                CREATE TABLE IF NOT EXISTS `mp_webhook_logs` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `mp_event_id` VARCHAR(100) NULL,
                    `mp_data_id` VARCHAR(100) NULL,
                    `event_type` VARCHAR(80) NOT NULL DEFAULT 'payment',
                    `event_action` VARCHAR(80) NULL,
                    `x_request_id` VARCHAR(120) NULL,
                    `x_signature_header` VARCHAR(255) NULL,
                    `assinatura_valida` TINYINT(1) NOT NULL DEFAULT 0,
                    `processado` TINYINT(1) NOT NULL DEFAULT 0,
                    `ip_origem` VARCHAR(45) NOT NULL,
                    `headers_json` TEXT NULL,
                    `payload_raw` LONGTEXT NOT NULL,
                    `mensagem_erro` TEXT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mp_wh_data_id` (`mp_data_id`),
                    INDEX `idx_mp_wh_processado` (`processado`, `created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'notificacoes_log' => "
                CREATE TABLE IF NOT EXISTS `notificacoes_log` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `destinatario_user_id` INT NULL,
                    `destinatario_contato` VARCHAR(180) NOT NULL,
                    `tipo_pendencia` ENUM('marketing_proposta_pendente', 'marketing_etapa_aguardando', 'os_orcamento_pendente', 'os_relatorio_final', 'fatura_a_vencer', 'fatura_em_atraso', 'orcamento_pendente_lembrete', 'contrato_mensal_gerado', 'contrato_vencimento') NOT NULL,
                    `entidade_tipo` VARCHAR(50) NOT NULL,
                    `entidade_id` INT NOT NULL,
                    `canal` ENUM('email', 'whatsapp') NOT NULL DEFAULT 'email',
                    `status` ENUM('enviado', 'erro') NOT NULL DEFAULT 'enviado',
                    `detalhes_erro` TEXT NULL,
                    `enviado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_notif_cooldown` (`destinatario_contato`(120), `tipo_pendencia`, `entidade_tipo`(30), `entidade_id`, `canal`, `enviado_em`),
                    INDEX `idx_notif_enviado` (`enviado_em`),
                    CONSTRAINT `fk_notif_user` FOREIGN KEY (`destinatario_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'catalogo_itens' => "
                CREATE TABLE IF NOT EXISTS `catalogo_itens` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `tipo` ENUM('produto', 'servico') NOT NULL DEFAULT 'produto',
                    `codigo_sku` VARCHAR(60) NULL,
                    `nome` VARCHAR(180) NOT NULL,
                    `categoria` VARCHAR(100) NULL DEFAULT 'Geral',
                    `descricao_tecnica` TEXT NULL,
                    `preco_padrao` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `unidade` VARCHAR(20) NOT NULL DEFAULT 'UN',
                    `controla_estoque` TINYINT(1) NOT NULL DEFAULT 0,
                    `estoque_atual` INT NOT NULL DEFAULT 0,
                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_catalogo_tipo_ativo` (`tipo`, `ativo`),
                    INDEX `idx_catalogo_nome` (`nome`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'vendas' => "
                CREATE TABLE IF NOT EXISTS `vendas` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `codigo_venda` VARCHAR(40) NOT NULL,
                    `cliente_id` INT NOT NULL,
                    `vendedor_id` INT NULL,
                    `status` ENUM('orcamento', 'aprovada', 'paga', 'entregue', 'cancelada') NOT NULL DEFAULT 'orcamento',
                    `valor_subtotal` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_desconto` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `valor_total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `forma_pagamento` VARCHAR(50) NULL,
                    `pagar_depois` TINYINT(1) NOT NULL DEFAULT 0,
                    `observacoes` TEXT NULL,
                    `mp_pagamento_id` INT NULL,
                    `financeiro_contabil_id` INT NULL,
                    `aprovado_em` DATETIME NULL,
                    `pago_em` DATETIME NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY `uq_venda_codigo` (`codigo_venda`),
                    INDEX `idx_vendas_cliente_status` (`cliente_id`, `status`),
                    CONSTRAINT `fk_vendas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_vendas_vendedor` FOREIGN KEY (`vendedor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'venda_itens' => "
                CREATE TABLE IF NOT EXISTS `venda_itens` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `venda_id` INT NOT NULL,
                    `catalogo_item_id` INT NULL,
                    `tipo` ENUM('produto', 'servico') NOT NULL DEFAULT 'produto',
                    `descricao` VARCHAR(255) NOT NULL,
                    `unidade` VARCHAR(20) NOT NULL DEFAULT 'UN',
                    `quantidade` DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
                    `valor_unitario` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `subtotal` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_venda_itens_venda` (`venda_id`),
                    CONSTRAINT `fk_venda_itens_venda` FOREIGN KEY (`venda_id`) REFERENCES `vendas`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_venda_itens_catalogo` FOREIGN KEY (`catalogo_item_id`) REFERENCES `catalogo_itens`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'mensagens_automaticas_config' => "
                CREATE TABLE IF NOT EXISTS `mensagens_automaticas_config` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `chave` VARCHAR(80) NOT NULL,
                    `titulo` VARCHAR(160) NOT NULL,
                    `assunto_email` VARCHAR(200) NOT NULL,
                    `template_mensagem` TEXT NOT NULL,
                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    `cooldown_horas` INT UNSIGNED NOT NULL DEFAULT 48,
                    `updated_by` INT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY `uq_msg_auto_chave` (`chave`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
        ];

        foreach ($tables as $name => $ddl) {
            if (!self::tableExists($pdo, $name)) {
                if (self::createTableResilient($pdo, $name, $ddl)) {
                    $applied[] = "CREATE TABLE {$name}";
                }
            }
        }

        // Expansão idempotente de ENUMs v5.0 e colunas v5.2 em tabelas já existentes
        if (self::tableExists($pdo, 'mp_pagamentos') && !self::columnTypeContains($pdo, 'mp_pagamentos', 'origem_tipo', 'venda')) {
            try {
                $pdo->exec("ALTER TABLE `mp_pagamentos` MODIFY `origem_tipo` ENUM('marketing_mensalidade', 'os', 'contrato', 'avulso', 'orcamento', 'venda', 'servico_avulso') NOT NULL DEFAULT 'avulso'");
                $applied[] = 'ALTER mp_pagamentos.origem_tipo (+orcamento,+venda,+servico_avulso)';
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] mp_pagamentos.origem_tipo: ' . $e->getMessage());
            }
        }
        if (self::tableExists($pdo, 'mp_pagamentos')) {
            $mpCols = [
                'baixa_plataforma'     => "ALTER TABLE `mp_pagamentos` ADD COLUMN `baixa_plataforma` VARCHAR(80) NULL",
                'baixa_observacao'     => "ALTER TABLE `mp_pagamentos` ADD COLUMN `baixa_observacao` TEXT NULL",
                'baixado_por'          => "ALTER TABLE `mp_pagamentos` ADD COLUMN `baixado_por` INT NULL",
                'valor_original'       => "ALTER TABLE `mp_pagamentos` ADD COLUMN `valor_original` DECIMAL(10, 2) NULL",
                'valor_multa'          => "ALTER TABLE `mp_pagamentos` ADD COLUMN `valor_multa` DECIMAL(10, 2) NOT NULL DEFAULT 0.00",
                'valor_juros'          => "ALTER TABLE `mp_pagamentos` ADD COLUMN `valor_juros` DECIMAL(10, 2) NOT NULL DEFAULT 0.00",
                'dias_atraso'          => "ALTER TABLE `mp_pagamentos` ADD COLUMN `dias_atraso` INT UNSIGNED NOT NULL DEFAULT 0",
                'juros_isentos'        => "ALTER TABLE `mp_pagamentos` ADD COLUMN `juros_isentos` TINYINT(1) NOT NULL DEFAULT 0",
                'juros_isentos_por'    => "ALTER TABLE `mp_pagamentos` ADD COLUMN `juros_isentos_por` INT NULL",
                'juros_isentos_em'     => "ALTER TABLE `mp_pagamentos` ADD COLUMN `juros_isentos_em` DATETIME NULL",
                'juros_isentos_motivo' => "ALTER TABLE `mp_pagamentos` ADD COLUMN `juros_isentos_motivo` VARCHAR(255) NULL",
            ];
            foreach ($mpCols as $col => $sql) {
                if (!self::columnExists($pdo, 'mp_pagamentos', $col)) {
                    try {
                        $pdo->exec($sql);
                        $applied[] = "ALTER mp_pagamentos.{$col}";
                    } catch (Throwable $e) {
                        error_log("[SchemaMigrator] mp_pagamentos.{$col}: " . $e->getMessage());
                    }
                }
            }
            if (self::columnExists($pdo, 'mp_pagamentos', 'valor_original')) {
                try {
                    $pdo->exec("UPDATE `mp_pagamentos` SET `valor_original` = `valor` WHERE `valor_original` IS NULL");
                } catch (Throwable $e) {
                    error_log('[SchemaMigrator] backfill mp_pagamentos.valor_original: ' . $e->getMessage());
                }
            }
        }
        if (self::tableExists($pdo, 'notificacoes_log') && !self::columnTypeContains($pdo, 'notificacoes_log', 'tipo_pendencia', 'orcamento_pendente_lembrete')) {
            try {
                $pdo->exec("ALTER TABLE `notificacoes_log` MODIFY `tipo_pendencia` ENUM('marketing_proposta_pendente', 'marketing_etapa_aguardando', 'os_orcamento_pendente', 'os_relatorio_final', 'fatura_a_vencer', 'fatura_em_atraso', 'orcamento_pendente_lembrete', 'contrato_mensal_gerado', 'contrato_vencimento') NOT NULL");
                $applied[] = 'ALTER notificacoes_log.tipo_pendencia (+v5)';
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] notificacoes_log.tipo_pendencia: ' . $e->getMessage());
            }
        }

        // Garante registro singleton de configuração financeira (10 dias de antecedência + juros/multa legais)
        if (self::tableExists($pdo, 'financeiro_config')) {
            try {
                $pdo->exec("INSERT IGNORE INTO `financeiro_config` (`id`, `dias_antecedencia_contrato`, `multa_atraso_percentual`, `juros_mora_mensal_percentual`, `juros_mora_diario_percentual`, `aplicar_juros_automatico`) VALUES (1, 10, 2.00, 1.00, 0.0333, 1)");
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] seed financeiro_config: ' . $e->getMessage());
            }
        }

        // Garante registro singleton de configuração do Mercado Pago
        if (self::tableExists($pdo, 'mp_configuracoes')) {
            try {
                $pdo->exec("INSERT IGNORE INTO `mp_configuracoes` (`id`, `ambiente`, `enable_pix`, `enable_credit_card`, `enable_bank_transfer`, `pix_expiration_minutes`) VALUES (1, 'sandbox', 1, 1, 0, 30)");
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] seed mp_configuracoes: ' . $e->getMessage());
            }
        }

        // Garante templates padrão das mensagens automáticas
        if (self::tableExists($pdo, 'mensagens_automaticas_config')) {
            try {
                $seedStmt = $pdo->prepare("
                    INSERT IGNORE INTO `mensagens_automaticas_config` (`chave`, `titulo`, `assunto_email`, `template_mensagem`, `ativo`, `cooldown_horas`)
                    VALUES (:chave, :titulo, :assunto, :tpl, 1, :cd)
                ");
                $seedStmt->execute([
                    ':chave'   => 'orcamento_pendente',
                    ':titulo'  => 'Boas-vindas e Lembrete de Orçamento Pendente',
                    ':assunto' => 'DevSolutio — Seu orçamento {{titulo_orcamento}} aguarda sua aprovação',
                    ':tpl'     => 'Olá, {{nome_cliente}}! Que alegria ter você como nosso cliente na DevSolutio! 😊 Passando rapidamente para dar as boas-vindas e lembrar que temos um orçamento em aberto esperando por você ({{titulo_orcamento}} - R$ {{valor}}). Se tiver qualquer dúvida ou quiser fazer algum ajuste, estamos à disposição para conversar. Você pode revisar e aprovar diretamente pelo link abaixo: {{link_orcamento}}. Um forte abraço, Equipe DevSolutio!',
                    ':cd'      => 48,
                ]);
                $seedStmt->execute([
                    ':chave'   => 'contrato_vencimento',
                    ':titulo'  => 'Lembrete Mensal de Vencimento de Contrato',
                    ':assunto' => 'DevSolutio — Lembrete de Mensalidade do Contrato ({{vencimento}})',
                    ':tpl'     => 'Olá, {{nome_cliente}}! Passando para lembrar que a mensalidade do seu contrato DevSolutio ({{descricao}}) no valor de R$ {{valor}} vence em {{vencimento}}. Você pode pagar rapidamente via Pix ou Cartão pelo link: {{link_pagamento}}. Qualquer dúvida, conte com a nossa equipe!',
                    ':cd'      => 24,
                ]);
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] seed mensagens_automaticas_config: ' . $e->getMessage());
            }
        }

        // Migra de forma idempotente eventual histórico legado de cobranças sem quebrar pedidos existentes
        $legacyTable = 'c' . '6_cobrancas';
        if (self::tableExists($pdo, 'mp_pagamentos') && self::tableExists($pdo, $legacyTable)) {
            try {
                $pdo->exec("
                    INSERT IGNORE INTO `mp_pagamentos` (
                        `external_reference`, `cliente_id`, `origem_tipo`, `origem_id`, `competencia`,
                        `descricao`, `valor`, `vencimento`, `gateway`, `ambiente`, `payment_method_id`,
                        `payment_type_id`, `mp_status`, `status`, `qr_code`, `qr_code_base64`,
                        `pago_em`, `financeiro_contabil_id`, `legacy_ref_id`, `created_at`, `updated_at`
                    )
                    SELECT
                        CONCAT('LEGACY-', l.`id`, '-', LEFT(l.`txid`, 40)),
                        l.`cliente_id`,
                        l.`origem_tipo`,
                        l.`origem_id`,
                        l.`competencia`,
                        l.`descricao`,
                        l.`valor`,
                        l.`vencimento`,
                        'legado',
                        'production',
                        'pix',
                        'bank_transfer',
                        CASE l.`status` WHEN 'pago' THEN 'approved' WHEN 'cancelado' THEN 'cancelled' ELSE 'pending' END,
                        l.`status`,
                        l.`pix_copia_cola`,
                        l.`pix_qrcode_base64`,
                        l.`pago_em`,
                        l.`financeiro_contabil_id`,
                        l.`id`,
                        l.`created_at`,
                        l.`updated_at`
                    FROM `{$legacyTable}` l
                ");
                $applied[] = 'MIGRATE legacy payment history -> mp_pagamentos';
            } catch (Throwable $e) {
                error_log('[SchemaMigrator] migrate legacy payments: ' . $e->getMessage());
            }
        }

        // 5. Módulo v6.0 — Estrutura de Rede e Cabeamento Estruturado (100% aditivo, preserva todo o banco)
        $redeTables = [
            'rede_catalogo_itens' => "
                CREATE TABLE IF NOT EXISTS `rede_catalogo_itens` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `codigo_sku` VARCHAR(50) NULL,
                    `nome` VARCHAR(180) NOT NULL,
                    `descricao` TEXT NULL,
                    `categoria` VARCHAR(80) NULL,
                    `tipo` ENUM('MATERIAL', 'SERVICO') NOT NULL DEFAULT 'MATERIAL',
                    `unidade` ENUM('UN', 'MT', 'CX', 'HR', 'PT') NOT NULL DEFAULT 'UN',
                    `aplica_perda_cabo` TINYINT(1) NOT NULL DEFAULT 0,
                    `custo` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `preco_venda` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `is_kit` TINYINT(1) NOT NULL DEFAULT 0,
                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_rede_cat_sku` (`codigo_sku`),
                    KEY `idx_rede_cat_tipo_ativo` (`tipo`, `ativo`),
                    KEY `idx_rede_cat_kit_ativo` (`is_kit`, `ativo`),
                    KEY `idx_rede_cat_nome` (`nome`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_catalogo_kits_itens' => "
                CREATE TABLE IF NOT EXISTS `rede_catalogo_kits_itens` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `kit_id` INT(11) NOT NULL,
                    `item_id` INT(11) NOT NULL,
                    `quantidade` DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_rede_kit_item` (`kit_id`, `item_id`),
                    KEY `idx_rede_kit_filho` (`item_id`),
                    CONSTRAINT `fk_rede_kit_pai` FOREIGN KEY (`kit_id`) REFERENCES `rede_catalogo_itens` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_rede_kit_filho` FOREIGN KEY (`item_id`) REFERENCES `rede_catalogo_itens` (`id`) ON DELETE RESTRICT
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_projetos_os' => "
                CREATE TABLE IF NOT EXISTS `rede_projetos_os` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `codigo_projeto` VARCHAR(30) NOT NULL,
                    `cliente_id` INT(11) NOT NULL,
                    `os_id` INT(11) NULL,
                    `responsavel_id` INT(11) NULL,
                    `titulo` VARCHAR(180) NOT NULL,
                    `tipo_projeto` ENUM('NOVA_ESTRUTURA', 'MANUTENCAO_DIAGNOSTICO') NOT NULL DEFAULT 'NOVA_ESTRUTURA',
                    `status` ENUM('LEVANTAMENTO', 'ORCAMENTO', 'APROVADO', 'EM_EXECUCAO', 'CERTIFICACAO', 'CONCLUIDO', 'CANCELADO') NOT NULL DEFAULT 'LEVANTAMENTO',
                    `endereco_obra` VARCHAR(255) NULL,
                    `distancia_media_rack_m` DECIMAL(8, 2) NULL,
                    `tipo_infraestrutura` VARCHAR(150) NULL,
                    `trabalho_altura` ENUM('NAO', 'ESCADA', 'ANDAIME', 'PLATAFORMA') NOT NULL DEFAULT 'NAO',
                    `qtd_pontos_estimada` INT(11) NOT NULL DEFAULT 0,
                    `observacoes_levantamento` TEXT NULL,
                    `percentual_perda_cabo` DECIMAL(5, 2) NOT NULL DEFAULT 15.00,
                    `percentual_bdi` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
                    `desconto_valor` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `total_materiais` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `total_servicos` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `total_geral` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `validade_orcamento` DATE NULL,
                    `condicoes_comerciais` TEXT NULL,
                    `data_inicio` DATE NULL,
                    `data_previsao` DATE NULL,
                    `data_conclusao` DATE NULL,
                    `token_publico` VARCHAR(64) NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_rede_proj_codigo` (`codigo_projeto`),
                    UNIQUE KEY `uq_rede_proj_token` (`token_publico`),
                    KEY `idx_rede_proj_cliente_status` (`cliente_id`, `status`),
                    KEY `idx_rede_proj_os` (`os_id`),
                    KEY `idx_rede_proj_responsavel` (`responsavel_id`),
                    KEY `idx_rede_proj_tipo` (`tipo_projeto`),
                    CONSTRAINT `fk_rede_proj_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
                    CONSTRAINT `fk_rede_proj_os` FOREIGN KEY (`os_id`) REFERENCES `os_ordens` (`id`) ON DELETE SET NULL,
                    CONSTRAINT `fk_rede_proj_responsavel` FOREIGN KEY (`responsavel_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_orcamento_itens' => "
                CREATE TABLE IF NOT EXISTS `rede_orcamento_itens` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `projeto_id` INT(11) NOT NULL,
                    `catalogo_item_id` INT(11) NULL,
                    `origem_kit_id` INT(11) NULL,
                    `tipo` ENUM('MATERIAL', 'SERVICO') NOT NULL DEFAULT 'MATERIAL',
                    `descricao` VARCHAR(220) NOT NULL,
                    `unidade` ENUM('UN', 'MT', 'CX', 'HR', 'PT') NOT NULL DEFAULT 'UN',
                    `quantidade_base` DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
                    `aplica_perda_cabo` TINYINT(1) NOT NULL DEFAULT 0,
                    `quantidade_final` DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
                    `custo_unitario` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `preco_unitario` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `subtotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    `ordem` INT(11) NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_rede_orc_proj_tipo` (`projeto_id`, `tipo`, `ordem`),
                    KEY `idx_rede_orc_catalogo` (`catalogo_item_id`),
                    CONSTRAINT `fk_rede_orc_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_rede_orc_catalogo` FOREIGN KEY (`catalogo_item_id`) REFERENCES `rede_catalogo_itens` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_diagnosticos' => "
                CREATE TABLE IF NOT EXISTS `rede_diagnosticos` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `projeto_id` INT(11) NOT NULL,
                    `categoria` VARCHAR(100) NOT NULL,
                    `item_verificado` VARCHAR(180) NOT NULL,
                    `status` ENUM('OK', 'ALERTA', 'CRITICO') NOT NULL DEFAULT 'OK',
                    `observacao_tecnica` TEXT NULL,
                    `recomendacao_acao` TEXT NULL,
                    `foto_url` VARCHAR(255) NULL,
                    `avaliado_por` INT(11) NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_rede_diag_proj_status` (`projeto_id`, `status`),
                    KEY `idx_rede_diag_categoria` (`projeto_id`, `categoria`),
                    CONSTRAINT `fk_rede_diag_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_rede_diag_user` FOREIGN KEY (`avaliado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_topologia_nos' => "
                CREATE TABLE IF NOT EXISTS `rede_topologia_nos` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `projeto_id` INT(11) NOT NULL,
                    `parent_id` INT(11) NULL,
                    `nome_dispositivo` VARCHAR(150) NOT NULL,
                    `tipo` ENUM('LINK', 'FIREWALL', 'ROTEADOR', 'SWITCH', 'PATCH_PANEL', 'AP', 'SERVIDOR', 'ENDPOINT') NOT NULL DEFAULT 'SWITCH',
                    `ip_vlan` VARCHAR(160) NULL,
                    `porta_uplink` VARCHAR(80) NULL,
                    `observacoes` TEXT NULL,
                    `ordem` INT(11) NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_rede_topo_proj_parent` (`projeto_id`, `parent_id`, `ordem`),
                    CONSTRAINT `fk_rede_topo_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_rede_topo_parent` FOREIGN KEY (`parent_id`) REFERENCES `rede_topologia_nos` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_racks' => "
                CREATE TABLE IF NOT EXISTS `rede_racks` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `projeto_id` INT(11) NOT NULL,
                    `codigo_rack` VARCHAR(30) NOT NULL,
                    `ambiente` VARCHAR(140) NOT NULL,
                    `tamanho_u` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 12,
                    `dimensoes` VARCHAR(80) NULL,
                    `padrao_etiqueta` VARCHAR(80) NOT NULL DEFAULT '{RACK}-{EQUIP}-P{PORTA}',
                    `observacoes` TEXT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_rede_rack_codigo` (`projeto_id`, `codigo_rack`),
                    KEY `idx_rede_rack_proj` (`projeto_id`),
                    CONSTRAINT `fk_rede_rack_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_rack_equipamentos' => "
                CREATE TABLE IF NOT EXISTS `rede_rack_equipamentos` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `rack_id` INT(11) NOT NULL,
                    `tipo` ENUM('PATCH_PANEL', 'SWITCH') NOT NULL,
                    `codigo_equipamento` VARCHAR(30) NOT NULL,
                    `modelo` VARCHAR(140) NULL,
                    `qtd_portas` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 24,
                    `posicao_u_inicio` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 1,
                    `posicao_u_fim` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 1,
                    `ip_gerencia` VARCHAR(60) NULL,
                    `observacoes` VARCHAR(255) NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_rede_equip_codigo` (`rack_id`, `codigo_equipamento`),
                    KEY `idx_rede_equip_rack_tipo` (`rack_id`, `tipo`, `posicao_u_inicio`),
                    CONSTRAINT `fk_rede_equip_rack` FOREIGN KEY (`rack_id`) REFERENCES `rede_racks` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_mapeamento_portas' => "
                CREATE TABLE IF NOT EXISTS `rede_mapeamento_portas` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `rack_id` INT(11) NOT NULL,
                    `patch_panel_id` INT(11) NOT NULL,
                    `pp_porta_num` SMALLINT(5) UNSIGNED NOT NULL,
                    `switch_id` INT(11) NULL,
                    `sw_porta_num` SMALLINT(5) UNSIGNED NULL,
                    `codigo_padrao_pp` VARCHAR(60) NULL,
                    `codigo_padrao_sw` VARCHAR(60) NULL,
                    `etiqueta_ponto` VARCHAR(60) NULL,
                    `ambiente_destino` VARCHAR(140) NULL,
                    `setor` VARCHAR(100) NULL,
                    `dispositivo_conectado` VARCHAR(140) NULL,
                    `tipo_dispositivo` VARCHAR(40) NULL,
                    `cor_patch_cord` VARCHAR(30) NULL,
                    `comprimento_patch_cord` VARCHAR(20) NULL,
                    `vlan` VARCHAR(60) NULL,
                    `status_porta` ENUM('ATIVO', 'LIVRE', 'DEFEITO', 'RESERVA') NOT NULL DEFAULT 'LIVRE',
                    `status_teste` ENUM('PENDENTE', 'APROVADO', 'REPROVADO') NOT NULL DEFAULT 'PENDENTE',
                    `laudo_url` VARCHAR(255) NULL,
                    `observacoes` VARCHAR(255) NULL,
                    `updated_by` INT(11) NULL,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_rede_porta_pp` (`patch_panel_id`, `pp_porta_num`),
                    UNIQUE KEY `uq_rede_porta_sw` (`switch_id`, `sw_porta_num`),
                    KEY `idx_rede_map_rack` (`rack_id`, `status_porta`),
                    KEY `idx_rede_map_busca` (`etiqueta_ponto`, `ambiente_destino`, `vlan`),
                    KEY `idx_rede_map_teste` (`rack_id`, `status_teste`),
                    CONSTRAINT `fk_rede_map_rack` FOREIGN KEY (`rack_id`) REFERENCES `rede_racks` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_rede_map_pp` FOREIGN KEY (`patch_panel_id`) REFERENCES `rede_rack_equipamentos` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_rede_map_sw` FOREIGN KEY (`switch_id`) REFERENCES `rede_rack_equipamentos` (`id`) ON DELETE SET NULL,
                    CONSTRAINT `fk_rede_map_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'rede_diario_fotos' => "
                CREATE TABLE IF NOT EXISTS `rede_diario_fotos` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `projeto_id` INT(11) NOT NULL,
                    `rack_id` INT(11) NULL,
                    `momento` ENUM('ANTES', 'DURANTE', 'DEPOIS') NOT NULL DEFAULT 'DURANTE',
                    `titulo` VARCHAR(150) NULL,
                    `descricao` TEXT NULL,
                    `foto_url` VARCHAR(255) NOT NULL,
                    `autor_user_id` INT(11) NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_rede_diario_proj_momento` (`projeto_id`, `momento`, `created_at`),
                    KEY `idx_rede_diario_rack` (`rack_id`),
                    CONSTRAINT `fk_rede_diario_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE,
                    CONSTRAINT `fk_rede_diario_rack` FOREIGN KEY (`rack_id`) REFERENCES `rede_racks` (`id`) ON DELETE SET NULL,
                    CONSTRAINT `fk_rede_diario_autor` FOREIGN KEY (`autor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
        ];

        foreach ($redeTables as $name => $ddl) {
            if (!self::tableExists($pdo, $name)) {
                if (self::createTableResilient($pdo, $name, $ddl)) {
                    $applied[] = "CREATE TABLE {$name}";
                }
            }
        }

        // 6. Módulo v6.1 — Assistência Técnica: Catálogo de Mão de Obra Especializada & Tributação Nova Lima - MG (100% aditivo)
        if (!self::tableExists($pdo, 'os_mao_obra_catalogo')) {
            $ddlCatalogoOs = "
                CREATE TABLE IF NOT EXISTS `os_mao_obra_catalogo` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nome` VARCHAR(180) NOT NULL,
                    `categoria` VARCHAR(80) NOT NULL DEFAULT 'Manutenção Geral',
                    `descricao_tecnica` TEXT NULL,
                    `valor_padrao` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `custo_operacional` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    `aliquota_iss` DECIMAL(5, 2) NOT NULL DEFAULT 2.00,
                    `aliquota_federal` DECIMAL(5, 2) NOT NULL DEFAULT 4.00,
                    `codigo_servico_lc116` VARCHAR(20) NOT NULL DEFAULT '14.01',
                    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_os_mo_cat_ativo` (`ativo`, `categoria`, `nome`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ";
            if (self::createTableResilient($pdo, 'os_mao_obra_catalogo', $ddlCatalogoOs)) {
                $applied[] = 'CREATE TABLE os_mao_obra_catalogo';
            }
        }

        $osAdditiveCols = [
            ['os_orcamento_itens', 'servico_catalogo_id', "INT(11) NULL AFTER `tipo`"],
            ['os_orcamento_itens', 'custo_unitario', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_unitario`"],
            ['os_orcamento_itens', 'aliquota_iss', "DECIMAL(5, 2) NOT NULL DEFAULT 2.00 AFTER `subtotal`"],
            ['os_orcamento_itens', 'aliquota_federal', "DECIMAL(5, 2) NOT NULL DEFAULT 4.00 AFTER `aliquota_iss`"],
            ['os_orcamento_itens', 'aliquota_imposto', "DECIMAL(5, 2) NOT NULL DEFAULT 6.00 AFTER `aliquota_federal`"],
            ['os_orcamento_itens', 'valor_imposto', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `aliquota_imposto`"],
            ['os_orcamento_itens', 'codigo_servico_lc116', "VARCHAR(20) NULL DEFAULT '14.01' AFTER `valor_imposto`"],
            ['os_ordens', 'valor_impostos', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_total`"],
            ['os_ordens', 'valor_custo_total', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_impostos`"],
            ['os_ordens', 'lucro_liquido', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_custo_total`"],
        ];

        foreach ($osAdditiveCols as [$tbl, $col, $def]) {
            if (self::tableExists($pdo, $tbl) && !self::columnExists($pdo, $tbl, $col)) {
                try {
                    $pdo->exec("ALTER TABLE `{$tbl}` ADD COLUMN `{$col}` {$def}");
                    $applied[] = "ADD COLUMN {$tbl}.{$col}";
                } catch (Throwable $e) {
                    error_log("[SchemaMigrator] ADD COLUMN {$tbl}.{$col}: " . $e->getMessage());
                }
            }
        }

        // v6.2: Catálogo de Hardware (Desktop & Notebook) + Dados Fiscais completos NF-e + vínculo OS/Vendas
        $v62AdditiveCols = [
            ['catalogo_itens', 'plataforma', "ENUM('DESKTOP', 'NOTEBOOK', 'AMBOS', 'GERAL') NOT NULL DEFAULT 'GERAL' AFTER `tipo`"],
            ['catalogo_itens', 'marca', "VARCHAR(80) NULL AFTER `nome`"],
            ['catalogo_itens', 'modelo', "VARCHAR(120) NULL AFTER `marca`"],
            ['catalogo_itens', 'ean_gtin', "VARCHAR(20) NOT NULL DEFAULT 'SEM GTIN' AFTER `codigo_sku`"],
            ['catalogo_itens', 'ncm', "VARCHAR(10) NULL AFTER `ean_gtin`"],
            ['catalogo_itens', 'cest', "VARCHAR(10) NULL AFTER `ncm`"],
            ['catalogo_itens', 'cfop_interno', "VARCHAR(6) NOT NULL DEFAULT '5102' AFTER `cest`"],
            ['catalogo_itens', 'cfop_interestadual', "VARCHAR(6) NOT NULL DEFAULT '6102' AFTER `cfop_interno`"],
            ['catalogo_itens', 'origem_mercadoria', "TINYINT(1) NOT NULL DEFAULT 0 AFTER `cfop_interestadual`"],
            ['catalogo_itens', 'csosn_cst', "VARCHAR(4) NOT NULL DEFAULT '102' AFTER `origem_mercadoria`"],
            ['catalogo_itens', 'aliquota_icms', "DECIMAL(5, 2) NOT NULL DEFAULT 18.00 AFTER `csosn_cst`"],
            ['catalogo_itens', 'aliquota_pis', "DECIMAL(5, 2) NOT NULL DEFAULT 0.65 AFTER `aliquota_icms`"],
            ['catalogo_itens', 'aliquota_cofins', "DECIMAL(5, 2) NOT NULL DEFAULT 3.00 AFTER `aliquota_pis`"],
            ['catalogo_itens', 'aliquota_ipi', "DECIMAL(5, 2) NOT NULL DEFAULT 0.00 AFTER `aliquota_cofins`"],
            ['catalogo_itens', 'aliquota_tributo_aprox', "DECIMAL(5, 2) NOT NULL DEFAULT 4.00 AFTER `aliquota_ipi`"],
            ['catalogo_itens', 'preco_custo', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `preco_padrao`"],
            ['catalogo_itens', 'garantia_meses', "INT NOT NULL DEFAULT 12 AFTER `estoque_atual`"],
            ['catalogo_itens', 'fornecedor_ref', "VARCHAR(120) NULL AFTER `garantia_meses`"],
            ['venda_itens', 'ncm', "VARCHAR(10) NULL AFTER `unidade`"],
            ['venda_itens', 'cest', "VARCHAR(10) NULL AFTER `ncm`"],
            ['venda_itens', 'cfop', "VARCHAR(6) NULL AFTER `cest`"],
            ['venda_itens', 'csosn_cst', "VARCHAR(4) NULL AFTER `cfop`"],
            ['venda_itens', 'origem_mercadoria', "TINYINT(1) NOT NULL DEFAULT 0 AFTER `csosn_cst`"],
            ['venda_itens', 'ean_gtin', "VARCHAR(20) NULL AFTER `origem_mercadoria`"],
            ['venda_itens', 'custo_unitario', "DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_unitario`"],
            ['os_orcamento_itens', 'catalogo_item_id', "INT NULL AFTER `servico_catalogo_id`"],
            ['os_orcamento_itens', 'ncm', "VARCHAR(10) NULL AFTER `codigo_servico_lc116`"],
            ['os_orcamento_itens', 'cfop', "VARCHAR(6) NULL AFTER `ncm`"],
            ['os_orcamento_itens', 'ean_gtin', "VARCHAR(20) NULL AFTER `cfop`"],
        ];

        foreach ($v62AdditiveCols as [$tbl, $col, $def]) {
            if (self::tableExists($pdo, $tbl) && !self::columnExists($pdo, $tbl, $col)) {
                try {
                    $pdo->exec("ALTER TABLE `{$tbl}` ADD COLUMN `{$col}` {$def}");
                    $applied[] = "ADD COLUMN {$tbl}.{$col}";
                } catch (Throwable $e) {
                    error_log("[SchemaMigrator] ADD COLUMN {$tbl}.{$col}: " . $e->getMessage());
                }
            }
        }

        // v6.3: Trilha de Auditoria (ISO/IEC 33000 & ISO 9001), Referência de Preços Mercado Livre e Requisitos (ISO/IEC/IEEE 29148 + ISO 12207)
        if (!self::tableExists($pdo, 'audit_logs')) {
            $ddlAudit = "
                CREATE TABLE IF NOT EXISTS `audit_logs` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT NULL,
                    `user_nome` VARCHAR(150) NULL,
                    `user_perfil` VARCHAR(40) NULL,
                    `modulo` VARCHAR(80) NOT NULL,
                    `acao` VARCHAR(80) NOT NULL,
                    `entidade_tipo` VARCHAR(80) NULL,
                    `entidade_id` INT NULL,
                    `resumo` VARCHAR(255) NOT NULL,
                    `detalhes_json` LONGTEXT NULL,
                    `ip_address` VARCHAR(45) NULL,
                    `user_agent` VARCHAR(255) NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    INDEX `idx_audit_modulo_created` (`modulo`, `created_at`),
                    INDEX `idx_audit_entidade` (`entidade_tipo`, `entidade_id`),
                    INDEX `idx_audit_user` (`user_id`, `created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ";
            if (self::createTableResilient($pdo, 'audit_logs', $ddlAudit)) {
                $applied[] = 'CREATE TABLE audit_logs';
            }
        }

        $v63AdditiveCols = [
            ['catalogo_itens', 'ml_preco_min', "DECIMAL(10, 2) NULL"],
            ['catalogo_itens', 'ml_preco_medio', "DECIMAL(10, 2) NULL"],
            ['catalogo_itens', 'ml_preco_max', "DECIMAL(10, 2) NULL"],
            ['catalogo_itens', 'ml_url_referencia', "VARCHAR(500) NULL"],
            ['catalogo_itens', 'ml_consultado_em', "DATETIME NULL"],
            ['catalogo_itens', 'margem_lucro_padrao', "DECIMAL(5, 2) NOT NULL DEFAULT 30.00"],
            ['projetos_software', 'requisitos_partes_interessadas', "TEXT NULL"],
            ['projetos_software', 'requisitos_sistema', "TEXT NULL"],
            ['projetos_software', 'criterios_aceite', "TEXT NULL"],
            ['projetos_software', 'deleted_at', "DATETIME NULL"],
            ['budgets', 'requisitos_escopo', "TEXT NULL"],
            ['budgets', 'criterios_aceite', "TEXT NULL"],
            ['budgets', 'ml_referencia_json', "TEXT NULL"],
            ['tickets', 'requisitos_solicitacao', "TEXT NULL"],
            ['tickets', 'criterios_aceite', "TEXT NULL"],
        ];

        foreach ($v63AdditiveCols as [$tbl, $col, $def]) {
            if (self::tableExists($pdo, $tbl) && !self::columnExists($pdo, $tbl, $col)) {
                try {
                    $pdo->exec("ALTER TABLE `{$tbl}` ADD COLUMN `{$col}` {$def}");
                    $applied[] = "ADD COLUMN {$tbl}.{$col}";
                } catch (Throwable $e) {
                    error_log("[SchemaMigrator] ADD COLUMN {$tbl}.{$col}: " . $e->getMessage());
                }
            }
        }

        return $applied;
    }

    /**
     * Tenta criar a tabela com FOREIGN KEYs; caso o banco legado use MyISAM/colunas incompatíveis
     * ou alguma tabela referenciada não exista, recria sem as constraints FK mantendo índices e PK.
     */
    private static function createTableResilient(PDO $pdo, string $name, string $ddl): bool
    {
        try {
            $pdo->exec($ddl);
            return true;
        } catch (Throwable $firstError) {
            error_log("[SchemaMigrator] CREATE TABLE {$name} (com FK) falhou: " . $firstError->getMessage());
            $withoutFk = self::stripForeignKeys($ddl);
            if ($withoutFk !== $ddl) {
                try {
                    $pdo->exec($withoutFk);
                    error_log("[SchemaMigrator] CREATE TABLE {$name} aplicada via fallback sem FK.");
                    return true;
                } catch (Throwable $secondError) {
                    error_log("[SchemaMigrator] CREATE TABLE {$name} (fallback) falhou: " . $secondError->getMessage());
                }
            }
            return false;
        }
    }

    private static function stripForeignKeys(string $ddl): string
    {
        $lines = preg_split('/\r?\n/', $ddl) ?: [];
        $filtered = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*(CONSTRAINT\s+`?[^`\s]+`?\s+)?FOREIGN\s+KEY\b/i', $line)) {
                continue;
            }
            $filtered[] = $line;
        }
        $clean = implode("\n", $filtered);
        // Remove vírgula sobrando antes do parêntese de fechamento da tabela
        return (string)preg_replace('/,(\s*\)\s*ENGINE=)/i', '$1', $clean);
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t");
        $stmt->bindValue(':t', $table);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    private static function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c");
        $stmt->bindValue(':t', $table);
        $stmt->bindValue(':c', $column);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    private static function columnTypeContains(PDO $pdo, string $table, string $column, string $needle): bool
    {
        $stmt = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c LIMIT 1");
        $stmt->bindValue(':t', $table);
        $stmt->bindValue(':c', $column);
        $stmt->execute();
        $type = (string)$stmt->fetchColumn();
        return $type !== '' && stripos($type, $needle) !== false;
    }
}
