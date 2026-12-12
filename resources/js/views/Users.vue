<script setup>
import { onMounted, ref } from 'vue';

const users = ref([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(false);
const error = ref('');

async function loadUsers(nextPage = 1) {
    loading.value = true;
    error.value = '';

    try {
        const response = await fetch('/admin/data/users?page=' + nextPage, {
            headers: { Accept: 'application/json' },
        });
        const result = await response.json().catch(() => null);

        if (!response.ok || !result) {
            throw new Error(result?.message || 'Could not load users.');
        }

        users.value = result.data;
        page.value = result.current_page;
        lastPage.value = result.last_page;
    } catch (failure) {
        error.value = failure.message;
    } finally {
        loading.value = false;
    }
}

onMounted(() => loadUsers());
</script>

<template>
    <section aria-labelledby="users-title" :aria-busy="loading">
        <header class="ma-page-heading">
            <h1 id="users-title">Users</h1>
        </header>

        <p v-if="error" role="alert">
            {{ error }}
            <button class="ma-primary-button" type="button" @click="loadUsers(page)">Retry</button>
        </p>
        <p v-else-if="loading" role="status">Loading users…</p>
        <p v-else-if="!users.length">No users found.</p>

        <div v-if="users.length" class="users-panel">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Platform access</th>
                        <th scope="col">Shop memberships</th>
                    </tr>
                </thead>

                <tbody>
                    <tr v-for="user in users" :key="user.id">
                        <th scope="row">{{ user.name }}</th>
                        <td>{{ user.email }}</td>
                        <td>{{ user.is_admin ? 'Platform admin' : '—' }}</td>
                        <td>
                            <ul v-if="user.shops.length">
                                <li v-for="shop in user.shops" :key="shop.id">
                                    {{ shop.name }} · {{ shop.role === 'owner' ? 'Owner' : 'Barber' }}
                                </li>
                            </ul>
                            <span v-else>—</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="lastPage > 1" class="users-pages" aria-label="Users pagination">
            <button class="ma-primary-button" type="button" :disabled="loading || page === 1" @click="loadUsers(page - 1)">
                Previous
            </button>
            <span>Page {{ page }} of {{ lastPage }}</span>
            <button class="ma-primary-button" type="button" :disabled="loading || page >= lastPage" @click="loadUsers(page + 1)">
                Next
            </button>
        </nav>
    </section>
</template>

<style scoped>
.users-panel {
    overflow-x: auto;
    border: 1px solid var(--ma-line);
    border-radius: 14px;
    background: var(--ma-surface);
}

table { width: 100%; border-collapse: collapse; text-align: left; }
th, td { padding: .85rem 1rem; border-bottom: 1px solid var(--ma-line); }
thead, td { color: var(--ma-muted); }
tbody tr:last-child > * { border-bottom: 0; }
ul { margin: 0; padding: 0; list-style: none; }
.users-pages { display: flex; justify-content: space-between; align-items: center; gap: .5rem; margin-top: 1rem; }
button:disabled { opacity: .55; cursor: not-allowed; }
</style>