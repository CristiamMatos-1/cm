<?php require_once APP_PATH . '/Views/layout/header.php'; ?>

<div class="max-w-4xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Editar Cliente</h2>
        <a href="<?= BASE_URL ?>/admin/clientes" class="text-gray-500 hover:text-gray-700">
            <i class="fas fa-arrow-left mr-1"></i> Voltar
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm p-6">
        <form action="<?= BASE_URL ?>/admin/salvarEdicaoCliente/<?= $cliente['id'] ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?? '' ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Informações Básicas -->
                <div class="col-span-2 md:col-span-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nome/Razão Social *</label>
                    <input type="text" name="nome" value="<?= htmlspecialchars($cliente['nome'] ?? '') ?>" required class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>
                
                <div class="col-span-2 md:col-span-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nome do Responsável (Empresas)</label>
                    <input type="text" name="responsavel_nome" value="<?= htmlspecialchars($cliente['responsavel_nome'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">CPF/CNPJ (Apenas Leitura)</label>
                    <input type="text" value="<?= htmlspecialchars($cliente['cpf_cnpj'] ?? '') ?>" readonly class="w-full px-3 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">E-mail</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($cliente['email'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Telefone/WhatsApp</label>
                    <input type="text" name="telefone" value="<?= htmlspecialchars($cliente['telefone'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>
            </div>

            <hr class="my-6 border-gray-200">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Endereço</h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">CEP</label>
                    <input type="text" name="cep" id="cep" value="<?= htmlspecialchars($cliente['cep'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500" onblur="buscarCep(this.value)">
                    <span id="cep-error" class="text-xs text-red-500 hidden mt-1">CEP não encontrado</span>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Logradouro</label>
                    <input type="text" name="logradouro" id="logradouro" value="<?= htmlspecialchars($cliente['logradouro'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Número</label>
                    <input type="text" name="numero" value="<?= htmlspecialchars($cliente['numero'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Complemento</label>
                    <input type="text" name="complemento" value="<?= htmlspecialchars($cliente['complemento'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Bairro</label>
                    <input type="text" name="bairro" id="bairro" value="<?= htmlspecialchars($cliente['bairro'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Cidade</label>
                    <input type="text" name="cidade" id="cidade" value="<?= htmlspecialchars($cliente['cidade'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Estado (UF)</label>
                    <input type="text" name="estado" id="estado" maxlength="2" value="<?= htmlspecialchars($cliente['estado'] ?? '') ?>" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-corpBlue-500 uppercase">
                </div>
            </div>

            <hr class="my-6 border-gray-200">
            <div class="mb-4">
                <h3 class="text-lg font-bold text-gray-800">Informações &amp; Anotações do Cliente</h3>
                <p class="text-xs text-gray-500 mt-1">Separe claramente o que é uso interno da DevSolutio daquilo que o cliente verá no seu perfil ao entrar no sistema.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Campo 1: Exclusivo DevSolutio -->
                <div class="rounded-lg border-2 border-amber-300 bg-amber-50/70 p-4 flex flex-col">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <label for="observacoes_internas" class="text-sm font-bold text-amber-900 flex items-center gap-2">
                            <i class="fas fa-lock text-amber-600"></i>
                            Dados Internos — Exclusivo DevSolutio
                        </label>
                        <span class="px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide rounded-full bg-amber-200 text-amber-900">
                            Privado
                        </span>
                    </div>
                    <p class="text-xs text-amber-800 mb-3">
                        Visível <strong>apenas</strong> para a equipe DevSolutio (Admin/Técnicos). O cliente <strong>nunca</strong> visualiza este conteúdo.
                    </p>
                    <textarea id="observacoes_internas" name="observacoes_internas" rows="7" placeholder="Ex.: Histórico comercial, particularidades técnicas da infraestrutura, contatos internos, observações estratégicas da conta..." class="w-full flex-1 px-3 py-2 text-sm bg-white border border-amber-300 rounded focus:outline-none focus:ring-2 focus:ring-amber-400"><?= \app\Helpers\Security::esc($cliente['observacoes_internas'] ?? '') ?></textarea>
                </div>

                <!-- Campo 2: Visível ao Cliente -->
                <div class="rounded-lg border-2 border-blue-300 bg-blue-50/70 p-4 flex flex-col">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <label for="informacoes_cliente" class="text-sm font-bold text-blue-900 flex items-center gap-2">
                            <i class="fas fa-eye text-blue-600"></i>
                            Informações para o Cliente
                        </label>
                        <span class="px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide rounded-full bg-blue-200 text-blue-900">
                            Portal do Cliente
                        </span>
                    </div>
                    <p class="text-xs text-blue-800 mb-3">
                        Exibido automaticamente no <strong>Perfil do Cliente</strong> e no painel ao entrar no sistema para acompanhar chamados.
                    </p>
                    <textarea id="informacoes_cliente" name="informacoes_cliente" rows="7" placeholder="Ex.: Horários de atendimento dedicados, SLA contratado, links úteis, instruções de suporte, avisos importantes para este cliente..." class="w-full flex-1 px-3 py-2 text-sm bg-white border border-blue-300 rounded focus:outline-none focus:ring-2 focus:ring-corpBlue-500"><?= \app\Helpers\Security::esc($cliente['informacoes_cliente'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-8 flex justify-end gap-3">
                <a href="<?= BASE_URL ?>/admin/clientes" class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50 transition-colors">
                    Voltar à Lista
                </a>
                <button type="submit" class="bg-corpBlue-600 text-white px-6 py-2 rounded shadow hover:bg-corpBlue-700 transition-colors font-medium">
                    <i class="fas fa-save mr-1"></i> Salvar Alterações
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function buscarCep(cep) {
    cep = cep.replace(/\D/g, '');
    if (cep !== "") {
        var validacep = /^[0-9]{8}$/;
        if(validacep.test(cep)) {
            fetch(`https://viacep.com.br/ws/${cep}/json/`)
                .then(response => response.json())
                .then(data => {
                    if (!data.erro) {
                        document.getElementById('logradouro').value = data.logradouro;
                        document.getElementById('bairro').value = data.bairro;
                        document.getElementById('cidade').value = data.localidade;
                        document.getElementById('estado').value = data.uf;
                        document.getElementById('cep-error').classList.add('hidden');
                    } else {
                        document.getElementById('cep-error').classList.remove('hidden');
                    }
                })
                .catch(error => console.error('Erro:', error));
        }
    }
}
</script>

<?php require_once APP_PATH . '/Views/layout/footer.php'; ?>
