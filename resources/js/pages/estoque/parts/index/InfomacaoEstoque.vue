<template>
    <div>
        <div class="grid grid-cols-2 items-center border-b border-base-content/20">
            <div>
                <span class="card-title">
                    Atualizado em: 11/12/2026
                </span>
                <span class="badge badge-soft badge-success">
                    Atualizado
                </span>

                <span class="badge badge-soft badge-error">
                    Desatualizado
                </span>
            </div>

            <fieldset class="fieldset">
                <legend class="fieldset-legend">Settings</legend>
                <div class="join">
                    <input type="text"
                        class="input join-item"
                        placeholder="Product name" />

                    <button class="btn btn-primary join-item">
                        <component :is="Search" />
                    </button>
                </div>
            </fieldset>
        </div>
    </div>
</template>

<script setup>
import { Search } from '@lucide/vue';
</script>