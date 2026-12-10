<script setup>
import { RouterLink } from 'vue-router';
import { adminSections } from "../helpers/adminSections.js";
import AdminIcon from '../components/AdminIcon.vue';
import BrandMark from '../components/BrandMark.vue';

defineEmits(['navigate', 'close']);
defineProps({ compact: Boolean });

const workspaceLinks = [
    { name: 'admin.dashboard', label: 'Overview', icon: 'overview' },
    ...adminSections,
];
</script>

<template>
    <div class="ma-sidebar">
        <div class="ma-sidebar-heading">
            <BrandMark />
            <button v-if="compact" class="ma-icon-button ma-sidebar-close" type="button"
                    aria-label="Close navigation" @click="$emit('close')">
                <AdminIcon name="close" />
            </button>
        </div>

        <nav class="ma-sidebar-nav" aria-label="Admin navigation">
            <RouterLink v-for="link in workspaceLinks" :key="link.name" :to="{ name: link.name }"
                        class="ma-nav-link" @click="$emit('navigate')">
                <AdminIcon :name="link.icon" />
                {{ link.label }}
            </RouterLink>

        </nav>
    </div>
</template>
