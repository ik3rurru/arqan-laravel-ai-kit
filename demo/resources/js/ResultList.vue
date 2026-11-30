<script setup lang="ts">
import type { Result } from './types';

defineProps<{ results: Result[] }>();
</script>

<template>
    <p v-if="!results.length">Sin resultados.</p>
    <ul v-else>
        <li v-for="note in results" :key="note.id">
            <p>{{ note.body }}</p>
            <div class="muted">
                <strong v-if="note.similarity !== null">{{ Math.round(note.similarity * 100) }} % · </strong>
                <a :href="note.customer.url">{{ note.customer.name }}</a>
                <template v-if="note.opportunity">
                    · <a :href="note.opportunity.url">{{ note.opportunity.name }}</a>
                </template>
            </div>
        </li>
    </ul>
</template>
