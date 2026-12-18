<script setup>
import { computed, onUnmounted, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { progresso, store } from '@/actions/App/Http/Controllers/Web/Estoque/ImportarController'
import AppLayout from '@/layout/AppLayout.vue'
import Card from '@/components/card/Card.vue'
import CardBody from '@/components/card/CardBody.vue'
import CardTitle from '@/components/card/CardTitle.vue'
import PageHeader from '@/layout/parts/AppLayout/PageHeader.vue'

const ANDAMENTO_INICIAL = { progresso: 0, total_inseridos: 0, concluido: false, erro: null }

const form = useForm({ arquivo: null })
const andamento = ref({ ...ANDAMENTO_INICIAL })
let intervalo = null

// Ainda mandando bytes para o servidor?
const enviando = computed(() => form.processing && form.progress && form.progress.percentage < 100)

// Arquivo já chegou, servidor importando.
const processando = computed(() => form.processing && !enviando.value)

// Erro do Form Request (ex.: não é .rar) ou erro gravado pela importação.
const erro = computed(() => form.errors.arquivo ?? andamento.value.erro)

const sucesso = computed(() => !form.processing && !form.hasErrors && andamento.value.concluido)

function selecionarArquivo(evento) {
    form.arquivo = evento.target.files[0] ?? null
}

async function buscarAndamento() {
    const resposta = await fetch(progresso.url(), { headers: { Accept: 'application/json' } })

    if (!resposta.ok) {
        return
    }

    const dados = await resposta.json()

    // Leitura no meio de uma gravação vem vazia: ignora e espera a próxima.
    if (dados.progresso !== undefined) {
        andamento.value = dados
    }
}

function pararPolling() {
    clearInterval(intervalo)
    intervalo = null
}

function enviar() {
    form.submit(store(), {
        forceFormData: true,
        onStart: () => {
            andamento.value = { ...ANDAMENTO_INICIAL }
            intervalo = setInterval(buscarAndamento, 2000)
        },
        onFinish: async () => {
            pararPolling()
            // Última consulta: traz "concluido + total" ou "erro".
            await buscarAndamento()
        },
        onSuccess: () => form.reset(),
    })
}

onUnmounted(pararPolling)
</script>

<template>
    <AppLayout>
        <PageHeader title="Importa estoque"
            sub-title="Importação do arquivo .rar do estoque." />
        <Card>
            <CardBody>
                <CardTitle title="Importar estoque" />

                <form class="flex flex-col gap-3"
                    @submit.prevent="enviar">
                    <input type="file"
                        accept=".rar"
                        class="file-input file-input-bordered w-full"
                        :disabled="form.processing"
                        @change="selecionarArquivo" />
                    <p v-if="erro"
                        class="text-error text-sm">{{ erro }}</p>

                    <button class="btn btn-primary"
                        :disabled="!form.arquivo || form.processing">
                        <span v-if="form.processing"
                            class="loading loading-spinner loading-sm" />
                        {{ form.processing ? 'Importando' : 'Importa' }}
                    </button>
                </form>

                <!-- Barra 1: enviando o arquivo -->
                <div v-if="enviando">
                    <p class="mb-1 text-sm">Enviando arquivo: {{ form.progress.percentage }}%</p>
                    <progress class="progress progress-info w-full"
                        :value="form.progress.percentage"
                        max="100" />
                </div>

                <!-- Barra 2: importando no servidor -->
                <div v-else-if="processando">
                    <p class="mb-1 text-sm">
                        Importando: {{ andamento.progresso }}%
                        ({{ andamento.total_inseridos.toLocaleString('pt-BR') }} registros)
                    </p>
                    <progress class="progress progress-primary w-full"
                        :value="andamento.progresso"
                        max="100" />
                </div>

                <div v-else-if="sucesso"
                    role="alert"
                    class="alert alert-success">
                    <span>
                        Carregado com sucesso!
                        <strong>{{ andamento.total_inseridos.toLocaleString('pt-BR') }}</strong> registros inseridos.
                    </span>
                </div>
            </CardBody>
        </Card>
    </AppLayout>
</template>