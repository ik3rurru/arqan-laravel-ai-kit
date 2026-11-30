<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ResultList from '../ResultList.vue';
import type { Result } from '../types';

const props = defineProps<{
    q: string;
    keyword: Result[];
    semantic: Result[];
    error: string | null;
    simulated: boolean;
}>();

const text = ref(props.q);
const searching = ref(false);

function search() {
    router.get('/', { q: text.value }, {
        preserveState: true,
        onStart: () => (searching.value = true),
        onFinish: () => (searching.value = false),
    });
}
</script>

<template>
    <main>
        <h1>Notas de clientes</h1>
        <div v-if="simulated" class="badge">ARQAN · modo simulado</div>
        <p v-if="simulated" class="muted">
            Sin conexión a ningún proveedor: la búsqueda compara cómo se escriben los textos, no lo que significan.
        </p>

        <form role="search" @submit.prevent="search">
            <label for="q">Buscar en las notas</label>
            <input id="q" v-model="text" type="search" maxlength="200" placeholder="cliente enfadado por retrasos" />
            <button :disabled="searching">{{ searching ? 'Buscando…' : 'Buscar' }}</button>
        </form>

        <div v-if="q" class="columns" aria-live="polite">
            <section>
                <h2>Por palabras</h2>
                <p class="muted">ILIKE: todas las palabras, tal cual</p>
                <ResultList :results="keyword" />
            </section>
            <section>
                <h2>Semántica</h2>
                <p class="muted">Por similitud, con pgvector</p>
                <p v-if="error" role="alert">{{ error }}</p>
                <ResultList v-else :results="semantic" />
            </section>
        </div>
    </main>
</template>

<style scoped>
form {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 0.5rem;
    margin: 1rem 0 2rem;
}

label {
    grid-column: 1 / -1;
    font-weight: 600;
}

input,
button {
    font: inherit;
    padding: 0.6rem 0.9rem;
    border: 1px solid var(--line);
    border-radius: 8px;
    min-width: 0;
}

button {
    background: var(--accent);
    color: light-dark(#fff, #10131a);
    cursor: pointer;
}

.columns {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 22rem), 1fr));
    gap: 2rem;
}

h2 {
    margin: 0;
}
</style>
