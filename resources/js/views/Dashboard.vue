<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { RouterLink } from "vue-router";
import AdminIcon from "../components/AdminIcon.vue";

const overview = ref(null);
const error = ref("");
const loading = ref(false);

const dayLabel = new Intl.DateTimeFormat("en", {
    weekday: "short",
    timeZone: "UTC",
});

const fullDate = new Intl.DateTimeFormat("en", {
    dateStyle: "medium",
    timeZone: "UTC",
});

const timeLabel = new Intl.DateTimeFormat("en", {
    hour: "numeric",
    minute: "2-digit",
    second: "2-digit",
});

const number = new Intl.NumberFormat("en");

const metrics = [
    { key: "shops", label: "Total shops", icon: "shop", route: "admin.shops" },
    {
        key: "active_shops",
        label: "Active shops",
        icon: "lock",
        route: "admin.shops",
    },
    { key: "users", label: "Total users", icon: "users", route: "admin.users" },
    {
        key: "owners",
        label: "Shop owners",
        icon: "users",
        route: "admin.users",
    },
];

const activityMaximum = computed(() =>
    Math.max(
        0,
        ...(overview.value?.activity ?? []).flatMap(({ users, shops }) => [
            users,
            shops,
        ]),
    ),
);

const chartMax = computed(() =>
    Math.max(4, Math.ceil(activityMaximum.value / 4) * 4),
);
const ticks = computed(() =>
    [4, 3, 2, 1, 0].map((value) => (value * chartMax.value) / 4),
);

const disabledShops = computed(
    () =>
        (overview.value?.totals.shops ?? 0) -
        (overview.value?.totals.active_shops ?? 0),
);

const activeShare = computed(() =>
    overview.value?.totals.shops
        ? Math.round(
              (overview.value.totals.active_shops /
                  overview.value.totals.shops) *
                  100,
          )
        : 0,
);

let timer;
let request;

async function load() {
    if (request) return;

    const controller = new AbortController();
    request = controller;
    loading.value = true;
    error.value = "";

    try {
        const response = await fetch("/admin/data/overview", {
            headers: { Accept: "application/json" },
            cache: "no-store",
            signal: controller.signal,
        });

        const payload = await response.json().catch(() => null);

        if (!response.ok || !payload) {
            throw new Error(payload?.message || "Could not load the overview.");
        }

        overview.value = payload;
    } catch (failure) {
        if (!controller.signal.aborted) error.value = failure.message;
    } finally {
        request = null;
        loading.value = false;
    }
}

function refreshWhenVisible() {
    if (!document.hidden) load();
}

function dateOnly(value) {
    return new Date(value + "T00:00:00Z");
}

onMounted(() => {
    load();
    timer = window.setInterval(refreshWhenVisible, 30_000);
    document.addEventListener("visibilitychange", refreshWhenVisible);
});

onUnmounted(() => {
    window.clearInterval(timer);
    document.removeEventListener("visibilitychange", refreshWhenVisible);
    request?.abort();
});
</script>

<template>
    <section
        class="overview"
        aria-labelledby="overview-title"
        :aria-busy="loading"
    >
        <header class="overview-header">
            <div>
                <h1 id="overview-title">Overview</h1>
                <p v-if="overview">
                    Updated
                    {{ timeLabel.format(new Date(overview.updated_at)) }}
                </p>
            </div>

            <button
                class="overview-refresh"
                type="button"
                :disabled="loading"
                @click="load"
            >
                {{ loading ? "Refreshing…" : "Refresh" }}
            </button>
        </header>

        <p v-if="error" class="ma-form-error" role="alert">{{ error }}</p>
        <p v-else-if="!overview" role="status">Loading overview…</p>

        <template v-if="overview">
            <div class="overview-metrics">
                <RouterLink
                    v-for="metric in metrics"
                    :key="metric.key"
                    :to="{ name: metric.route }"
                    class="overview-card metric"
                >
                    <div class="metric-top">
                        <span class="metric-icon">
                            <AdminIcon :name="metric.icon" :size="18" />
                        </span>
                        <AdminIcon name="arrow" :size="17" />
                    </div>
                    <span class="metric-label">{{ metric.label }}</span>
                    <strong>{{
                        number.format(overview.totals[metric.key])
                    }}</strong>
                </RouterLink>
            </div>

            <div class="overview-charts">
                <section
                    class="overview-card overview-panel"
                    aria-labelledby="activity-title"
                >
                    <div class="panel-heading">
                        <div>
                            <h2 id="activity-title">New shops and users</h2>
                            <p>Last 7 days · UTC</p>
                        </div>

                        <ul class="chart-legend">
                            <li>
                                <span class="legend-dot users-color"></span>
                                Users
                            </li>
                            <li>
                                <span class="legend-dot shops-color"></span>
                                Shops
                            </li>
                        </ul>
                    </div>

                    <div class="trend">
                        <ol class="trend-ticks" aria-hidden="true">
                            <li v-for="tick in ticks" :key="tick">
                                {{ tick }}
                            </li>
                        </ol>

                        <ol class="trend-days">
                            <li
                                v-for="point in overview.activity"
                                :key="point.date"
                                :title="
                                    fullDate.format(dateOnly(point.date)) +
                                    ' · ' +
                                    point.users +
                                    ' users · ' +
                                    point.shops +
                                    ' shops'
                                "
                            >
                                <div class="trend-bars" aria-hidden="true">
                                    <span
                                        class="trend-bar users-color"
                                        :style="{
                                            height:
                                                (point.users / chartMax) * 100 +
                                                '%',
                                        }"
                                    ></span>
                                    <span
                                        class="trend-bar shops-color"
                                        :style="{
                                            height:
                                                (point.shops / chartMax) * 100 +
                                                '%',
                                        }"
                                    ></span>
                                </div>

                                <span aria-hidden="true">{{
                                    dayLabel.format(dateOnly(point.date))
                                }}</span>
                                <span class="visually-hidden">
                                    {{ fullDate.format(dateOnly(point.date)) }},
                                    {{ point.users }} users and
                                    {{ point.shops }} shops
                                </span>
                            </li>
                        </ol>
                    </div>
                </section>

                <section
                    class="overview-card overview-panel"
                    aria-labelledby="shop-status-title"
                >
                    <div class="panel-heading">
                        <div>
                            <h2 id="shop-status-title">Shop status</h2>
                            <p>Current access</p>
                        </div>
                    </div>

                    <div
                        class="status-ring"
                        :style="{ '--active-share': activeShare + '%' }"
                    >
                        <div class="status-ring-inner">
                            <strong>{{
                                number.format(overview.totals.shops)
                            }}</strong>
                            <span>Total shops</span>
                        </div>
                    </div>

                    <dl class="status-legend">
                        <div>
                            <dt>
                                <span class="legend-dot users-color"></span>
                                Active
                            </dt>
                            <dd>
                                {{
                                    number.format(overview.totals.active_shops)
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt>
                                <span class="legend-dot disabled-color"></span>
                                Disabled
                            </dt>
                            <dd>{{ number.format(disabledShops) }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <section
                class="overview-card overview-panel"
                aria-labelledby="recent-title"
            >
                <div class="panel-heading">
                    <h2 id="recent-title">Recent shops</h2>

                    <RouterLink
                        :to="{ name: 'admin.shops' }"
                        class="overview-link"
                    >
                        View all shops <AdminIcon name="arrow" :size="16" />
                    </RouterLink>
                </div>

                <div v-if="overview.recent_shops.length" class="recent-table">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Shop</th>
                                <th scope="col">Status</th>
                                <th scope="col">Members</th>
                                <th scope="col">Created (UTC)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="shop in overview.recent_shops"
                                :key="shop.id"
                            >
                                <th scope="row">
                                    {{ shop.name }}
                                    <small>{{ shop.slug }}</small>
                                </th>
                                <td>
                                    <span
                                        class="overview-status"
                                        :class="{
                                            'overview-status--active':
                                                shop.is_active,
                                        }"
                                    >
                                        {{
                                            shop.is_active
                                                ? "Active"
                                                : "Disabled"
                                        }}
                                    </span>
                                </td>
                                <td>{{ number.format(shop.members_count) }}</td>
                                <td>
                                    {{
                                        shop.created_at
                                            ? fullDate.format(
                                                  new Date(shop.created_at),
                                              )
                                            : "—"
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p v-else class="overview-empty">No shops yet.</p>
            </section>
        </template>
    </section>
</template>

<style scoped>
.overview {
    display: grid;
    gap: 1.25rem;
}

.overview-header,
.panel-heading,
.metric-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}

.overview-header h1 {
    margin: 0;
    font-size: clamp(1.9rem, 4vw, 2.75rem);
    line-height: 1.1;
    letter-spacing: -0.05em;
}

.overview-header p,
.panel-heading p {
    margin: 0.25rem 0 0;
    color: var(--ma-muted);
    font-size: 0.82rem;
}

.overview-refresh,
.overview-card {
    border: 1px solid var(--ma-line);
    background: var(--ma-surface);
    color: var(--ma-ink);
}

.overview-refresh {
    border-radius: 9px;
    min-height: 40px;
    padding: 0.45rem 0.9rem;
    font-weight: 650;
    cursor: pointer;
}

.overview-refresh:disabled {
    opacity: 0.65;
    cursor: wait;
}
.overview-card {
    min-width: 0;
    border-radius: 15px;
}
.overview-metrics,
.overview-charts {
    display: grid;
    gap: 0.9rem;
}
.overview-metrics {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}
.overview-charts {
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
}
.metric {
    display: grid;
    gap: 0.35rem;
    padding: 0.95rem 1rem;
    text-decoration: none;
}
.metric:hover,
.overview-refresh:hover {
    border-color: var(--ma-focus);
}
.metric-top {
    color: var(--ma-muted);
    margin-bottom: 0.3rem;
}

.metric-icon {
    display: grid;
    place-items: center;
    width: 2.25rem;
    height: 2.25rem;
    border-radius: 9px;
    background: var(--ma-purple-soft);
    color: var(--ma-accent-text);
}

.metric-label {
    color: var(--ma-muted);
    font-size: 0.84rem;
}
.metric strong {
    font-size: clamp(1.55rem, 3vw, 2.1rem);
    line-height: 1;
    letter-spacing: -0.035em;
}
.overview-panel {
    padding: 1rem;
}
.panel-heading {
    align-items: flex-start;
    flex-wrap: wrap;
}
.panel-heading h2 {
    margin: 0;
    font-size: 1rem;
    font-weight: 750;
}

.chart-legend,
.trend-ticks,
.trend-days {
    margin: 0;
    padding: 0;
    list-style: none;
}
.chart-legend {
    display: flex;
    gap: 0.65rem;
    color: var(--ma-muted);
    font-size: 0.75rem;
}
.chart-legend li,
.status-legend dt,
.overview-link {
    display: flex;
    align-items: center;
    gap: 0.4rem;
}
.legend-dot {
    display: inline-block;
    width: 0.65rem;
    height: 0.65rem;
    border-radius: 50%;
}
.users-color {
    background: var(--ma-purple);
}
.shops-color {
    background: #a78bfa;
}
.disabled-color {
    background: var(--ma-field-border);
}

.trend {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: 0.45rem;
    margin-top: 1.45rem;
}
.trend-ticks {
    height: 10rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    text-align: right;
}
.trend-ticks,
.trend-days {
    color: var(--ma-muted);
    font-size: 0.7rem;
    font-variant-numeric: tabular-nums;
}
.trend-days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    text-align: center;
}
.trend-days > li {
    min-width: 0;
}

.trend-bars {
    display: flex;
    align-items: end;
    justify-content: center;
    gap: 8%;
    height: 10rem;
    margin-bottom: 0.3rem;
    border-bottom: 1px solid var(--ma-line);
    background: repeating-linear-gradient(
        to top,
        transparent 0 calc(25% - 1px),
        var(--ma-line) calc(25% - 1px) 25%
    );
}

.trend-bar {
    width: 25%;
    max-width: 1.3rem;
    border-radius: 4px 4px 0 0;
}

.status-ring {
    display: grid;
    place-items: center;
    width: 9rem;
    aspect-ratio: 1;
    margin: 1rem auto;
    border-radius: 50%;
    background: conic-gradient(
        var(--ma-purple) 0 var(--active-share),
        var(--ma-field-border) var(--active-share) 100%
    );
}

.status-ring-inner {
    display: grid;
    align-content: center;
    text-align: center;
    width: 76%;
    aspect-ratio: 1;
    border-radius: 50%;
    background: var(--ma-surface);
}

.status-ring-inner strong {
    font-size: 1.75rem;
    line-height: 1.15;
}
.status-ring-inner span,
.overview-empty {
    color: var(--ma-muted);
    font-size: 0.8rem;
}
.status-legend {
    display: grid;
    gap: 0.3rem;
    margin: 0.5rem 0 0;
    font-size: 0.83rem;
}
.status-legend div {
    display: flex;
    justify-content: space-between;
}
.status-legend dd {
    margin: 0;
    font-weight: 700;
}
.overview-link {
    color: var(--ma-accent-text);
    text-decoration: none;
    font-size: 0.82rem;
    font-weight: 700;
}
.overview-link:hover {
    text-decoration: underline;
}
.recent-table {
    margin-top: 0.65rem;
    overflow-x: auto;
}
.recent-table table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    white-space: nowrap;
    font-size: 0.85rem;
}
.recent-table th,
.recent-table td {
    padding: 0.55rem 0.75rem 0.55rem 0;
    border-bottom: 1px solid var(--ma-line);
}
.recent-table thead,
.recent-table td,
.recent-table small {
    color: var(--ma-muted);
}
.recent-table tbody tr:last-child > * {
    border-bottom: 0;
}
.recent-table small {
    display: block;
    font-weight: 400;
}
.overview-status {
    display: inline-block;
    padding: 0.15rem 0.55rem;
    border-radius: 999px;
    background: var(--ma-canvas);
}
.overview-status--active {
    background: var(--ma-purple-soft);
    color: var(--ma-accent-text);
}

.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
}

@media (max-width: 850px) {
    .overview-charts {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 560px) {
    .overview-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
