<?php
declare(strict_types=1);

namespace Modules\AgenteNotificacoes\Services;

use app\Helpers\Security;
use Config\Env;
use Modules\AgenteNotificacoes\Channels\EmailChannel;
use Modules\AgenteNotificacoes\Channels\WhatsAppWebhookChannel;
use Modules\AgenteNotificacoes\Repositories\NotificacaoRepository;

/**
 * Orquestrador do Agente de Notificações e Cobrança com disparo multicanal e prevenção de spam (cooldown).
 */
class NotificacaoDispatcher
{
    private NotificacaoRepository $repo;
    private EmailChannel $emailChannel;
    private WhatsAppWebhookChannel $whatsappChannel;
    private int $cooldownHours;
    private int $daysBefore;

    public function __construct(?NotificacaoRepository $repo = null)
    {
        $this->repo            = $repo ?? new NotificacaoRepository();
        $this->emailChannel    = new EmailChannel();
        $this->whatsappChannel = new WhatsAppWebhookChannel();
        $this->cooldownHours   = max(1, Env::int('NOTIF_COOLDOWN_HOURS', 24));
        $this->daysBefore      = max(1, Env::int('NOTIF_INVOICE_DAYS_BEFORE', 3));
    }

    /**
     * Executa varredura completa de pendências e dispara notificações respeitando cooldown.
     */
    public function runAll(): array
    {
        $summary = [
            'started_at'       => date('Y-m-d H:i:s'),
            'cooldown_hours'   => $this->cooldownHours,
            'sent'             => 0,
            'skipped_cooldown' => 0,
            'errors'           => 0,
            'details'          => [],
        ];

        // 1. Propostas de Marketing aguardando aprovação
        foreach ($this->repo->findPendingMarketingProposals() as $p) {
            $link = Env::appUrl('m/marketing/proposta/' . rawurlencode($p['token_aprovacao']));
            $valor = 'R$ ' . number_format((float)$p['valor'], 2, ',', '.');
            $subject = 'Lembrete: Proposta de Marketing aguardando aprovação - ' . $p['titulo'];
            $html = "<p>Sua proposta de Marketing Digital <strong>" . Security::esc($p['titulo']) . "</strong> ({$valor}) aguarda sua avaliação.</p>"
                . "<p style='margin:20px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 22px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Revisar e Aprovar Proposta</a></p>";
            $text = "Olá {$p['cliente_nome']}, sua proposta de Marketing '{$p['titulo']}' ({$valor}) aguarda aprovação: {$link}";

            $this->dispatchMultiChannel($summary, (int)$p['cliente_id'], $p['cliente_nome'], $p['cliente_email'], $p['cliente_telefone'] ?? '', 'marketing_proposta_pendente', 'mkt_projetos', (int)$p['id'], $subject, $html, $text);
        }

        // 2. Etapas de Marketing aguardando cliente (material ou aprovação)
        foreach ($this->repo->findMarketingStagesWaitingClient() as $e) {
            $link = Env::appUrl('m/marketing/ver/' . (int)$e['projeto_id']);
            $subject = 'Ação necessária no projeto ' . $e['projeto_titulo'] . ': ' . $e['etapa_titulo'];
            $html = "<p>A etapa <strong>" . Security::esc($e['etapa_titulo']) . "</strong> do projeto <strong>" . Security::esc($e['projeto_titulo']) . "</strong> está aguardando seu retorno/aprovação ou envio de material.</p>"
                . "<p style='margin:20px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 22px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Acessar Timeline do Projeto</a></p>";
            $text = "Olá {$e['cliente_nome']}, a etapa '{$e['etapa_titulo']}' do projeto '{$e['projeto_titulo']}' aguarda sua ação: {$link}";

            $this->dispatchMultiChannel($summary, (int)$e['cliente_id'], $e['cliente_nome'], $e['cliente_email'], $e['cliente_telefone'] ?? '', 'marketing_etapa_aguardando', 'mkt_etapas', (int)$e['id'], $subject, $html, $text);
        }

        // 3. Orçamentos de OS aguardando aprovação
        foreach ($this->repo->findPendingOsBudgets() as $os) {
            $link = Env::appUrl('m/assistencia-tecnica/aprovar/' . rawurlencode($os['token_aprovacao']));
            $valor = 'R$ ' . number_format((float)$os['valor_total'], 2, ',', '.');
            $subject = 'Orçamento de Assistência Técnica aguardando aprovação - ' . $os['codigo_os'];
            $html = "<p>O orçamento da sua Ordem de Serviço <strong>" . Security::esc($os['codigo_os']) . "</strong> (" . Security::esc($os['marca'] . ' ' . $os['modelo']) . ") no valor de <strong>{$valor}</strong> aguarda sua aprovação para iniciarmos o reparo.</p>"
                . "<p style='margin:20px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 22px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Visualizar e Aprovar Orçamento</a></p>";
            $text = "Olá {$os['cliente_nome']}, o orçamento da OS {$os['codigo_os']} ({$valor}) aguarda aprovação: {$link}";

            $this->dispatchMultiChannel($summary, (int)$os['cliente_id'], $os['cliente_nome'], $os['cliente_email'], $os['cliente_telefone'] ?? '', 'os_orcamento_pendente', 'os_ordens', (int)$os['id'], $subject, $html, $text);
        }

        // 4. Faturas Mercado Pago próximas do vencimento ou em atraso (já considerando juros legais automáticos)
        $lateFeeService = new \app\Services\LateFeeService();
        $lateFeeCfg = $lateFeeService->getConfig();
        $invoiceDaysWindow = max($this->daysBefore, (int)($lateFeeCfg['dias_antecedencia_contrato'] ?? 10));

        foreach ($this->repo->findUpcomingAndOverdueInvoices($invoiceDaysWindow) as $inv) {
            $isOverdue = !empty($inv['em_atraso']) || $inv['status'] === 'vencido';
            $tipo = $isOverdue ? 'fatura_em_atraso' : 'fatura_a_vencer';
            $link = Env::appUrl('m/pagamentos/pagar/' . (int)$inv['id']);
            $valorBase = isset($inv['valor_original']) && $inv['valor_original'] !== null
                ? (float)$inv['valor_original']
                : (float)$inv['valor'];
            $calc = $lateFeeService->calcular($valorBase, (string)$inv['vencimento'], false, !empty($inv['juros_isentos']));
            $valor = 'R$ ' . number_format((float)$calc['valor_atualizado'], 2, ',', '.');
            $vencFmt = date('d/m/Y', strtotime((string)$inv['vencimento']));
            $encargoInfo = ($calc['total_encargos'] > 0)
                ? ' (inclui multa e juros legais de ' . (int)$calc['dias_atraso'] . ' dia(s) de atraso)'
                : '';

            $subject = $isOverdue
                ? "Fatura em atraso ({$vencFmt}) - {$inv['descricao']}"
                : "Lembrete de vencimento ({$vencFmt}) - {$inv['descricao']}";
            $html = $isOverdue
                ? "<p>Identificamos uma cobrança em atraso referente a <strong>" . Security::esc($inv['descricao']) . "</strong> no valor atualizado de <strong>{$valor}</strong>" . Security::esc($encargoInfo) . " (vencimento em {$vencFmt}).</p>"
                : "<p>Lembramos que sua cobrança referente a <strong>" . Security::esc($inv['descricao']) . "</strong> no valor de <strong>{$valor}</strong> vence em <strong>{$vencFmt}</strong>.</p>";
            $html .= "<p style='margin:20px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 22px;background:#059669;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Pagar Agora (Mercado Pago — Pix / Cartão)</a></p>";
            $text = ($isOverdue ? 'Aviso de fatura em atraso: ' : 'Lembrete de vencimento: ')
                . "{$inv['descricao']} - {$valor}{$encargoInfo} (venc. {$vencFmt}). Pague online: {$link}";

            $this->dispatchMultiChannel($summary, (int)$inv['cliente_id'], $inv['cliente_nome'], $inv['cliente_email'], $inv['cliente_telefone'] ?? '', $tipo, 'mp_pagamentos', (int)$inv['id'], $subject, $html, $text);
        }

        // 5. Contratos Recorrentes Mensais: cria automaticamente com 10 dias de antecedência e dispara lembrete ao cliente
        $this->processMonthlyContracts($summary);

        // 6. Orçamentos Pendentes / Em Aberto: dispara mensagem personalizável (E-mail + WhatsApp)
        $this->processPendingBudgets($summary);

        $summary['finished_at'] = date('Y-m-d H:i:s');
        return $summary;
    }

    /**
     * Executa apenas a rotina de geração automática de mensalidades de contratos (10 dias de antecedência) + lembretes.
     * Pode ser chamada tanto pelo Cron quanto sob demanda ou automaticamente ao acessar o módulo financeiro.
     */
    public function processMonthlyContractsOnly(?string $dataRef = null): array
    {
        $summary = [
            'started_at'       => date('Y-m-d H:i:s'),
            'created_charges'  => 0,
            'sent'             => 0,
            'skipped_cooldown' => 0,
            'errors'           => 0,
            'details'          => [],
        ];
        $this->processMonthlyContracts($summary, $dataRef);
        $summary['finished_at'] = date('Y-m-d H:i:s');
        return $summary;
    }

    public static function renderTemplate(string $template, array $vars): string
    {
        $replace = [];
        foreach ($vars as $k => $v) {
            $replace['{{' . $k . '}}'] = (string)$v;
        }
        return strtr($template, $replace);
    }

    private function processMonthlyContracts(array &$summary, ?string $dataRef = null): void
    {
        $tpl = $this->repo->getMessageTemplate('contrato_vencimento');
        $enviarLembrete = !$tpl || !empty($tpl['ativo']);

        $lateFeeService = new \app\Services\LateFeeService();
        $cfg = $lateFeeService->getConfig();
        $diasAntecedencia = max(1, (int)($cfg['dias_antecedencia_contrato'] ?? 10));

        $cooldown = max(1, (int)($tpl['cooldown_horas'] ?? $this->cooldownHours));
        $assuntoBase = (string)($tpl['assunto_email'] ?? 'DevSolutio — Lembrete de Mensalidade do Contrato ({{vencimento}})');
        $corpoBase = (string)($tpl['template_mensagem'] ?? "Olá, {{nome_cliente}}! Passando para lembrar que a mensalidade do seu contrato DevSolutio ({{descricao}}) no valor de R$ {{valor}} vence em {{vencimento}}. Você pode pagar rapidamente via Pix ou Cartão pelo link: {{link_pagamento}}. Qualquer dúvida, conte com a nossa equipe!");

        $pagService = new \Modules\Pagamentos\Services\PagamentoService();
        $refTs = $dataRef ? strtotime($dataRef) : time();
        $hojeIso = date('Y-m-d', $refTs);
        $limitDate = date('Y-m-d', strtotime('+' . $diasAntecedencia . ' days', $refTs));

        // Verifica o mês atual E o próximo mês (garante geração com 10 dias de antecedência na virada do mês/ano)
        $competencias = array_values(array_unique([
            date('Y-m', $refTs),
            date('Y-m', strtotime('first day of next month', $refTs)),
        ]));

        $pdo = \Config\Database::connection();

        foreach ($this->repo->findActiveAutoBillingContracts() as $c) {
            $dia = max(1, min(28, (int)($c['dia_vencimento'] ?? 10)));
            $dataInicio = !empty($c['data_inicio']) ? substr((string)$c['data_inicio'], 0, 10) : null;
            $dataValidade = !empty($c['data_validade']) ? substr((string)$c['data_validade'], 0, 10) : null;

            foreach ($competencias as $competencia) {
                try {
                    $vencIso = $competencia . '-' . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);

                    // Só gera se o vencimento estiver dentro da janela de antecedência (ex.: <= hoje + 10 dias)
                    if ($vencIso > $limitDate) {
                        continue;
                    }
                    // Respeita vigência do contrato
                    if ($dataInicio !== null && $vencIso < $dataInicio) {
                        continue;
                    }
                    if ($dataValidade !== null && $vencIso > $dataValidade) {
                        continue;
                    }

                    $cob = $pagService->obterOuCriarCobrancaContratoMes($c, $competencia);
                    if (!empty($cob['created'])) {
                        $summary['created_charges'] = (int)($summary['created_charges'] ?? 0) + 1;
                        $upC = $pdo->prepare('UPDATE contracts SET ultima_competencia_gerada = :comp WHERE id = :id');
                        $upC->bindValue(':comp', $competencia);
                        $upC->bindValue(':id', (int)$c['id'], \PDO::PARAM_INT);
                        $upC->execute();
                    }

                    if (($cob['status'] ?? '') === 'pago' || !$enviarLembrete) {
                        continue;
                    }

                    // Calcula valor atualizado caso já esteja vencida
                    $calc = $lateFeeService->calcular((float)$c['valor_mensal'], $vencIso, false, !empty($cob['juros_isentos']), $hojeIso);
                    $linkPag = Env::appUrl('m/pagamentos/pagar/' . (int)$cob['id']);
                    $valorFmt = number_format((float)$calc['valor_atualizado'], 2, ',', '.');
                    $vencFmt = date('d/m/Y', strtotime($vencIso));
                    $descContrato = !empty($c['objeto_contrato']) ? (string)$c['objeto_contrato'] : ('Contrato #' . (int)$c['id']);

                    $vars = [
                        'nome_cliente'   => $c['cliente_nome'] ?? 'Cliente',
                        'contrato_id'    => (string)$c['id'],
                        'descricao'      => $descContrato,
                        'valor'          => $valorFmt,
                        'vencimento'     => $vencFmt,
                        'link_pagamento' => $linkPag,
                    ];
                    $subject = self::renderTemplate($assuntoBase, $vars);
                    $text = self::renderTemplate($corpoBase, $vars);
                    $html = '<p>' . nl2br(Security::esc($text)) . '</p>'
                        . '<p style="margin:20px 0;"><a href="' . Security::esc($linkPag) . '" style="display:inline-block;padding:12px 22px;background:#059669;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Pagar Mensalidade Agora (Pix / Cartão)</a></p>';

                    // Usa cob.id como entidade_id para cada competência ter seu próprio controle de lembrete sem colisão
                    $this->dispatchMultiChannel(
                        $summary,
                        (int)$c['cliente_id'],
                        (string)$c['cliente_nome'],
                        (string)($c['cliente_email'] ?? ''),
                        (string)($c['cliente_telefone'] ?? ''),
                        'contrato_vencimento',
                        'mp_pagamentos',
                        (int)$cob['id'],
                        $subject,
                        $html,
                        $text,
                        $cooldown
                    );
                } catch (\Throwable $e) {
                    $summary['errors']++;
                    error_log('[NotificacaoDispatcher][Contrato #' . (int)$c['id'] . '][' . $competencia . '] ' . $e->getMessage());
                }
            }
        }
    }

    private function processPendingBudgets(array &$summary): void
    {
        $tpl = $this->repo->getMessageTemplate('orcamento_pendente');
        if ($tpl && empty($tpl['ativo'])) {
            return;
        }

        $cooldown = max(1, (int)($tpl['cooldown_horas'] ?? 48));
        $assuntoBase = (string)($tpl['assunto_email'] ?? 'DevSolutio — Seu orçamento {{titulo_orcamento}} aguarda sua aprovação');
        $corpoBase = (string)($tpl['template_mensagem'] ?? 'Olá, {{nome_cliente}}! Que alegria ter você como nosso cliente na DevSolutio! 😊 Passando rapidamente para dar as boas-vindas e lembrar que temos um orçamento em aberto esperando por você ({{titulo_orcamento}} - R$ {{valor}}). Se tiver qualquer dúvida ou quiser fazer algum ajuste, estamos à disposição para conversar. Você pode revisar e aprovar diretamente pelo link abaixo: {{link_orcamento}}. Um forte abraço, Equipe DevSolutio!');

        foreach ($this->repo->findPendingBudgets() as $b) {
            $link = Env::appUrl('auth/autorizarOrcamento/' . rawurlencode((string)$b['token_autorizacao']));
            $valorFmt = number_format((float)$b['valor_total'], 2, ',', '.');
            $vars = [
                'nome_cliente'     => $b['cliente_nome'] ?? 'Cliente',
                'titulo_orcamento' => $b['titulo'] ?? ('Orçamento #' . (int)$b['id']),
                'valor'            => $valorFmt,
                'link_orcamento'   => $link,
            ];
            $subject = self::renderTemplate($assuntoBase, $vars);
            $text = self::renderTemplate($corpoBase, $vars);
            $html = '<p>' . nl2br(Security::esc($text)) . '</p>'
                . '<p style="margin:20px 0;"><a href="' . Security::esc($link) . '" style="display:inline-block;padding:12px 22px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">Revisar e Aprovar Orçamento</a></p>';

            $this->dispatchMultiChannel(
                $summary,
                (int)$b['cliente_id'],
                (string)$b['cliente_nome'],
                (string)($b['cliente_email'] ?? ''),
                (string)($b['cliente_telefone'] ?? ''),
                'orcamento_pendente_lembrete',
                'budgets',
                (int)$b['id'],
                $subject,
                $html,
                $text,
                $cooldown
            );
        }
    }

    private function dispatchMultiChannel(
        array &$summary,
        int $userId,
        string $name,
        string $email,
        string $phone,
        string $tipoPendencia,
        string $entidadeTipo,
        int $entidadeId,
        string $subject,
        string $html,
        string $text,
        ?int $overrideCooldownHours = null
    ): void {
        $cooldown = $overrideCooldownHours !== null ? max(1, $overrideCooldownHours) : $this->cooldownHours;
        $targets = [
            ['channel' => $this->emailChannel, 'contact' => trim($email)],
            ['channel' => $this->whatsappChannel, 'contact' => trim($phone)],
        ];

        foreach ($targets as $item) {
            $channel = $item['channel'];
            $contact = $item['contact'];

            if (!$channel->isEnabled() || $contact === '') {
                continue;
            }

            if ($this->repo->isInCooldown($contact, $tipoPendencia, $entidadeTipo, $entidadeId, $channel->name(), $cooldown)) {
                $summary['skipped_cooldown']++;
                continue;
            }

            $res = $channel->send([
                'to'      => $contact,
                'name'    => $name,
                'subject' => $subject,
                'html'    => $html,
                'text'    => $text,
            ]);

            $this->repo->registerLog([
                'user_id'        => $userId,
                'contato'        => $contact,
                'tipo_pendencia' => $tipoPendencia,
                'entidade_tipo'  => $entidadeTipo,
                'entidade_id'    => $entidadeId,
                'canal'          => $channel->name(),
                'status'         => $res['ok'] ? 'enviado' : 'erro',
                'detalhes_erro'  => $res['error'],
            ]);

            if ($res['ok']) {
                $summary['sent']++;
            } else {
                $summary['errors']++;
            }

            $summary['details'][] = [
                'tipo'    => $tipoPendencia,
                'canal'   => $channel->name(),
                'contato' => $contact,
                'ok'      => $res['ok'],
                'erro'    => $res['error'],
            ];
        }
    }
}
