-- ============================================================================
-- Migration v6.2 — Catálogo Unificado de Hardware (Desktop & Notebook) + NF-e
-- 100% ADITIVA: nunca remove nem sobrescreve dados existentes.
-- Vínculo completo com Vendas & Catálogo (venda_itens) e OS (os_orcamento_itens).
-- ============================================================================

-- 1. Campos de Hardware (Desktop/Notebook) e Dados Fiscais completos para NF-e em catalogo_itens
ALTER TABLE `catalogo_itens`
    ADD COLUMN `plataforma` ENUM('DESKTOP', 'NOTEBOOK', 'AMBOS', 'GERAL') NOT NULL DEFAULT 'GERAL' AFTER `tipo`,
    ADD COLUMN `marca` VARCHAR(80) NULL AFTER `nome`,
    ADD COLUMN `modelo` VARCHAR(120) NULL AFTER `marca`,
    ADD COLUMN `ean_gtin` VARCHAR(20) NOT NULL DEFAULT 'SEM GTIN' AFTER `codigo_sku`,
    ADD COLUMN `ncm` VARCHAR(10) NULL AFTER `ean_gtin`,
    ADD COLUMN `cest` VARCHAR(10) NULL AFTER `ncm`,
    ADD COLUMN `cfop_interno` VARCHAR(6) NOT NULL DEFAULT '5102' AFTER `cest`,
    ADD COLUMN `cfop_interestadual` VARCHAR(6) NOT NULL DEFAULT '6102' AFTER `cfop_interno`,
    ADD COLUMN `origem_mercadoria` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cfop_interestadual`,
    ADD COLUMN `csosn_cst` VARCHAR(4) NOT NULL DEFAULT '102' AFTER `origem_mercadoria`,
    ADD COLUMN `aliquota_icms` DECIMAL(5, 2) NOT NULL DEFAULT 18.00 AFTER `csosn_cst`,
    ADD COLUMN `aliquota_pis` DECIMAL(5, 2) NOT NULL DEFAULT 0.65 AFTER `aliquota_icms`,
    ADD COLUMN `aliquota_cofins` DECIMAL(5, 2) NOT NULL DEFAULT 3.00 AFTER `aliquota_pis`,
    ADD COLUMN `aliquota_ipi` DECIMAL(5, 2) NOT NULL DEFAULT 0.00 AFTER `aliquota_cofins`,
    ADD COLUMN `aliquota_tributo_aprox` DECIMAL(5, 2) NOT NULL DEFAULT 4.00 AFTER `aliquota_ipi`,
    ADD COLUMN `preco_custo` DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `preco_padrao`,
    ADD COLUMN `garantia_meses` INT NOT NULL DEFAULT 12 AFTER `estoque_atual`,
    ADD COLUMN `fornecedor_ref` VARCHAR(120) NULL AFTER `garantia_meses`;

-- 2. Snapshot fiscal NF-e nos itens de Vendas (venda_itens)
ALTER TABLE `venda_itens`
    ADD COLUMN `ncm` VARCHAR(10) NULL AFTER `unidade`,
    ADD COLUMN `cest` VARCHAR(10) NULL AFTER `ncm`,
    ADD COLUMN `cfop` VARCHAR(6) NULL AFTER `cest`,
    ADD COLUMN `csosn_cst` VARCHAR(4) NULL AFTER `cfop`,
    ADD COLUMN `origem_mercadoria` TINYINT(1) NOT NULL DEFAULT 0 AFTER `csosn_cst`,
    ADD COLUMN `ean_gtin` VARCHAR(20) NULL AFTER `origem_mercadoria`,
    ADD COLUMN `custo_unitario` DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER `valor_unitario`;

-- 3. Vínculo de Peças/Hardware da OS com catalogo_itens + snapshot fiscal NF-e
ALTER TABLE `os_orcamento_itens`
    ADD COLUMN `catalogo_item_id` INT NULL AFTER `servico_catalogo_id`,
    ADD COLUMN `ncm` VARCHAR(10) NULL AFTER `codigo_servico_lc116`,
    ADD COLUMN `cfop` VARCHAR(6) NULL AFTER `ncm`,
    ADD COLUMN `ean_gtin` VARCHAR(20) NULL AFTER `cfop`;
