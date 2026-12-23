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

        // 4. Faturas Mercado Pago próximas do vencimento ou em atraso
        foreach ($this->repo->findUpcomingAndOverdueInvoices($this->daysBefore) as $inv) {
            $isOverdue = !empty($inv['em_atraso']) || $inv['status'] === 'vencido';
            $tipo = $isOverdue ? 'fatura_em_atraso' : 'fatura_a_vencer';
            $link = Env::appUrl('m/pagamentos/pagar/' . (int)$inv['id']);
            $valor = 'R$ ' . number_format((float)$inv['valor'], 2, ',', '.');
            $vencFmt = date('d/m/Y', strtotime($inv['vencimento']));

            $subject = $isOverdue
                ? "Fatura em atraso ({$vencFmt}) - {$inv['descricao']}"
                : "Lembrete de vencimento ({$vencFmt}) - {$inv['descricao']}";
            $html = $isOverdue
                ? "<p>Identificamos uma cobrança em atraso referente a <strong>" . Security::esc($inv['descricao']) . "</strong> no valor de <strong>{$valor}</strong> (vencimento em {$vencFmt}).</p>"
                : "<p>Lembramos que sua cobrança referente a <strong>" . Security::esc($inv['descricao']) . "</strong> no valor de <strong>{$valor}</strong> vence em <strong>{$vencFmt}</strong>.</p>";
            $html .= "<p style='margin:20px 0;'><a href='" . Security::esc($link) . "' style='display:inline-block;padding:12px 22px;background:#059669;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;'>Pagar Agora (Mercado Pago — Pix / Cartão)</a></p>";
            $text = ($isOverdue ? 'Aviso de fatura em atraso: ' : 'Lembrete de vencimento: ')
                . "{$inv['descricao']} - {$valor} (venc. {$vencFmt}). Pague online: {$link}";

            $this->dispatchMultiChannel($summary, (int)$inv['cliente_id'], $inv['cliente_nome'], $inv['cliente_email'], $inv['cliente_telefone'] ?? '', $tipo, 'mp_pagamentos', (int)$inv['id'], $subject, $html, $text);
        }

        $summary['finished_at'] = date('Y-m-d H:i:s');
        return $summary;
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
        string $text
    ): void {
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

            if ($this->repo->isInCooldown($contact, $tipoPendencia, $entidadeTipo, $entidadeId, $channel->name(), $this->cooldownHours)) {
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
