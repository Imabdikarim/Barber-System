<script setup>
import AdminIcon from '../components/AdminIcon.vue';

defineProps({
    section: { type: Object, required: true },
});
</script>

<template>
    <section aria-labelledby="section-title">
        <header class="ma-page-heading">
            <h1 id="section-title">{{ section.label }}</h1>
        </header>

        <div class="ma-empty-state">
            <span class="ma-card-icon"><AdminIcon :name="section.icon" /></span>
            <h2>Planned</h2>
            <p>{{ section.description }}</p>
        </div>
    </section>
</template>
