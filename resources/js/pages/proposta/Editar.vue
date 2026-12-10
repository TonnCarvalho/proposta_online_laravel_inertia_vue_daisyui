<script setup>
import AppLayout from '@/layout/AppLayout.vue';
import HeaderEditaParts from './parts/edita/HeaderEditaParts.vue';
import { maskMoney, maskPhone } from '@/utils/masks.js';
import { formatDate } from '@/utils/dateTime.js';
import { useForm, usePage } from '@inertiajs/vue3';
import Card from '@/components/card/Card.vue';
import CardBody from '@/components/card/CardBody.vue';
import AssociadoForm from './parts/form/AssociadoForm.vue';
import FinanceiroForm from './parts/form/FinanceiroForm.vue';
import EnderecoForm from './parts/form/EnderecoForm.vue';
import BancoContraChequeForm from './parts/form/BancoContraChequeForm.vue';
import BancoRecimentoForm from './parts/form/BancoRecimentoForm.vue';
import DocumentosForm from './parts/form/DocumentosForm.vue';
import { FilePen } from '@lucide/vue';
import Input from '@/components/form/Input.vue';
import Alert from '@/components/Alert.vue';
import DocumentosEditaPart from './parts/edita/DocumentosEditaPart.vue';
import { computed, ref } from 'vue';

const props = defineProps({
    flash: Array,
    idAssociado: Number,
    proposta: Object,
    documentos: Array,
    origens: Array | Object,
    sexoAssociado: Array,
    estadoCivilAssociado: Array,
    ocupacaoAssociado: Array,
    tipoProposta: Array,
    tipoContaAssociado: Array,
    fontePagamento: Array,
})
const usuario = usePage().props.auth.user;

const proposta = props.proposta[0]

const imagemVersao = ref();

const disabledInput = computed(() => {
    //desabilita se for recusado
    if (proposta.status_proposta === 0) return true;

    //desabilita para o corretor se ja for 'conferida'
    if(proposta.status_proposta >= 5 && usuario.nivel === 10) return true;

    //desabilita se for paga
    if(proposta.status_proposta === 10) return true;

    return false;
})

const form = useForm({
    idAssociado: props.idAssociado,
    idProposta: proposta.id_proposta,

    documento: {
        frenteDocumento: '',
        versoDocumento: '',
        contraCheque: '',
        comprovanteBancario: '',
        comprovanteResidencia: '',
        consultaReceitaFederal: '',
        averbacaoBeneficio: '',
        averbacaoMensalidade: '',
        outrosDocumentos: '',
    },
    associado: {
        nome: proposta.associado?.nome ?? '',
        cod_local: proposta?.cod_local ?? '',
        cpf: proposta.associado?.cpf ?? '',
        rg: proposta.associado?.rg ?? '',
        orgao_exp: proposta.associado?.orgao_exp ?? '',
        email: proposta.associado?.email ?? '',
        data_nasc: formatDate(proposta.associado?.data_nasc ?? ''),
        nat: proposta.associado?.nat ?? '',
        sexo: proposta.associado?.sexo ?? '',
        cel: maskPhone(proposta.associado?.cel) ?? '',
        nome_pai: proposta.associado?.nome_pai ?? '',
        nome_mae: proposta.associado?.nome_mae ?? '',
        estado_civil: proposta.associado?.estado_civil ?? '',
        mat: proposta.associado?.mat ?? '',
        cod_orgao: proposta.associado?.cod_orgao ?? '',
        setor: proposta.associado?.setor ?? '',
        cargo: proposta.associado?.cargo ?? '',
        ocupacao: proposta.associado?.ocupacao ?? '',
        data_admissao: formatDate(String(proposta.associado?.data_admissao ?? '')),
    },
    financeiro: {
        cod_corretor: proposta?.cod_corretor ?? '',
        data_proposta: formatDate(proposta?.data_proposta ?? ''),
        num_proposta: proposta?.num_proposta ?? '',
        valor_financiado: maskMoney(String(proposta?.valor_financiado ?? '')),
        valor_liberado: maskMoney(String(proposta?.valor_liberado ?? '')),
        valor_parcela: maskMoney(String(proposta?.valor_parcela ?? '')),
        valor_mensalidade: maskMoney(String(proposta?.valor_mensalidade ?? '')),
        prazo: proposta?.prazo ?? '',
        tipo_proposta: proposta?.tipo_proposta ?? '',
        iof: maskMoney(String(proposta?.iof ?? '')),
        taxa: proposta?.taxa ?? '',
        fonte_pagamento: proposta?.id_fonte_pagamento ?? '',
    },
    endereco: {
        cep: proposta.associado?.cep ?? '',
        uf: proposta.associado?.uf ?? '',
        municipio: proposta.associado?.municipio ?? '',
        bairro: proposta.associado?.bairro ?? '',
        endereco: proposta.associado?.endereco ?? '',
    },
    bancoContraCheque: {
        banco: proposta.associado?.banco ?? '',
        agencia: proposta.associado?.agencia ?? '',
        conta: proposta.associado?.conta ?? ''
    },
    bancoRecebimento: {
        chave_pix: proposta.associado?.chave_pix ?? '',
        banco_pagamento: proposta.associado?.banco_pagamento ?? '',
        agencia_pagamento: proposta.associado?.agencia_pagamento ?? '',
        conta_pagamento: proposta.associado?.conta_pagamento ?? '',
        tipo_bancario: proposta.associado?.tipo_bancario ?? ''
    },
})

const submit = () => {
    form.put(route('proposta.update', proposta.id_proposta), {
        onSuccess: () => {
            imagemVersao.value = Date.now()
        },
        onError: (error) => {
        },
    })
}

</script>
<template>
    <AppLayout>
        <HeaderEditaParts :title="`${form.financeiro.num_proposta} - ${form.associado.nome}`"
            :propostaId="form.idProposta"
            :proposta="proposta" />

        <Alert v-if="props.flash"
            :message="props.flash.message"
            :subMessage="props.flash.subMessage"
            icon="FileCheck"
            soft
            class="bg-green-100 border-green-400 text-green-600" />

        <Alert v-if="proposta?.status_proposta == 0"
            message="Proposta recusada"
            :subMessage="proposta?.recusado_motivo"
            soft
            class="bg-red-100 border-red-400 text-red-600" />

        <DocumentosEditaPart v-if="props.documentos[0]"
            :documentos="props.documentos"
            :imagemVersao="imagemVersao"
            :disabledInput="disabledInput" />

        <form @submit.prevent="submit">

            <Input name="idAssociado"
                v-model="form.idAssociado"
                type="hidden"
                class="hidden" />

            <Input name="idProposta"
                v-model="proposta.id_proposta"
                type="hidden"
                class="hidden" />

            <div class="grid grid-cols-1">
                <DocumentosForm :formDocumento="form.documento"
                    :disabledInput="disabledInput" />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mt-3">
                <AssociadoForm :formAssociado="form.associado"
                    :origens="origens"
                    :sexoAssociado="sexoAssociado"
                    :estadoCivilAssociado="estadoCivilAssociado"
                    :ocupacaoAssociado="ocupacaoAssociado"
                    :errors="form.errors"
                    :disabledInput="disabledInput" />

                <FinanceiroForm :formFinanceiro="form.financeiro"
                    :tipoProposta="tipoProposta"
                    :fontePagamento="fontePagamento"
                    :errors="form.errors"
                    :disabledInput="disabledInput" />

                <EnderecoForm :formEndereco="form.endereco"
                    :errors="form.errors"
                    :disabledInput="disabledInput" />

                <BancoContraChequeForm :formBancoContraque="form.bancoContraCheque"
                    :errors="form.errors"
                    :disabledInput="disabledInput" />

                <BancoRecimentoForm :formBancoRecebimento="form.bancoRecebimento"
                    :tipoContaAssociado="tipoContaAssociado"
                    :errors="form.errors"
                    :disabledInput="disabledInput" />
            </div>

            <Card class="mt-3 sticky bottom-0">
                <CardBody>
                    <div class="flex gap-3">

                        <button :disabled="form.processing || disabledInput"
                            type="submit"
                            class="btn btn-primary btn-wide">
                            <FilePen v-if="!form.processing"
                                size="18" />
                            <span v-if="form.processing"
                                class="loading loading-spinner loading.sm">
                            </span>
                            {{ form.processing ?
                                'Editando proposta' :
                                'Editar proposta' }}
                        </button>

                        <Link :href="route('proposta.index')"
                            class="btn btn-soft">
                        Voltar
                        </Link>

                    </div>
                </CardBody>
            </Card>
        </form>
    </AppLayout>
</template>