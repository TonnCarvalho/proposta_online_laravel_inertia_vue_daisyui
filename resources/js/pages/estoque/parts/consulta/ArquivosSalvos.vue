<script setup>
import { Download, Trash } from '@lucide/vue';
import { ref } from 'vue';
import ModalExcluirArquivo from './ModalExcluirArquivo.vue';

const arquivos = defineModel('arquivos', { type: Array, default: () => [] })

const modalExcluir = ref(null)

/**
 * Tira da lista o arquivo que acabou de ser excluído, sem nova requisição.
 */
function removerDaLista(excluido) {
    arquivos.value = arquivos.value.filter((arquivo) => arquivo.nome !== excluido.nome)
}
</script>

<template>
    <div>
        <div v-if="arquivos.length"
            class="mt-5">
            <div class="text-xl font-semibold mb-3">
                Arquivos salvos
            </div>

            <ul class="list border border-base-300 rounded-box">
                <li v-for="arquivo in arquivos"
                    :key="arquivo.nome"
                    class="list-row items-center">
                    <div class="list-col-grow">
                        <div class="break-all">{{ arquivo.nome }}</div>
                        <div class="text-xs text-gray-500">Gerado em {{ arquivo.criado_em }}</div>
                    </div>

                    <a :href="arquivo.url"
                        class="btn btn-sm btn-soft">
                        <Download size="16" />
                        Baixar
                    </a>

                    <button class="btn btn-sm btn-soft btn-error"
                        @click="modalExcluir.showModal(arquivo)">
                        <Trash size="16" />
                        Excluir
                    </button>
                </li>
            </ul>
        </div>

        <ModalExcluirArquivo ref="modalExcluir"
            @excluido="removerDaLista" />
    </div>
</template>
