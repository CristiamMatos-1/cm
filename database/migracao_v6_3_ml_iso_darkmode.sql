-- ============================================================================
-- DevSolutio (Nova Lima - MG) — Migração v6.3 (100% Aditiva, Sem Perda de Dados)
-- 1. Trilha de Auditoria Centralizada (ISO/IEC 33000 & ISO 9001)
-- 2. Rastreabilidade de Referência de Preços Mercado Livre em Catálogo/Orçamentos
-- 3. Especificação de Requisitos & Critérios de Aceite (ISO/IEC/IEEE 29148)
--    e Arquivamento Seguro / Soft Delete (ISO/IEC 12207)
-- ============================================================================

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rastreabilidade de Pesquisa de Preços Mercado Livre em catalogo_itens
ALTER TABLE `catalogo_itens`
    ADD COLUMN IF NOT EXISTS `ml_preco_min` DECIMAL(10, 2) NULL,
    ADD COLUMN IF NOT EXISTS `ml_preco_medio` DECIMAL(10, 2) NULL,
    ADD COLUMN IF NOT EXISTS `ml_preco_max` DECIMAL(10, 2) NULL,
    ADD COLUMN IF NOT EXISTS `ml_url_referencia` VARCHAR(500) NULL,
    ADD COLUMN IF NOT EXISTS `ml_consultado_em` DATETIME NULL,
    ADD COLUMN IF NOT EXISTS `margem_lucro_padrao` DECIMAL(5, 2) NOT NULL DEFAULT 30.00;

-- ISO/IEC/IEEE 29148 (Requisitos & Critérios de Aceite) + ISO/IEC 12207 (Soft Delete)
ALTER TABLE `projetos_software`
    ADD COLUMN IF NOT EXISTS `requisitos_partes_interessadas` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `requisitos_sistema` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `criterios_aceite` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME NULL;

ALTER TABLE `budgets`
    ADD COLUMN IF NOT EXISTS `requisitos_escopo` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `criterios_aceite` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `ml_referencia_json` TEXT NULL;

ALTER TABLE `tickets`
    ADD COLUMN IF NOT EXISTS `requisitos_solicitacao` TEXT NULL,
    ADD COLUMN IF NOT EXISTS `criterios_aceite` TEXT NULL;
