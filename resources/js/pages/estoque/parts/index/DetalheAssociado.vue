<template>
    <div>
        <div class="text-2xl mb-3">
            Detalhe do associado
        </div>

        <div class="grid grid-cols-3 gap-3">
            <Input label="Associado" readonly />
            <Input label="CPF" readonly />
            <Input label="Número da proposta" readonly />
            <Input label="Valor presente" readonly />
            <Input label="Valor para refinancia" readonly />
        </div>
    </div>
</template>

<script setup>
import Input from '@/components/form/Input.vue';

</script>