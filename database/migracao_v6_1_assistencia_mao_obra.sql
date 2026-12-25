-- ============================================================================
-- DevSolutio v6.1 — Assistência Técnica: Catálogo de Mão de Obra Especializada,
-- Itens Separados de Mão de Obra, Tributação (Nova Lima - MG) e Lucro Líquido
-- 100% aditivo (idempotente), preserva integralmente todos os dados existentes.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Catálogo Editável de Serviços / Mão de Obra Especializada (Assistência Técnica)
CREATE TABLE IF NOT EXISTS `os_mao_obra_catalogo` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(180) NOT NULL,
    `categoria` VARCHAR(80) NOT NULL DEFAULT 'Manutenção Geral',
    `descricao_tecnica` TEXT NULL,
    `valor_padrao` DECIMAL(10, 2) NOT NULL DEFAULT 0.00 COMMENT 'Valor praticado por especialistas técnicos',
    `custo_operacional` DECIMAL(10, 2) NOT NULL DEFAULT 0.00 COMMENT 'Custo interno estimado (bancada/insumos) - apenas Admin',
    `aliquota_iss` DECIMAL(5, 2) NOT NULL DEFAULT 2.00 COMMENT 'ISSQN Municipal Nova Lima - MG (%)',
    `aliquota_federal` DECIMAL(5, 2) NOT NULL DEFAULT 4.00 COMMENT 'Tributos Federais / Simples Nacional (%)',
    `codigo_servico_lc116` VARCHAR(20) NOT NULL DEFAULT '14.01' COMMENT 'LC 116/2003 (14.01 Manutenção | 1.07 Suporte)',
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_os_mo_cat_ativo` (`ativo`, `categoria`, `nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Colunas aditivas em os_orcamento_itens (aplicadas de forma segura via SchemaMigrator)
-- servico_catalogo_id INT(11) NULL
-- custo_unitario DECIMAL(10,2) NOT NULL DEFAULT 0.00
-- aliquota_iss DECIMAL(5,2) NOT NULL DEFAULT 2.00
-- aliquota_federal DECIMAL(5,2) NOT NULL DEFAULT 4.00
-- aliquota_imposto DECIMAL(5,2) NOT NULL DEFAULT 6.00
-- valor_imposto DECIMAL(10,2) NOT NULL DEFAULT 0.00
-- codigo_servico_lc116 VARCHAR(20) NULL DEFAULT '14.01'

-- 3. Colunas aditivas em os_ordens (aplicadas de forma segura via SchemaMigrator)
-- valor_impostos DECIMAL(10,2) NOT NULL DEFAULT 0.00
-- valor_custo_total DECIMAL(10,2) NOT NULL DEFAULT 0.00
-- lucro_liquido DECIMAL(10,2) NOT NULL DEFAULT 0.00
