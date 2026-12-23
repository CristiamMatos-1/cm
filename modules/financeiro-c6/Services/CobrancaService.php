<?php
declare(strict_types=1);

namespace Modules\FinanceiroC6\Services;

use Config\Database;
use Modules\FinanceiroC6\Repositories\CobrancaRepository;
use PDO;
use RuntimeException;

class CobrancaService
{
    private CobrancaRepository $repo;
    private C6PaymentService $c6;

    public function __construct(?CobrancaRepository $repo = null, ?C6PaymentService $c6 = null)
    {
        $this->repo = $repo ?? new CobrancaRepository();
        $this->c6 = $c6 ?? new C6PaymentService();
    }

    /**
     * Gera cobrança Pix (via API C6 mTLS/OAuth2) e registra lançamento pendente no financeiro_contabil em transação PDO.
     */
    public function emitirCobrancaPix(array $input): array
    {
        $clienteId = (int)($input['cliente_id'] ?? 0);
        $valor = round((float)($input['valor'] ?? 0), 2);
        $descricao = trim((string)($input['descricao'] ?? ''));
        $vencimento = trim((string)($input['vencimento'] ?? date('Y-m-d', strtotime('+3 days'))));
        $origemTipo = in_array($input['origem_tipo'] ?? '', ['marketing_mensalidade', 'os', 'contrato', 'avulso'], true)
            ? $input['origem_tipo'] : 'avulso';
        $origemId = !empty($input['origem_id']) ? (int)$input['origem_id'] : null;
        $competencia = trim((string)($input['competencia'] ?? date('Y-m')));

        if ($clienteId <= 0 || $valor <= 0 || $descricao === '') {
            throw new RuntimeException('Cliente, descrição e valor maior que zero são obrigatórios.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT id, nome, cpf_cnpj, email FROM users WHERE id = :id AND perfil = 'cliente' LIMIT 1");
        $stmt->bindValue(':id', $clienteId, PDO::PARAM_INT);
        $stmt->execute();
        $cliente = $stmt->fetch();
        if (!$cliente) {
            throw new RuntimeException('Cliente inválido.');
        }

        // Txid padrão Pix (26 a 35 caracteres alfanuméricos)
        $txid = 'CM' . date('YmdHis') . strtoupper(bin2hex(random_bytes(8)));

        $pixPayload = [
            'txid'              => $txid,
            'pix_copia_cola'    => '',
            'pix_qrcode_base64' => null,
            'c6_loc_id'         => null,
            'raw'               => null,
        ];
        $warning = null;

        if ($this->c6->isConfigured()) {
            $pixPayload = $this->c6->criarCobrancaPix([
                'txid'         => $txid,
                'valor'        => $valor,
                'descricao'    => $descricao,
                'devedor_nome' => $cliente['nome'],
                'devedor_doc'  => $cliente['cpf_cnpj'],
            ]);
        } else {
            // Gera EMV Pix local informativo apenas quando em sandbox sem certificados mTLS ainda instalados
            $warning = 'Certificados/credenciais mTLS do Banco C6 não configurados no .env; cobrança registrada localmente aguardando ativação da API C6.';
            $pixPayload['pix_copia_cola'] = '00020126580014BR.GOV.BCB.PIX0136CONFIGURE-C6-NO-ENV-TXID-' . substr($txid, 0, 12) . '5204000053039865802BR5910DEVSOLUTIO6009SAO PAULO62070503***6304ABCD';
        }

        $cobrancaId = Database::transaction(function () use (
            $pdo, $txid, $clienteId, $origemTipo, $origemId, $competencia, $descricao, $valor, $vencimento, $pixPayload
        ): int {
            // Espelha receita pendente no financeiro_contabil
            $finStmt = $pdo->prepare("
                INSERT INTO financeiro_contabil (tipo, descricao, valor, data_vencimento, status, cliente_fornecedor_id)
                VALUES ('receita', :descricao, :valor, :vencimento, 'pendente', :cliente_id)
            ");
            $finStmt->bindValue(':descricao', '[Pix C6] ' . $descricao);
            $finStmt->bindValue(':valor', $valor);
            $finStmt->bindValue(':vencimento', $vencimento);
            $finStmt->bindValue(':cliente_id', $clienteId, PDO::PARAM_INT);
            $finStmt->execute();
            $contabilId = (int)$pdo->lastInsertId();

            return $this->repo->create([
                'txid'                   => $txid,
                'cliente_id'             => $clienteId,
                'origem_tipo'            => $origemTipo,
                'origem_id'              => $origemId,
                'competencia'            => $competencia,
                'descricao'              => $descricao,
                'valor'                  => $valor,
                'vencimento'             => $vencimento,
                'pix_copia_cola'         => $pixPayload['pix_copia_cola'],
                'pix_qrcode_base64'      => $pixPayload['pix_qrcode_base64'],
                'c6_loc_id'              => $pixPayload['c6_loc_id'],
                'c6_raw_response'        => $pixPayload['raw'],
                'financeiro_contabil_id' => $contabilId,
            ]);
        });

        return [
            'id'      => $cobrancaId,
            'txid'    => $txid,
            'warning' => $warning,
        ];
    }

    /**
     * Gera mensalidades recorrentes do mês atual para projetos de Marketing ativos que ainda não possuem cobrança na competência.
     */
    public function gerarMensalidadesMarketing(?string $competencia = null): array
    {
        $comp = $competencia ?: date('Y-m');
        $projetos = $this->repo->getActiveRecurringMarketingProjects();
        $criadas = 0;
        $ignoradas = 0;

        foreach ($projetos as $p) {
            if ($this->repo->existsForOriginAndCompetence('marketing_mensalidade', (int)$p['id'], $comp)) {
                $ignoradas++;
                continue;
            }
            $dia = max(1, min(28, (int)($p['dia_vencimento'] ?? 10)));
            $vencimento = $comp . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);

            $this->emitirCobrancaPix([
                'cliente_id'  => (int)$p['cliente_id'],
                'origem_tipo' => 'marketing_mensalidade',
                'origem_id'   => (int)$p['id'],
                'competencia' => $comp,
                'descricao'   => 'Mensalidade Marketing (' . $comp . ') - ' . $p['titulo'],
                'valor'       => (float)$p['valor'],
                'vencimento'  => $vencimento,
            ]);
            $criadas++;
        }

        return ['criadas' => $criadas, 'ignoradas' => $ignoradas, 'competencia' => $comp];
    }

    /**
     * Processa baixa automática de pagamento Pix via transação MySQL (idempotente com FOR UPDATE).
     */
    public function baixarPagamentoPorTxid(string $txid, ?string $e2eId = null, ?float $valorRecebido = null): array
    {
        return Database::transaction(function () use ($txid, $e2eId, $valorRecebido): array {
            $pdo = Database::connection();
            $stmt = $pdo->prepare("SELECT * FROM c6_cobrancas WHERE txid = :txid FOR UPDATE");
            $stmt->bindValue(':txid', $txid);
            $stmt->execute();
            $cobranca = $stmt->fetch();

            if (!$cobranca) {
                return ['ok' => false, 'code' => 'not_found', 'message' => 'Cobrança não localizada para o txid informado.'];
            }

            if ($cobranca['status'] === 'pago') {
                return ['ok' => true, 'code' => 'already_paid', 'message' => 'Cobrança já estava baixada como paga.'];
            }

            if ($valorRecebido !== null && $valorRecebido > 0 && abs($valorRecebido - (float)$cobranca['valor']) > 0.05) {
                return ['ok' => false, 'code' => 'amount_mismatch', 'message' => 'Valor recebido diverge do valor da cobrança.'];
            }

            // 1. Atualiza c6_cobrancas para pago
            $upd = $pdo->prepare("
                UPDATE c6_cobrancas
                SET status = 'pago',
                    pago_em = NOW(),
                    c6_e2e_id = COALESCE(:e2e, c6_e2e_id)
                WHERE id = :id
            ");
            $upd->bindValue(':e2e', $e2eId);
            $upd->bindValue(':id', (int)$cobranca['id'], PDO::PARAM_INT);
            $upd->execute();

            // 2. Dá baixa no lançamento contábil vinculado
            if (!empty($cobranca['financeiro_contabil_id'])) {
                $updFin = $pdo->prepare("
                    UPDATE financeiro_contabil
                    SET status = 'pago', data_pagamento = CURDATE()
                    WHERE id = :id
                ");
                $updFin->bindValue(':id', (int)$cobranca['financeiro_contabil_id'], PDO::PARAM_INT);
                $updFin->execute();
            }

            // 3. Se vinculada a uma OS da Assistência Técnica, marca OS como paga
            if ($cobranca['origem_tipo'] === 'os' && !empty($cobranca['origem_id'])) {
                $updOs = $pdo->prepare("UPDATE os_ordens SET pago = 1 WHERE id = :id");
                $updOs->bindValue(':id', (int)$cobranca['origem_id'], PDO::PARAM_INT);
                $updOs->execute();
            }

            return ['ok' => true, 'code' => 'paid', 'message' => 'Pagamento baixado com sucesso.'];
        });
    }

    /**
     * Processa o payload bruto recebido pelo endpoint /api/webhooks/c6.php.
     */
    public function processarWebhook(string $rawBody, array $headers, string $ipOrigem): array
    {
        $assinaturaValida = $this->c6->validarWebhook($rawBody, $headers);
        $decoded = json_decode($rawBody, true);
        $headersJson = json_encode($headers, JSON_UNESCAPED_UNICODE);

        if (!$assinaturaValida) {
            $this->repo->logWebhook([
                'evento'            => 'webhook.invalid_signature',
                'assinatura_valida' => false,
                'processado'        => false,
                'ip_origem'         => $ipOrigem,
                'headers_json'      => $headersJson,
                'payload_raw'       => $rawBody,
                'mensagem_erro'     => 'Assinatura/token do webhook inválido.',
            ]);
            return ['ok' => false, 'http_status' => 401, 'message' => 'Assinatura inválida.'];
        }

        if (!is_array($decoded)) {
            $this->repo->logWebhook([
                'evento'            => 'webhook.invalid_json',
                'assinatura_valida' => true,
                'processado'        => false,
                'ip_origem'         => $ipOrigem,
                'headers_json'      => $headersJson,
                'payload_raw'       => $rawBody,
                'mensagem_erro'     => 'JSON inválido no payload.',
            ]);
            return ['ok' => false, 'http_status' => 400, 'message' => 'Payload JSON inválido.'];
        }

        // Formato padrão Pix BACEN/C6: { "pix": [ { "endToEndId": "...", "txid": "...", "valor": "100.00" } ] }
        // Também aceita objeto direto { "txid": "...", "endToEndId": "...", "valor": "..." }
        $eventos = [];
        if (isset($decoded['pix']) && is_array($decoded['pix'])) {
            $eventos = $decoded['pix'];
        } elseif (!empty($decoded['txid'])) {
            $eventos = [$decoded];
        }

        if (empty($eventos)) {
            $this->repo->logWebhook([
                'evento'            => 'webhook.ping_or_empty',
                'assinatura_valida' => true,
                'processado'        => true,
                'ip_origem'         => $ipOrigem,
                'headers_json'      => $headersJson,
                'payload_raw'       => $rawBody,
            ]);
            return ['ok' => true, 'http_status' => 200, 'message' => 'Webhook recebido (sem eventos Pix para baixar).'];
        }

        $baixados = 0;
        foreach ($eventos as $ev) {
            $txid = trim((string)($ev['txid'] ?? ''));
            $e2e = trim((string)($ev['endToEndId'] ?? ($ev['e2eId'] ?? '')));
            $valor = isset($ev['valor']) && is_numeric($ev['valor']) ? (float)$ev['valor'] : null;

            $res = $txid !== ''
                ? $this->baixarPagamentoPorTxid($txid, $e2e ?: null, $valor)
                : ['ok' => false, 'message' => 'Evento sem txid.'];

            $this->repo->logWebhook([
                'txid'              => $txid ?: null,
                'e2e_id'            => $e2e ?: null,
                'evento'            => 'pix.received',
                'assinatura_valida' => true,
                'processado'        => $res['ok'],
                'ip_origem'         => $ipOrigem,
                'headers_json'      => $headersJson,
                'payload_raw'       => $rawBody,
                'mensagem_erro'     => $res['ok'] ? null : ($res['message'] ?? 'Erro'),
            ]);

            if ($res['ok']) {
                $baixados++;
            }
        }

        return [
            'ok'          => true,
            'http_status' => 200,
            'message'     => "Webhook processado. Cobranças baixadas: {$baixados}.",
        ];
    }
}
