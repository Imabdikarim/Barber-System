import Login from "../views/auth/Login.vue";
import AdminLayout from "../Layout/AdminLayout.vue";
import Dashboard from "../views/Dashboard.vue";
import PlannedSection from "../views/PlannedSection.vue";
import { adminSections } from "../helpers/adminSections.js";
import Account from "../views/Account.vue";
import ShopWorkspace from "../views/ShopWorkspace.vue";

export default [
    { path: "/", redirect: { name: "admin.dashboard" } },
    {
        path: "/login",
        name: "login",
        component: Login,
        meta: { title: "Sign in" },
    },
    {
        path: "/workspace",
        name: "shop.workspace",
        component: ShopWorkspace,
        meta: { title: "Shop workspace" },
    },
    {
        path: "/admin",
        component: AdminLayout,
        meta: { requiresAdmin: true },
        children: [
            {
                path: "",
                name: "admin.dashboard",
                component: Dashboard,
                meta: { title: "Overview" },
            },
            ...adminSections.map((section) => ({
                path: section.path,
                name: section.name,
                component: PlannedSection,
                props: { section },
                meta: { title: section.label },
            })),
            {
                path: "account",
                name: "admin.account",
                component: Account,
                meta: { title: "My account" },
            },
        ],
    },
];