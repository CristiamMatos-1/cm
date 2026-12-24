<?php
declare(strict_types=1);

namespace app\Services;

use Config\Database;
use PDO;
use Throwable;

/**
 * Serviço central de regras financeiras da DevSolutio:
 * - Antecedência automática de mensalidades de contratos (padrão: 10 dias).
 * - Cálculo automático de multa moratória e juros diários por atraso conforme a legislação brasileira:
 *   • Multa moratória: até 2% (CDC, Lei nº 8.078/1990, Art. 52, § 1º).
 *   • Juros de mora: 1% ao mês = 0,0333% ao dia pro rata die (Código Civil, Art. 406 / CTN Art. 161 § 1º).
 * - Respeita isenção/retirada de juros aplicada exclusivamente por Administradores em negociação.
 */
final class LateFeeService
{
    public const DEFAULT_DIAS_ANTECEDENCIA = 10;
    public const DEFAULT_MULTA_PERC = 2.00;
    public const DEFAULT_JUROS_MENSAL_PERC = 1.00;
    public const DEFAULT_JUROS_DIARIO_PERC = 0.0333;

    private PDO $db;
    private static ?array $cachedConfig = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public static function clearCache(): void
    {
        self::$cachedConfig = null;
    }

    /**
     * Retorna a configuração vigente (tabela financeiro_config) com fallback seguro aos padrões legais.
     */
    public function getConfig(): array
    {
        if (self::$cachedConfig !== null) {
            return self::$cachedConfig;
        }

        $defaults = [
            'dias_antecedencia_contrato'   => self::DEFAULT_DIAS_ANTECEDENCIA,
            'multa_atraso_percentual'      => self::DEFAULT_MULTA_PERC,
            'juros_mora_mensal_percentual' => self::DEFAULT_JUROS_MENSAL_PERC,
            'juros_mora_diario_percentual' => self::DEFAULT_JUROS_DIARIO_PERC,
            'aplicar_juros_automatico'     => 1,
        ];

        try {
            $row = $this->db->query('SELECT * FROM financeiro_config WHERE id = 1 LIMIT 1')->fetch();
            if ($row) {
                $mensal = max(0.0, (float)($row['juros_mora_mensal_percentual'] ?? self::DEFAULT_JUROS_MENSAL_PERC));
                $diario = isset($row['juros_mora_diario_percentual']) && (float)$row['juros_mora_diario_percentual'] >= 0
                    ? (float)$row['juros_mora_diario_percentual']
                    : round($mensal / 30, 4);

                self::$cachedConfig = [
                    'dias_antecedencia_contrato'   => max(1, min(30, (int)($row['dias_antecedencia_contrato'] ?? self::DEFAULT_DIAS_ANTECEDENCIA))),
                    'multa_atraso_percentual'      => max(0.0, min(10.0, (float)($row['multa_atraso_percentual'] ?? self::DEFAULT_MULTA_PERC))),
                    'juros_mora_mensal_percentual' => max(0.0, min(10.0, $mensal)),
                    'juros_mora_diario_percentual' => max(0.0, min(1.0, $diario)),
                    'aplicar_juros_automatico'     => !empty($row['aplicar_juros_automatico']) ? 1 : 0,
                ];
                return self::$cachedConfig;
            }
        } catch (Throwable $e) {
            error_log('[LateFeeService::getConfig] ' . $e->getMessage());
        }

        self::$cachedConfig = $defaults;
        return $defaults;
    }

    /**
     * Atualiza as regras financeiras (uso exclusivo de Administrador / Superadministrador).
     */
    public function saveConfig(array $data, ?int $adminId = null): array
    {
        $dias = max(1, min(30, (int)($data['dias_antecedencia_contrato'] ?? self::DEFAULT_DIAS_ANTECEDENCIA)));
        $multa = round(max(0.0, min(2.0, $this->parseDecimal($data['multa_atraso_percentual'] ?? self::DEFAULT_MULTA_PERC))), 2);
        $jurosMensal = round(max(0.0, min(1.0, $this->parseDecimal($data['juros_mora_mensal_percentual'] ?? self::DEFAULT_JUROS_MENSAL_PERC))), 2);

        // Permite ajustar taxa diária proporcional (padrão legal = mensal / 30, teto 0,0333%/dia para 1% a.m.)
        if (isset($data['juros_mora_diario_percentual']) && trim((string)$data['juros_mora_diario_percentual']) !== '') {
            $jurosDiario = round(max(0.0, min(0.0334, $this->parseDecimal($data['juros_mora_diario_percentual']))), 4);
        } else {
            $jurosDiario = round($jurosMensal / 30, 4);
        }

        $ativo = !empty($data['aplicar_juros_automatico']) ? 1 : 0;

        $stmt = $this->db->prepare("
            INSERT INTO financeiro_config (
                id, dias_antecedencia_contrato, multa_atraso_percentual,
                juros_mora_mensal_percentual, juros_mora_diario_percentual,
                aplicar_juros_automatico, updated_by
            ) VALUES (
                1, :dias, :multa, :juros_m, :juros_d, :ativo, :uid
            )
            ON DUPLICATE KEY UPDATE
                dias_antecedencia_contrato   = VALUES(dias_antecedencia_contrato),
                multa_atraso_percentual      = VALUES(multa_atraso_percentual),
                juros_mora_mensal_percentual = VALUES(juros_mora_mensal_percentual),
                juros_mora_diario_percentual = VALUES(juros_mora_diario_percentual),
                aplicar_juros_automatico     = VALUES(aplicar_juros_automatico),
                updated_by                   = VALUES(updated_by)
        ");
        $stmt->bindValue(':dias', $dias, PDO::PARAM_INT);
        $stmt->bindValue(':multa', number_format($multa, 2, '.', ''));
        $stmt->bindValue(':juros_m', number_format($jurosMensal, 2, '.', ''));
        $stmt->bindValue(':juros_d', number_format($jurosDiario, 4, '.', ''));
        $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
        $stmt->bindValue(':uid', $adminId, $adminId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->execute();

        self::clearCache();
        return $this->getConfig();
    }

    /**
     * Calcula automaticamente multa moratória + juros por dia de atraso.
     */
    public function calcular(
        float $valorOriginal,
        string $vencimento,
        bool $isPaid = false,
        bool $jurosIsentos = false,
        ?string $dataRef = null,
        ?array $configOverride = null
    ): array {
        $cfg = $configOverride ?? $this->getConfig();
        $valorBase = round(max(0.0, $valorOriginal), 2);
        $hoje = $dataRef ?: date('Y-m-d');

        $diasAtraso = 0;
        if ($vencimento !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $vencimento)) {
            $vencDate = substr($vencimento, 0, 10);
            $diffSec = strtotime($hoje) - strtotime($vencDate);
            if ($diffSec > 0) {
                $diasAtraso = (int)floor($diffSec / 86400);
            }
        }

        $emAtraso = !$isPaid && $diasAtraso > 0;
        $multaPerc = (float)$cfg['multa_atraso_percentual'];
        $jurosMensalPerc = (float)$cfg['juros_mora_mensal_percentual'];
        $jurosDiarioPerc = (float)$cfg['juros_mora_diario_percentual'];
        $autoAtivo = !empty($cfg['aplicar_juros_automatico']);

        $valorMulta = 0.0;
        $valorJuros = 0.0;

        if ($emAtraso && $autoAtivo && !$jurosIsentos && $valorBase > 0) {
            $valorMulta = round($valorBase * ($multaPerc / 100), 2);
            // Usa taxa diária configurada (ou mensal/30 se diária = 0 e mensal > 0)
            $taxaDiaEfetiva = $jurosDiarioPerc > 0 ? $jurosDiarioPerc : ($jurosMensalPerc / 30);
            $valorJuros = round($valorBase * ($taxaDiaEfetiva / 100) * $diasAtraso, 2);
        }

        $totalEncargos = round($valorMulta + $valorJuros, 2);
        $valorAtualizado = round($valorBase + $totalEncargos, 2);

        return [
            'valor_original'    => $valorBase,
            'dias_atraso'       => $diasAtraso,
            'em_atraso'         => $emAtraso,
            'juros_isentos'     => $jurosIsentos,
            'multa_percentual'  => $multaPerc,
            'juros_mensal_perc' => $jurosMensalPerc,
            'juros_diario_perc' => $jurosDiarioPerc,
            'valor_multa'       => $valorMulta,
            'valor_juros'       => $valorJuros,
            'total_encargos'    => $totalEncargos,
            'valor_atualizado'  => $valorAtualizado,
        ];
    }

    private function parseDecimal($value): float
    {
        $str = trim((string)$value);
        $str = str_replace(['%', ' ', 'R$'], '', $str);
        if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } else {
            $str = str_replace(',', '.', $str);
        }
        return is_numeric($str) ? (float)$str : 0.0;
    }
}
