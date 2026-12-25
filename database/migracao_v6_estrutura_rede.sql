-- ============================================================================
-- DevSolutio v6.0 — Módulo: Estrutura de Rede e Cabeamento Estruturado
-- 100% aditivo (idempotente), NÃO altera nem remove tabelas ou dados existentes.
-- Compatível com MySQL 5.7+/8.0+ e MariaDB 10.4+ (InnoDB / utf8mb4_unicode_ci)
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Catálogo Técnico e Kits (Insumos NF-e vs. Mão de Obra NFS-e)
CREATE TABLE IF NOT EXISTS `rede_catalogo_itens` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `codigo_sku` VARCHAR(50) NULL,
    `nome` VARCHAR(180) NOT NULL,
    `descricao` TEXT NULL,
    `categoria` VARCHAR(80) NULL COMMENT 'Ex.: Cabeamento, Conectividade, Infraestrutura, Rack, Mão de Obra',
    `tipo` ENUM('MATERIAL', 'SERVICO') NOT NULL DEFAULT 'MATERIAL' COMMENT 'MATERIAL=NF-e | SERVICO=NFS-e/ISS',
    `unidade` ENUM('UN', 'MT', 'CX', 'HR', 'PT') NOT NULL DEFAULT 'UN',
    `aplica_perda_cabo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 para cabos/eletrodutos onde incide % de perda/sobra',
    `custo` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `preco_venda` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `is_kit` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 quando for composição/pacote pronto',
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rede_cat_sku` (`codigo_sku`),
    KEY `idx_rede_cat_tipo_ativo` (`tipo`, `ativo`),
    KEY `idx_rede_cat_kit_ativo` (`is_kit`, `ativo`),
    KEY `idx_rede_cat_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Composição de Kits (Explosão automática de insumos + serviços)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Projetos / OS de Estrutura de Rede + Checklist de Levantamento de Campo
CREATE TABLE IF NOT EXISTS `rede_projetos_os` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `codigo_projeto` VARCHAR(30) NOT NULL COMMENT 'Ex.: REDE-2026-0001',
    `cliente_id` INT(11) NOT NULL,
    `os_id` INT(11) NULL COMMENT 'Vínculo opcional com os_ordens',
    `responsavel_id` INT(11) NULL COMMENT 'Técnico/Engenheiro responsável',
    `titulo` VARCHAR(180) NOT NULL,
    `tipo_projeto` ENUM('NOVA_ESTRUTURA', 'MANUTENCAO_DIAGNOSTICO') NOT NULL DEFAULT 'NOVA_ESTRUTURA',
    `status` ENUM('LEVANTAMENTO', 'ORCAMENTO', 'APROVADO', 'EM_EXECUCAO', 'CERTIFICACAO', 'CONCLUIDO', 'CANCELADO') NOT NULL DEFAULT 'LEVANTAMENTO',
    `endereco_obra` VARCHAR(255) NULL,

    -- Checklist de Visita Técnica / Levantamento de Campo
    `distancia_media_rack_m` DECIMAL(8, 2) NULL COMMENT 'Distância média estimada até o rack (metros)',
    `tipo_infraestrutura` VARCHAR(150) NULL COMMENT 'Forro de gesso, alvenaria, piso elevado, eletrocalha, etc.',
    `trabalho_altura` ENUM('NAO', 'ESCADA', 'ANDAIME', 'PLATAFORMA') NOT NULL DEFAULT 'NAO',
    `qtd_pontos_estimada` INT(11) NOT NULL DEFAULT 0,
    `observacoes_levantamento` TEXT NULL,

    -- Parâmetros Comerciais / Fiscais do Orçamento Técnico
    `percentual_perda_cabo` DECIMAL(5, 2) NOT NULL DEFAULT 15.00 COMMENT 'Padrão 10% a 15%',
    `percentual_bdi` DECIMAL(5, 2) NOT NULL DEFAULT 0.00 COMMENT 'Impostos e custos indiretos (%)',
    `desconto_valor` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `total_materiais` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `total_servicos` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `total_geral` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `validade_orcamento` DATE NULL,
    `condicoes_comerciais` TEXT NULL,

    `data_inicio` DATE NULL,
    `data_previsao` DATE NULL,
    `data_conclusao` DATE NULL,
    `token_publico` VARCHAR(64) NULL COMMENT 'Acesso seguro para impressão/consulta quando necessário',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Itens do Orçamento Técnico (Separação explícita MATERIAL vs. SERVICO + Perda + BDI)
CREATE TABLE IF NOT EXISTS `rede_orcamento_itens` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `projeto_id` INT(11) NOT NULL,
    `catalogo_item_id` INT(11) NULL,
    `origem_kit_id` INT(11) NULL COMMENT 'Identifica se veio da explosão de um Kit',
    `tipo` ENUM('MATERIAL', 'SERVICO') NOT NULL DEFAULT 'MATERIAL',
    `descricao` VARCHAR(220) NOT NULL,
    `unidade` ENUM('UN', 'MT', 'CX', 'HR', 'PT') NOT NULL DEFAULT 'UN',
    `quantidade_base` DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
    `aplica_perda_cabo` TINYINT(1) NOT NULL DEFAULT 0,
    `quantidade_final` DECIMAL(10, 2) NOT NULL DEFAULT 1.00 COMMENT 'Já considerando % de perda quando aplicável',
    `custo_unitario` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `preco_unitario` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'quantidade_final * preco_unitario * (1 + BDI/100)',
    `ordem` INT(11) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rede_orc_proj_tipo` (`projeto_id`, `tipo`, `ordem`),
    KEY `idx_rede_orc_catalogo` (`catalogo_item_id`),
    CONSTRAINT `fk_rede_orc_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rede_orc_catalogo` FOREIGN KEY (`catalogo_item_id`) REFERENCES `rede_catalogo_itens` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Diagnóstico Técnico / Auditoria de Estrutura Existente (Manutenção)
CREATE TABLE IF NOT EXISTS `rede_diagnosticos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `projeto_id` INT(11) NOT NULL,
    `categoria` VARCHAR(100) NOT NULL COMMENT 'Ex.: Rack, Cabeamento, Energia/Aterramento, Identificação, Ativos',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Topologia Lógica e Física de Rede (Árvore hierárquica com auto-relacionamento)
CREATE TABLE IF NOT EXISTS `rede_topologia_nos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `projeto_id` INT(11) NOT NULL,
    `parent_id` INT(11) NULL COMMENT 'Nó pai na hierarquia (Link -> Firewall -> Core -> Acesso -> PP -> Ponto)',
    `nome_dispositivo` VARCHAR(150) NOT NULL,
    `tipo` ENUM('LINK', 'FIREWALL', 'ROTEADOR', 'SWITCH', 'PATCH_PANEL', 'AP', 'SERVIDOR', 'ENDPOINT') NOT NULL DEFAULT 'SWITCH',
    `ip_vlan` VARCHAR(160) NULL COMMENT 'Ex.: VLAN 10 (Dados) | 192.168.10.1/24',
    `porta_uplink` VARCHAR(80) NULL COMMENT 'Ex.: SFP1 -> Core P24',
    `observacoes` TEXT NULL,
    `ordem` INT(11) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rede_topo_proj_parent` (`projeto_id`, `parent_id`, `ordem`),
    CONSTRAINT `fk_rede_topo_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rede_topo_parent` FOREIGN KEY (`parent_id`) REFERENCES `rede_topologia_nos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Racks (Múltiplos Racks por Projeto/Ambiente)
CREATE TABLE IF NOT EXISTS `rede_racks` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `projeto_id` INT(11) NOT NULL,
    `codigo_rack` VARCHAR(30) NOT NULL COMMENT 'Ex.: RK-01, RK-02',
    `ambiente` VARCHAR(140) NOT NULL COMMENT 'Local/Sala onde o Rack está instalado',
    `tamanho_u` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 12 COMMENT 'Altura em U (ex.: 8, 12, 16, 24, 42)',
    `dimensoes` VARCHAR(80) NULL COMMENT 'Ex.: 600x800mm, Parede/Piso',
    `padrao_etiqueta` VARCHAR(80) NOT NULL DEFAULT '{RACK}-{EQUIP}-P{PORTA}' COMMENT 'Template de nomenclatura automática',
    `observacoes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rede_rack_codigo` (`projeto_id`, `codigo_rack`),
    KEY `idx_rede_rack_proj` (`projeto_id`),
    CONSTRAINT `fk_rede_rack_projeto` FOREIGN KEY (`projeto_id`) REFERENCES `rede_projetos_os` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Equipamentos do Rack (Multi-Patch Panel e Multi-Switch no mesmo Rack)
CREATE TABLE IF NOT EXISTS `rede_rack_equipamentos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `rack_id` INT(11) NOT NULL,
    `tipo` ENUM('PATCH_PANEL', 'SWITCH') NOT NULL,
    `codigo_equipamento` VARCHAR(30) NOT NULL COMMENT 'Ex.: PP01, PP02, SW01, SW02',
    `modelo` VARCHAR(140) NULL COMMENT 'Ex.: Furukawa Cat6 24p / UniFi USW-48-PoE',
    `qtd_portas` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 24,
    `posicao_u_inicio` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 1,
    `posicao_u_fim` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 1,
    `ip_gerencia` VARCHAR(60) NULL COMMENT 'IP de gerência (quando Switch)',
    `observacoes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rede_equip_codigo` (`rack_id`, `codigo_equipamento`),
    KEY `idx_rede_equip_rack_tipo` (`rack_id`, `tipo`, `posicao_u_inicio`),
    CONSTRAINT `fk_rede_equip_rack` FOREIGN KEY (`rack_id`) REFERENCES `rede_racks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Matriz de Mapeamento de Portas (Multi-Patch Panel <-> Multi-Switch + Ponta Física + Certificação)
CREATE TABLE IF NOT EXISTS `rede_mapeamento_portas` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `rack_id` INT(11) NOT NULL,
    `patch_panel_id` INT(11) NOT NULL,
    `pp_porta_num` SMALLINT(5) UNSIGNED NOT NULL,
    `switch_id` INT(11) NULL,
    `sw_porta_num` SMALLINT(5) UNSIGNED NULL,
    `codigo_padrao_pp` VARCHAR(60) NULL COMMENT 'Ex.: RK01-PP01-P01 (gerado automaticamente)',
    `codigo_padrao_sw` VARCHAR(60) NULL COMMENT 'Ex.: RK01-SW01-P01 (gerado automaticamente)',
    `etiqueta_ponto` VARCHAR(60) NULL COMMENT 'Ex.: PT-01',
    `ambiente_destino` VARCHAR(140) NULL COMMENT 'Ex.: Sala de Reunião',
    `setor` VARCHAR(100) NULL COMMENT 'Ex.: Financeiro, Recepção',
    `dispositivo_conectado` VARCHAR(140) NULL COMMENT 'Ex.: PC Recepção, AP UniFi Teto, Câmera Entrada',
    `tipo_dispositivo` VARCHAR(40) NULL COMMENT 'PC, IMPRESSORA, AP_WIFI, CAMERA_CFTV, TELEFONE_IP, SERVIDOR, OUTRO',
    `cor_patch_cord` VARCHAR(30) NULL COMMENT 'Ex.: Azul, Amarelo, Vermelho, Verde, Cinza, Preto',
    `comprimento_patch_cord` VARCHAR(20) NULL COMMENT 'Ex.: 0.5m, 1.0m, 1.5m, 2.0m',
    `vlan` VARCHAR(60) NULL COMMENT 'Ex.: VLAN 10 - Dados',
    `status_porta` ENUM('ATIVO', 'LIVRE', 'DEFEITO', 'RESERVA') NOT NULL DEFAULT 'LIVRE',
    `status_teste` ENUM('PENDENTE', 'APROVADO', 'REPROVADO') NOT NULL DEFAULT 'PENDENTE',
    `laudo_url` VARCHAR(255) NULL COMMENT 'PDF de certificação (ex.: Fluke) vinculado ao ponto',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Diário de Obra (Fotos Antes / Durante / Depois)
CREATE TABLE IF NOT EXISTS `rede_diario_fotos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `projeto_id` INT(11) NOT NULL,
    `rack_id` INT(11) NULL COMMENT 'Opcional: vincula foto diretamente a um rack específico',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
