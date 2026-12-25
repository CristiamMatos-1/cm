<?php
declare(strict_types=1);

namespace Modules\AssistenciaTecnica\Services;

/**
 * Motor de Precificação Especializada, Sugestão de Preço de Mercado e Tributação (Nova Lima - MG)
 * para o módulo Assistência Técnica.
 *
 * Base fiscal de referência — Município de Nova Lima / MG:
 * - ISSQN Municipal (LC 116/2003 itens 14.01 - Manutenção de equipamentos de informática / 1.07 - Suporte técnico): 2,00%
 * - Tributos Federais (Simples Nacional Anexo III faixa inicial — IRPJ/CSLL/COFINS/PIS/CPP): 4,00% (total padrão: 6,00% editável)
 * - Revenda/Fornecimento de Peças (NF-e MG — Simples Nacional Anexo I faixa inicial): 4,00% (editável)
 */
class LaborPricingService
{
    public const MUNICIPIO_PRESTACAO = 'Nova Lima - MG';
    public const ISS_NOVA_LIMA_PADRAO = 2.00;
    public const FEDERAL_SERVICO_PADRAO = 4.00;
    public const TRIBUTO_PECA_PADRAO = 4.00;

    public const CATEGORIAS = [
        'Diagnóstico',
        'Software / Sistema',
        'Preventiva / Térmica',
        'Hardware / Upgrade',
        'Eletrônica / Placa-Mãe',
        'Recuperação de Dados',
        'Rede / Corporativo',
        'Manutenção Geral',
    ];

    public const CODIGOS_LC116 = [
        '14.01' => '14.01 — Lubrificação, limpeza, revisão, conserto e manutenção de equipamentos',
        '1.07'  => '1.07 — Suporte técnico em informática, instalação, configuração e manutenção de programas',
        '14.02' => '14.02 — Assistência técnica especializada em equipamentos',
    ];

    /**
     * Catálogo padrão de 18 serviços técnicos com valores praticados por especialistas
     * no mercado de Nova Lima / Região Metropolitana de Belo Horizonte - MG.
     * Todos os itens podem ser livremente editados ou inativados pelo administrador.
     */
    public static function defaultCatalogServices(): array
    {
        return [
            ['nome' => 'Diagnóstico Técnico Especializado em Bancada', 'categoria' => 'Diagnóstico', 'descricao_tecnica' => 'Testes completos de placa, fonte, memória, armazenamento, temperatura e laudo técnico.', 'valor_padrao' => 90.00, 'custo_operacional' => 20.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Formatação Completa + Drivers e Programas Essenciais', 'categoria' => 'Software / Sistema', 'descricao_tecnica' => 'Instalação limpa do sistema operacional, drivers oficiais, atualizações e pacote essencial.', 'valor_padrao' => 180.00, 'custo_operacional' => 30.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '1.07'],
            ['nome' => 'Formatação Completa com Backup e Restauração (até 250GB)', 'categoria' => 'Software / Sistema', 'descricao_tecnica' => 'Backup seguro dos arquivos do usuário, formatação limpa, drivers e restauração organizada.', 'valor_padrao' => 240.00, 'custo_operacional' => 45.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '1.07'],
            ['nome' => 'Limpeza Interna Completa + Pasta Térmica de Alta Condutividade', 'categoria' => 'Preventiva / Térmica', 'descricao_tecnica' => 'Desmontagem, higienização química de placa/cooler/dissipador e aplicação de pasta térmica prata/cerâmica.', 'valor_padrao' => 160.00, 'custo_operacional' => 35.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Limpeza Interna Especializada — Notebook Gamer / Workstation', 'categoria' => 'Preventiva / Térmica', 'descricao_tecnica' => 'Manutenção térmica avançada de duplo cooler, troca de thermal pads e pasta térmica premium.', 'valor_padrao' => 240.00, 'custo_operacional' => 55.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Instalação de SSD / NVMe + Clonagem e Otimização de Sistema', 'categoria' => 'Hardware / Upgrade', 'descricao_tecnica' => 'Instalação física do SSD/NVMe, clonagem integral do sistema operacional e alinhamento de partições.', 'valor_padrao' => 170.00, 'custo_operacional' => 30.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Upgrade / Instalação de Memória RAM + Teste de Estabilidade', 'categoria' => 'Hardware / Upgrade', 'descricao_tecnica' => 'Instalação de módulos RAM, configuração Dual Channel/XMP e validação MemTest.', 'valor_padrao' => 90.00, 'custo_operacional' => 15.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Troca de Tela LCD / LED / IPS de Notebook', 'categoria' => 'Hardware / Upgrade', 'descricao_tecnica' => 'Desmontagem de moldura, substituição segura do display e conferência de cabo flat/backlight.', 'valor_padrao' => 190.00, 'custo_operacional' => 35.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Troca de Teclado de Notebook (Encaixe ou Rebitado)', 'categoria' => 'Hardware / Upgrade', 'descricao_tecnica' => 'Desmontagem do equipamento, remoção de rebites plásticos quando aplicável e instalação do teclado novo.', 'valor_padrao' => 180.00, 'custo_operacional' => 35.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Troca de Bateria Interna / Conector DC Jack (Energia)', 'categoria' => 'Hardware / Upgrade', 'descricao_tecnica' => 'Substituição de bateria interna ou conector de carga com teste de tensão e calibração.', 'valor_padrao' => 160.00, 'custo_operacional' => 30.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Reparo Estrutural de Carcaça e Dobradiças (Reconstrução)', 'categoria' => 'Hardware / Upgrade', 'descricao_tecnica' => 'Reconstrução de buchas e suportes de dobradiça com resina estrutural e alívio de tensão.', 'valor_padrao' => 250.00, 'custo_operacional' => 45.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Reparo Eletrônico Avançado em Placa-Mãe (Microsolda / Curto)', 'categoria' => 'Eletrônica / Placa-Mãe', 'descricao_tecnica' => 'Análise em esquema elétrico, diagnóstico de curto/PWM/Super I/O e reparo em microsolda SMD.', 'valor_padrao' => 450.00, 'custo_operacional' => 95.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Regravação / Recuperação de BIOS / UEFI em Gravadora Externa', 'categoria' => 'Eletrônica / Placa-Mãe', 'descricao_tecnica' => 'Remoção do chip SPI BIOS, backup/limpeza de região ME, regravação em bancada e ressolda.', 'valor_padrao' => 260.00, 'custo_operacional' => 50.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Remoção de Vírus, Malware e Otimização de Desempenho', 'categoria' => 'Software / Sistema', 'descricao_tecnica' => 'Varredura profunda, limpeza de inicialização, correção de registro e hardening básico.', 'valor_padrao' => 150.00, 'custo_operacional' => 25.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '1.07'],
            ['nome' => 'Recuperação Lógica de Dados (HD / SSD / Pendrive)', 'categoria' => 'Recuperação de Dados', 'descricao_tecnica' => 'Extração lógica especializada de arquivos apagados ou partições corrompidas em ambiente seguro.', 'valor_padrao' => 350.00, 'custo_operacional' => 65.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '1.07'],
            ['nome' => 'Montagem Completa de PC Desktop / Workstation + Cable Management', 'categoria' => 'Hardware / Upgrade', 'descricao_tecnica' => 'Montagem completa de componentes, organização profissional de cabos, atualização de BIOS e testes de estresse.', 'valor_padrao' => 280.00, 'custo_operacional' => 50.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '14.01'],
            ['nome' => 'Configuração de Rede, Impressora, E-mail e Domínio Corporativo', 'categoria' => 'Rede / Corporativo', 'descricao_tecnica' => 'Ingresso em domínio, mapeamento de pastas/impressoras, VPN e configurações corporativas.', 'valor_padrao' => 160.00, 'custo_operacional' => 25.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '1.07'],
            ['nome' => 'Hora Técnica Especializada de Bancada / Suporte Avançado', 'categoria' => 'Manutenção Geral', 'descricao_tecnica' => 'Atendimento técnico especializado por hora para demandas sob medida.', 'valor_padrao' => 140.00, 'custo_operacional' => 25.00, 'aliquota_iss' => 2.00, 'aliquota_federal' => 4.00, 'codigo_servico_lc116' => '1.07'],
        ];
    }

    /**
     * Analisa o nome/descrição de um novo serviço e sugere o preço praticado por especialistas
     * no mercado de Nova Lima / Região Metropolitana de BH - MG, já calculando os tributos
     * (ISSQN Nova Lima 2% + Federais) e o lucro líquido previsto.
     */
    public function sugerirPrecoServico(
        string $nome,
        string $descricao = '',
        string $categoriaAtual = '',
        ?float $aliquotaIss = null,
        ?float $aliquotaFederal = null,
        ?float $custoInformado = null
    ): array {
        $texto = mb_strtolower(trim($nome . ' ' . $descricao . ' ' . $categoriaAtual), 'UTF-8');
        $textoNorm = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a',
            'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ç' => 'c',
        ]);

        // Regras de mercado para especialistas técnicos (Nova Lima / Grande BH - MG)
        $regras = [
            ['keys' => ['bga', 'reballing', 'gpu', 'chipset', 'placa de video'], 'min' => 420, 'sug' => 550, 'max' => 750, 'custo' => 120, 'cat' => 'Eletrônica / Placa-Mãe', 'lc' => '14.01', 'motivo' => 'Serviço de alta complexidade eletrônica (BGA/GPU/Chipset) com equipamento de estação de retrabalho e alto risco técnico.'],
            ['keys' => ['macbook', 'imac', 'apple'], 'min' => 280, 'sug' => 380, 'max' => 650, 'custo' => 75, 'cat' => 'Eletrônica / Placa-Mãe', 'lc' => '14.01', 'motivo' => 'Equipamento Apple exige ferramental dedicado e mão de obra especializada diferenciada em Nova Lima/BH.'],
            ['keys' => ['placa-mae', 'placa mae', 'microsolda', 'solda', 'curto', 'nao liga', 'circuito', 'smd', 'pwm', 'mosfet'], 'min' => 350, 'sug' => 450, 'max' => 650, 'custo' => 95, 'cat' => 'Eletrônica / Placa-Mãe', 'lc' => '14.01', 'motivo' => 'Reparo eletrônico em placa-mãe (microsolda/análise de circuito) — faixa praticada por laboratórios especializados em MG.'],
            ['keys' => ['recuperacao de dados', 'recuperar dados', 'hd corrompido', 'ssd corrompido', 'arquivos apagados', 'raid'], 'min' => 280, 'sug' => 380, 'max' => 600, 'custo' => 70, 'cat' => 'Recuperação de Dados', 'lc' => '1.07', 'motivo' => 'Recuperação lógica especializada de dados críticos em ambiente isolado.'],
            ['keys' => ['bios', 'uefi', 'regravacao', 'firmware'], 'min' => 220, 'sug' => 260, 'max' => 340, 'custo' => 50, 'cat' => 'Eletrônica / Placa-Mãe', 'lc' => '14.01', 'motivo' => 'Regravação de BIOS/UEFI em gravadora externa com limpeza de região ME.'],
            ['keys' => ['gamer', 'workstation', 'water cooler', 'watercooler', 'liquid metal', 'metal liquido'], 'min' => 220, 'sug' => 280, 'max' => 380, 'custo' => 60, 'cat' => 'Preventiva / Térmica', 'lc' => '14.01', 'motivo' => 'Equipamento Gamer/Workstation demanda desmontagem complexa e insumos térmicos de alta performance.'],
            ['keys' => ['carcaca', 'dobradica', 'resina', 'estrutural', 'quebrada'], 'min' => 200, 'sug' => 250, 'max' => 340, 'custo' => 45, 'cat' => 'Hardware / Upgrade', 'lc' => '14.01', 'motivo' => 'Reconstrução estrutural de carcaça e dobradiças com resina técnica e ajuste de torque.'],
            ['keys' => ['montagem', 'pc completo', 'cable management', 'gabinete'], 'min' => 220, 'sug' => 280, 'max' => 380, 'custo' => 50, 'cat' => 'Hardware / Upgrade', 'lc' => '14.01', 'motivo' => 'Montagem profissional completa com organização de cabos e validação térmica/estresse.'],
            ['keys' => ['servidor', 'windows server', 'active directory', 'firewall', 'mikrotik', 'fortigate', 'vmware', 'proxmox', 'vpn'], 'min' => 260, 'sug' => 350, 'max' => 550, 'custo' => 60, 'cat' => 'Rede / Corporativo', 'lc' => '1.07', 'motivo' => 'Serviço de infraestrutura/servidor corporativo com nível de analista sênior.'],
            ['keys' => ['backup', 'formatacao com backup', 'migracao'], 'min' => 200, 'sug' => 240, 'max' => 300, 'custo' => 45, 'cat' => 'Software / Sistema', 'lc' => '1.07', 'motivo' => 'Formatação com backup e restauração segura de dados do usuário.'],
            ['keys' => ['formatacao', 'formatar', 'windows', 'linux', 'sistema operacional', 'reinstalacao'], 'min' => 150, 'sug' => 180, 'max' => 240, 'custo' => 30, 'cat' => 'Software / Sistema', 'lc' => '1.07', 'motivo' => 'Formatação profissional com drivers oficiais, atualizações e otimização.'],
            ['keys' => ['tela', 'display', 'lcd', 'ips', 'cabo flat', 'webcam'], 'min' => 160, 'sug' => 190, 'max' => 260, 'custo' => 35, 'cat' => 'Hardware / Upgrade', 'lc' => '14.01', 'motivo' => 'Substituição técnica de tela/display com manuseio delicado de moldura e flat.'],
            ['keys' => ['teclado', 'touchpad', 'palmrest'], 'min' => 140, 'sug' => 180, 'max' => 250, 'custo' => 35, 'cat' => 'Hardware / Upgrade', 'lc' => '14.01', 'motivo' => 'Substituição de teclado/touchpad (inclui desmontagem interna quando rebitado).'],
            ['keys' => ['ssd', 'nvme', 'clonagem', 'clonar', 'hd'], 'min' => 140, 'sug' => 170, 'max' => 230, 'custo' => 30, 'cat' => 'Hardware / Upgrade', 'lc' => '14.01', 'motivo' => 'Instalação de SSD/NVMe com clonagem de sistema e otimização.'],
            ['keys' => ['limpeza', 'pasta termica', 'preventiva', 'higienizacao', 'superaquecimento', 'cooler', 'ventoinha'], 'min' => 140, 'sug' => 160, 'max' => 220, 'custo' => 35, 'cat' => 'Preventiva / Térmica', 'lc' => '14.01', 'motivo' => 'Manutenção preventiva interna completa com pasta térmica de alta condutividade.'],
            ['keys' => ['bateria', 'dc jack', 'conector', 'fonte', 'carregador', 'usb'], 'min' => 130, 'sug' => 160, 'max' => 220, 'custo' => 30, 'cat' => 'Hardware / Upgrade', 'lc' => '14.01', 'motivo' => 'Troca de bateria interna ou reparo/substituição de conector de alimentação.'],
            ['keys' => ['virus', 'malware', 'ransomware', 'otimizacao', 'lentidao', 'software', 'office', 'certificado digital', 'impressora', 'email', 'e-mail'], 'min' => 120, 'sug' => 150, 'max' => 210, 'custo' => 25, 'cat' => 'Software / Sistema', 'lc' => '1.07', 'motivo' => 'Suporte técnico de software, segurança e otimização de sistema operacional.'],
            ['keys' => ['memoria', 'ram', 'diagnostico', 'laudo', 'avaliacao', 'orcamento'], 'min' => 80, 'sug' => 95, 'max' => 140, 'custo' => 18, 'cat' => 'Diagnóstico', 'lc' => '14.01', 'motivo' => 'Avaliação técnica de bancada ou upgrade rápido de memória com testes de estabilidade.'],
        ];

        $match = null;
        foreach ($regras as $r) {
            foreach ($r['keys'] as $kw) {
                if (str_contains($textoNorm, $kw)) {
                    $match = $r;
                    break 2;
                }
            }
        }

        if ($match === null) {
            $match = [
                'min'    => 130,
                'sug'    => 165,
                'max'    => 240,
                'custo'  => 30,
                'cat'    => $categoriaAtual !== '' ? $categoriaAtual : 'Manutenção Geral',
                'lc'     => '14.01',
                'motivo' => 'Estimativa padrão para mão de obra técnica especializada na região de Nova Lima / Grande BH - MG.',
            ];
        }

        $iss = $aliquotaIss !== null ? max(0.0, min(5.0, $aliquotaIss)) : self::ISS_NOVA_LIMA_PADRAO;
        $fed = $aliquotaFederal !== null ? max(0.0, min(35.0, $aliquotaFederal)) : self::FEDERAL_SERVICO_PADRAO;
        $aliqTotal = round($iss + $fed, 2);

        $precoSug = (float)$match['sug'];
        $custo = $custoInformado !== null ? max(0.0, $custoInformado) : (float)$match['custo'];

        $valorIss = round($precoSug * ($iss / 100), 2);
        $valorFed = round($precoSug * ($fed / 100), 2);
        $valorImp = round($valorIss + $valorFed, 2);
        $lucroLiq = round($precoSug - $valorImp - $custo, 2);
        $margemPct = $precoSug > 0 ? round(($lucroLiq / $precoSug) * 100, 1) : 0.0;

        return [
            'municipio'           => self::MUNICIPIO_PRESTACAO,
            'categoria_sugerida'  => $match['cat'],
            'codigo_lc116'        => $match['lc'],
            'preco_minimo'        => (float)$match['min'],
            'preco_sugerido'      => $precoSug,
            'preco_maximo'        => (float)$match['max'],
            'custo_sugerido'      => $custo,
            'aliquota_iss'        => $iss,
            'aliquota_federal'    => $fed,
            'aliquota_total'      => $aliqTotal,
            'valor_iss'           => $valorIss,
            'valor_federal'       => $valorFed,
            'valor_imposto_total' => $valorImp,
            'lucro_liquido'       => $lucroLiq,
            'margem_lucro_pct'    => $margemPct,
            'justificativa'       => $match['motivo'],
        ];
    }

    /**
     * Calcula o resumo tributário (Nova Lima - MG) e a apuração de lucro líquido de uma OS.
     * ATENÇÃO: campos de custo e lucro só devem ser exibidos para perfis Administradores!
     */
    public function calcularResumoFinanceiroOs(array $itens): array
    {
        $totalMaoObra = 0.0;
        $totalPecas = 0.0;
        $issMaoObra = 0.0;
        $fedMaoObra = 0.0;
        $impostoMaoObra = 0.0;
        $impostoPecas = 0.0;
        $custoMaoObra = 0.0;
        $custoPecas = 0.0;
        $codigosLc = [];

        foreach ($itens as $it) {
            $sub = round((float)($it['subtotal'] ?? 0), 2);
            $qtd = max(1, (int)($it['quantidade'] ?? 1));
            $custoItem = round((float)($it['custo_unitario'] ?? 0) * $qtd, 2);

            if (($it['tipo'] ?? '') === 'mao_obra') {
                $totalMaoObra += $sub;
                $custoMaoObra += $custoItem;
                $aliqIss = isset($it['aliquota_iss']) ? (float)$it['aliquota_iss'] : self::ISS_NOVA_LIMA_PADRAO;
                $aliqFed = isset($it['aliquota_federal']) ? (float)$it['aliquota_federal'] : self::FEDERAL_SERVICO_PADRAO;
                $vIss = round($sub * ($aliqIss / 100), 2);
                $vFed = round($sub * ($aliqFed / 100), 2);
                $vImp = isset($it['valor_imposto']) && (float)$it['valor_imposto'] > 0
                    ? round((float)$it['valor_imposto'], 2)
                    : round($vIss + $vFed, 2);

                $issMaoObra += $vIss;
                $fedMaoObra += $vFed;
                $impostoMaoObra += $vImp;

                $lc = trim((string)($it['codigo_servico_lc116'] ?? '14.01'));
                if ($lc !== '') {
                    $codigosLc[$lc] = true;
                }
            } else {
                $totalPecas += $sub;
                $custoPecas += $custoItem;
                $aliqPeca = isset($it['aliquota_imposto']) ? (float)$it['aliquota_imposto'] : self::TRIBUTO_PECA_PADRAO;
                $vImpPeca = isset($it['valor_imposto']) && (float)$it['valor_imposto'] > 0
                    ? round((float)$it['valor_imposto'], 2)
                    : round($sub * ($aliqPeca / 100), 2);
                $impostoPecas += $vImpPeca;
            }
        }

        $totalMaoObra   = round($totalMaoObra, 2);
        $totalPecas     = round($totalPecas, 2);
        $totalBruto     = round($totalMaoObra + $totalPecas, 2);
        $issMaoObra     = round($issMaoObra, 2);
        $fedMaoObra     = round($fedMaoObra, 2);
        $impostoMaoObra = round($impostoMaoObra, 2);
        $impostoPecas   = round($impostoPecas, 2);
        $impostoTotal   = round($impostoMaoObra + $impostoPecas, 2);
        $custoTotal     = round($custoMaoObra + $custoPecas, 2);
        $lucroLiquido   = round($totalBruto - $impostoTotal - $custoTotal, 2);
        $margemPct      = $totalBruto > 0 ? round(($lucroLiquido / $totalBruto) * 100, 1) : 0.0;

        $aliqEfetivaServ = $totalMaoObra > 0 ? round(($impostoMaoObra / $totalMaoObra) * 100, 2) : (self::ISS_NOVA_LIMA_PADRAO + self::FEDERAL_SERVICO_PADRAO);
        $aliqIssEfetiva  = $totalMaoObra > 0 ? round(($issMaoObra / $totalMaoObra) * 100, 2) : self::ISS_NOVA_LIMA_PADRAO;
        $aliqFedEfetiva  = $totalMaoObra > 0 ? round(($fedMaoObra / $totalMaoObra) * 100, 2) : self::FEDERAL_SERVICO_PADRAO;

        return [
            'municipio'                 => self::MUNICIPIO_PRESTACAO,
            'codigos_lc116'             => !empty($codigosLc) ? implode(', ', array_keys($codigosLc)) : '14.01',
            'total_mao_obra'            => $totalMaoObra,
            'total_pecas'               => $totalPecas,
            'total_bruto'               => $totalBruto,
            'iss_mao_obra'              => $issMaoObra,
            'federal_mao_obra'          => $fedMaoObra,
            'imposto_mao_obra'          => $impostoMaoObra,
            'aliquota_iss_efetiva'      => $aliqIssEfetiva,
            'aliquota_federal_efetiva'  => $aliqFedEfetiva,
            'aliquota_servico_efetiva'  => $aliqEfetivaServ,
            'imposto_pecas'             => $impostoPecas,
            'imposto_total'             => $impostoTotal,
            'custo_mao_obra'            => round($custoMaoObra, 2),
            'custo_pecas'               => round($custoPecas, 2),
            'custo_total'               => $custoTotal,
            'lucro_liquido'             => $lucroLiquido,
            'margem_lucro_pct'          => $margemPct,
        ];
    }
}
