<script setup>
import Card from '@/components/card/Card.vue';
import CardBody from '@/components/card/CardBody.vue';
import AppLayout from '@/layout/AppLayout.vue';
import PageHeader from '@/layout/parts/AppLayout/PageHeader.vue';
import ArquivosSalvos from './parts/consulta/ArquivosSalvos.vue';
import DetalheAssociado from './parts/consulta/DetalheAssociado.vue';
import InfomacaoEstoque from './parts/consulta/InfomacaoEstoque.vue';
import Tabela from './parts/consulta/Tabela.vue';
import { useBuscarSeuNumero } from '@/composable/estoque/useBuscarSeuNumero.js';
import { useHistoricoEstoque } from '@/composable/estoque/useHistoricoEstoque.js';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    dataUploadEstoque: String,
})

const { registros, seuNumeroPesquisado, buscar } = useBuscarSeuNumero();
const { arquivos, baixando, erro, listar, baixar } = useHistoricoEstoque();

// índices das linhas marcadas
const selecionados = ref([])

// a cada nova consulta, começa com tudo selecionado e lista os arquivos já salvos
watch(
    registros,
    (novos) => {
        selecionados.value = novos.map((_, indice) => indice)

        if (novos.length) listar(seuNumeroPesquisado.value)
    },
    { immediate: true },
)

const associado = computed(() => {
    const registro = registros.value[0];

    return registro
        ? { nome: registro.nome, cpf: registro.cpf }
        : ''
})

const totalRegistros = computed(() => registros.value.length);

const somarEmCentavos = (lista) =>
    lista.reduce(
        (soma, registro) => soma + Math.round(Number(registro?.valor_presente ?? 0) * 100),
        0,
    ) / 100

const totalValorPresente = computed(() => somarEmCentavos(registros.value))

const totalValorRefinanciamento = computed(() =>
    somarEmCentavos(selecionados.value.map((indice) => registros.value[indice]))
)

const totalSelecionados = computed(() => selecionados.value.length)

/**
 * Baixa as parcelas marcadas.
 * A tabela trabalha com índices; o back end precisa dos ids.
 */
const baixarHistorico = () => {
    const ids = selecionados.value.map((indice) => registros.value[indice].id_estoque)

    baixar(seuNumeroPesquisado.value, ids)
}
</script>

<template>
    <AppLayout>
        <PageHeader title="Consulta estoque"
            subTitle="Consulte o saldo devedor" />
        <Card>
            <CardBody>

                <InfomacaoEstoque @buscar="buscar"
                    :dataUploadEstoque="dataUploadEstoque" />

                <div v-if="associado != ''">

                    <DetalheAssociado :associado="associado"
                        :totalValorPresente="totalValorPresente"
                        :totalValorRefinanciamento="totalValorRefinanciamento"
                        :totalRegistros="totalRegistros"
                        :totalSelecionados="totalSelecionados" />

                    <Tabela v-model:selecionados="selecionados"
                        :registroSeuNumero="registros"
                        :totalRegistros="totalRegistros"
                        :baixando="baixando"
                        :erro="erro"
                        @baixar="baixarHistorico" />

                    <ArquivosSalvos v-model:arquivos="arquivos" />

                </div>
            </CardBody>
        </Card>
    </AppLayout>
</template>
