<template>
    <div class="pm-notify" ref="root">
        <button
            type="button"
            class="pm-icon-btn"
            :class="{ 'is-open': open }"
            :aria-expanded="open ? 'true' : 'false'"
            aria-haspopup="true"
            :aria-label="unread ? `Notifications, ${unread} unread` : 'Notifications'"
            title="Notifications"
            @click="toggle"
        >
            <i class="fa-regular fa-bell" :class="{ 'pm-ring': ringing }"></i>
            <span v-if="unread" class="pm-notify-badge">{{ unread > 99 ? '99+' : unread }}</span>
        </button>

        <transition name="pm-pop">
            <section v-if="open" class="pm-notify-panel" role="dialog" aria-label="Notifications">
                <header class="pm-notify-head">
                    <div>
                        <h3>Notifications</h3>
                        <p>{{ unread ? `${unread} unread` : 'You’re all caught up' }}</p>
                    </div>
                    <button type="button" class="pm-notify-link" :disabled="!unread || busy" @click="markAll">
                        <i class="fa-solid fa-check-double"></i> Mark all read
                    </button>
                </header>

                <div class="pm-notify-tabs" role="tablist" aria-label="Read state">
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        role="tab"
                        :aria-selected="filter === tab.value ? 'true' : 'false'"
                        :class="{ 'is-active': filter === tab.value }"
                        @click="setFilter(tab.value)"
                    >
                        {{ tab.label }}<span v-if="tab.value === 'unread' && unread" class="pm-count">{{ unread }}</span>
                    </button>
                </div>
                <div class="pm-notify-sites" role="tablist" aria-label="Website">
                    <button
                        v-for="s in siteTabs"
                        :key="s.value"
                        type="button"
                        role="tab"
                        :aria-selected="site === s.value ? 'true' : 'false'"
                        :class="['pm-site-chip', 'is-' + s.value, { 'is-active': site === s.value }]"
                        @click="setSite(s.value)"
                    >
                        <i v-if="s.icon" :class="s.icon"></i> {{ s.label }}
                        <span v-if="siteUnread(s.value)" class="pm-count">{{ siteUnread(s.value) }}</span>
                    </button>
                </div>

                <div class="pm-notify-body">
                    <template v-if="loading && !items.length">
                        <div v-for="n in 4" :key="n" class="pm-notify-skel">
                            <span></span>
                            <div><i></i><i></i></div>
                        </div>
                    </template>

                    <div v-else-if="!items.length" class="pm-notify-empty">
                        <span><i class="fa-regular fa-bell-slash"></i></span>
                        <strong>{{ filter === 'unread' ? 'No unread notifications' : 'No notifications yet' }}</strong>
                        <p>New listings, profiles, photos, NID checks, payments and reports appear here.</p>
                    </div>

                    <ul v-else class="pm-notify-list">
                        <li v-for="item in items" :key="item.id" :class="{ 'is-unread': !item.is_read }">
                            <button type="button" class="pm-notify-item" @click="openItem(item)">
                                <span class="pm-notify-thumb">
                                    <img v-if="item.image" :src="item.image" alt="" loading="lazy">
                                    <i v-else :class="kindOf(item).icon"></i>
                                    <em :class="siteOf(item).tone" :title="siteOf(item).label"><i :class="siteOf(item).icon"></i></em>
                                </span>
                                <span class="pm-notify-text">
                                    <span class="pm-notify-title">
                                        <strong>{{ item.title }}</strong>
                                        <span v-if="statusChip(item)" class="pm-notify-chip" :class="statusChip(item).tone">{{ statusChip(item).label }}</span>
                                    </span>
                                    <span class="pm-notify-msg">{{ item.message }}</span>
                                    <span class="pm-notify-meta">
                                        <span :class="['pm-site-tag', 'is-' + item.site]">{{ siteOf(item).label }}</span>
                                        <span v-for="(m, i) in (item.meta || [])" :key="i">{{ m }}</span>
                                    </span>
                                    <time :datetime="item.created_at" :title="dateTime(item.created_at)">{{ timeAgo(item.created_at) }}</time>
                                </span>
                            </button>
                            <div class="pm-notify-actions">
                                <button v-if="!item.is_read" type="button" title="Mark as read" aria-label="Mark as read" @click="markRead(item)">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <button type="button" title="Remove" aria-label="Remove notification" @click="remove(item)">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </li>
                    </ul>

                    <button v-if="hasMore" type="button" class="pm-notify-more" :disabled="loading" @click="load(page + 1)">
                        <i v-if="loading" class="fa-solid fa-circle-notch fa-spin"></i>
                        {{ loading ? 'Loading…' : 'Load older notifications' }}
                    </button>
                </div>

                <footer class="pm-notify-foot">
                    <router-link v-if="site !== 'matrimony'" to="/admin/pet-mart/moderation" @click.native="open = false">
                        <i class="fa-solid fa-paw"></i> Pet Hub queue
                    </router-link>
                    <router-link v-if="site !== 'pet'" to="/admin/matrimony/dashboard" @click.native="open = false">
                        <i class="fa-solid fa-ring"></i> Matrimony dashboard
                    </router-link>
                </footer>
            </section>
        </transition>
    </div>
</template>

<script>
const POLL_MS = 45000;
const BASE = 'api/v1/admin/notifications';
const SITE_KEY = 'pm_bell_site';

const SITES = {
    pet: { label: 'Pet Hub', icon: 'fa-solid fa-paw', tone: 'is-pet' },
    matrimony: { label: 'Matrimonial', icon: 'fa-solid fa-ring', tone: 'is-matrimony' },
};

// Icon shown when an alert has no image
const KINDS = {
    listing_submitted: 'fa-solid fa-plus',
    listing_resubmitted: 'fa-solid fa-pen',
    mat_profile_submitted: 'fa-solid fa-id-card',
    mat_revision_submitted: 'fa-solid fa-pen-to-square',
    mat_photo_submitted: 'fa-solid fa-image',
    mat_verification_submitted: 'fa-solid fa-user-check',
    mat_payment_submitted: 'fa-solid fa-money-check-dollar',
    mat_report_submitted: 'fa-solid fa-flag',
    mat_story_submitted: 'fa-solid fa-heart',
    mat_deletion_requested: 'fa-solid fa-user-xmark',
};

const STATUS = {
    pending: { label: 'Waiting', tone: 'is-warning' },
    active: { label: 'Approved', tone: 'is-success' },
    approved: { label: 'Approved', tone: 'is-success' },
    published: { label: 'Published', tone: 'is-success' },
    actioned: { label: 'Action taken', tone: 'is-success' },
    processed: { label: 'Done', tone: 'is-success' },
    reviewed: { label: 'Reviewed', tone: 'is-success' },
    rejected: { label: 'Rejected', tone: 'is-danger' },
    dismissed: { label: 'Dismissed', tone: 'is-neutral' },
    suspended: { label: 'Suspended', tone: 'is-danger' },
    sold: { label: 'Sold', tone: 'is-neutral' },
    expired: { label: 'Expired', tone: 'is-neutral' },
    deleted: { label: 'Deleted', tone: 'is-neutral' },
};

export default {
    name: 'notificationBell',
    data() {
        let site = 'all';
        try { site = localStorage.getItem(SITE_KEY) || 'all'; } catch (e) { /* storage blocked */ }
        return {
            open: false,
            filter: 'all',
            site,
            tabs: [{ value: 'all', label: 'All' }, { value: 'unread', label: 'Unread' }],
            siteTabs: [
                { value: 'all', label: 'All sites' },
                { value: 'pet', label: 'Pet Hub', icon: SITES.pet.icon },
                { value: 'matrimony', label: 'Matrimonial', icon: SITES.matrimony.icon },
            ],
            items: [],
            page: 1,
            lastPage: 1,
            unread: 0,
            unreadBySite: { pet: 0, matrimony: 0 },
            badges: null,
            loading: false,
            busy: false,
            ringing: false,
            timer: null,
            primed: false,
        };
    },
    computed: {
        hasMore() {
            return this.page < this.lastPage;
        },
    },
    mounted() {
        this.poll();
        this.timer = setInterval(this.poll, POLL_MS);
        document.addEventListener('click', this.onOutside, true);
        document.addEventListener('keydown', this.onKey);
        document.addEventListener('visibilitychange', this.onVisible);
        this.$root.$on('notifications:refresh', this.poll);
    },
    beforeDestroy() {
        this.$root.$off('notifications:refresh', this.poll);
        clearInterval(this.timer);
        document.removeEventListener('click', this.onOutside, true);
        document.removeEventListener('keydown', this.onKey);
        document.removeEventListener('visibilitychange', this.onVisible);
    },
    watch: {
        '$route.fullPath'() {
            this.open = false;
            this.poll();
        },
    },
    methods: {
        request(method, url, params = {}) {
            return this.axios({ method, url: this.urlGenerate(url), params }).then((res) => {
                const body = res.data || {};
                if (parseInt(body.status) !== 2000) throw new Error(body.message || 'Request failed');
                return body.result || {};
            });
        },
        applyCounts(res) {
            if (typeof res.unread_count === 'number') this.unread = res.unread_count;
            if (res.unread_by_site) this.unreadBySite = res.unread_by_site;
        },
        poll() {
            if (document.hidden) return;
            this.request('get', `${BASE}/summary`)
                .then((res) => {
                    const count = res.unread_count || 0;
                    if (this.primed && count > this.unread && res.latest) this.announce(res.latest);
                    this.applyCounts(res);
                    if (res.badges) this.updateBadges(res.badges);
                    this.primed = true;
                })
                .catch(() => {});
        },
        /** Sidebar badges, and a quiet reload of the list on screen when its queue changed. */
        updateBadges(badges) {
            const before = this.badges;
            this.badges = badges;
            this.$root.$emit('admin:badges', badges);
            if (!before) return;
            const key = this.currentMenuName();
            if (key && (before[key] || 0) !== (badges[key] || 0)) this.reloadCurrentList();
        },
        currentMenuName() {
            const path = this.$route.path.replace(/\/+$/, '');
            const menus = (this.Config && this.Config.menus) || [];
            const flat = [];
            menus.forEach((m) => { flat.push(m); (m.submenus || []).forEach((c) => flat.push(c)); });
            const hit = flat.find((m) => m.link && m.link.replace(/\/+$/, '') === path);
            return hit ? hit.name : null;
        },
        reloadCurrentList() {
            // Only list screens driven by the shared loader, and never under an open dialog.
            if (!this.$route.meta || !this.$route.meta.dataUrl || document.querySelector('.modal.show')) return;
            this.getDataList(this.$store.getters.currentPagination || 1);
        },
        announce(latest) {
            this.ringing = true;
            setTimeout(() => { this.ringing = false; }, 1200);
            const site = SITES[latest.site] ? SITES[latest.site].label : '';
            this.$toastr('info', latest.message || '', `${site ? site + ' · ' : ''}${latest.title || 'New notification'}`);
            if (this.open) this.load(1);
        },
        load(page = 1) {
            this.loading = true;
            return this.request('get', BASE, { filter: this.filter, site: this.site, page })
                .then((res) => {
                    const rows = res.data || [];
                    this.items = page === 1 ? rows : this.items.concat(rows.filter((r) => !this.items.some((i) => i.id === r.id)));
                    this.page = res.current_page || page;
                    this.lastPage = res.last_page || 1;
                    this.applyCounts(res);
                })
                .catch(() => this.$toastr('error', 'Notifications could not be loaded.', 'Error'))
                .finally(() => { this.loading = false; });
        },
        toggle() {
            this.open = !this.open;
            if (this.open) this.load(1);
        },
        setFilter(value) {
            if (this.filter === value) return;
            this.filter = value;
            this.items = [];
            this.load(1);
        },
        setSite(value) {
            if (this.site === value) return;
            this.site = value;
            try { localStorage.setItem(SITE_KEY, value); } catch (e) { /* storage blocked */ }
            this.items = [];
            this.load(1);
        },
        siteUnread(value) {
            return value === 'all' ? 0 : (this.unreadBySite[value] || 0);
        },
        markRead(item) {
            if (item.is_read) return Promise.resolve();
            item.is_read = true;
            return this.request('post', `${BASE}/${item.id}/read`)
                .then((res) => {
                    this.applyCounts(res);
                    if (this.filter === 'unread') this.items = this.items.filter((i) => i.id !== item.id);
                })
                .catch(() => { item.is_read = false; });
        },
        markAll() {
            this.busy = true;
            this.request('post', `${BASE}/read-all`, { site: this.site })
                .then((res) => {
                    this.applyCounts(res);
                    this.items = this.filter === 'unread' ? [] : this.items.map((i) => Object.assign({}, i, { is_read: true }));
                })
                .catch(() => this.$toastr('error', 'Could not update notifications.', 'Error'))
                .finally(() => { this.busy = false; });
        },
        remove(item) {
            this.items = this.items.filter((i) => i.id !== item.id);
            this.request('delete', `${BASE}/${item.id}`)
                .then((res) => this.applyCounts(res))
                .catch(() => this.load(1));
        },
        openItem(item) {
            this.markRead(item);
            this.open = false;
            if (!item.link || item.status === 'deleted') {
                this.$toastr('warning', 'This item no longer exists.', 'Not available');
                return;
            }
            this.$router.push(item.link).catch(() => {});
        },
        kindOf(item) {
            return { icon: KINDS[item.type] || 'fa-regular fa-bell' };
        },
        siteOf(item) {
            return SITES[item.site] || SITES.pet;
        },
        statusChip(item) {
            return STATUS[item.status] || null;
        },
        onOutside(e) {
            if (this.open && this.$refs.root && !this.$refs.root.contains(e.target)) this.open = false;
        },
        onKey(e) {
            if (e.key === 'Escape' && this.open) this.open = false;
        },
        onVisible() {
            if (!document.hidden) this.poll();
        },
    },
};
</script>
