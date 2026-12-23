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
        if (self::$checkedInProcess || !empty($_SESSION['__schema_v4_0_ready'])) {
            return;
        }
        self::$checkedInProcess = true;

        try {
            $pdo = Database::connection();
            if (self::isAlreadyMigrated($pdo)) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['__schema_v4_0_ready'] = true;
                }
                return;
            }

            self::migrate($pdo);

            if (self::isAlreadyMigrated($pdo) && session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['__schema_v4_0_ready'] = true;
            }
        } catch (Throwable $e) {
            error_log('[SchemaMigrator] Aviso ao verificar/migrar schema v4: ' . $e->getMessage());
        }
    }

    public static function isAlreadyMigrated(PDO $pdo): bool
    {
        $requiredTables = [
            'mkt_projetos', 'mkt_plataformas', 'mkt_documento_revisoes', 'mkt_etapas', 'mkt_comentarios', 'mkt_anexos', 'mkt_aprovacoes_log',
            'os_ordens', 'os_fotos', 'os_orcamento_itens', 'os_aprovacoes_log',
            'mp_configuracoes', 'mp_config_auditoria', 'mp_pagamentos', 'mp_webhook_logs', 'notificacoes_log',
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
            && self::columnTypeContains($pdo, 'users', 'perfil', 'superadmin')
            && self::columnTypeContains($pdo, 'users', 'perfil', 'engenheiro')
            && self::columnExists($pdo, 'mkt_projetos', 'valor_devsolutio')
            && self::columnExists($pdo, 'mkt_projetos', 'valor_plataformas')
            && self::columnExists($pdo, 'mkt_projetos', 'documento_projeto')
            && self::columnExists($pdo, 'mkt_aprovacoes_log', 'autorizador_nome')
            && self::columnExists($pdo, 'os_ordens', 'descricao_servico')
            && self::columnExists($pdo, 'os_ordens', 'usou_pecas');
    }

    public static function migrate(?PDO $pdo = null): array
    {
        $pdo = $pdo ?? Database::connection();
        $applied = [];

        // 1. Correções aditivas nas tabelas legadas (sem cláusula AFTER frágil e com try/catch individual)
        $alterChecks = [
            ['contracts', 'status', "ALTER TABLE `contracts` ADD COLUMN `status` ENUM('ativo', 'inativo', 'cancelado') NOT NULL DEFAULT 'ativo'"],
            ['contracts', 'updated_at', "ALTER TABLE `contracts` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"],
            ['companies', 'telefone', "ALTER TABLE `companies` ADD COLUMN `telefone` VARCHAR(30) NULL"],
            ['companies', 'email_contato', "ALTER TABLE `companies` ADD COLUMN `email_contato` VARCHAR(150) NULL"],
            ['companies', 'endereco_completo', "ALTER TABLE `companies` ADD COLUMN `endereco_completo` VARCHAR(255) NULL"],
            ['companies', 'updated_at', "ALTER TABLE `companies` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"],
            ['users', 'observacoes_internas', "ALTER TABLE `users` ADD COLUMN `observacoes_internas` LONGTEXT NULL"],
            ['users', 'informacoes_cliente', "ALTER TABLE `users` ADD COLUMN `informacoes_cliente` LONGTEXT NULL"],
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
                    `tipo_pendencia` ENUM('marketing_proposta_pendente', 'marketing_etapa_aguardando', 'os_orcamento_pendente', 'os_relatorio_final', 'fatura_a_vencer', 'fatura_em_atraso') NOT NULL,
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
        ];

        foreach ($tables as $name => $ddl) {
            if (!self::tableExists($pdo, $name)) {
                if (self::createTableResilient($pdo, $name, $ddl)) {
                    $applied[] = "CREATE TABLE {$name}";
                }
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
