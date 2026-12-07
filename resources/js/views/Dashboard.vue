<script setup>
import { RouterLink } from 'vue-router';
import AdminIcon from  "../components/AdminIcon.vue";

const { adminName } = document.getElementById('app').dataset;
</script>

<template>
    <section aria-labelledby="overview-title">
        <header class="ma-page-heading">
            <h1 id="overview-title">Welcome back, {{ adminName }}.</h1>
        </header>

        <RouterLink class="ma-primary-button" :to="{ name: 'admin.shops' }">
            View shops <AdminIcon name="arrow" :size="18" />
        </RouterLink>
    </section>
</template>
