<?php
declare(strict_types=1);

namespace Config;

/**
 * Registro central de módulos (/modules/*) e gerador de menu lateral baseado em RBAC.
 */
final class ModuleRegistry
{
    /**
     * Mapa slug -> Controller modular.
     */
    public static function routes(): array
    {
        return [
            'marketing'           => \Modules\Marketing\Controllers\MarketingController::class,
            'assistencia-tecnica' => \Modules\AssistenciaTecnica\Controllers\AssistenciaController::class,
            'pagamentos'          => \Modules\Pagamentos\Controllers\PagamentosController::class,
            'agente-notificacoes' => \Modules\AgenteNotificacoes\Controllers\AgenteController::class,
            'vendas'              => \Modules\Vendas\Controllers\VendasController::class,
            'estrutura-rede'      => \Modules\EstruturaRede\Controllers\EstruturaRedeController::class,
        ];
    }

    public static function resolveController(string $moduleSlug): ?string
    {
        $map = self::routes();
        return $map[strtolower($moduleSlug)] ?? null;
    }

    /**
     * Retorna apenas os itens de menu permitidos para o perfil/permissões do usuário logado.
     * Formato de cada item: ['href', 'icon', 'label', 'section', 'match']
     */
    public static function menuForCurrentUser(): array
    {
        $role = AuthMiddleware::role();

        if ($role === AuthMiddleware::ROLE_CLIENTE) {
            $menu = [
                ['href' => '/client', 'icon' => 'fa-home', 'label' => 'Meu Painel', 'section' => 'Principal', 'match' => ['/client', '/client/index']],
                ['href' => '/client/perfil', 'icon' => 'fa-id-card', 'label' => 'Meu Perfil & Senha', 'section' => 'Principal', 'match' => ['/client/perfil', '/client/equipe']],
            ];
            if (AuthMiddleware::hasClientPermission('abrir_chamados')) {
                $menu[] = ['href' => '/client/chamados', 'icon' => 'fa-ticket-alt', 'label' => 'Meus Chamados', 'section' => 'Atendimento', 'match' => ['/client/chamados', '/client/verchamado', '/client/novochamado']];
            }
            if (AuthMiddleware::hasClientPermission('ver_os')) {
                $menu[] = ['href' => '/m/assistencia-tecnica', 'icon' => 'fa-laptop-medical', 'label' => 'Ordens de Serviço', 'section' => 'Atendimento', 'match' => ['/m/assistencia-tecnica']];
            }
            if (AuthMiddleware::hasClientPermission('ver_projetos')) {
                $menu[] = ['href' => '/m/estrutura-rede', 'icon' => 'fa-network-wired', 'label' => 'Estrutura de Rede', 'section' => 'Projetos & Serviços', 'match' => ['/m/estrutura-rede']];
                $menu[] = ['href' => '/m/marketing', 'icon' => 'fa-bullhorn', 'label' => 'Marketing Digital', 'section' => 'Projetos & Serviços', 'match' => ['/m/marketing']];
                $menu[] = ['href' => '/client/projetos', 'icon' => 'fa-code', 'label' => 'Eng. de Software', 'section' => 'Projetos & Serviços', 'match' => ['/client/projetos']];
            }
            $menu[] = ['href' => '/client/servicosAvulsos', 'icon' => 'fa-concierge-bell', 'label' => 'Serviços Avulsos', 'section' => 'Projetos & Serviços', 'match' => ['/client/servicosavulsos']];
            $menu[] = ['href' => '/client/orcamentos', 'icon' => 'fa-hand-holding-usd', 'label' => 'Orçamentos', 'section' => 'Projetos & Serviços', 'match' => ['/client/orcamentos']];
            $menu[] = ['href' => '/m/vendas', 'icon' => 'fa-shopping-bag', 'label' => 'Compras / Vendas', 'section' => 'Projetos & Serviços', 'match' => ['/m/vendas']];

            if (AuthMiddleware::hasClientPermission('ver_financeiro')) {
                $menu[] = ['href' => '/client/contratos', 'icon' => 'fa-file-signature', 'label' => 'Contratos', 'section' => 'Financeiro & NF', 'match' => ['/client/contratos']];
                $menu[] = ['href' => '/client/notas', 'icon' => 'fa-file-invoice', 'label' => 'Notas Fiscais', 'section' => 'Financeiro & NF', 'match' => ['/client/notas']];
                $menu[] = ['href' => '/m/pagamentos', 'icon' => 'fa-credit-card', 'label' => 'Valores em Aberto', 'section' => 'Financeiro & NF', 'match' => ['/m/pagamentos']];
            }
            if (AuthMiddleware::hasClientPermission('gerenciar_patrimonio')) {
                $menu[] = ['href' => '/client/patrimonio', 'icon' => 'fa-desktop', 'label' => 'Meu Patrimônio', 'section' => 'Patrimônio', 'match' => ['/client/patrimonio']];
            }
            return $menu;
        }

        if (in_array($role, [AuthMiddleware::ROLE_TECNICO, AuthMiddleware::ROLE_ENGENHEIRO], true)) {
            $menu = [
                ['href' => '/tech', 'icon' => 'fa-home', 'label' => 'Início', 'section' => 'Principal', 'match' => ['/tech', '/tech/index']],
                ['href' => '/admin/chamados', 'icon' => 'fa-headset', 'label' => 'Chamados ITSM', 'section' => 'Operação', 'match' => ['/admin/chamados', '/admin/novochamado', '/admin/editarchamado']],
                ['href' => '/m/estrutura-rede', 'icon' => 'fa-network-wired', 'label' => 'Estrutura de Rede', 'section' => 'Operação', 'match' => ['/m/estrutura-rede']],
                ['href' => '/m/assistencia-tecnica', 'icon' => 'fa-laptop-medical', 'label' => 'Assistência Técnica', 'section' => 'Operação', 'match' => ['/m/assistencia-tecnica']],
                ['href' => '/tech/chamados', 'icon' => 'fa-list', 'label' => 'Minha Fila Técnica', 'section' => 'Operação', 'match' => ['/tech/chamados', '/tech/chamadoview']],
            ];

            if ($role === AuthMiddleware::ROLE_ENGENHEIRO || AuthMiddleware::hasPermission('acesso_interno_cliente')) {
                $menu[] = ['href' => '/admin/buscarDocumento', 'icon' => 'fa-search', 'label' => 'Consulta CPF / CNPJ', 'section' => 'Gestão', 'match' => ['/admin/buscardocumento']];
                $menu[] = ['href' => '/admin/clientes', 'icon' => 'fa-users', 'label' => 'Clientes', 'section' => 'Gestão', 'match' => ['/admin/clientes', '/admin/editarcliente']];
            }
            if ($role === AuthMiddleware::ROLE_ENGENHEIRO) {
                $menu[] = ['href' => '/admin/projetos', 'icon' => 'fa-project-diagram', 'label' => 'Eng. de Software', 'section' => 'Operação', 'match' => ['/admin/projetos', '/admin/novoprojeto', '/admin/editarprojeto']];
            }
            if (AuthMiddleware::hasPermission('criar_orcamento')) {
                $menu[] = ['href' => '/admin/orcamentos', 'icon' => 'fa-hand-holding-usd', 'label' => 'Orçamentos', 'section' => 'Comercial', 'match' => ['/admin/orcamentos', '/admin/novoorcamento', '/admin/editarorcamento']];
            }
            if (AuthMiddleware::hasPermission('acesso_financeiro')) {
                $menu[] = ['href' => '/m/pagamentos', 'icon' => 'fa-credit-card', 'label' => 'Pagamentos MP', 'section' => 'Financeiro', 'match' => ['/m/pagamentos']];
                $menu[] = ['href' => '/admin/contabil', 'icon' => 'fa-file-invoice-dollar', 'label' => 'Gestão Financeira', 'section' => 'Financeiro', 'match' => ['/admin/contabil', '/admin/darbaixarecebivel']];
            }
            if (AuthMiddleware::hasPermission('gerar_relatorios')) {
                $menu[] = ['href' => '/admin/relatorios', 'icon' => 'fa-chart-bar', 'label' => 'Relatórios', 'section' => 'Gestão', 'match' => ['/admin/relatorios']];
            }

            return $menu;
        }

        if (in_array($role, [AuthMiddleware::ROLE_SUPERADMIN, AuthMiddleware::ROLE_ADMIN], true)) {
            $menu = [
                ['href' => '/admin/dashboard', 'icon' => 'fa-chart-pie', 'label' => 'Dashboard', 'section' => 'Principal', 'match' => ['/admin', '/admin/index', '/admin/dashboard', '/dashboard']],
                ['href' => '/admin/buscarDocumento', 'icon' => 'fa-search', 'label' => 'Consulta CPF / CNPJ', 'section' => 'Principal', 'match' => ['/admin/buscardocumento']],
                ['href' => '/m/estrutura-rede', 'icon' => 'fa-network-wired', 'label' => 'Estrutura de Rede', 'section' => 'Módulos', 'match' => ['/m/estrutura-rede']],
                ['href' => '/m/marketing', 'icon' => 'fa-bullhorn', 'label' => 'Marketing Digital', 'section' => 'Módulos', 'match' => ['/m/marketing']],
                ['href' => '/m/assistencia-tecnica', 'icon' => 'fa-laptop-medical', 'label' => 'Assistência Técnica', 'section' => 'Módulos', 'match' => ['/m/assistencia-tecnica']],
                ['href' => '/m/vendas', 'icon' => 'fa-shopping-cart', 'label' => 'Vendas & Catálogo', 'section' => 'Módulos', 'match' => ['/m/vendas']],
                ['href' => '/m/pagamentos', 'icon' => 'fa-credit-card', 'label' => 'Pagamentos MP', 'section' => 'Módulos', 'match' => ['/m/pagamentos', '/m/pagamentos/index', '/m/pagamentos/nova', '/m/pagamentos/pagar']],
                ['href' => '/m/agente-notificacoes', 'icon' => 'fa-bell', 'label' => 'Agente Notificações', 'section' => 'Módulos', 'match' => ['/m/agente-notificacoes']],
                ['href' => '/admin/chamados', 'icon' => 'fa-tasks', 'label' => 'Chamados ITSM', 'section' => 'Operação', 'match' => ['/admin/chamados', '/admin/novochamado', '/admin/editarchamado', '/admin/servicoavulso']],
                ['href' => '/admin/servicosAvulsos', 'icon' => 'fa-concierge-bell', 'label' => 'Serviços Avulsos', 'section' => 'Operação', 'match' => ['/admin/servicosavulsos', '/admin/novoservicoavulso', '/admin/editarservicoavulso']],
                ['href' => '/admin/orcamentos', 'icon' => 'fa-hand-holding-usd', 'label' => 'Orçamentos', 'section' => 'Operação', 'match' => ['/admin/orcamentos', '/admin/novoorcamento', '/admin/editarorcamento']],
                ['href' => '/admin/projetos', 'icon' => 'fa-project-diagram', 'label' => 'Eng. de Software', 'section' => 'Operação', 'match' => ['/admin/projetos', '/admin/novoprojeto', '/admin/editarprojeto']],
                ['href' => '/admin/clientes', 'icon' => 'fa-users', 'label' => 'Clientes', 'section' => 'Gestão', 'match' => ['/admin/clientes', '/admin/editarcliente']],
                ['href' => '/admin/financeiro', 'icon' => 'fa-file-signature', 'label' => 'Contratos e NF', 'section' => 'Financeiro', 'match' => ['/admin/financeiro', '/admin/novocontrato', '/admin/editarcontrato', '/admin/novanota', '/admin/editarnota']],
                ['href' => '/admin/contabil', 'icon' => 'fa-file-invoice-dollar', 'label' => 'Gestão Financeira', 'section' => 'Financeiro', 'match' => ['/admin/contabil', '/admin/darbaixarecebivel']],
                ['href' => '/admin/relatorios', 'icon' => 'fa-print', 'label' => 'Relatórios e Balanço', 'section' => 'Gestão', 'match' => ['/admin/relatorios']],
                ['href' => '/admin/usuarios', 'icon' => 'fa-user-shield', 'label' => 'Usuários & Permissões', 'section' => 'Sistema', 'match' => ['/admin/usuarios', '/admin/novousuario', '/admin/editarusuario']],
                ['href' => '/admin/mensagensAutomaticas', 'icon' => 'fa-robot', 'label' => 'Mensagens Automáticas', 'section' => 'Sistema', 'match' => ['/admin/mensagensautomaticas']],
                ['href' => '/admin/configuracoes', 'icon' => 'fa-cogs', 'label' => 'Configurações', 'section' => 'Sistema', 'match' => ['/admin/configuracoes', '/admin/novoativo']],
            ];

            // Exclusivo Superadministrador: painel de credenciais e meios do Mercado Pago
            if (AuthMiddleware::isSuperAdmin()) {
                $menu[] = [
                    'href'    => '/m/pagamentos/configuracoes',
                    'icon'    => 'fa-key',
                    'label'   => 'Config. Mercado Pago',
                    'section' => 'Sistema',
                    'match'   => ['/m/pagamentos/configuracoes'],
                ];
            }

            return $menu;
        }

        return [];
    }
}
