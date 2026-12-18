import { ref } from 'vue';
import axios from 'axios';

/**
 * Requisições do histórico de parcelas: listar arquivos salvos e gerar um novo.
 */
export function useHistoricoEstoque() {
    const arquivos = ref([]);
    const baixando = ref(false);
    const erro = ref('');

    /**
     * Lista os arquivos já gerados para a proposta.
     */
    async function listar(seuNumero) {
        arquivos.value = [];
        erro.value = '';

        try {
            const { data } = await axios.get(route('estoque.historico.index', { seuNumero }));
            arquivos.value = data.arquivos;
        } catch {
            erro.value = 'Não foi possível listar os arquivos salvos.';
        }
    }

    /**
     * Gera o .xlsx no servidor e depois baixa pela mesma url dos arquivos salvos.
     */
    async function baixar(seuNumero, ids) {
        baixando.value = true;
        erro.value = '';

        try {
            const { data } = await axios.post(route('estoque.historico.store'), {
                seu_numero: seuNumero,
                ids,
            });

            arquivos.value.unshift(data.arquivo);
            window.location.href = data.arquivo.url;
        } catch (e) {
            // 422 = validação: a mensagem do Laravel já é amigável
            erro.value = e.response?.status === 422
                ? e.response.data.message
                : 'Não foi possível gerar o arquivo.';
        } finally {
            baixando.value = false;
        }
    }

    return { arquivos, baixando, erro, listar, baixar }
}
