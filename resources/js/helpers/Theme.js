import { ref, watch } from 'vue';

const storageKey = 'barber-theme';
const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');

function readPreference() {
    try {
        const preference = window.localStorage.getItem(storageKey);
        return preference === 'dark' || preference === 'light' ? preference : null;
    } catch {
        return null;
    }
}

let preference = readPreference();
export const theme = ref(preference ?? (systemTheme.matches ? 'dark' : 'light'));

watch(theme, (value) => {
    document.documentElement.dataset.theme = value;
}, { immediate: true, flush: 'sync' });

systemTheme.addEventListener('change', ({ matches }) => {
    if (!preference) theme.value = matches ? 'dark' : 'light';
});

export function toggleTheme() {
    preference = theme.value === 'dark' ? 'light' : 'dark';
    theme.value = preference;
    try {
        window.localStorage.setItem(storageKey, preference);
    } catch {
        // Keep the selected theme for this page when storage is unavailable.
    }
}
