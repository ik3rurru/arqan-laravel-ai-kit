<script setup lang="ts">
defineProps<{ type: string; name: string; notes: { id: number; body: string }[] }>();
</script>

<template>
    <main>
        <p><a href="/">← Buscar</a></p>
        <p class="muted">{{ type }}</p>
        <h1>{{ name }}</h1>
        <ul>
            <li v-for="note in notes" :key="note.id">{{ note.body }}</li>
        </ul>
    </main>
</template>
