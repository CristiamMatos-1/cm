<?php
declare(strict_types=1);

namespace Modules\Vendas\Services;

/**
 * Motor do Catálogo Unificado de Hardware (Desktop & Notebook),
 * Busca Automática de Preços Praticados no Mercado Brasileiro e
 * Classificação Fiscal Completa para Emissão de NF-e (SEFAZ / MG — Nova Lima).
 */
final class HardwareCatalogService
{
    public const PLATAFORMAS = [
        'DESKTOP'  => 'Hardware Desktop',
        'NOTEBOOK' => 'Hardware Notebook',
        'AMBOS'    => 'Desktop e Notebook',
        'GERAL'    => 'Geral / Serviço / Licença',
    ];

    public const ORIGENS_MERCADORIA = [
        0 => '0 — Nacional (exceto códigos 3, 4, 5 e 8)',
        1 => '1 — Estrangeira (Importação direta)',
        2 => '2 — Estrangeira (Adquirida no mercado interno)',
        3 => '3 — Nacional (Conteúdo de importação > 40% e <= 70%)',
        5 => '5 — Nacional (Conteúdo de importação <= 40%)',
        6 => '6 — Estrangeira (Importação direta, sem similar nacional)',
        7 => '7 — Estrangeira (Mercado interno, sem similar nacional)',
    ];

    public const CSOSN_OPTIONS = [
        '102' => '102 — Tributada pelo Simples Nacional sem permissão de crédito (Padrão)',
        '101' => '101 — Tributada pelo Simples Nacional com permissão de crédito',
        '500' => '500 — ICMS cobrado anteriormente por Substituição Tributária (ST)',
        '103' => '103 — Isenção do ICMS no Simples Nacional para faixa de receita bruta',
        '300' => '300 — Imune',
        '400' => '400 — Não tributada pelo Simples Nacional',
        '900' => '900 — Outros (Simples Nacional)',
        '00'  => '00 — Tributada integralmente (Regime Normal)',
        '60'  => '60 — ICMS cobrado anteriormente por ST (Regime Normal)',
    ];

    public const CATEGORIAS_HARDWARE = [
        'Armazenamento (SSD / HD)',
        'Memória RAM',
        'Processadores (CPU)',
        'Placas-Mãe',
        'Placas de Vídeo (GPU)',
        'Fontes / Carregadores',
        'Telas / Displays',
        'Baterias',
        'Teclados / Touchpads',
        'Refrigeração / Coolers',
        'Gabinetes',
        'Conectividade / Wi-Fi',
        'Energia / Nobreaks',
        'Periféricos / Insumos',
        'Geral',
    ];

    /**
     * Catálogo padrão com 32 hardwares de Desktop e Notebook com preços praticados
     * no mercado brasileiro e ficha fiscal NF-e completa (SEFAZ / MG).
     * Todos os itens podem ser livremente editados, inativados ou excluídos.
     */
    public static function defaultHardwareCatalog(): array
    {
        return [
            // ==================== NOTEBOOK (13 itens) ====================
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-SSD500',
                'nome' => 'SSD NVMe M.2 2280 500GB PCIe 4.0', 'marca' => 'Kingston', 'modelo' => 'NV2 / NV3 500GB',
                'categoria' => 'Armazenamento (SSD / HD)',
                'descricao_tecnica' => 'SSD M.2 2280 NVMe PCIe Gen4 leitura até 3500MB/s para notebooks e desktops compatíveis.',
                'preco_padrao' => 289.00, 'preco_custo' => 195.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.70.40', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-SSD1TB',
                'nome' => 'SSD NVMe M.2 2280 1TB PCIe 4.0', 'marca' => 'Kingston', 'modelo' => 'NV2 / NV3 1TB',
                'categoria' => 'Armazenamento (SSD / HD)',
                'descricao_tecnica' => 'SSD M.2 2280 NVMe 1TB alta performance para upgrade de notebooks e workstations.',
                'preco_padrao' => 469.00, 'preco_custo' => 330.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.70.40', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-RAM8D4',
                'nome' => 'Memória RAM Notebook 8GB DDR4 3200MHz SODIMM', 'marca' => 'Crucial / Kingston', 'modelo' => '8GB DDR4-3200 SODIMM',
                'categoria' => 'Memória RAM',
                'descricao_tecnica' => 'Módulo SODIMM 260 pinos 1.2V DDR4 3200MHz para notebooks corporativos e domésticos.',
                'preco_padrao' => 179.00, 'preco_custo' => 118.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.42', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-RAM16D4',
                'nome' => 'Memória RAM Notebook 16GB DDR4 3200MHz SODIMM', 'marca' => 'Crucial / Kingston', 'modelo' => '16GB DDR4-3200 SODIMM',
                'categoria' => 'Memória RAM',
                'descricao_tecnica' => 'Módulo SODIMM 16GB DDR4 3200MHz CL22 para upgrade de desempenho em notebooks.',
                'preco_padrao' => 299.00, 'preco_custo' => 205.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.42', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-RAM16D5',
                'nome' => 'Memória RAM Notebook 16GB DDR5 4800/5600MHz SODIMM', 'marca' => 'Crucial / Kingston', 'modelo' => '16GB DDR5 SODIMM',
                'categoria' => 'Memória RAM',
                'descricao_tecnica' => 'Módulo SODIMM DDR5 de nova geração 1.1V para notebooks Intel 12ª+ e Ryzen 6000/7000.',
                'preco_padrao' => 399.00, 'preco_custo' => 280.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.42', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-TELA156',
                'nome' => 'Tela Display LED 15.6" Full HD IPS 30 Pinos Slim (Notebook)', 'marca' => 'BOE / AUO / LG', 'modelo' => '15.6 FHD 1920x1080 eDP 30P',
                'categoria' => 'Telas / Displays',
                'descricao_tecnica' => 'Display LED IPS antirreflexo 15.6 polegadas Full HD conector eDP 30 pinos padrão Slim.',
                'preco_padrao' => 480.00, 'preco_custo' => 320.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8524.11.00', 'cest' => '21.035.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 6,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-TELA140',
                'nome' => 'Tela Display LED 14.0" Full HD IPS 30 Pinos Slim (Notebook)', 'marca' => 'BOE / Innolux', 'modelo' => '14.0 FHD 1920x1080 eDP 30P',
                'categoria' => 'Telas / Displays',
                'descricao_tecnica' => 'Display LED IPS 14.0 polegadas Full HD antirreflexo 30 pinos para notebooks corporativos.',
                'preco_padrao' => 450.00, 'preco_custo' => 295.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8524.11.00', 'cest' => '21.035.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 6,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-TECLADO',
                'nome' => 'Teclado ABNT2 (Ç) Interno para Notebook', 'marca' => 'Compatível / OEM', 'modelo' => 'ABNT2 Dell / Lenovo / Acer / HP',
                'categoria' => 'Teclados / Touchpads',
                'descricao_tecnica' => 'Teclado de reposição padrão brasileiro ABNT2 com tecla Ç para notebooks.',
                'preco_padrao' => 159.00, 'preco_custo' => 89.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.60.52', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 6,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-BATERIA',
                'nome' => 'Bateria Interna Li-Ion 3/4 Células para Notebook', 'marca' => 'BringIT / OEM', 'modelo' => '11.4V / 15.2V 42Wh-54Wh',
                'categoria' => 'Baterias',
                'descricao_tecnica' => 'Bateria interna de Íons de Lítio com proteção contra sobrecarga para notebooks.',
                'preco_padrao' => 269.00, 'preco_custo' => 165.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8507.60.00', 'cest' => '21.053.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 6,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-FONTE65',
                'nome' => 'Fonte Carregador 65W Bivolt para Notebook (19V / 19.5V / USB-C)', 'marca' => 'OEM / Original', 'modelo' => '65W 3.25A/3.34A Bivolt',
                'categoria' => 'Fontes / Carregadores',
                'descricao_tecnica' => 'Fonte de alimentação bivolt automática 65W com cabo tripolar padrão NBR 14136.',
                'preco_padrao' => 149.00, 'preco_custo' => 82.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8504.40.21', 'cest' => '21.073.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 6,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-COOLER',
                'nome' => 'Cooler Fan Interno de Reposição para Notebook', 'marca' => 'OEM', 'modelo' => '5V 4 Pinos PWM',
                'categoria' => 'Refrigeração / Coolers',
                'descricao_tecnica' => 'Ventoinha interna de arrefecimento 5V com controle PWM para notebooks.',
                'preco_padrao' => 119.00, 'preco_custo' => 58.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8414.59.90', 'cest' => '',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 6,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-FLAT',
                'nome' => 'Cabo Flat de Vídeo eDP 30/40 Pinos para Notebook', 'marca' => 'OEM', 'modelo' => 'Cabo Flat LCD/LED eDP',
                'categoria' => 'Telas / Displays',
                'descricao_tecnica' => 'Cabo flat blindado de interligação placa-mãe ao display e webcam de notebook.',
                'preco_padrao' => 110.00, 'preco_custo' => 48.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8544.42.00', 'cest' => '',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 6,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'NOTEBOOK', 'codigo_sku' => 'HW-NB-WIFI6',
                'nome' => 'Placa de Rede Wi-Fi 6 + Bluetooth 5.2 M.2 2230', 'marca' => 'Intel', 'modelo' => 'AX200 / AX210 NGW',
                'categoria' => 'Conectividade / Wi-Fi',
                'descricao_tecnica' => 'Placa wireless Dual/Tri-Band Wi-Fi 6 (802.11ax) até 2.4Gbps com Bluetooth 5.2 M.2.',
                'preco_padrao' => 169.00, 'preco_custo' => 98.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8517.62.77', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],

            // ==================== DESKTOP (14 itens) ====================
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-RAM8D4',
                'nome' => 'Memória RAM Desktop 8GB DDR4 3200MHz UDIMM', 'marca' => 'Kingston Fury / Crucial', 'modelo' => '8GB DDR4-3200 CL16/22',
                'categoria' => 'Memória RAM',
                'descricao_tecnica' => 'Módulo de memória DIMM 288 pinos 8GB DDR4 3200MHz para computadores desktop.',
                'preco_padrao' => 169.00, 'preco_custo' => 110.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.42', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-RAM16D4',
                'nome' => 'Memória RAM Desktop 16GB DDR4 3200MHz UDIMM', 'marca' => 'Kingston Fury / Corsair', 'modelo' => '16GB DDR4-3200 UDIMM',
                'categoria' => 'Memória RAM',
                'descricao_tecnica' => 'Módulo DIMM 16GB DDR4 3200MHz com dissipador para PCs corporativos e gamer.',
                'preco_padrao' => 279.00, 'preco_custo' => 190.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.42', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-RAM16D5',
                'nome' => 'Memória RAM Desktop 16GB DDR5 5600MHz UDIMM', 'marca' => 'Kingston Fury / Corsair', 'modelo' => '16GB DDR5-5600 UDIMM',
                'categoria' => 'Memória RAM',
                'descricao_tecnica' => 'Módulo DIMM DDR5 5600MHz compatível com plataformas LGA 1700 / AM5.',
                'preco_padrao' => 419.00, 'preco_custo' => 295.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.42', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-PSU500',
                'nome' => 'Fonte ATX 500W Reais 80 Plus Bronze PFC Ativo', 'marca' => 'MSI / Corsair / Cooler Master', 'modelo' => '500W 80+ Bronze Bivolt',
                'categoria' => 'Fontes / Carregadores',
                'descricao_tecnica' => 'Fonte ATX 500W reais certificação 80 Plus Bronze, PFC ativo e proteções OVP/UVP/SCP.',
                'preco_padrao' => 289.00, 'preco_custo' => 195.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8504.40.21', 'cest' => '21.073.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-PSU650',
                'nome' => 'Fonte ATX 650W Reais 80 Plus Bronze PFC Ativo', 'marca' => 'MSI MAG / Corsair', 'modelo' => '650W 80+ Bronze Bivolt',
                'categoria' => 'Fontes / Carregadores',
                'descricao_tecnica' => 'Fonte ATX 650W reais 80 Plus Bronze com conectores PCIe 8 pinos para GPUs dedicadas.',
                'preco_padrao' => 389.00, 'preco_custo' => 265.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8504.40.21', 'cest' => '21.073.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-MBH610',
                'nome' => 'Placa-Mãe Desktop LGA 1700 H610M DDR4 mATX', 'marca' => 'ASUS / Gigabyte / MSI', 'modelo' => 'H610M-E / H610M-H DDR4',
                'categoria' => 'Placas-Mãe',
                'descricao_tecnica' => 'Placa-mãe Micro-ATX socket LGA 1700 (Intel 12ª/13ª/14ª Ger.), slot M.2 NVMe, HDMI e LAN Gigabit.',
                'preco_padrao' => 569.00, 'preco_custo' => 415.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.41', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-MBA520',
                'nome' => 'Placa-Mãe Desktop AM4 A520M / B450M DDR4 mATX', 'marca' => 'ASUS / Gigabyte / MSI', 'modelo' => 'A520M-A PRO / B450M',
                'categoria' => 'Placas-Mãe',
                'descricao_tecnica' => 'Placa-mãe Micro-ATX socket AM4 para processadores AMD Ryzen, slot M.2 NVMe e HDMI.',
                'preco_padrao' => 489.00, 'preco_custo' => 355.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.41', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-CPUI5',
                'nome' => 'Processador Intel Core i5-12400 / 12400F LGA 1700 (6C/12T)', 'marca' => 'Intel', 'modelo' => 'Core i5-12400 Box',
                'categoria' => 'Processadores (CPU)',
                'descricao_tecnica' => 'Processador 6 núcleos / 12 threads até 4.4GHz, 18MB Cache, acompanha cooler box.',
                'preco_padrao' => 899.00, 'preco_custo' => 690.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8542.31.90', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-CPUR5',
                'nome' => 'Processador AMD Ryzen 5 5600 / 5600GT AM4 (6C/12T)', 'marca' => 'AMD', 'modelo' => 'Ryzen 5 5600GT Box',
                'categoria' => 'Processadores (CPU)',
                'descricao_tecnica' => 'Processador 6 núcleos / 12 threads socket AM4 com vídeo integrado Radeon Vega (GT) e cooler Wraith.',
                'preco_padrao' => 879.00, 'preco_custo' => 675.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8542.31.90', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-GPU4060',
                'nome' => 'Placa de Vídeo GeForce RTX 4060 8GB GDDR6 (Desktop)', 'marca' => 'NVIDIA / Galax / MSI / Gigabyte', 'modelo' => 'RTX 4060 8GB Dual Fan',
                'categoria' => 'Placas de Vídeo (GPU)',
                'descricao_tecnica' => 'GPU dedicada 8GB GDDR6, DLSS 3, Ray Tracing, saídas HDMI 2.1 e 3x DisplayPort.',
                'preco_padrao' => 2190.00, 'preco_custo' => 1760.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.43', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-GABATX',
                'nome' => 'Gabinete Mid Tower ATX com Vidro Temperado e 3 Fans', 'marca' => 'Montech / Pichau / Rise Mode', 'modelo' => 'Mid Tower Mesh ATX',
                'categoria' => 'Gabinetes',
                'descricao_tecnica' => 'Gabinete Mid Tower frontal mesh alto fluxo de ar, lateral vidro temperado, USB 3.0 e 3 ventoinhas.',
                'preco_padrao' => 299.00, 'preco_custo' => 198.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8473.30.19', 'cest' => '21.033.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-COOL120',
                'nome' => 'Air Cooler Torre 120mm 4 Heatpipes para CPU Desktop', 'marca' => 'DeepCool / Cooler Master', 'modelo' => 'AG400 / Hyper 212',
                'categoria' => 'Refrigeração / Coolers',
                'descricao_tecnica' => 'Cooler torre 120mm com 4 heatpipes em cobre compatível com Intel LGA 1700/1200 e AMD AM4/AM5.',
                'preco_padrao' => 149.00, 'preco_custo' => 95.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8414.59.90', 'cest' => '',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-HD1TB',
                'nome' => 'HD Interno 3.5" SATA III 1TB 7200RPM (Desktop)', 'marca' => 'Seagate / Western Digital', 'modelo' => 'Barracuda / WD Blue 1TB',
                'categoria' => 'Armazenamento (SSD / HD)',
                'descricao_tecnica' => 'Disco rígido mecânico 3.5 polegadas 1TB SATA 6Gb/s 7200RPM 64MB cache para armazenamento.',
                'preco_padrao' => 339.00, 'preco_custo' => 235.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.70.10', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'DESKTOP', 'codigo_sku' => 'HW-DT-NOB600',
                'nome' => 'Nobreak 600VA / 700VA Bivolt Automático (4 a 6 Tomadas)', 'marca' => 'SMS / Intelbras / APC', 'modelo' => 'XNB 600VA / Station II',
                'categoria' => 'Energia / Nobreaks',
                'descricao_tecnica' => 'Nobreak interativo 600VA bivolt com bateria interna selada 12V 7Ah e proteção contra surtos.',
                'preco_padrao' => 469.00, 'preco_custo' => 335.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8504.40.40', 'cest' => '21.074.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 0,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],

            // ==================== AMBOS: DESKTOP & NOTEBOOK (5 itens) ====================
            [
                'tipo' => 'produto', 'plataforma' => 'AMBOS', 'codigo_sku' => 'HW-UN-SSD240',
                'nome' => 'SSD SATA III 2.5" 240GB (Desktop e Notebook)', 'marca' => 'Kingston / Crucial', 'modelo' => 'A400 / BX500 240GB',
                'categoria' => 'Armazenamento (SSD / HD)',
                'descricao_tecnica' => 'SSD SATA III 2.5" 240GB leitura até 500MB/s compatível com desktops e notebooks.',
                'preco_padrao' => 179.00, 'preco_custo' => 118.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.70.40', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'AMBOS', 'codigo_sku' => 'HW-UN-SSD480',
                'nome' => 'SSD SATA III 2.5" 480GB (Desktop e Notebook)', 'marca' => 'Kingston / Crucial', 'modelo' => 'A400 / BX500 480GB',
                'categoria' => 'Armazenamento (SSD / HD)',
                'descricao_tecnica' => 'SSD SATA III 2.5" 480GB leitura até 540MB/s para upgrade rápido de desktop e notebook.',
                'preco_padrao' => 269.00, 'preco_custo' => 185.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.70.40', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'AMBOS', 'codigo_sku' => 'HW-UN-SSD960',
                'nome' => 'SSD SATA III 2.5" 960GB / 1TB (Desktop e Notebook)', 'marca' => 'Kingston / Crucial', 'modelo' => 'A400 960GB / BX500 1TB',
                'categoria' => 'Armazenamento (SSD / HD)',
                'descricao_tecnica' => 'SSD SATA III 2.5" 960GB/1TB para alto volume de dados em desktops e notebooks.',
                'preco_padrao' => 429.00, 'preco_custo' => 305.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.70.40', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'AMBOS', 'codigo_sku' => 'HW-UN-KITMK',
                'nome' => 'Kit Teclado + Mouse Sem Fio ABNT2 (Desktop e Notebook)', 'marca' => 'Logitech', 'modelo' => 'MK235 / MK270 Wireless',
                'categoria' => 'Periféricos / Insumos',
                'descricao_tecnica' => 'Conjunto teclado ABNT2 + mouse óptico sem fio 2.4GHz com receptor USB nano.',
                'preco_padrao' => 179.00, 'preco_custo' => 118.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '8471.60.52', 'cest' => '21.031.00',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
            [
                'tipo' => 'produto', 'plataforma' => 'AMBOS', 'codigo_sku' => 'HW-UN-PASTA',
                'nome' => 'Pasta Térmica Alta Condutividade 4g (Prata / Cerâmica)', 'marca' => 'Arctic / Cooler Master', 'modelo' => 'MX-4 / CryoFuze 4g',
                'categoria' => 'Periféricos / Insumos',
                'descricao_tecnica' => 'Composto térmico de alta condutividade (>8.5 W/mK) não condutivo eletricamente.',
                'preco_padrao' => 49.00, 'preco_custo' => 26.00, 'unidade' => 'UN',
                'ean_gtin' => 'SEM GTIN', 'ncm' => '3824.99.89', 'cest' => '',
                'cfop_interno' => '5102', 'cfop_interestadual' => '6102', 'origem_mercadoria' => 2,
                'csosn_cst' => '102', 'aliquota_icms' => 18.00, 'aliquota_pis' => 0.65, 'aliquota_cofins' => 3.00,
                'aliquota_ipi' => 0.00, 'aliquota_tributo_aprox' => 4.00, 'garantia_meses' => 12,
            ],
        ];
    }

    /**
     * Busca automática de valores praticados no mercado brasileiro + ficha fiscal NF-e (SEFAZ / MG).
     * 1) Tenta consulta rápida ao vivo na API pública do Mercado Livre Brasil (produtos novos);
     * 2) Combina com o motor inteligente de preços BR e classificação NCM/CEST/CFOP/CSOSN para NF-e.
     */
    public function buscarMercadoHardware(
        string $termo,
        string $plataformaAtual = '',
        ?float $custoInformado = null,
        bool $allowLiveApi = true
    ): array {
        $termoLimpo = trim($termo);
        $texto = mb_strtolower($termoLimpo . ' ' . $plataformaAtual, 'UTF-8');
        $norm = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a',
            'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ç' => 'c',
        ]);

        // Detecta plataforma automaticamente pelo nome técnico
        $plataformaSug = $plataformaAtual !== '' && isset(self::PLATAFORMAS[$plataformaAtual])
            ? $plataformaAtual
            : 'AMBOS';
        if (preg_match('/\b(notebook|sodimm|so-dimm|laptop|carregador|tela\s*1[3456]|edp|flat|bateria interna|teclado notebook)\b/', $norm)) {
            $plataformaSug = 'NOTEBOOK';
        } elseif (preg_match('/\b(desktop|udimm|atx|gabinete|placa[- ]?mae|lga\s*1|am4|am5|rtx|gtx|rx\s*[567]|water\s*cooler|nobreak|3\.5|hd\s*3\.5|processador|ryzen|core\s*i[3579])\b/', $norm)) {
            $plataformaSug = 'DESKTOP';
        }

        // Base de classificação fiscal NF-e (SEFAZ/MG) + preços praticados no mercado BR
        $regra = $this->classificarHardwareEFiscal($norm, $plataformaSug);

        $precoMin = (float)$regra['min'];
        $precoSug = (float)$regra['sug'];
        $precoMax = (float)$regra['max'];
        $fonte = 'Base Especialista de Mercado BR (Nova Lima / BH - MG) + Tabela NCM/SEFAZ-MG';
        $referencias = [];

        // Tentativa de consulta ao vivo (Mercado Livre Brasil — itens novos) com timeout curto (2.5s)
        if ($allowLiveApi && mb_strlen($termoLimpo) >= 3) {
            $live = $this->consultarMercadoLivreAoVivo($termoLimpo);
            if ($live !== null && count($live['precos']) >= 2) {
                $precos = $live['precos'];
                sort($precos);
                $cnt = count($precos);
                $median = $precos[(int)floor($cnt / 2)];
                $liveMin = $precos[0];
                $liveMax = $precos[$cnt - 1];

                // Usa preços reais ao vivo quando dentro de uma faixa plausível (evita acessórios baratos distorcendo)
                if ($median >= max(20.0, $regra['min'] * 0.35) && $median <= $regra['max'] * 3.0) {
                    $precoMin = round($liveMin, 2);
                    $precoSug = round($median, 2);
                    $precoMax = round($liveMax, 2);
                    $fonte = 'Pesquisa ao Vivo (Mercado Livre Brasil — itens novos) + Ficha Fiscal SEFAZ-MG';
                    $referencias = $live['referencias'];
                }
            }
        }

        // Estimativa de custo de atacado (~68% a 74% do preço de mercado, ou informado pelo Admin)
        $ratioCusto = (float)($regra['custo_ratio'] ?? 0.70);
        $custoEst = ($custoInformado !== null && $custoInformado > 0)
            ? round($custoInformado, 2)
            : round($precoSug * $ratioCusto, 2);

        $aliqAprox = (float)$regra['aliquota_tributo_aprox'];
        $valorImp = round($precoSug * ($aliqAprox / 100), 2);
        $lucroLiq = round($precoSug - $valorImp - $custoEst, 2);
        $margemPct = $precoSug > 0 ? round(($lucroLiq / $precoSug) * 100, 1) : 0.0;

        return [
            'termo_pesquisado'      => $termoLimpo,
            'fonte_pesquisa'        => $fonte,
            'referencias_mercado'   => $referencias,
            'plataforma_sugerida'   => $regra['plataforma'] ?? $plataformaSug,
            'categoria_sugerida'    => $regra['categoria'],
            'unidade'               => 'UN',
            'preco_minimo'          => $precoMin,
            'preco_sugerido'        => $precoSug,
            'preco_maximo'          => $precoMax,
            'preco_custo_estimado'  => $custoEst,
            'valor_imposto_aprox'   => $valorImp,
            'lucro_liquido'         => $lucroLiq,
            'margem_lucro_pct'      => $margemPct,
            // Dados fiscais completos NF-e (SEFAZ / MG)
            'ean_gtin'              => 'SEM GTIN',
            'ncm'                   => $regra['ncm'],
            'cest'                  => $regra['cest'],
            'cfop_interno'          => $regra['cfop_interno'],
            'cfop_interestadual'    => $regra['cfop_interestadual'],
            'origem_mercadoria'     => $regra['origem_mercadoria'],
            'csosn_cst'             => $regra['csosn_cst'],
            'aliquota_icms'         => $regra['aliquota_icms'],
            'aliquota_pis'          => $regra['aliquota_pis'],
            'aliquota_cofins'       => $regra['aliquota_cofins'],
            'aliquota_ipi'          => $regra['aliquota_ipi'],
            'aliquota_tributo_aprox'=> $aliqAprox,
            'garantia_meses'        => $regra['garantia_meses'],
            'justificativa'         => $regra['justificativa'],
        ];
    }

    private function classificarHardwareEFiscal(string $norm, string $plataformaSug): array
    {
        $baseFiscal = [
            'cfop_interno'          => '5102',
            'cfop_interestadual'    => '6102',
            'origem_mercadoria'     => 2,
            'csosn_cst'             => '102',
            'aliquota_icms'         => 18.00,
            'aliquota_pis'          => 0.65,
            'aliquota_cofins'       => 3.00,
            'aliquota_ipi'          => 0.00,
            'aliquota_tributo_aprox'=> 4.00,
            'garantia_meses'        => 12,
            'custo_ratio'           => 0.70,
        ];

        // 1. SSD (NVMe ou SATA) com ajuste automático por capacidade
        if (preg_match('/\b(ssd|nvme|m\.?2)\b/', $norm)) {
            $isNvme = str_contains($norm, 'nvme') || str_contains($norm, 'm.2') || str_contains($norm, 'm2');
            if (preg_match('/\b(4\s*tb|4000\s*gb)\b/', $norm)) {
                $min = 1490; $sug = 1790; $max = 2290;
            } elseif (preg_match('/\b(2\s*tb|2000\s*gb)\b/', $norm)) {
                $min = 760; $sug = 899; $max = 1190;
            } elseif (preg_match('/\b(1\s*tb|1000\s*gb|960\s*gb)\b/', $norm)) {
                $min = $isNvme ? 399 : 379; $sug = $isNvme ? 469 : 429; $max = $isNvme ? 620 : 540;
            } elseif (preg_match('/\b(500\s*gb|512\s*gb|480\s*gb)\b/', $norm)) {
                $min = $isNvme ? 249 : 229; $sug = $isNvme ? 289 : 269; $max = $isNvme ? 379 : 349;
            } else {
                $min = 149; $sug = 179; $max = 239;
            }
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug,
                'categoria'     => 'Armazenamento (SSD / HD)',
                'min' => $min, 'sug' => $sug, 'max' => $max,
                'ncm' => '8471.70.40', 'cest' => '21.031.00',
                'justificativa' => 'Unidade de estado sólido (SSD) — NCM 8471.70.40 / CEST 21.031.00 (Unidades de memória sólida para NF-e).',
            ]);
        }

        // 2. Memória RAM (DDR3/DDR4/DDR5, 4GB–64GB, SODIMM/UDIMM)
        if (preg_match('/\b(memoria|ram|ddr[345]|sodimm|udimm|dimm)\b/', $norm)) {
            $isDdr5 = str_contains($norm, 'ddr5');
            if (preg_match('/\b(32\s*gb)\b/', $norm)) {
                $min = $isDdr5 ? 690 : 490; $sug = $isDdr5 ? 849 : 589; $max = $isDdr5 ? 1150 : 750;
            } elseif (preg_match('/\b(16\s*gb)\b/', $norm)) {
                $min = $isDdr5 ? 349 : 249; $sug = $isDdr5 ? 419 : 299; $max = $isDdr5 ? 549 : 389;
            } elseif (preg_match('/\b(4\s*gb)\b/', $norm)) {
                $min = 89; $sug = 119; $max = 159;
            } else {
                $min = $isDdr5 ? 219 : 149; $sug = $isDdr5 ? 269 : 179; $max = $isDdr5 ? 349 : 239;
            }
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug,
                'categoria'     => 'Memória RAM',
                'min' => $min, 'sug' => $sug, 'max' => $max,
                'ncm' => '8473.30.42', 'cest' => '21.033.00',
                'justificativa' => 'Módulo de Memória RAM — NCM 8473.30.42 / CEST 21.033.00 (Partes e acessórios de máquinas de processamento de dados).',
            ]);
        }

        // 3. Placa de Vídeo (GPU)
        if (preg_match('/\b(placa de video|gpu|rtx|gtx|radeon|rx\s*[567]\d{2}|geforce)\b/', $norm)) {
            if (preg_match('/\b(4070|4080|4090|7800|7900)\b/', $norm)) {
                $min = 3890; $sug = 4490; $max = 6500;
            } elseif (preg_match('/\b(4060|3060|7600|6750)\b/', $norm)) {
                $min = 1890; $sug = 2190; $max = 2690;
            } elseif (preg_match('/\b(3050|2060|6600|1660)\b/', $norm)) {
                $min = 1290; $sug = 1490; $max = 1890;
            } else {
                $min = 690; $sug = 990; $max = 1490;
            }
            return array_merge($baseFiscal, [
                'plataforma'    => 'DESKTOP',
                'categoria'     => 'Placas de Vídeo (GPU)',
                'min' => $min, 'sug' => $sug, 'max' => $max, 'custo_ratio' => 0.78,
                'ncm' => '8473.30.43', 'cest' => '21.033.00',
                'justificativa' => 'Placa de Vídeo dedicada — NCM 8473.30.43 / CEST 21.033.00 (Placas de microprocessamento gráfico).',
            ]);
        }

        // 4. Processadores (CPU)
        if (preg_match('/\b(processador|cpu|ryzen|core\s*i[3579]|celeron|pentium|xeon|athlon)\b/', $norm)) {
            if (preg_match('/\b(i9|ryzen\s*9)\b/', $norm)) {
                $min = 2490; $sug = 2990; $max = 3990;
            } elseif (preg_match('/\b(i7|ryzen\s*7)\b/', $norm)) {
                $min = 1490; $sug = 1850; $max = 2490;
            } elseif (preg_match('/\b(i5|ryzen\s*5)\b/', $norm)) {
                $min = 749; $sug = 899; $max = 1290;
            } else {
                $min = 459; $sug = 579; $max = 749;
            }
            return array_merge($baseFiscal, [
                'plataforma'    => 'DESKTOP',
                'categoria'     => 'Processadores (CPU)',
                'min' => $min, 'sug' => $sug, 'max' => $max, 'custo_ratio' => 0.76,
                'ncm' => '8542.31.90', 'cest' => '21.033.00',
                'justificativa' => 'Processador (CPU) — NCM 8542.31.90 / CEST 21.033.00 (Circuitos integrados eletrônicos — processadores).',
            ]);
        }

        // 5. Placa-Mãe
        if (preg_match('/\b(placa[- ]?mae|motherboard|h610|b660|b760|z790|a520|b450|b550|b650|x670|lga\s*1)\b/', $norm)) {
            if (preg_match('/\b(z790|x670|b650|z690)\b/', $norm)) {
                $min = 1090; $sug = 1390; $max = 1990;
            } elseif (preg_match('/\b(b550|b660|b760)\b/', $norm)) {
                $min = 689; $sug = 849; $max = 1150;
            } else {
                $min = 449; $sug = 549; $max = 720;
            }
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug === 'NOTEBOOK' ? 'NOTEBOOK' : 'DESKTOP',
                'categoria'     => 'Placas-Mãe',
                'min' => $min, 'sug' => $sug, 'max' => $max, 'custo_ratio' => 0.73,
                'ncm' => '8473.30.41', 'cest' => '21.033.00',
                'justificativa' => 'Placa-Mãe — NCM 8473.30.41 / CEST 21.033.00 (Placas-mãe para computadores).',
            ]);
        }

        // 6. Telas / Displays de Notebook ou Monitor
        if (preg_match('/\b(tela|display|lcd|ips|oled|monitor)\b/', $norm)) {
            $isMonitor = str_contains($norm, 'monitor');
            return array_merge($baseFiscal, [
                'plataforma'    => $isMonitor ? 'DESKTOP' : 'NOTEBOOK',
                'categoria'     => 'Telas / Displays',
                'min' => $isMonitor ? 599 : 380, 'sug' => $isMonitor ? 799 : 480, 'max' => $isMonitor ? 1490 : 790,
                'ncm' => $isMonitor ? '8528.52.20' : '8524.11.00',
                'cest' => $isMonitor ? '21.068.00' : '21.035.00',
                'garantia_meses' => $isMonitor ? 12 : 6,
                'justificativa' => $isMonitor
                    ? 'Monitor de vídeo — NCM 8528.52.20 / CEST 21.068.00 (Monitores policromáticos de informática).'
                    : 'Tela/Display LED/IPS de notebook — NCM 8524.11.00 / CEST 21.035.00 (Módulos de tela plana).',
            ]);
        }

        // 7. Baterias
        if (preg_match('/\b(bateria|li-ion|celulas)\b/', $norm)) {
            return array_merge($baseFiscal, [
                'plataforma'    => 'NOTEBOOK',
                'categoria'     => 'Baterias',
                'min' => 199, 'sug' => 269, 'max' => 420, 'custo_ratio' => 0.62,
                'ncm' => '8507.60.00', 'cest' => '21.053.00', 'garantia_meses' => 6,
                'justificativa' => 'Bateria de Íons de Lítio — NCM 8507.60.00 / CEST 21.053.00 (Acumuladores elétricos de íons de lítio).',
            ]);
        }

        // 8. Fontes ATX / Carregadores de Notebook
        if (preg_match('/\b(fonte|carregador|psu|80\s*plus|atx|65w|90w|500w|650w|750w|850w)\b/', $norm)) {
            $isNb = str_contains($norm, 'notebook') || str_contains($norm, 'carregador') || preg_match('/\b(45w|65w|90w|19v)\b/', $norm);
            if ($isNb) {
                $min = 119; $sug = 149; $max = 249;
            } elseif (preg_match('/\b(750w|850w|1000w)\b/', $norm)) {
                $min = 469; $sug = 589; $max = 890;
            } elseif (preg_match('/\b(600w|650w)\b/', $norm)) {
                $min = 329; $sug = 389; $max = 520;
            } else {
                $min = 239; $sug = 289; $max = 390;
            }
            return array_merge($baseFiscal, [
                'plataforma'    => $isNb ? 'NOTEBOOK' : 'DESKTOP',
                'categoria'     => 'Fontes / Carregadores',
                'min' => $min, 'sug' => $sug, 'max' => $max,
                'ncm' => '8504.40.21', 'cest' => '21.073.00',
                'justificativa' => 'Fonte de alimentação / Carregador — NCM 8504.40.21 / CEST 21.073.00 (Conversores estáticos para máquinas de processamento de dados).',
            ]);
        }

        // 9. Nobreak / Estabilizador
        if (preg_match('/\b(nobreak|no-break|ups|estabilizador)\b/', $norm)) {
            $isBig = preg_match('/\b(1200\s*va|1400\s*va|1500\s*va|2000\s*va|3000\s*va)\b/', $norm);
            return array_merge($baseFiscal, [
                'plataforma'    => 'DESKTOP',
                'categoria'     => 'Energia / Nobreaks',
                'min' => $isBig ? 749 : 399, 'sug' => $isBig ? 949 : 469, 'max' => $isBig ? 1490 : 680,
                'ncm' => '8504.40.40', 'cest' => '21.074.00', 'origem_mercadoria' => 0,
                'justificativa' => 'Nobreak / UPS — NCM 8504.40.40 / CEST 21.074.00 (Equipamentos de alimentação ininterrupta de energia).',
            ]);
        }

        // 10. Teclado / Mouse
        if (preg_match('/\b(teclado|mouse|touchpad)\b/', $norm)) {
            $isMouseOnly = str_contains($norm, 'mouse') && !str_contains($norm, 'teclado');
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug,
                'categoria'     => str_contains($norm, 'notebook') ? 'Teclados / Touchpads' : 'Periféricos / Insumos',
                'min' => $isMouseOnly ? 59 : 129, 'sug' => $isMouseOnly ? 89 : 169, 'max' => $isMouseOnly ? 249 : 329,
                'ncm' => $isMouseOnly ? '8471.60.53' : '8471.60.52', 'cest' => '21.031.00',
                'justificativa' => 'Periférico de entrada (Teclado/Mouse) — NCM ' . ($isMouseOnly ? '8471.60.53' : '8471.60.52') . ' / CEST 21.031.00.',
            ]);
        }

        // 11. HD Mecânico
        if (preg_match('/\b(hd|hdd|disco rigido|sata 3\.5|barracuda|wd blue|wd purple)\b/', $norm)) {
            $is2Tb = preg_match('/\b(2\s*tb|4\s*tb)\b/', $norm);
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug,
                'categoria'     => 'Armazenamento (SSD / HD)',
                'min' => $is2Tb ? 429 : 289, 'sug' => $is2Tb ? 529 : 339, 'max' => $is2Tb ? 749 : 449,
                'ncm' => '8471.70.10', 'cest' => '21.031.00',
                'justificativa' => 'Disco rígido (HD) — NCM 8471.70.10 / CEST 21.031.00 (Unidades de discos magnéticos rígidos).',
            ]);
        }

        // 12. Gabinete
        if (preg_match('/\b(gabinete|tower|case atx)\b/', $norm)) {
            return array_merge($baseFiscal, [
                'plataforma'    => 'DESKTOP',
                'categoria'     => 'Gabinetes',
                'min' => 219, 'sug' => 299, 'max' => 549,
                'ncm' => '8473.30.19', 'cest' => '21.033.00',
                'justificativa' => 'Gabinete ATX/mATX — NCM 8473.30.19 / CEST 21.033.00 (Gabinetes e partes para computadores).',
            ]);
        }

        // 13. Cooler / Water Cooler / Fan
        if (preg_match('/\b(cooler|ventoinha|fan|water\s*cooler|dissipador)\b/', $norm)) {
            $isWater = str_contains($norm, 'water');
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug,
                'categoria'     => 'Refrigeração / Coolers',
                'min' => $isWater ? 299 : 89, 'sug' => $isWater ? 429 : 139, 'max' => $isWater ? 790 : 249,
                'ncm' => '8414.59.90', 'cest' => '',
                'justificativa' => 'Sistema de refrigeração/cooler — NCM 8414.59.90 (Ventiladores e conjuntos de arrefecimento).',
            ]);
        }

        // 14. Placa Wi-Fi / Rede
        if (preg_match('/\b(wi-?fi|wireless|bluetooth|placa de rede|ethernet|ax200|ax210)\b/', $norm)) {
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug,
                'categoria'     => 'Conectividade / Wi-Fi',
                'min' => 99, 'sug' => 159, 'max' => 269,
                'ncm' => '8517.62.77', 'cest' => '21.031.00',
                'justificativa' => 'Adaptador/Placa de rede sem fio — NCM 8517.62.77 / CEST 21.031.00.',
            ]);
        }

        // 15. Cabo Flat / Conector DC Jack
        if (preg_match('/\b(cabo flat|dc jack|conector|cabo sata|cabo hdmi|displayport)\b/', $norm)) {
            return array_merge($baseFiscal, [
                'plataforma'    => $plataformaSug,
                'categoria'     => 'Periféricos / Insumos',
                'min' => 45, 'sug' => 89, 'max' => 169,
                'ncm' => '8544.42.00', 'cest' => '', 'garantia_meses' => 6,
                'justificativa' => 'Cabos e conectores de informática — NCM 8544.42.00 (Condutores elétricos munidos de peças de conexão).',
            ]);
        }

        // Fallback genérico para peças e acessórios de informática
        return array_merge($baseFiscal, [
            'plataforma'    => $plataformaSug,
            'categoria'     => 'Periféricos / Insumos',
            'min' => 120, 'sug' => 199, 'max' => 350,
            'ncm' => '8473.30.99', 'cest' => '21.033.00',
            'justificativa' => 'Peça/Acessório de informática — NCM 8473.30.99 / CEST 21.033.00 (Outras partes e acessórios de máquinas de processamento de dados).',
        ]);
    }

    /**
     * Consulta rápida ao vivo na API pública do Mercado Livre Brasil (itens novos).
     * Retorna null silenciosamente em caso de indisponibilidade de rede ou timeout.
     */
    private function consultarMercadoLivreAoVivo(string $termo): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $url = 'https://api.mercadolibre.com/sites/MLB/search?q=' . rawurlencode($termo) . '&limit=8&condition=new';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'User-Agent: DevSolutio-CatalogoHardware/6.2',
            ],
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code !== 200) {
            return null;
        }

        $data = json_decode((string)$raw, true);
        if (!is_array($data) || empty($data['results']) || !is_array($data['results'])) {
            return null;
        }

        $precos = [];
        $refs = [];
        foreach ($data['results'] as $item) {
            $p = isset($item['price']) ? (float)$item['price'] : 0.0;
            $title = trim((string)($item['title'] ?? ''));
            if ($p >= 15.0 && $title !== '') {
                $precos[] = $p;
                if (count($refs) < 3) {
                    $refs[] = [
                        'titulo' => $title,
                        'preco'  => round($p, 2),
                        'link'   => (string)($item['permalink'] ?? ''),
                    ];
                }
            }
        }

        if (count($precos) < 2) {
            return null;
        }

        return ['precos' => $precos, 'referencias' => $refs];
    }
}
