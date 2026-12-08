<script setup>
const { workspaceShops, logoutUrl, csrfToken } = document.getElementById('app').dataset;
const shops = JSON.parse(workspaceShops || '[]');
</script>

<template>
    <main class="ma-main shop-workspace">
        <header class="ma-page-heading">
            <h1>Your shops</h1>
        </header>

        <dl class="ma-account-details">
            <div v-for="shop in shops" :key="shop.id">
                <dt>{{ shop.name }}</dt>
                <dd>{{ shop.role === 'owner' ? 'Shop owner' : 'Barber' }}</dd>
            </div>
        </dl>

        <form method="POST" :action="logoutUrl">
            <input type="hidden" name="_token" :value="csrfToken">
            <button type="submit" class="ma-primary-button">Log out</button>
        </form>
    </main>
</template>

<style scoped>
.shop-workspace {
    color: var(--ma-ink);
    font-family: var(--ma-font);
}

form {
    margin-top: 1rem;
}
</style>