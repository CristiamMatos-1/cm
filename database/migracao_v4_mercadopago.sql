-- =====================================================================
-- MIGRAÇÃO v4.0 — MÓDULO DE PAGAMENTOS MERCADO PAGO & PERFIL SUPERADMIN
-- 100% aditiva e idempotente (preserva todo o histórico financeiro existente).
-- Compatível com MySQL 5.7 / 8.0+ e MariaDB 10.4+ (InnoDB / utf8mb4).
-- =====================================================================

-- 1. Adiciona perfil 'superadmin' em users sem perda de dados
ALTER TABLE `users`
    MODIFY `perfil` ENUM('superadmin', 'admin', 'engenheiro', 'tecnico', 'cliente') NOT NULL DEFAULT 'cliente';

-- Promove o primeiro administrador (menor ID) a 'superadmin' caso ainda não exista nenhum superadmin
SET @has_superadmin := (SELECT COUNT(*) FROM `users` WHERE `perfil` = 'superadmin');
SET @first_admin_id := (SELECT `id` FROM `users` WHERE `perfil` = 'admin' ORDER BY `id` ASC LIMIT 1);
SET @promote_sql := IF(@has_superadmin = 0 AND @first_admin_id IS NOT NULL,
    CONCAT('UPDATE `users` SET `perfil` = ''superadmin'' WHERE `id` = ', @first_admin_id),
    'DO 0');
PREPARE st_promote FROM @promote_sql;
EXECUTE st_promote;
DEALLOCATE PREPARE st_promote;

-- 2. Tabela de configurações criptografadas do Mercado Pago (Exclusivo Superadmin)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `mp_configuracoes` (`id`, `ambiente`, `enable_pix`, `enable_credit_card`, `enable_bank_transfer`, `pix_expiration_minutes`)
VALUES (1, 'sandbox', 1, 1, 0, 30);

-- 3. Tabela de log de auditoria das alterações de configuração do Mercado Pago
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabela principal de cobranças e pagamentos Mercado Pago (preserva histórico legado)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabela de logs de Webhooks oficiais do Mercado Pago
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
