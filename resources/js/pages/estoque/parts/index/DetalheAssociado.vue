<template>
    <div class="text-xl font-semibold mb-3">
        Detalhe do associado
    </div>

    <div class="grid md:grid-cols-3 gap-3">
        <Input label="Associado"
            disabled />
        <Input label="CPF"
            disabled />
        <Input label="Número da proposta"
            disabled />
    </div>

    <div class="grid md:grid-cols-4">
        <div class="card card-border border-base-300 md:rounded-tr-none md:rounded-br-none">
            <div class="card-body gap-0">
                <div class="font-medium text-gray-500">
                    Valor presente
                </div>
                <div class="font-extrabold text-2xl text-base-content">
                    R$: 1708,20
                </div>
                <div class="font-medium text-gray-500">
                    4 parcelas em aberto
                </div>
            </div>
        </div>

        <div class="card card-border border-base-300 md:rounded-tl-none md:rounded-bl-none">
            <div class="card-body gap-0">
                <div class="font-medium text-gray-500">
                    Valor para refinanciamento
                </div>
                <div class="font-extrabold text-2xl text-primary">
                    R$: 1708,20
                </div>
                <div class="font-medium text-gray-500">
                    4 parcelas em selecionadas
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import Input from '@/components/form/Input.vue';

</script>