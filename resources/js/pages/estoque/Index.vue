<template>
    <AppLayout>
        <PageHeader title="Estoque"
            subTitle="Realize a consulta do saldo devedor" />
        <Card>
            <CardBody>
                <InfomacaoEstoque />
                <DetalheAssociado />
                <Tabela />
            </CardBody>
        </Card>

    </AppLayout>
</template>

<script setup>
import Card from '@/components/card/Card.vue';
import CardBody from '@/components/card/CardBody.vue';
import AppLayout from '@/layout/AppLayout.vue';
import PageHeader from '@/layout/parts/AppLayout/PageHeader.vue';
import DetalheAssociado from './parts/index/DetalheAssociado.vue';
import InfomacaoEstoque from './parts/index/InfomacaoEstoque.vue';
import Tabela from './parts/index/Tabela.vue';
</script>