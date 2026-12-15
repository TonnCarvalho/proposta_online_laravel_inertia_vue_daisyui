<script setup>
import Card from '@/components/card/Card.vue';
import CardBody from '@/components/card/CardBody.vue';
import AppLayout from '@/layout/AppLayout.vue';
import PageHeader from '@/layout/parts/AppLayout/PageHeader.vue';
import DetalheAssociado from './parts/index/DetalheAssociado.vue';
import InfomacaoEstoque from './parts/index/InfomacaoEstoque.vue';
import Tabela from './parts/index/Tabela.vue';
import { useBuscarSeuNumero } from '@/composable/estoque/useBuscarSeuNumero.js';
import { computed } from 'vue';

const props = defineProps({
    dataUploadEstoque: String,
})

const { registros, buscar } = useBuscarSeuNumero();

const associado = computed(() => {
    const registro = registros.value[0];

    return registro
        ? { nome: registro.nome, cpf: registro.cpf }
        : ''
})

const totalRegistros = computed(() => registros.value.length);

const totalValorPresente = computed(() => {
    const centavos = registros.value.reduce(
        (soma, registro) => soma + Math.round(Number(registro.valor_presente) * 100),
        0,
    )

    return centavos / 100
})

</script>

<template>
    <AppLayout>
        <PageHeader title="Estoque"
            subTitle="Consulte o saldo devedor" />
        <Card>
            <CardBody>
                <InfomacaoEstoque @buscar="buscar" :dataUploadEstoque="dataUploadEstoque" />
                <div v-if="associado != ''">
                    <DetalheAssociado :associado="associado"
                        :totalValorPresente="totalValorPresente" />
                    <Tabela :registroSeuNumero="registros"
                        :totalRegistros="totalRegistros" />
                </div>
            </CardBody>
        </Card>
    </AppLayout>
</template>
