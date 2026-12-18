import { ref } from 'vue';
import axios from 'axios';

export function useBuscarSeuNumero() {
    const registros = ref([]);
    const seuNumeroPesquisado = ref('');

    async function buscar(seuNumero) {
        try {
            const { data } = await axios.get(route('estoque.buscarPorSeuNumero'), {
                params: { seu_numero: seuNumero }
            })
            seuNumeroPesquisado.value = seuNumero;
            registros.value = data.registros;

        } catch {
            console.log('catch')
        } finally {

        }
    }

    return { registros, seuNumeroPesquisado, buscar }
}