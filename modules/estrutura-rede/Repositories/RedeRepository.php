<?php
declare(strict_types=1);

namespace Modules\EstruturaRede\Repositories;

use Config\Database;
use PDO;

/**
 * Repositório central do módulo Estrutura de Rede e Cabeamento Estruturado.
 */
class RedeRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function db(): PDO
    {
        return $this->db;
    }

    // =========================================================================
    // APOIO: CLIENTES, EQUIPE E OS EXISTENTES
    // =========================================================================

    public function getClients(): array
    {
        return $this->db->query("
            SELECT id, nome, nome_fantasia, cpf_cnpj, email, telefone, logradouro, numero, bairro, cidade, estado
            FROM users
            WHERE perfil = 'cliente' AND deleted_at IS NULL AND parent_client_id IS NULL
            ORDER BY nome ASC
        ")->fetchAll();
    }

    public function getStaff(): array
    {
        return $this->db->query("
            SELECT id, nome, perfil
            FROM users
            WHERE perfil IN ('superadmin', 'admin', 'engenheiro', 'tecnico') AND deleted_at IS NULL
            ORDER BY nome ASC
        ")->fetchAll();
    }

    public function getOrdensServico(?int $clienteId = null): array
    {
        if ($clienteId !== null && $clienteId > 0) {
            $stmt = $this->db->prepare("
                SELECT id, codigo_os, cliente_id, marca, modelo, status
                FROM os_ordens
                WHERE cliente_id = :cid
                ORDER BY id DESC
                LIMIT 50
            ");
            $stmt->bindValue(':cid', $clienteId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
        return $this->db->query("
            SELECT o.id, o.codigo_os, o.cliente_id, o.marca, o.modelo, o.status, u.nome AS cliente_nome
            FROM os_ordens o
            LEFT JOIN users u ON u.id = o.cliente_id
            ORDER BY o.id DESC
            LIMIT 80
        ")->fetchAll();
    }

    // =========================================================================
    // SUBMÓDULO A: CATÁLOGO TÉCNICO & KITS
    // =========================================================================

    public function listCatalogo(?string $tipo = null, ?int $isKit = null, bool $onlyActive = false, string $busca = ''): array
    {
        $where = ['1=1'];
        $params = [];

        if ($tipo !== null && in_array($tipo, ['MATERIAL', 'SERVICO'], true)) {
            $where[] = 'c.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }
        if ($isKit !== null) {
            $where[] = 'c.is_kit = :is_kit';
            $params[':is_kit'] = $isKit;
        }
        if ($onlyActive) {
            $where[] = 'c.ativo = 1';
        }
        if ($busca !== '') {
            $where[] = '(c.nome LIKE :q OR c.codigo_sku LIKE :q OR c.categoria LIKE :q)';
            $params[':q'] = '%' . $busca . '%';
        }

        $sql = "
            SELECT c.*,
                   (SELECT COUNT(*) FROM rede_catalogo_kits_itens k WHERE k.kit_id = c.id) AS qtd_componentes
            FROM rede_catalogo_itens c
            WHERE " . implode(' AND ', $where) . "
            ORDER BY c.is_kit DESC, c.tipo ASC, c.nome ASC
        ";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findCatalogoById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rede_catalogo_itens WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findCatalogoBySku(string $sku): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rede_catalogo_itens WHERE codigo_sku = :sku LIMIT 1');
        $stmt->bindValue(':sku', $sku);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveCatalogoItem(array $data, ?int $id = null): int
    {
        $sku = trim((string)($data['codigo_sku'] ?? ''));
        $sku = $sku !== '' ? $sku : null;

        if ($id !== null && $id > 0) {
            $stmt = $this->db->prepare("
                UPDATE rede_catalogo_itens
                SET codigo_sku = :sku,
                    nome = :nome,
                    descricao = :descricao,
                    categoria = :categoria,
                    tipo = :tipo,
                    unidade = :unidade,
                    aplica_perda_cabo = :perda,
                    custo = :custo,
                    preco_venda = :preco,
                    is_kit = :is_kit,
                    ativo = :ativo
                WHERE id = :id
            ");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO rede_catalogo_itens
                    (codigo_sku, nome, descricao, categoria, tipo, unidade, aplica_perda_cabo, custo, preco_venda, is_kit, ativo)
                VALUES
                    (:sku, :nome, :descricao, :categoria, :tipo, :unidade, :perda, :custo, :preco, :is_kit, :ativo)
            ");
        }

        $stmt->bindValue(':sku', $sku);
        $stmt->bindValue(':nome', $data['nome']);
        $stmt->bindValue(':descricao', $data['descricao'] ?? null);
        $stmt->bindValue(':categoria', $data['categoria'] ?? null);
        $stmt->bindValue(':tipo', $data['tipo']);
        $stmt->bindValue(':unidade', $data['unidade']);
        $stmt->bindValue(':perda', !empty($data['aplica_perda_cabo']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':custo', number_format((float)($data['custo'] ?? 0), 2, '.', ''));
        $stmt->bindValue(':preco', number_format((float)($data['preco_venda'] ?? 0), 2, '.', ''));
        $stmt->bindValue(':is_kit', !empty($data['is_kit']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':ativo', isset($data['ativo']) ? (int)(bool)$data['ativo'] : 1, PDO::PARAM_INT);
        $stmt->execute();

        return ($id !== null && $id > 0) ? $id : (int)$this->db->lastInsertId();
    }

    public function toggleCatalogoAtivo(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE rede_catalogo_itens SET ativo = IF(ativo = 1, 0, 1) WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getKitItens(int $kitId): array
    {
        $stmt = $this->db->prepare("
            SELECT k.id AS vinculo_id, k.kit_id, k.item_id, k.quantidade,
                   i.codigo_sku, i.nome, i.tipo, i.unidade, i.aplica_perda_cabo, i.custo, i.preco_venda, i.ativo
            FROM rede_catalogo_kits_itens k
            JOIN rede_catalogo_itens i ON i.id = k.item_id
            WHERE k.kit_id = :kid
            ORDER BY i.tipo ASC, i.nome ASC
        ");
        $stmt->bindValue(':kid', $kitId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllKitsWithComponents(bool $onlyActive = false): array
    {
        $kits = $this->listCatalogo(null, 1, $onlyActive);
        foreach ($kits as &$kit) {
            $comps = $this->getKitItens((int)$kit['id']);
            $kit['componentes'] = $comps;
            $custoCalc = 0.0;
            $vendaMat = 0.0;
            $vendaSrv = 0.0;
            foreach ($comps as $c) {
                $q = (float)$c['quantidade'];
                $custoCalc += $q * (float)$c['custo'];
                if ($c['tipo'] === 'MATERIAL') {
                    $vendaMat += $q * (float)$c['preco_venda'];
                } else {
                    $vendaSrv += $q * (float)$c['preco_venda'];
                }
            }
            $kit['custo_calculado'] = round($custoCalc, 2);
            $kit['venda_materiais_calculada'] = round($vendaMat, 2);
            $kit['venda_servicos_calculada'] = round($vendaSrv, 2);
            $kit['venda_total_calculada'] = round($vendaMat + $vendaSrv, 2);
        }
        unset($kit);
        return $kits;
    }

    public function addKitComponent(int $kitId, int $itemId, float $quantidade): void
    {
        if ($kitId === $itemId || $quantidade <= 0) {
            return;
        }
        $stmt = $this->db->prepare("
            INSERT INTO rede_catalogo_kits_itens (kit_id, item_id, quantidade)
            VALUES (:kid, :iid, :qtd)
            ON DUPLICATE KEY UPDATE quantidade = VALUES(quantidade)
        ");
        $stmt->bindValue(':kid', $kitId, PDO::PARAM_INT);
        $stmt->bindValue(':iid', $itemId, PDO::PARAM_INT);
        $stmt->bindValue(':qtd', number_format($quantidade, 2, '.', ''));
        $stmt->execute();

        $this->syncKitTotals($kitId);
    }

    public function removeKitComponent(int $kitId, int $vinculoId): void
    {
        $stmt = $this->db->prepare('DELETE FROM rede_catalogo_kits_itens WHERE id = :id AND kit_id = :kid');
        $stmt->bindValue(':id', $vinculoId, PDO::PARAM_INT);
        $stmt->bindValue(':kid', $kitId, PDO::PARAM_INT);
        $stmt->execute();

        $this->syncKitTotals($kitId);
    }

    public function syncKitTotals(int $kitId): void
    {
        $comps = $this->getKitItens($kitId);
        $custo = 0.0;
        $venda = 0.0;
        foreach ($comps as $c) {
            $q = (float)$c['quantidade'];
            $custo += $q * (float)$c['custo'];
            $venda += $q * (float)$c['preco_venda'];
        }
        $stmt = $this->db->prepare('UPDATE rede_catalogo_itens SET custo = :c, preco_venda = :v WHERE id = :id AND is_kit = 1');
        $stmt->bindValue(':c', number_format($custo, 2, '.', ''));
        $stmt->bindValue(':v', number_format($venda, 2, '.', ''));
        $stmt->bindValue(':id', $kitId, PDO::PARAM_INT);
        $stmt->execute();
    }

    // =========================================================================
    // SUBMÓDULO B: PROJETOS / OS DE REDE & ORÇAMENTO TÉCNICO
    // =========================================================================

    public function nextCodigoProjeto(): string
    {
        $year = date('Y');
        $prefix = "REDE-{$year}-";
        $stmt = $this->db->prepare("SELECT codigo_projeto FROM rede_projetos_os WHERE codigo_projeto LIKE :p ORDER BY id DESC LIMIT 1");
        $stmt->bindValue(':p', $prefix . '%');
        $stmt->execute();
        $last = (string)($stmt->fetchColumn() ?: '');
        $seq = 1;
        if ($last !== '' && preg_match('/(\d+)$/', $last, $m)) {
            $seq = ((int)$m[1]) + 1;
        }
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    public function listProjetos(?int $clienteId = null, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if ($clienteId !== null && $clienteId > 0) {
            $where[] = 'p.cliente_id = :cid';
            $params[':cid'] = $clienteId;
        }
        if (!empty($filters['tipo_projeto']) && in_array($filters['tipo_projeto'], ['NOVA_ESTRUTURA', 'MANUTENCAO_DIAGNOSTICO'], true)) {
            $where[] = 'p.tipo_projeto = :tipo';
            $params[':tipo'] = $filters['tipo_projeto'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'p.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['busca'])) {
            $where[] = '(p.codigo_projeto LIKE :q OR p.titulo LIKE :q OR u.nome LIKE :q OR u.cpf_cnpj LIKE :q)';
            $params[':q'] = '%' . trim((string)$filters['busca']) . '%';
        }

        $sql = "
            SELECT p.*,
                   u.nome AS cliente_nome,
                   u.cpf_cnpj AS cliente_documento,
                   r.nome AS responsavel_nome,
                   o.codigo_os,
                   (SELECT COUNT(*) FROM rede_racks rk WHERE rk.projeto_id = p.id) AS qtd_racks,
                   (SELECT COUNT(*) FROM rede_mapeamento_portas mp
                      JOIN rede_racks rk2 ON rk2.id = mp.rack_id
                     WHERE rk2.projeto_id = p.id AND mp.status_porta = 'ATIVO') AS qtd_portas_ativas,
                   (SELECT COUNT(*) FROM rede_orcamento_itens oi WHERE oi.projeto_id = p.id) AS qtd_itens_orcamento
            FROM rede_projetos_os p
            JOIN users u ON u.id = p.cliente_id
            LEFT JOIN users r ON r.id = p.responsavel_id
            LEFT JOIN os_ordens o ON o.id = p.os_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findProjetoById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*,
                   u.nome AS cliente_nome,
                   u.nome_fantasia AS cliente_fantasia,
                   u.cpf_cnpj AS cliente_documento,
                   u.email AS cliente_email,
                   u.telefone AS cliente_telefone,
                   u.logradouro AS cliente_logradouro,
                   u.numero AS cliente_numero,
                   u.bairro AS cliente_bairro,
                   u.cidade AS cliente_cidade,
                   u.estado AS cliente_estado,
                   r.nome AS responsavel_nome,
                   o.codigo_os
            FROM rede_projetos_os p
            JOIN users u ON u.id = p.cliente_id
            LEFT JOIN users r ON r.id = p.responsavel_id
            LEFT JOIN os_ordens o ON o.id = p.os_id
            WHERE p.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createProjeto(array $data): int
    {
        $codigo = $this->nextCodigoProjeto();
        $token = bin2hex(random_bytes(24));

        $stmt = $this->db->prepare("
            INSERT INTO rede_projetos_os (
                codigo_projeto, cliente_id, os_id, responsavel_id, titulo, tipo_projeto, status,
                endereco_obra, distancia_media_rack_m, tipo_infraestrutura, trabalho_altura,
                qtd_pontos_estimada, observacoes_levantamento, percentual_perda_cabo, percentual_bdi,
                desconto_valor, validade_orcamento, condicoes_comerciais, data_inicio, data_previsao, token_publico
            ) VALUES (
                :codigo, :cliente_id, :os_id, :responsavel_id, :titulo, :tipo_projeto, :status,
                :endereco_obra, :dist, :infra, :altura,
                :qtd_pontos, :obs_lev, :perda, :bdi,
                :desconto, :validade, :condicoes, :data_inicio, :data_previsao, :token
            )
        ");

        $stmt->bindValue(':codigo', $codigo);
        $stmt->bindValue(':cliente_id', (int)$data['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':os_id', !empty($data['os_id']) ? (int)$data['os_id'] : null, !empty($data['os_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':responsavel_id', !empty($data['responsavel_id']) ? (int)$data['responsavel_id'] : null, !empty($data['responsavel_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':titulo', $data['titulo']);
        $stmt->bindValue(':tipo_projeto', $data['tipo_projeto']);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':endereco_obra', $data['endereco_obra'] ?? null);
        $stmt->bindValue(':dist', isset($data['distancia_media_rack_m']) && $data['distancia_media_rack_m'] !== '' ? number_format((float)$data['distancia_media_rack_m'], 2, '.', '') : null);
        $stmt->bindValue(':infra', $data['tipo_infraestrutura'] ?? null);
        $stmt->bindValue(':altura', $data['trabalho_altura'] ?? 'NAO');
        $stmt->bindValue(':qtd_pontos', (int)($data['qtd_pontos_estimada'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':obs_lev', $data['observacoes_levantamento'] ?? null);
        $stmt->bindValue(':perda', number_format((float)($data['percentual_perda_cabo'] ?? 15.0), 2, '.', ''));
        $stmt->bindValue(':bdi', number_format((float)($data['percentual_bdi'] ?? 0.0), 2, '.', ''));
        $stmt->bindValue(':desconto', number_format((float)($data['desconto_valor'] ?? 0.0), 2, '.', ''));
        $stmt->bindValue(':validade', !empty($data['validade_orcamento']) ? $data['validade_orcamento'] : null);
        $stmt->bindValue(':condicoes', $data['condicoes_comerciais'] ?? null);
        $stmt->bindValue(':data_inicio', !empty($data['data_inicio']) ? $data['data_inicio'] : null);
        $stmt->bindValue(':data_previsao', !empty($data['data_previsao']) ? $data['data_previsao'] : null);
        $stmt->bindValue(':token', $token);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function updateProjeto(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE rede_projetos_os
            SET os_id = :os_id,
                responsavel_id = :responsavel_id,
                titulo = :titulo,
                tipo_projeto = :tipo_projeto,
                status = :status,
                endereco_obra = :endereco_obra,
                distancia_media_rack_m = :dist,
                tipo_infraestrutura = :infra,
                trabalho_altura = :altura,
                qtd_pontos_estimada = :qtd_pontos,
                observacoes_levantamento = :obs_lev,
                percentual_perda_cabo = :perda,
                percentual_bdi = :bdi,
                desconto_valor = :desconto,
                validade_orcamento = :validade,
                condicoes_comerciais = :condicoes,
                data_inicio = :data_inicio,
                data_previsao = :data_previsao
            WHERE id = :id
        ");

        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':os_id', !empty($data['os_id']) ? (int)$data['os_id'] : null, !empty($data['os_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':responsavel_id', !empty($data['responsavel_id']) ? (int)$data['responsavel_id'] : null, !empty($data['responsavel_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':titulo', $data['titulo']);
        $stmt->bindValue(':tipo_projeto', $data['tipo_projeto']);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':endereco_obra', $data['endereco_obra'] ?? null);
        $stmt->bindValue(':dist', isset($data['distancia_media_rack_m']) && $data['distancia_media_rack_m'] !== '' ? number_format((float)$data['distancia_media_rack_m'], 2, '.', '') : null);
        $stmt->bindValue(':infra', $data['tipo_infraestrutura'] ?? null);
        $stmt->bindValue(':altura', $data['trabalho_altura'] ?? 'NAO');
        $stmt->bindValue(':qtd_pontos', (int)($data['qtd_pontos_estimada'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':obs_lev', $data['observacoes_levantamento'] ?? null);
        $stmt->bindValue(':perda', number_format((float)($data['percentual_perda_cabo'] ?? 15.0), 2, '.', ''));
        $stmt->bindValue(':bdi', number_format((float)($data['percentual_bdi'] ?? 0.0), 2, '.', ''));
        $stmt->bindValue(':desconto', number_format((float)($data['desconto_valor'] ?? 0.0), 2, '.', ''));
        $stmt->bindValue(':validade', !empty($data['validade_orcamento']) ? $data['validade_orcamento'] : null);
        $stmt->bindValue(':condicoes', $data['condicoes_comerciais'] ?? null);
        $stmt->bindValue(':data_inicio', !empty($data['data_inicio']) ? $data['data_inicio'] : null);
        $stmt->bindValue(':data_previsao', !empty($data['data_previsao']) ? $data['data_previsao'] : null);
        return $stmt->execute();
    }

    public function getOrcamentoItens(int $projetoId): array
    {
        $stmt = $this->db->prepare("
            SELECT oi.*,
                   ci.codigo_sku,
                   k.nome AS origem_kit_nome
            FROM rede_orcamento_itens oi
            LEFT JOIN rede_catalogo_itens ci ON ci.id = oi.catalogo_item_id
            LEFT JOIN rede_catalogo_itens k ON k.id = oi.origem_kit_id
            WHERE oi.projeto_id = :pid
            ORDER BY oi.tipo ASC, oi.ordem ASC, oi.id ASC
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function addOrcamentoItem(int $projetoId, array $item): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO rede_orcamento_itens (
                projeto_id, catalogo_item_id, origem_kit_id, tipo, descricao, unidade,
                quantidade_base, aplica_perda_cabo, quantidade_final, custo_unitario, preco_unitario, subtotal, ordem
            ) VALUES (
                :pid, :cat_id, :kit_id, :tipo, :desc, :un,
                :qbase, :perda, :qfinal, :custo, :preco, :sub, :ordem
            )
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->bindValue(':cat_id', !empty($item['catalogo_item_id']) ? (int)$item['catalogo_item_id'] : null, !empty($item['catalogo_item_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':kit_id', !empty($item['origem_kit_id']) ? (int)$item['origem_kit_id'] : null, !empty($item['origem_kit_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':tipo', $item['tipo']);
        $stmt->bindValue(':desc', $item['descricao']);
        $stmt->bindValue(':un', $item['unidade']);
        $stmt->bindValue(':qbase', number_format((float)$item['quantidade_base'], 2, '.', ''));
        $stmt->bindValue(':perda', !empty($item['aplica_perda_cabo']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':qfinal', number_format((float)$item['quantidade_final'], 2, '.', ''));
        $stmt->bindValue(':custo', number_format((float)$item['custo_unitario'], 2, '.', ''));
        $stmt->bindValue(':preco', number_format((float)$item['preco_unitario'], 2, '.', ''));
        $stmt->bindValue(':sub', number_format((float)$item['subtotal'], 2, '.', ''));
        $stmt->bindValue(':ordem', (int)($item['ordem'] ?? 0), PDO::PARAM_INT);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function deleteOrcamentoItem(int $projetoId, int $itemId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM rede_orcamento_itens WHERE id = :id AND projeto_id = :pid');
        $stmt->bindValue(':id', $itemId, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function updateOrcamentoItemCalc(int $itemId, float $qtdFinal, float $subtotal): void
    {
        $stmt = $this->db->prepare('UPDATE rede_orcamento_itens SET quantidade_final = :qf, subtotal = :sub WHERE id = :id');
        $stmt->bindValue(':qf', number_format($qtdFinal, 2, '.', ''));
        $stmt->bindValue(':sub', number_format($subtotal, 2, '.', ''));
        $stmt->bindValue(':id', $itemId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function updateProjetoTotais(int $projetoId, float $totalMateriais, float $totalServicos, float $totalGeral): void
    {
        $stmt = $this->db->prepare("
            UPDATE rede_projetos_os
            SET total_materiais = :mat,
                total_servicos = :srv,
                total_geral = :tot
            WHERE id = :id
        ");
        $stmt->bindValue(':mat', number_format($totalMateriais, 2, '.', ''));
        $stmt->bindValue(':srv', number_format($totalServicos, 2, '.', ''));
        $stmt->bindValue(':tot', number_format($totalGeral, 2, '.', ''));
        $stmt->bindValue(':id', $projetoId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function getContadoresProjeto(int $projetoId): array
    {
        $counts = [
            'diagnosticos' => 0,
            'topologia'    => 0,
            'racks'        => 0,
            'portas'       => 0,
            'fotos'        => 0,
        ];
        $queries = [
            'diagnosticos' => 'SELECT COUNT(*) FROM rede_diagnosticos WHERE projeto_id = :pid',
            'topologia'    => 'SELECT COUNT(*) FROM rede_topologia_nos WHERE projeto_id = :pid',
            'racks'        => 'SELECT COUNT(*) FROM rede_racks WHERE projeto_id = :pid',
            'portas'       => 'SELECT COUNT(*) FROM rede_mapeamento_portas mp JOIN rede_racks r ON r.id = mp.rack_id WHERE r.projeto_id = :pid',
            'fotos'        => 'SELECT COUNT(*) FROM rede_diario_fotos WHERE projeto_id = :pid',
        ];
        foreach ($queries as $k => $sql) {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
            $stmt->execute();
            $counts[$k] = (int)$stmt->fetchColumn();
        }
        return $counts;
    }

    // =========================================================================
    // SUBMÓDULO C1: DIAGNÓSTICO TÉCNICO (MANUTENÇÃO / AUDITORIA)
    // =========================================================================

    public function getDiagnosticos(int $projetoId): array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, u.nome AS avaliado_por_nome
            FROM rede_diagnosticos d
            LEFT JOIN users u ON u.id = d.avaliado_por
            WHERE d.projeto_id = :pid
            ORDER BY FIELD(d.status, 'CRITICO', 'ALERTA', 'OK'), d.categoria ASC, d.id ASC
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findDiagnosticoById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rede_diagnosticos WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveDiagnostico(int $projetoId, array $data, ?int $id = null): int
    {
        if ($id !== null && $id > 0) {
            $sql = "
                UPDATE rede_diagnosticos
                SET categoria = :cat,
                    item_verificado = :item,
                    status = :st,
                    observacao_tecnica = :obs,
                    recomendacao_acao = :rec,
                    avaliado_por = :user
                    " . (array_key_exists('foto_url', $data) ? ', foto_url = :foto' : '') . "
                WHERE id = :id AND projeto_id = :pid
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            if (array_key_exists('foto_url', $data)) {
                $stmt->bindValue(':foto', $data['foto_url']);
            }
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO rede_diagnosticos
                    (projeto_id, categoria, item_verificado, status, observacao_tecnica, recomendacao_acao, foto_url, avaliado_por)
                VALUES
                    (:pid, :cat, :item, :st, :obs, :rec, :foto, :user)
            ");
            $stmt->bindValue(':foto', $data['foto_url'] ?? null);
        }

        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->bindValue(':cat', $data['categoria']);
        $stmt->bindValue(':item', $data['item_verificado']);
        $stmt->bindValue(':st', $data['status']);
        $stmt->bindValue(':obs', $data['observacao_tecnica'] ?? null);
        $stmt->bindValue(':rec', $data['recomendacao_acao'] ?? null);
        $stmt->bindValue(':user', !empty($data['avaliado_por']) ? (int)$data['avaliado_por'] : null, !empty($data['avaliado_por']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->execute();

        return ($id !== null && $id > 0) ? $id : (int)$this->db->lastInsertId();
    }

    public function deleteDiagnostico(int $projetoId, int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM rede_diagnosticos WHERE id = :id AND projeto_id = :pid');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // =========================================================================
    // SUBMÓDULO C2: TOPOLOGIA DE REDE (ÁRVORE HIERÁRQUICA + VLANS/IPS)
    // =========================================================================

    public function getTopologiaNos(int $projetoId): array
    {
        $stmt = $this->db->prepare("
            SELECT t.*, p.nome_dispositivo AS parent_nome
            FROM rede_topologia_nos t
            LEFT JOIN rede_topologia_nos p ON p.id = t.parent_id
            WHERE t.projeto_id = :pid
            ORDER BY t.ordem ASC, t.id ASC
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function saveTopologiaNo(int $projetoId, array $data, ?int $id = null): int
    {
        $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
        if ($id !== null && $parentId === $id) {
            $parentId = null;
        }

        if ($id !== null && $id > 0) {
            $stmt = $this->db->prepare("
                UPDATE rede_topologia_nos
                SET parent_id = :parent,
                    nome_dispositivo = :nome,
                    tipo = :tipo,
                    ip_vlan = :ip_vlan,
                    porta_uplink = :uplink,
                    observacoes = :obs,
                    ordem = :ordem
                WHERE id = :id AND projeto_id = :pid
            ");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO rede_topologia_nos
                    (projeto_id, parent_id, nome_dispositivo, tipo, ip_vlan, porta_uplink, observacoes, ordem)
                VALUES
                    (:pid, :parent, :nome, :tipo, :ip_vlan, :uplink, :obs, :ordem)
            ");
        }

        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->bindValue(':parent', $parentId, $parentId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':nome', $data['nome_dispositivo']);
        $stmt->bindValue(':tipo', $data['tipo']);
        $stmt->bindValue(':ip_vlan', $data['ip_vlan'] ?? null);
        $stmt->bindValue(':uplink', $data['porta_uplink'] ?? null);
        $stmt->bindValue(':obs', $data['observacoes'] ?? null);
        $stmt->bindValue(':ordem', (int)($data['ordem'] ?? 0), PDO::PARAM_INT);
        $stmt->execute();

        return ($id !== null && $id > 0) ? $id : (int)$this->db->lastInsertId();
    }

    public function deleteTopologiaNo(int $projetoId, int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM rede_topologia_nos WHERE id = :id AND projeto_id = :pid');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // =========================================================================
    // SUBMÓDULO D: RACKS, EQUIPAMENTOS (MULTI-PP <-> MULTI-SW) E MAPA DE PORTAS
    // =========================================================================

    public function getRacks(int $projetoId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*,
                   (SELECT COUNT(*) FROM rede_rack_equipamentos e WHERE e.rack_id = r.id AND e.tipo = 'PATCH_PANEL') AS qtd_pp,
                   (SELECT COUNT(*) FROM rede_rack_equipamentos e WHERE e.rack_id = r.id AND e.tipo = 'SWITCH') AS qtd_sw,
                   (SELECT COUNT(*) FROM rede_mapeamento_portas mp WHERE mp.rack_id = r.id) AS total_portas,
                   (SELECT COUNT(*) FROM rede_mapeamento_portas mp WHERE mp.rack_id = r.id AND mp.status_porta = 'ATIVO') AS portas_ativas,
                   (SELECT COUNT(*) FROM rede_mapeamento_portas mp WHERE mp.rack_id = r.id AND mp.status_porta = 'LIVRE') AS portas_livres,
                   (SELECT COUNT(*) FROM rede_mapeamento_portas mp WHERE mp.rack_id = r.id AND mp.status_porta = 'DEFEITO') AS portas_defeito,
                   (SELECT COUNT(*) FROM rede_mapeamento_portas mp WHERE mp.rack_id = r.id AND mp.status_porta = 'RESERVA') AS portas_reserva,
                   (SELECT COUNT(*) FROM rede_mapeamento_portas mp WHERE mp.rack_id = r.id AND mp.status_teste = 'APROVADO') AS portas_certificadas
            FROM rede_racks r
            WHERE r.projeto_id = :pid
            ORDER BY r.codigo_rack ASC, r.id ASC
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findRackById(int $rackId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rede_racks WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $rackId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveRack(int $projetoId, array $data, ?int $id = null): int
    {
        if ($id !== null && $id > 0) {
            $stmt = $this->db->prepare("
                UPDATE rede_racks
                SET codigo_rack = :cod,
                    ambiente = :amb,
                    tamanho_u = :u,
                    dimensoes = :dim,
                    padrao_etiqueta = :padrao,
                    observacoes = :obs
                WHERE id = :id AND projeto_id = :pid
            ");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO rede_racks
                    (projeto_id, codigo_rack, ambiente, tamanho_u, dimensoes, padrao_etiqueta, observacoes)
                VALUES
                    (:pid, :cod, :amb, :u, :dim, :padrao, :obs)
            ");
        }

        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->bindValue(':cod', strtoupper(trim((string)$data['codigo_rack'])));
        $stmt->bindValue(':amb', $data['ambiente']);
        $stmt->bindValue(':u', max(1, (int)($data['tamanho_u'] ?? 12)), PDO::PARAM_INT);
        $stmt->bindValue(':dim', $data['dimensoes'] ?? null);
        $stmt->bindValue(':padrao', trim((string)($data['padrao_etiqueta'] ?? '{RACK}-{EQUIP}-P{PORTA}')) ?: '{RACK}-{EQUIP}-P{PORTA}');
        $stmt->bindValue(':obs', $data['observacoes'] ?? null);
        $stmt->execute();

        return ($id !== null && $id > 0) ? $id : (int)$this->db->lastInsertId();
    }

    public function deleteRack(int $projetoId, int $rackId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM rede_racks WHERE id = :id AND projeto_id = :pid');
        $stmt->bindValue(':id', $rackId, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getEquipamentosByRack(int $rackId, ?string $tipo = null): array
    {
        $sql = 'SELECT * FROM rede_rack_equipamentos WHERE rack_id = :rid';
        if ($tipo !== null && in_array($tipo, ['PATCH_PANEL', 'SWITCH'], true)) {
            $sql .= ' AND tipo = :tipo';
        }
        $sql .= ' ORDER BY tipo ASC, posicao_u_inicio ASC, codigo_equipamento ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':rid', $rackId, PDO::PARAM_INT);
        if ($tipo !== null && in_array($tipo, ['PATCH_PANEL', 'SWITCH'], true)) {
            $stmt->bindValue(':tipo', $tipo);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findEquipamentoById(int $equipId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rede_rack_equipamentos WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $equipId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveEquipamento(int $rackId, array $data, ?int $id = null): int
    {
        $uIni = max(1, (int)($data['posicao_u_inicio'] ?? 1));
        $uFim = max($uIni, (int)($data['posicao_u_fim'] ?? $uIni));
        $qtdPortas = max(1, min(96, (int)($data['qtd_portas'] ?? 24)));

        if ($id !== null && $id > 0) {
            $stmt = $this->db->prepare("
                UPDATE rede_rack_equipamentos
                SET tipo = :tipo,
                    codigo_equipamento = :cod,
                    modelo = :modelo,
                    qtd_portas = :qtd,
                    posicao_u_inicio = :uini,
                    posicao_u_fim = :ufim,
                    ip_gerencia = :ip,
                    observacoes = :obs
                WHERE id = :id AND rack_id = :rid
            ");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO rede_rack_equipamentos
                    (rack_id, tipo, codigo_equipamento, modelo, qtd_portas, posicao_u_inicio, posicao_u_fim, ip_gerencia, observacoes)
                VALUES
                    (:rid, :tipo, :cod, :modelo, :qtd, :uini, :ufim, :ip, :obs)
            ");
        }

        $stmt->bindValue(':rid', $rackId, PDO::PARAM_INT);
        $stmt->bindValue(':tipo', $data['tipo']);
        $stmt->bindValue(':cod', strtoupper(trim((string)$data['codigo_equipamento'])));
        $stmt->bindValue(':modelo', $data['modelo'] ?? null);
        $stmt->bindValue(':qtd', $qtdPortas, PDO::PARAM_INT);
        $stmt->bindValue(':uini', $uIni, PDO::PARAM_INT);
        $stmt->bindValue(':ufim', $uFim, PDO::PARAM_INT);
        $stmt->bindValue(':ip', $data['ip_gerencia'] ?? null);
        $stmt->bindValue(':obs', $data['observacoes'] ?? null);
        $stmt->execute();

        return ($id !== null && $id > 0) ? $id : (int)$this->db->lastInsertId();
    }

    public function deleteEquipamento(int $rackId, int $equipId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM rede_rack_equipamentos WHERE id = :id AND rack_id = :rid');
        $stmt->bindValue(':id', $equipId, PDO::PARAM_INT);
        $stmt->bindValue(':rid', $rackId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Garante que todas as portas 1..qtd_portas de um Patch Panel existam na matriz
     * com nomenclatura padronizada automática (ex.: RK01-PP01-P01 e PT-01).
     */
    public function inicializarPortasPatchPanel(array $rack, array $patchPanel, callable $formatCode): int
    {
        $rackId = (int)$rack['id'];
        $ppId = (int)$patchPanel['id'];
        $qtd = max(1, (int)$patchPanel['qtd_portas']);

        // Calcula offset de numeração sequencial de PT-XX no rack
        $stmtCnt = $this->db->prepare('SELECT COUNT(*) FROM rede_mapeamento_portas WHERE rack_id = :rid AND patch_panel_id != :ppid');
        $stmtCnt->bindValue(':rid', $rackId, PDO::PARAM_INT);
        $stmtCnt->bindValue(':ppid', $ppId, PDO::PARAM_INT);
        $stmtCnt->execute();
        $offset = (int)$stmtCnt->fetchColumn();

        $stmt = $this->db->prepare("
            INSERT IGNORE INTO rede_mapeamento_portas
                (rack_id, patch_panel_id, pp_porta_num, codigo_padrao_pp, etiqueta_ponto, status_porta, status_teste)
            VALUES
                (:rid, :ppid, :pnum, :codpp, :etq, 'LIVRE', 'PENDENTE')
        ");

        $created = 0;
        for ($i = 1; $i <= $qtd; $i++) {
            $codPp = (string)$formatCode($rack['padrao_etiqueta'] ?? '{RACK}-{EQUIP}-P{PORTA}', $rack['codigo_rack'], $patchPanel['codigo_equipamento'], $i);
            $etq = 'PT-' . str_pad((string)($offset + $i), 2, '0', STR_PAD_LEFT);
            $stmt->bindValue(':rid', $rackId, PDO::PARAM_INT);
            $stmt->bindValue(':ppid', $ppId, PDO::PARAM_INT);
            $stmt->bindValue(':pnum', $i, PDO::PARAM_INT);
            $stmt->bindValue(':codpp', $codPp);
            $stmt->bindValue(':etq', $etq);
            $stmt->execute();
            $created += $stmt->rowCount();
        }
        return $created;
    }

    public function getPortasByRack(int $rackId, ?int $patchPanelId = null): array
    {
        $sql = "
            SELECT mp.*,
                   pp.codigo_equipamento AS pp_codigo,
                   pp.modelo AS pp_modelo,
                   pp.posicao_u_inicio AS pp_u,
                   sw.codigo_equipamento AS sw_codigo,
                   sw.modelo AS sw_modelo,
                   sw.qtd_portas AS sw_qtd_portas
            FROM rede_mapeamento_portas mp
            JOIN rede_rack_equipamentos pp ON pp.id = mp.patch_panel_id
            LEFT JOIN rede_rack_equipamentos sw ON sw.id = mp.switch_id
            WHERE mp.rack_id = :rid
        ";
        if ($patchPanelId !== null && $patchPanelId > 0) {
            $sql .= ' AND mp.patch_panel_id = :ppid';
        }
        $sql .= ' ORDER BY pp.posicao_u_inicio ASC, pp.codigo_equipamento ASC, mp.pp_porta_num ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':rid', $rackId, PDO::PARAM_INT);
        if ($patchPanelId !== null && $patchPanelId > 0) {
            $stmt->bindValue(':ppid', $patchPanelId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findPortaById(int $portaId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT mp.*,
                   r.projeto_id,
                   r.codigo_rack,
                   r.ambiente AS rack_ambiente,
                   r.padrao_etiqueta,
                   pp.codigo_equipamento AS pp_codigo,
                   sw.codigo_equipamento AS sw_codigo
            FROM rede_mapeamento_portas mp
            JOIN rede_racks r ON r.id = mp.rack_id
            JOIN rede_rack_equipamentos pp ON pp.id = mp.patch_panel_id
            LEFT JOIN rede_rack_equipamentos sw ON sw.id = mp.switch_id
            WHERE mp.id = :id
            LIMIT 1
        ");
        $stmt->bindValue(':id', $portaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findSwitchPortConflict(int $switchId, int $swPortaNum, int $ignorePortaId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT mp.id, mp.codigo_padrao_pp, mp.etiqueta_ponto
            FROM rede_mapeamento_portas mp
            WHERE mp.switch_id = :swid AND mp.sw_porta_num = :swp AND mp.id != :ign
            LIMIT 1
        ");
        $stmt->bindValue(':swid', $switchId, PDO::PARAM_INT);
        $stmt->bindValue(':swp', $swPortaNum, PDO::PARAM_INT);
        $stmt->bindValue(':ign', $ignorePortaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updatePortaMapeamento(int $portaId, array $data): bool
    {
        $swId = !empty($data['switch_id']) ? (int)$data['switch_id'] : null;
        $swPort = ($swId !== null && !empty($data['sw_porta_num'])) ? (int)$data['sw_porta_num'] : null;
        if ($swPort === null) {
            $swId = null;
        }

        $stmt = $this->db->prepare("
            UPDATE rede_mapeamento_portas
            SET switch_id = :swid,
                sw_porta_num = :swp,
                codigo_padrao_sw = :codsw,
                etiqueta_ponto = :etq,
                ambiente_destino = :amb,
                setor = :setor,
                dispositivo_conectado = :disp,
                tipo_dispositivo = :tdisp,
                cor_patch_cord = :cor,
                comprimento_patch_cord = :comp,
                vlan = :vlan,
                status_porta = :stp,
                status_teste = :stt,
                observacoes = :obs,
                updated_by = :uid
            WHERE id = :id
        ");
        $stmt->bindValue(':id', $portaId, PDO::PARAM_INT);
        $stmt->bindValue(':swid', $swId, $swId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':swp', $swPort, $swPort !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':codsw', $data['codigo_padrao_sw'] ?? null);
        $stmt->bindValue(':etq', $data['etiqueta_ponto'] ?? null);
        $stmt->bindValue(':amb', $data['ambiente_destino'] ?? null);
        $stmt->bindValue(':setor', $data['setor'] ?? null);
        $stmt->bindValue(':disp', $data['dispositivo_conectado'] ?? null);
        $stmt->bindValue(':tdisp', $data['tipo_dispositivo'] ?? null);
        $stmt->bindValue(':cor', $data['cor_patch_cord'] ?? null);
        $stmt->bindValue(':comp', $data['comprimento_patch_cord'] ?? null);
        $stmt->bindValue(':vlan', $data['vlan'] ?? null);
        $stmt->bindValue(':stp', $data['status_porta'] ?? 'LIVRE');
        $stmt->bindValue(':stt', $data['status_teste'] ?? 'PENDENTE');
        $stmt->bindValue(':obs', $data['observacoes'] ?? null);
        $stmt->bindValue(':uid', !empty($data['updated_by']) ? (int)$data['updated_by'] : null, !empty($data['updated_by']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        return $stmt->execute();
    }

    public function updatePortaLaudo(int $portaId, ?string $laudoUrl, ?string $statusTeste = null, ?int $userId = null): bool
    {
        $sql = 'UPDATE rede_mapeamento_portas SET laudo_url = :url, updated_by = :uid';
        if ($statusTeste !== null && in_array($statusTeste, ['PENDENTE', 'APROVADO', 'REPROVADO'], true)) {
            $sql .= ', status_teste = :stt';
        }
        $sql .= ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $portaId, PDO::PARAM_INT);
        $stmt->bindValue(':url', $laudoUrl);
        $stmt->bindValue(':uid', $userId, $userId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        if ($statusTeste !== null && in_array($statusTeste, ['PENDENTE', 'APROVADO', 'REPROVADO'], true)) {
            $stmt->bindValue(':stt', $statusTeste);
        }
        return $stmt->execute();
    }

    // =========================================================================
    // SUBMÓDULO E: DIÁRIO DE OBRA (FOTOS ANTES / DURANTE / DEPOIS)
    // =========================================================================

    public function getDiarioFotos(int $projetoId): array
    {
        $stmt = $this->db->prepare("
            SELECT f.*,
                   r.codigo_rack,
                   r.ambiente AS rack_ambiente,
                   u.nome AS autor_nome
            FROM rede_diario_fotos f
            LEFT JOIN rede_racks r ON r.id = f.rack_id
            LEFT JOIN users u ON u.id = f.autor_user_id
            WHERE f.projeto_id = :pid
            ORDER BY FIELD(f.momento, 'ANTES', 'DURANTE', 'DEPOIS'), f.created_at DESC, f.id DESC
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findDiarioFotoById(int $fotoId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rede_diario_fotos WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $fotoId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function addDiarioFoto(int $projetoId, array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO rede_diario_fotos
                (projeto_id, rack_id, momento, titulo, descricao, foto_url, autor_user_id)
            VALUES
                (:pid, :rid, :mom, :tit, :desc, :url, :uid)
        ");
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        $stmt->bindValue(':rid', !empty($data['rack_id']) ? (int)$data['rack_id'] : null, !empty($data['rack_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':mom', $data['momento'] ?? 'DURANTE');
        $stmt->bindValue(':tit', $data['titulo'] ?? null);
        $stmt->bindValue(':desc', $data['descricao'] ?? null);
        $stmt->bindValue(':url', $data['foto_url']);
        $stmt->bindValue(':uid', !empty($data['autor_user_id']) ? (int)$data['autor_user_id'] : null, !empty($data['autor_user_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->execute();
        return (int)$this->db->lastInsertId();
    }

    public function deleteDiarioFoto(int $projetoId, int $fotoId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM rede_diario_fotos WHERE id = :id AND projeto_id = :pid');
        $stmt->bindValue(':id', $fotoId, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $projetoId, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
