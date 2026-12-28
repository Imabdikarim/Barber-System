<script setup>
import { onMounted, ref } from 'vue';

const endpoint = '/admin/data/shops';
const { csrfToken } = document.getElementById('app').dataset;

const shops = ref([]);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(false);
const saving = ref(false);
const listError = ref('');
const formError = ref('');
const notice = ref('');
const dialog = ref(null);
const name = ref('');
const slug = ref('');
const inviteShop = ref(null);
const inviteEmail = ref('');
const invitePhone = ref('');
const inviteUrl = ref('');
const whatsappUrl = ref('');
const copyNotice = ref('');
const date = new Intl.DateTimeFormat('en', { dateStyle: 'medium' });

async function readResponse(response) {
    const body = await response.json().catch(() => null);

    if (!response.ok || !body) {
        const firstError = Object.values(body?.errors ?? {})[0]?.[0];
        throw new Error(firstError || body?.message || 'Request failed. Please try again.');
    }

    return body;
}

async function loadShops(nextPage = 1) {
    loading.value = true;
    listError.value = '';

    try {
        const response = await fetch(endpoint + '?page=' + nextPage, {
            headers: { Accept: 'application/json' },
        });
        const result = await readResponse(response);
        shops.value = result.data;
        page.value = result.current_page;
        lastPage.value = result.last_page;
    } catch (error) {
        listError.value = error.message;
    } finally {
        loading.value = false;
    }
}

function resetInvite() {
    invitePhone.value = '';
    inviteUrl.value = '';
    whatsappUrl.value = '';
    copyNotice.value = '';
}

async function copyInvite() {
    try {
        await navigator.clipboard.writeText(inviteUrl.value);
        copyNotice.value = 'Invitation link copied.';
    } catch {
        copyNotice.value = 'Please select and copy the link manually.';
    }
}

function openAddShop() {
    resetInvite();
    inviteShop.value = null;
    name.value = '';
    slug.value = '';
    formError.value = '';
    notice.value = '';
    dialog.value.showModal();
}

function openInvite(shop) {
    resetInvite();
    inviteShop.value = shop;
    inviteEmail.value = shop.owner_invitation?.email || '';
    formError.value = '';
    notice.value = '';
    dialog.value.showModal();
}

async function save() {
    if (saving.value || inviteUrl.value) return;
    saving.value = true;
    formError.value = '';

    const shop = inviteShop.value;
    const url = shop ? endpoint + '/' + shop.id + '/owner-invitations' : endpoint;
    const payload = shop
        ? { email: inviteEmail.value, phone: invitePhone.value }
        : { name: name.value, slug: slug.value || null };

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });

        const result = await readResponse(response);
        if (shop) {
            if (!result.invite_url || !result.whatsapp_url) {
                throw new Error('The server did not return the invitation links.');
            }
            inviteUrl.value = result.invite_url;
            whatsappUrl.value = result.whatsapp_url;
            notice.value = result.message;
        } else {
            dialog.value.close();
            notice.value = result.data.name + ' was added.';
        }
        await loadShops(shop ? page.value : 1);
    } catch (error) {
        formError.value = error.message;
    } finally {
        saving.value = false;
    }
}

onMounted(() => loadShops());
</script>

<template>
    <Teleport defer to="#admin-page-actions">
        <button class="ma-primary-button" type="button" @click="openAddShop">
            Add shop
        </button>
    </Teleport>

    <section aria-labelledby="shops-title">
        <header class="ma-page-heading">
            <h1 id="shops-title">Shops</h1>
        </header>

        <p v-if="notice" class="shop-message" role="status">{{ notice }}</p>

        <div class="shop-panel" :aria-busy="loading">
            <p v-if="listError" class="shop-message" role="alert">
                {{ listError }}
                <button class="shop-button" type="button" @click="loadShops(page)">Retry</button>
            </p>
            <p v-else-if="loading" class="shop-message" role="status">Loading shops…</p>

            <div v-if="shops.length" class="shop-table-scroll">
                <table class="shop-table">
                    <thead>
                        <tr>
                            <th scope="col">Shop name</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Status</th>
                            <th scope="col">Members</th>
                            <th scope="col">Created</th>
                            <th scope="col">Owner</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="shop in shops" :key="shop.id">
                            <th scope="row">{{ shop.name }}</th>
                            <td>{{ shop.slug }}</td>
                            <td>
                                <span class="shop-status" :class="{ 'shop-status--active': shop.is_active }">
                                    {{ shop.is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td>{{ shop.members_count }}</td>
                            <td>{{ shop.created_at ? date.format(new Date(shop.created_at)) : '—' }}</td>
                            <td>
                                <template v-if="shop.owner_invitation">
                                    <strong>{{ shop.owner_invitation.status }}</strong>
                                    <div>{{ shop.owner_invitation.email }}</div>
                                </template>
                                <span v-else>{{ shop.has_owner ? 'Assigned' : 'No owner' }}</span>
                            </td>
                            <td>
                                <button
                                    v-if="shop.is_active && !shop.has_owner"
                                    class="shop-button"
                                    type="button"
                                    @click="openInvite(shop)"
                                >
                                    {{ shop.owner_invitation ? 'Renew invite' : 'Invite owner' }}
                                </button>
                                <span v-else>—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p v-else-if="!loading && !listError" class="shop-message">
                No shops yet. Use Add shop to create one.
            </p>

            <nav v-if="lastPage > 1" class="shop-actions shop-pagination" aria-label="Shops pagination">
                <button class="shop-button" type="button" :disabled="loading || page === 1" @click="loadShops(page - 1)">
                    Previous
                </button>
                <span>Page {{ page }} of {{ lastPage }}</span>
                <button class="shop-button" type="button" :disabled="loading || page >= lastPage" @click="loadShops(page + 1)">
                    Next
                </button>
            </nav>
        </div>

        <dialog ref="dialog" class="shop-dialog" aria-labelledby="add-shop-title" @cancel="saving && $event.preventDefault()">
            <form class="shop-form" @submit.prevent="save">
                <h2 id="add-shop-title">{{ inviteShop ? 'Invite owner' : 'Add shop' }}</h2>

                <template v-if="inviteShop && inviteUrl">
                    <div>{{ inviteShop.name }}</div>
                    <p class="invite-help">Invitation created. Share this private link with the owner within 48 hours.</p>
                    <label class="ma-field">
                        <span>Invitation link</span>
                        <input :value="inviteUrl" readonly @focus="$event.target.select()">
                    </label>
                    <div class="shop-actions invite-share">
                        <a :href="whatsappUrl" target="_blank" rel="noopener noreferrer" class="whatsapp-button">
                            Send via WhatsApp
                        </a>
                        <button class="shop-button" type="button" @click="copyInvite">Copy Invite Link</button>
                    </div>
                    <p v-if="copyNotice" class="invite-help" role="status">{{ copyNotice }}</p>
                </template>

                <template v-else-if="inviteShop">
                    <div>{{ inviteShop.name }}</div>
                    <label class="ma-field">
                        <span>Owner email</span>
                        <input v-model.trim="inviteEmail" type="email" maxlength="255" required autofocus :disabled="saving">
                    </label>
                    <label class="ma-field">
                        <span>WhatsApp number</span>
                        <input v-model.trim="invitePhone" type="tel" maxlength="16"
                            pattern="[+]?[1-9][0-9]{7,14}" placeholder="+25261XXXXXXX"
                            required :disabled="saving">
                    </label>
                    <p class="invite-help">Include the country code, without spaces or dashes. The invitation expires after 48 hours.</p>
                    <p v-if="inviteShop.owner_invitation" class="invite-help">Creating a new invitation replaces the previous link.</p>
                </template>

                <template v-else>
                    <label class="ma-field">
                        <span>Shop name</span>
                        <input v-model.trim="name" maxlength="120" required autofocus>
                    </label>

                    <label class="ma-field">
                        <span>Slug (optional)</span>
                        <input v-model.trim="slug" maxlength="120" placeholder="Generated from the shop name">
                    </label>
                </template>

                <p v-if="formError" class="ma-form-error" role="alert">{{ formError }}</p>

                <div class="shop-actions">
                    <button class="shop-button" type="button" :disabled="saving" @click="dialog.close()">
                        {{ inviteUrl ? 'Done' : 'Cancel' }}
                    </button>
                    <button v-if="!inviteUrl" class="ma-primary-button" type="submit" :disabled="saving">
                        {{ saving ? 'Saving…' : inviteShop ? 'Generate invite' : 'Create shop' }}
                    </button>
                </div>
            </form>
        </dialog>
    </section>
</template>

<style scoped>
.shop-panel,
.shop-dialog {
    border: 1px solid var(--ma-line);
    border-radius: 14px;
    background: var(--ma-surface);
    color: var(--ma-ink);
}

.shop-table-scroll { overflow-x: auto; }
.shop-table { width: 100%; border-collapse: collapse; text-align: left; }
.shop-table th,
.shop-table td { padding: .85rem 1rem; border-bottom: 1px solid var(--ma-line); }
.shop-table thead { color: var(--ma-muted); font-size: .85rem; }
.shop-table tbody tr:last-child > * { border-bottom: 0; }
.shop-table tbody td { color: var(--ma-muted); }
.shop-table td:last-child { white-space: nowrap; }

.shop-status {
    display: inline-block;
    padding: .2rem .6rem;
    border-radius: 999px;
    background: var(--ma-canvas);
    font-size: .8rem;
}

.shop-status--active { background: var(--ma-purple-soft); color: var(--ma-accent-text); }
.shop-message { margin: 0; padding: .9rem 1rem; color: var(--ma-muted); }
.shop-dialog { width: min(30rem, calc(100vw - 2rem)); padding: 0; }
.shop-dialog::backdrop { background: var(--ma-backdrop); }
.shop-form { display: grid; gap: 1rem; padding: 1.25rem; }
.shop-form h2 { margin: 0; font-size: 1.25rem; }
.shop-actions { display: flex; align-items: center; justify-content: flex-end; gap: .6rem; }
.shop-pagination { justify-content: space-between; padding: .75rem 1rem; border-top: 1px solid var(--ma-line); }

.shop-button {
    min-height: 40px;
    padding: .35rem .7rem;
    border: 1px solid var(--ma-line);
    border-radius: 8px;
    background: var(--ma-surface);
    color: var(--ma-ink);
    cursor: pointer;
}

.invite-help { margin: 0; font-size: .85rem; color: var(--ma-muted); overflow-wrap: anywhere; }
.invite-share { flex-wrap: wrap; justify-content: flex-start; }
.whatsapp-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: .35rem .7rem;
    border-radius: 8px;
    background: #08783e;
    color: #fff;
    text-decoration: none;
    font-weight: 600;
}
.whatsapp-button:hover { background: #066331; }

button:disabled { opacity: .55; cursor: not-allowed; }
</style>