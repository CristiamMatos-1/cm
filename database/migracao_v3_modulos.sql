-- =====================================================================
-- MIGRAÇÃO v3.0 — ARQUITETURA MODULAR + CORREÇÕES DE SCHEMA (PRODUÇÃO)
--
-- 100% IDEMPOTENTE: pode ser executada com segurança em bancos já em
-- produção (cPanel / phpMyAdmin) sem apagar nenhum dado existente.
--
-- Instruções no cPanel:
--   1. Faça BACKUP completo no phpMyAdmin (Exportar > Rápido > SQL).
--   2. Selecione o banco de dados do sistema.
--   3. Importe este arquivo na aba "Importar" (ou execute na aba "SQL").
--
-- Conteúdo:
--   [1] Correções de schema legado (contracts.status, companies.*,
--       financeiro_contabil.status)
--   [2] Módulo Marketing Digital (mkt_projetos, mkt_etapas,
--       mkt_comentarios, mkt_anexos, mkt_aprovacoes_log)
--   [3] Módulo Assistência Técnica (os_ordens, os_fotos,
--       os_orcamento_itens, os_aprovacoes_log)
--   [4] Módulo Financeiro Banco C6 (c6_cobrancas, c6_webhook_logs)
--   [5] Módulo Agente de Notificações (notificacoes_log)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- [1] CORREÇÕES DE SCHEMA NAS TABELAS EXISTENTES (SEM PERDA DE DADOS)
-- ---------------------------------------------------------------------

-- 1.1 contracts: adiciona coluna status e updated_at
SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `contracts` ADD COLUMN `status` ENUM(''ativo'', ''inativo'', ''cancelado'') NOT NULL DEFAULT ''ativo'' AFTER `conteudo_sla`',
    'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'contracts' AND COLUMN_NAME = 'status');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `contracts` ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'contracts' AND COLUMN_NAME = 'updated_at');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 1.2 companies: adiciona telefone, email_contato, endereco_completo, updated_at
SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `companies` ADD COLUMN `telefone` VARCHAR(30) NULL',
    'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'telefone');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `companies` ADD COLUMN `email_contato` VARCHAR(150) NULL',
    'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'email_contato');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `companies` ADD COLUMN `endereco_completo` VARCHAR(255) NULL',
    'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'endereco_completo');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `companies` ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'updated_at');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 1.3 financeiro_contabil: amplia ENUM status para incluir 'cancelado'
ALTER TABLE `financeiro_contabil`
    MODIFY `status` ENUM('pendente', 'pago', 'cancelado') NOT NULL DEFAULT 'pendente';

-- 1.4 Índice em users.perfil e campos de observações interna (DevSolutio) e visível ao cliente
SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `users` ADD INDEX `idx_users_perfil` (`perfil`)',
    'DO 0')
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_perfil');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

ALTER TABLE `users` MODIFY `perfil` ENUM('admin', 'engenheiro', 'tecnico', 'cliente') NOT NULL DEFAULT 'cliente';

SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `users` ADD COLUMN `observacoes_internas` LONGTEXT NULL COMMENT ''Uso interno — restrito a Administrador e Engenheiro''',
    'ALTER TABLE `users` MODIFY `observacoes_internas` LONGTEXT NULL')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'observacoes_internas');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE `users` ADD COLUMN `informacoes_cliente` LONGTEXT NULL COMMENT ''Uso externo — senhas, controles de acesso e informações visíveis ao cliente''',
    'ALTER TABLE `users` MODIFY `informacoes_cliente` LONGTEXT NULL')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'informacoes_cliente');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------
-- [2] MÓDULO 1: PROJETOS DE MARKETING DIGITAL (/modules/marketing)
-- ---------------------------------------------------------------------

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Colunas adicionais em mkt_projetos (idempotente para bancos já migrados anteriormente)
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `objetivos` TEXT NULL AFTER `titulo`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'objetivos');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `documento_projeto` LONGTEXT NULL AFTER `escopo`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'documento_projeto');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `condicoes_comerciais` TEXT NULL AFTER `cronograma`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'condicoes_comerciais');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `prazo_contrato_meses` INT UNSIGNED NULL DEFAULT 3 AFTER `condicoes_comerciais`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'prazo_contrato_meses');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `valor_setup` DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'valor_setup');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `valor_devsolutio` DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_setup`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'valor_devsolutio');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `valor_plataformas` DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_devsolutio`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'valor_plataformas');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_projetos` ADD COLUMN `autorizado_por_nome` VARCHAR(150) NULL AFTER `token_aprovacao`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_projetos' AND COLUMN_NAME = 'autorizado_por_nome');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
UPDATE `mkt_projetos` SET `valor_devsolutio` = `valor` WHERE `valor_devsolutio` = 0 AND `valor` > 0;

CREATE TABLE IF NOT EXISTS `mkt_documento_revisoes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `projeto_id` INT NOT NULL,
    `autor_id` INT NULL,
    `versao` INT UNSIGNED NOT NULL DEFAULT 1,
    `resumo_alteracao` VARCHAR(255) NULL,
    `conteudo_snapshot` LONGTEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_mkt_doc_rev_projeto_versao` (`projeto_id`, `versao`),
    CONSTRAINT `fk_mkt_doc_rev_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `mkt_projetos`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mkt_doc_rev_autor` FOREIGN KEY (`autor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `mkt_aprovacoes_log` ADD COLUMN `autorizador_nome` VARCHAR(150) NULL AFTER `acao`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mkt_aprovacoes_log' AND COLUMN_NAME = 'autorizador_nome');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------
-- [3] MÓDULO 2: ASSISTÊNCIA TÉCNICA - OS (/modules/assistencia-tecnica)
-- ---------------------------------------------------------------------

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
    `checklist_entrada` JSON NULL,
    `laudo_inicial` TEXT NULL,
    `valor_pecas` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `valor_mao_obra` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `valor_total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `orcamento_status` ENUM('rascunho', 'aguardando_aprovacao', 'aprovado', 'recusado') NOT NULL DEFAULT 'rascunho',
    `status` ENUM(
        'aguardando_analise',
        'aguardando_aprovacao',
        'em_manutencao',
        'aguardando_peca',
        'testes_finais',
        'pronto_retirada',
        'entregue',
        'cancelada'
    ) NOT NULL DEFAULT 'aguardando_analise',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `os_ordens` ADD COLUMN `descricao_servico` TEXT NULL AFTER `acessorios_deixados`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'os_ordens' AND COLUMN_NAME = 'descricao_servico');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `os_ordens` ADD COLUMN `usou_pecas` TINYINT(1) NOT NULL DEFAULT 0 AFTER `solucao_aplicada`', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'os_ordens' AND COLUMN_NAME = 'usou_pecas');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- [4] MÓDULO 3: PAGAMENTOS BANCO C6 (/modules/financeiro-c6)
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `c6_cobrancas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `txid` VARCHAR(64) NOT NULL,
    `cliente_id` INT NOT NULL,
    `origem_tipo` ENUM('marketing_mensalidade', 'os', 'contrato', 'avulso') NOT NULL DEFAULT 'avulso',
    `origem_id` INT NULL,
    `competencia` VARCHAR(20) NULL,
    `descricao` VARCHAR(255) NOT NULL,
    `valor` DECIMAL(10, 2) NOT NULL,
    `vencimento` DATE NOT NULL,
    `status` ENUM('pendente', 'pago', 'vencido', 'cancelado') NOT NULL DEFAULT 'pendente',
    `pix_copia_cola` TEXT NULL,
    `pix_qrcode_base64` LONGTEXT NULL,
    `c6_loc_id` VARCHAR(100) NULL,
    `c6_e2e_id` VARCHAR(100) NULL,
    `c6_raw_response` LONGTEXT NULL,
    `pago_em` DATETIME NULL,
    `financeiro_contabil_id` INT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_c6_txid` (`txid`),
    INDEX `idx_c6_cliente_status` (`cliente_id`, `status`),
    INDEX `idx_c6_origem` (`origem_tipo`, `origem_id`),
    INDEX `idx_c6_vencimento_status` (`vencimento`, `status`),
    CONSTRAINT `fk_c6_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_c6_contabil` FOREIGN KEY (`financeiro_contabil_id`) REFERENCES `financeiro_contabil`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `c6_webhook_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `txid` VARCHAR(64) NULL,
    `e2e_id` VARCHAR(100) NULL,
    `evento` VARCHAR(80) NOT NULL DEFAULT 'pix.received',
    `assinatura_valida` TINYINT(1) NOT NULL DEFAULT 0,
    `processado` TINYINT(1) NOT NULL DEFAULT 0,
    `ip_origem` VARCHAR(45) NOT NULL,
    `headers_json` TEXT NULL,
    `payload_raw` LONGTEXT NOT NULL,
    `mensagem_erro` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_c6_webhook_txid` (`txid`),
    INDEX `idx_c6_webhook_processado` (`processado`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- [5] MÓDULO 4: AGENTE DE NOTIFICAÇÕES (/modules/agente-notificacoes)
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `notificacoes_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `destinatario_user_id` INT NULL,
    `destinatario_contato` VARCHAR(180) NOT NULL,
    `tipo_pendencia` ENUM(
        'marketing_proposta_pendente',
        'marketing_etapa_aguardando',
        'os_orcamento_pendente',
        'os_relatorio_final',
        'fatura_a_vencer',
        'fatura_em_atraso'
    ) NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
