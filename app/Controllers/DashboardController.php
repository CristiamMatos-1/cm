<?php
namespace app\Controllers;

use app\Models\DashboardModel;
use app\Models\UserModel;

class DashboardController extends Controller {

    public function __construct() {
        \Config\AuthMiddleware::requireRoles([\Config\AuthMiddleware::ROLE_ADMIN]);
    }

    public function index() {
        $dashboardModel = new DashboardModel();
        
        // Atualizar orçamentos expirados
        $dashboardModel->checkExpiredBudgets();

        // Obter estatísticas
        $ticketStats = $dashboardModel->getTicketStats();
        $budgetStats = $dashboardModel->getBudgetStats();
        $avulsoStats = $dashboardModel->getAvulsoServiceStats();
        $clientCount = $dashboardModel->getClientStats();
        $contractStats = $dashboardModel->getContractStats();
        $invoiceStats = $dashboardModel->getInvoiceStats();
        $financialSummary = $dashboardModel->getFinancialSummary();

        // Gráficos
        $ticketsByClient = $dashboardModel->getTicketsByClientChart();
        $budgetsByStatus = $dashboardModel->getBudgetsByStatusChart();

        // Resumo consolidado de Valores a Receber (com juros legais/atraso)
        $recebiveisResumo = [
            'total_pendente' => 0.0,
            'qtd_pendente'   => 0,
            'total_vencido'  => 0.0,
            'qtd_vencido'    => 0,
            'total_juros'    => 0.0,
            'total_pago'     => 0.0,
            'qtd_pago'       => 0,
        ];
        try {
            $recSvc = new \app\Services\ReceivablesService();
            $recData = $recSvc->listarRecebiveis(['status' => 'todos']);
            if (!empty($recData['resumo'])) {
                $recebiveisResumo = array_merge($recebiveisResumo, $recData['resumo']);
            }
        } catch (\Throwable $e) {
            error_log('[DashboardController::recebiveis] ' . $e->getMessage());
        }

        // Atividades recentes
        $recentTickets = $dashboardModel->getRecentTickets(5);
        $recentBudgets = $dashboardModel->getRecentBudgets(5);
        $pendingApprovals = $dashboardModel->getPendingApprovals(5);

        return $this->view('admin/dashboard', [
            'title'            => 'Painel de Controle',
            'ticketStats'      => $ticketStats,
            'budgetStats'      => $budgetStats,
            'avulsoStats'      => $avulsoStats,
            'clientCount'      => $clientCount,
            'contractStats'    => $contractStats,
            'invoiceStats'     => $invoiceStats,
            'financialSummary' => $financialSummary,
            'recebiveisResumo' => $recebiveisResumo,
            'ticketsByClient'  => $ticketsByClient,
            'budgetsByStatus'  => $budgetsByStatus,
            'recentTickets'    => $recentTickets,
            'recentBudgets'    => $recentBudgets,
            'pendingApprovals' => $pendingApprovals,
        ]);
    }
}
