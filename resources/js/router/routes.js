import Login from '../views/auth/Login.vue';
import AdminLayout from '../Layout/AdminLayout.vue';
import Dashboard from '../views/Dashboard.vue'; 
import Account from '../views/Account.vue';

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
            {
                path: 'account',
                name: 'admin.account',
                component: Account,
                meta: { title: 'My account' },
            },
        ],
    },
];
