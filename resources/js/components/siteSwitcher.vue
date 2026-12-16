<template>
    <div v-if="sites.length > 1" class="pm-site-switch" :class="'is-' + workspace" title="Website you are working on">
        <i :class="workspace === 'matrimony' ? 'fa-solid fa-ring' : 'fa-solid fa-paw'" aria-hidden="true"></i>
        <label class="visually-hidden" for="pm-site-select">Website</label>
        <select id="pm-site-select" :value="workspace" class="form-select form-select-sm" @change="change($event.target.value)">
            <option v-for="s in sites" :key="s.key" :value="s.key">{{ s.label }}{{ otherCount(s.key) ? ` (${otherCount(s.key)})` : '' }}</option>
        </select>
    </div>
</template>

<script>
/*
 * Workspace switcher. The admin works on one website at a time: the sidebar shows that website's menus,
 * shared screens (Website content, General settings) show its data, and requests carry it in the X-Site
 * header (app/Core/Sites/Middleware/SetSite). Opening a link of the other website switches automatically.
 */
export const SITES = [
    { key: 'pet', label: 'Pet Hub', menu: 'marketplace', home: '/admin/dashboard' },
    { key: 'matrimony', label: 'Matrimonial', menu: 'matrimony', home: '/admin/matrimony/dashboard' },
];

/** The website a screen belongs to, or null for shared and global screens. */
export function routeSite(route) {
    const path = (route && route.path) || '';
    if (path.startsWith('/admin/matrimony')) return 'matrimony';
    if (path.startsWith('/admin/pet-mart') || path.startsWith('/admin/dashboard')) return 'pet';
    return null;
}

/** Called before every navigation: follow the link's website, then send the workspace with requests. */
export function syncWorkspace(store, axios, route) {
    const site = routeSite(route);
    if (site && site !== store.state.workspace) store.commit('workspace', site);
    axios.defaults.headers.common['X-Site'] = store.state.workspace;
}

export default {
    name: "siteSwitcher",
    data() {
        return { badges: {} };
    },
    computed: {
        workspace() {
            return this.$store.state.workspace;
        },
        /** Websites this admin can open (by their menu group). Super admins see all. */
        sites() {
            const names = ((this.Config && this.Config.menus) || []).map((m) => m.name);
            return SITES.filter((s) => names.includes(s.menu));
        },
    },
    watch: {
        /** An admin without the remembered website (e.g. Matrimonial-only staff) is moved to one they may use. */
        sites: {
            immediate: true,
            handler(list) {
                if (!list.length || list.some((s) => s.key === this.workspace)) return;
                this.$store.commit('workspace', list[0].key);
                this.axios.defaults.headers.common['X-Site'] = list[0].key;
                if (routeSite(this.$route) !== list[0].key) this.$router.push(list[0].home).catch(() => {});
            },
        },
    },
    mounted() {
        this.$root.$on('admin:badges', this.setBadges);
    },
    beforeDestroy() {
        this.$root.$off('admin:badges', this.setBadges);
    },
    methods: {
        setBadges(b) {
            this.badges = b || {};
        },
        /** Work waiting on the website you are NOT on, shown in its option. */
        otherCount(key) {
            if (key === this.workspace) return 0;
            const b = this.badges;
            if (key === 'matrimony') return Object.keys(b).filter((k) => k.startsWith('matrimony_')).reduce((n, k) => n + b[k], 0);
            return (b.moderation || 0) + (b.report || 0);
        },
        change(site) {
            if (site === this.workspace) return;
            this.$store.commit('workspace', site);
            this.axios.defaults.headers.common['X-Site'] = site;
            const target = SITES.find((s) => s.key === site);

            // On a screen of the other website, go to this website's dashboard.
            const current = routeSite(this.$route);
            if (current && current !== site) {
                this.$router.push(target.home).catch(() => {});
            } else {
                // Shared or global screen: reload what is on screen for the new website.
                window.dispatchEvent(new CustomEvent('pm:site-changed', { detail: site }));
                if (this.$route.name !== 'general_setting' && this.$route.meta && this.$route.meta.dataUrl) this.getDataList(1);
            }
            this.$root.$emit('notifications:refresh');
            this.$toastr('info', `You are now working on ${target.label}.`, 'Website');
        },
    },
}
</script>
