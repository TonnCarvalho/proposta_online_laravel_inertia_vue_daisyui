<script setup>
import Input from '@/components/form/Input.vue';
import { maskMoney } from '@/utils/masks';

const props = defineProps({
    associado: { type: Object, default: null },
    totalValorPresente: Number,
    totalValorRefinanciamento: Number,
    totalRegistros: { type: Number, default: 0 },
    totalSelecionados: { type: Number, default: 0 },
})

</script>

<template>
    <div class="text-xl font-semibold mb-3">
        Detalhe do associado
    </div>

    <div class="grid md:grid-cols-2 gap-3 mb-3">
        <Input label="Associado"
            v-model="associado.nome"
            readonly />
        <Input label="CPF"
            v-model="associado.cpf"
            readonly />
    </div>

    <div class="grid md:grid-cols-4">
        <div class="card card-border border-base-300 md:rounded-tr-none md:rounded-br-none">
            <div class="card-body gap-0">
                <div class="font-medium text-gray-500">
                    Valor presente
                </div>
                <div class="font-extrabold text-2xl text-base-content">
                    R$: {{ maskMoney(totalValorPresente) }}
                </div>
                <div class="font-medium text-gray-500">
                    {{ totalRegistros }} parcelas em aberto
                </div>
            </div>
        </div>

        <div class="card card-border border-base-300 md:rounded-tl-none md:rounded-bl-none">
            <div class="card-body gap-0">
                <div class="font-medium text-gray-500">
                    Valor para refinanciamento
                </div>
                <div class="font-extrabold text-2xl text-primary">
                    R$: {{ maskMoney(totalValorRefinanciamento) }}
                </div>
                <div class="font-medium text-gray-500">
                    {{ totalSelecionados }} parcelas selecionadas
                </div>
            </div>
        </div>
    </div>
</template>
