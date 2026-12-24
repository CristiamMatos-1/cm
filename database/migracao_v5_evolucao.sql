-- =====================================================================
-- MIGRAÇÃO v5.0 — EVOLUÇÃO DEVSOLUTIO (PORTAL, NF, SUBCONTAS, PATRIMÔNIO,
-- CATÁLOGO INCREMENTÁVEL, VENDAS, CONTRATOS RECORRENTES E AUTOMAÇÕES)
-- 100% aditiva e idempotente (preserva integralmente os dados em produção).
-- =====================================================================

-- 1. Evolução de `users` (dados fiscais NF-e/NFS-e, subcontas CNPJ, status e soft delete)
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `tipo_pessoa` ENUM('PF', 'PJ') NOT NULL DEFAULT 'PF',
    ADD COLUMN IF NOT EXISTS `nome_fantasia` VARCHAR(180) NULL,
    ADD COLUMN IF NOT EXISTS `inscricao_estadual` VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS `ie_isento` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `inscricao_municipal` VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS `im_isento` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `email_financeiro` VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS `regime_tributario` VARCHAR(80) NULL,
    ADD COLUMN IF NOT EXISTS `parent_client_id` INT NULL,
    ADD COLUMN IF NOT EXISTS `subconta_permissoes` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `forcar_troca_senha` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME NULL;

-- 2. Evolução de `assets` (Módulo de Patrimônio completo)
ALTER TABLE `assets`
    ADD COLUMN IF NOT EXISTS `tag_patrimonio` VARCHAR(80) NULL,
    ADD COLUMN IF NOT EXISTS `categoria` VARCHAR(80) NULL DEFAULT 'Computador / Notebook',
    ADD COLUMN IF NOT EXISTS `marca` VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS `modelo` VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS `localizacao_setor` VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS `observacoes` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `status` ENUM('ativo', 'manutencao', 'baixado') NOT NULL DEFAULT 'ativo',
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 3. Vínculo de patrimônio e subconta em `tickets` e `os_ordens`
ALTER TABLE `tickets`
    ADD COLUMN IF NOT EXISTS `asset_id` INT NULL,
    ADD COLUMN IF NOT EXISTS `aberto_por_user_id` INT NULL;

ALTER TABLE `os_ordens`
    ADD COLUMN IF NOT EXISTS `asset_id` INT NULL,
    ADD COLUMN IF NOT EXISTS `aberto_por_user_id` INT NULL;

-- 4. Evolução de `contracts` (dados fiscais, objeto, vencimento e recorrência mensal)
ALTER TABLE `contracts`
    ADD COLUMN IF NOT EXISTS `objeto_contrato` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `dia_vencimento` TINYINT UNSIGNED NOT NULL DEFAULT 10,
    ADD COLUMN IF NOT EXISTS `dados_fiscais_json` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `auto_cobrar` TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `ultima_competencia_gerada` VARCHAR(10) NULL;

-- 5. Evolução de `invoices` (PDF + XML + chave de acesso)
ALTER TABLE `invoices`
    ADD COLUMN IF NOT EXISTS `arquivo_xml_url` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `chave_acesso` VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS `tipo_nf` ENUM('NFS-e', 'NF-e') NOT NULL DEFAULT 'NFS-e',
    ADD COLUMN IF NOT EXISTS `observacoes` TEXT NULL;

-- 6. Evolução de `budgets` e `avulso_services` (Aprovação + Pagamento / Pagar Depois)
ALTER TABLE `budgets`
    ADD COLUMN IF NOT EXISTS `forma_pagamento_escolhida` VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS `pagar_depois` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `mp_pagamento_id` INT NULL;

ALTER TABLE `avulso_services`
    ADD COLUMN IF NOT EXISTS `mp_pagamento_id` INT NULL,
    ADD COLUMN IF NOT EXISTS `aprovado_em` DATETIME NULL,
    ADD COLUMN IF NOT EXISTS `pagar_depois` TINYINT(1) NOT NULL DEFAULT 0;

-- 7. Expansão de ENUMs em `mp_pagamentos` e `notificacoes_log`
ALTER TABLE `mp_pagamentos`
    MODIFY `origem_tipo` ENUM('marketing_mensalidade', 'os', 'contrato', 'avulso', 'orcamento', 'venda', 'servico_avulso') NOT NULL DEFAULT 'avulso';

ALTER TABLE `notificacoes_log`
    MODIFY `tipo_pendencia` ENUM(
        'marketing_proposta_pendente',
        'marketing_etapa_aguardando',
        'os_orcamento_pendente',
        'os_relatorio_final',
        'fatura_a_vencer',
        'fatura_em_atraso',
        'orcamento_pendente_lembrete',
        'contrato_mensal_gerado',
        'contrato_vencimento'
    ) NOT NULL;

-- 8. Nova Tabela: Catálogo Incrementável (Produtos e Serviços)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Novas Tabelas: Módulo de Vendas (vendas + venda_itens)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Nova Tabela: Configurações de Mensagens Automáticas (Personalizáveis pelo Admin)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `mensagens_automaticas_config` (`chave`, `titulo`, `assunto_email`, `template_mensagem`, `ativo`, `cooldown_horas`) VALUES (
    'orcamento_pendente',
    'Boas-vindas e Lembrete de Orçamento Pendente',
    'DevSolutio — Seu orçamento {{titulo_orcamento}} aguarda sua aprovação',
    'Olá, {{nome_cliente}}! Que alegria ter você como nosso cliente na DevSolutio! 😊 Passando rapidamente para dar as boas-vindas e lembrar que temos um orçamento em aberto esperando por você ({{titulo_orcamento}} - R$ {{valor}}). Se tiver qualquer dúvida ou quiser fazer algum ajuste, estamos à disposição para conversar. Você pode revisar e aprovar diretamente pelo link abaixo: {{link_orcamento}}. Um forte abraço, Equipe DevSolutio!',
    1,
    48
);

INSERT IGNORE INTO `mensagens_automaticas_config` (`chave`, `titulo`, `assunto_email`, `template_mensagem`, `ativo`, `cooldown_horas`) VALUES (
    'contrato_vencimento',
    'Lembrete Mensal de Vencimento de Contrato',
    'DevSolutio — Lembrete de Mensalidade do Contrato ({{vencimento}})',
    'Olá, {{nome_cliente}}! Passando para lembrar que a mensalidade do seu contrato DevSolutio ({{descricao}}) no valor de R$ {{valor}} vence em {{vencimento}}. Você pode pagar rapidamente via Pix ou Cartão pelo link: {{link_pagamento}}. Qualquer dúvida, conte com a nossa equipe!',
    1,
    24
);

-- 11. v5.1 — Papel Timbrado Dinâmico + Evolução Chamados ITSM (Categoria, Prioridade, Solicitante, OS e Histórico)
ALTER TABLE `companies`
    ADD COLUMN IF NOT EXISTS `papel_timbrado_url` VARCHAR(255) NULL;

ALTER TABLE `tickets`
    ADD COLUMN IF NOT EXISTS `prioridade` ENUM('baixa', 'normal', 'alta', 'urgente') NOT NULL DEFAULT 'normal',
    ADD COLUMN IF NOT EXISTS `categoria` VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS `solicitante_nome` VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS `os_id` INT NULL;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permite assuntos ITSM livres além dos tipos de serviço legados
ALTER TABLE `tickets` MODIFY COLUMN `tipo_servico` VARCHAR(150) NOT NULL;

-- 12. v5.2 — Gestão Financeira Unificada: Baixa Manual por Outra Plataforma (100% aditivo)
ALTER TABLE `budgets`
    ADD COLUMN IF NOT EXISTS `pago` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `pago_em` DATETIME NULL;

ALTER TABLE `mp_pagamentos`
    ADD COLUMN IF NOT EXISTS `baixa_plataforma` VARCHAR(80) NULL,
    ADD COLUMN IF NOT EXISTS `baixa_observacao` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `baixado_por` INT NULL;

ALTER TABLE `financeiro_contabil`
    ADD COLUMN IF NOT EXISTS `forma_recebimento` VARCHAR(80) NULL,
    ADD COLUMN IF NOT EXISTS `observacao_baixa` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `baixado_por` INT NULL;

-- 13. v5.3 — Mensalidades com 10 dias de antecedência + Juros/Multa legais por atraso + Retirada de juros (Admin)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `financeiro_config` (`id`, `dias_antecedencia_contrato`, `multa_atraso_percentual`, `juros_mora_mensal_percentual`, `juros_mora_diario_percentual`, `aplicar_juros_automatico`)
VALUES (1, 10, 2.00, 1.00, 0.0333, 1);

ALTER TABLE `mp_pagamentos`
    ADD COLUMN IF NOT EXISTS `valor_original` DECIMAL(10, 2) NULL,
    ADD COLUMN IF NOT EXISTS `valor_multa` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS `valor_juros` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS `dias_atraso` INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `juros_isentos` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `juros_isentos_por` INT NULL,
    ADD COLUMN IF NOT EXISTS `juros_isentos_em` DATETIME NULL,
    ADD COLUMN IF NOT EXISTS `juros_isentos_motivo` VARCHAR(255) NULL;

UPDATE `mp_pagamentos` SET `valor_original` = `valor` WHERE `valor_original` IS NULL;

ALTER TABLE `financeiro_contabil`
    ADD COLUMN IF NOT EXISTS `juros_isentos` TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `juros_isentos_por` INT NULL,
    ADD COLUMN IF NOT EXISTS `juros_isentos_em` DATETIME NULL,
    ADD COLUMN IF NOT EXISTS `juros_isentos_motivo` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `valor_juros_cobrado` DECIMAL(10, 2) NOT NULL DEFAULT 0.00;
