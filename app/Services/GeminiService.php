<?php

namespace app\Services;

use Config\Env;

class GeminiService {
    private $apiKey;
    private $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent';

    public function __construct($apiKey = null) {
        $this->apiKey = $apiKey ?? Env::get('GEMINI_API_KEY', '');
    }

    /**
     * Analisa o problema do chamado e retorna sugestões usando o Google Gemini
     */
    public function analyzeTicket($descricaoProblema) {
        if (empty($this->apiKey)) {
            return "Erro: Chave de API do Gemini não configurada no .env (GEMINI_API_KEY).";
        }

        $prompt = "Atue como um Consultor Técnico Sênior de TI. " .
                  "Um cliente relatou o seguinte problema no seu chamado de suporte: \n\n\"" . $descricaoProblema . "\"\n\n" .
                  "Forneça um diagnóstico possível, sugestões de solução passo a passo e as possíveis causas raízes para auxiliar o técnico no atendimento.";

        $data = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ]
        ];

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS     => json_encode($data, JSON_UNESCAPED_UNICODE),
        ]);

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            error_log("Erro na API do Gemini (HTTP {$httpCode}): " . ($curlErr ?: (string)$response));
            return "Não foi possível obter uma análise da IA no momento. Tente novamente mais tarde.";
        }

        $responseData = json_decode($response, true);

        if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
            return $responseData['candidates'][0]['content']['parts'][0]['text'];
        }

        return "Nenhuma sugestão foi retornada pela IA.";
    }
}
