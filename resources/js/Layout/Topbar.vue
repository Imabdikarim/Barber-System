<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import AdminIcon from '../components/AdminIcon.vue';
import { theme, toggleTheme } from '../helpers/theme.js';

const props = defineProps({
    adminName: { type: String, required: true },
    logoutUrl: { type: String, required: true },
    csrfToken: { type: String, required: true },
});

defineEmits(['open-navigation']);

const route = useRoute();
const profile = ref(null);
const profileTrigger = ref(null);

const themeAction = computed(() =>
    theme.value === 'dark' ? 'Switch to light mode' : 'Switch to dark mode',
);

const initials = computed(() =>
    props.adminName.trim().split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase(),
);

function closeProfileOnOutsideClick(event) {
    if (profile.value?.open && !profile.value.contains(event.target)) {
        profile.value.open = false;
    }
}

function closeProfileOnEscape() {
    if (profile.value?.open) {
        profile.value.open = false;
        profileTrigger.value?.focus();
    }
}

onMounted(() => document.addEventListener('click', closeProfileOnOutsideClick));
onUnmounted(() => document.removeEventListener('click', closeProfileOnOutsideClick));
</script>

<template>
    <header class="ma-topbar">
        <div class="ma-topbar-title">
            <button
                class="ma-icon-button ma-menu-button"
                type="button"
                aria-label="Open navigation"
                aria-haspopup="dialog"
                @click="$emit('open-navigation')"
            >
                <AdminIcon name="menu" />
            </button>

            <span>{{ route.meta.title }}</span>
        </div>

        <div id="admin-page-actions" class="ma-topbar-actions">
            <button
                class="ma-icon-button"
                type="button"
                :aria-label="themeAction"
                :title="themeAction"
                @click="toggleTheme"
            >
                <AdminIcon :name="theme === 'dark' ? 'sun' : 'moon'" />
            </button>

            <details
                ref="profile"
                class="ma-profile"
                @keydown.esc.stop="closeProfileOnEscape"
            >
                <summary
                    ref="profileTrigger"
                    class="ma-account-link ma-profile-trigger"
                    aria-label="My profile"
                    title="My profile"
                >
                    <span class="ma-avatar" aria-hidden="true">{{ initials }}</span>
                </summary>

                <div class="ma-profile-panel">
                    <p class="ma-profile-name">{{ adminName }}</p>

                    <form method="POST" :action="logoutUrl">
                        <input type="hidden" name="_token" :value="csrfToken">

                        <button class="ma-profile-logout" type="submit">
                            <AdminIcon name="logout" :size="18" />
                            Log out
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </header>
</template>

<style scoped>
.ma-profile {
    position: relative;
}

.ma-profile-trigger {
    width: max-content;
    border-radius: 50%;
    cursor: pointer;
    list-style: none;
}

.ma-profile-trigger::-webkit-details-marker {
    display: none;
}

.ma-profile-panel {
    position: absolute;
    z-index: 1;
    top: calc(100% + .65rem);
    inset-inline-end: 0;
    width: min(14rem, calc(100vw - 1.4rem));
    padding: .5rem;
    border: 1px solid var(--ma-line);
    border-radius: 12px;
    background: var(--ma-surface);
    box-shadow: 0 10px 24px #100a2426;
}

.ma-profile-name {
    margin: 0;
    padding: .45rem .65rem .6rem;
    overflow-wrap: anywhere;
    color: var(--ma-ink);
    font-size: .9rem;
    font-weight: 700;
}

.ma-profile-logout {
    display: flex;
    width: 100%;
    min-height: 40px;
    align-items: center;
    gap: .55rem;
    padding: .5rem .65rem;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--ma-ink);
    font-size: .875rem;
    text-align: start;
    cursor: pointer;
}

.ma-profile-logout:hover {
    background: var(--ma-purple-soft);
    color: var(--ma-accent-text);
}
</style>