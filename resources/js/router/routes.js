import Login from '../views/auth/Login.vue';
import AdminLayout from '../Layout/AdminLayout.vue';
import Dashboard from '../views/Dashboard.vue';
import Shops from '../views/Shops.vue';
import Users from '../views/Users.vue';
import Payments from '../views/Payments.vue';
import AccessHistory from '../views/AccessHistory.vue';
import Account from '../views/Account.vue';
import { adminSections } from '../helpers/adminSections.js';

const sectionViews = {
    shops: Shops,
    users: Users,
    payments: Payments,
    'access-history': AccessHistory,
};

export default [
    { path: '/', redirect: { name: 'admin.dashboard' } },
    { path: '/login', name: 'login', component: Login, meta: { title: 'Sign in' } },
    {
        path: '/admin',
        component: AdminLayout,
        meta: { requiresAdmin: true },
        children: [
            {
                path: '',
                name: 'admin.dashboard',
                component: Dashboard,
                meta: { title: 'Overview' },
            },
            ...adminSections.map(({ path, name, label }) => ({
                path,
                name,
                component: sectionViews[path],
                meta: { title: label },
            })),
            {
                path: 'account',
                name: 'admin.account',
                component: Account,
                meta: { title: 'My account' },
            },
            { path: ':pathMatch(.*)*', redirect: { name: 'admin.dashboard' } },
        ],
    },
];