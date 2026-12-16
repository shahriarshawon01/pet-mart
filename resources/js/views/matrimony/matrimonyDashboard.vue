<template>
    <div>
        <div class="pm-page-head">
            <div>
                <h2>Matrimony dashboard</h2>
                <p>Queues waiting for staff, members and revenue.</p>
            </div>
        </div>

        <div class="row">
            <div v-for="card in queueCards" :key="card.label" class="col-sm-6 col-xl-3">
                <stat-card v-bind="card"></stat-card>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-8">
                <div class="pm-card">
                    <div class="pm-card-head"><div><h3>Last 14 days</h3><p>New profiles and paid revenue (BDT)</p></div></div>
                    <div class="pm-card-body pt-2">
                        <apexchart v-if="stats" type="area" height="300" :options="trendOptions" :series="trendSeries"></apexchart>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="row">
                    <div v-for="card in summaryCards" :key="card.label" class="col-12">
                        <stat-card v-bind="card"></stat-card>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import StatCard from "../../components/statCard";

export default {
    name: "matrimonyDashboard",
    components: { StatCard },
    data() {
        return { stats: null };
    },
    computed: {
        queueCards() {
            const q = (this.stats && this.stats.queues) || {};
            return [
                { label: 'Profiles to review', value: q.profiles || 0, icon: 'fa-solid fa-id-card', to: '/admin/matrimony/profiles', hint: `${q.revisions || 0} edits waiting` },
                { label: 'Photo verification', value: q.photos || 0, icon: 'fa-solid fa-images', to: '/admin/matrimony/photos', color: 'var(--pm-c-sky, #0ea5e9)' },
                { label: 'NID verification', value: q.verifications || 0, icon: 'fa-solid fa-user-check', to: '/admin/matrimony/verifications', color: 'var(--pm-c-violet, #7c3aed)' },
                { label: 'Payments to verify', value: q.payments || 0, icon: 'fa-solid fa-money-check-dollar', to: '/admin/matrimony/payments', color: 'var(--pm-c-amber, #d97706)' },
                { label: 'Contact requests', value: q.contact_requests || 0, icon: 'fa-solid fa-address-book', to: '/admin/matrimony/contact-requests' },
                { label: 'Open reports', value: q.reports || 0, icon: 'fa-solid fa-flag', to: '/admin/matrimony/reports', color: 'var(--pm-c-rose, #e11d48)' },
                { label: 'Stories to publish', value: q.stories || 0, icon: 'fa-solid fa-heart', to: '/admin/matrimony/stories', color: 'var(--pm-c-rose, #e11d48)' },
                { label: 'Deletion requests', value: q.deletion_requests || 0, icon: 'fa-solid fa-user-xmark', to: '/admin/matrimony/deletion-requests', color: 'var(--pm-c-slate, #475569)' },
            ];
        },
        summaryCards() {
            const s = this.stats || {};
            const p = s.profiles || {};
            const r = s.revenue || {};
            const sub = s.subscriptions || {};
            return [
                { label: 'Live profiles', value: (p.by_status && p.by_status.active) || 0, icon: 'fa-solid fa-users', hint: `${p.male || 0} men · ${p.female || 0} women · ${p.verified || 0} verified` },
                { label: 'Revenue this month', value: '৳ ' + Number(r.month || 0).toLocaleString('en-IN'), icon: 'fa-solid fa-sack-dollar', hint: `Today ৳ ${Number(r.today || 0).toLocaleString('en-IN')}`, color: 'var(--pm-c-amber, #d97706)' },
                { label: 'Paid plans active', value: sub.active_paid || 0, icon: 'fa-solid fa-crown', hint: `${sub.expiring_week || 0} end within 7 days`, to: '/admin/matrimony/subscriptions', color: 'var(--pm-c-violet, #7c3aed)' },
            ];
        },
        trendSeries() {
            const t = (this.stats && this.stats.trend) || { signups: [], revenue: [] };
            return [{ name: 'New profiles', data: t.signups }, { name: 'Revenue (BDT)', data: t.revenue }];
        },
        trendOptions() {
            const t = (this.stats && this.stats.trend) || { labels: [] };
            return {
                chart: { toolbar: { show: false }, fontFamily: 'Inter, sans-serif', zoom: { enabled: false } },
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2 },
                xaxis: { categories: t.labels },
                yaxis: [{ title: { text: 'Profiles' } }, { opposite: true, title: { text: 'BDT' } }],
                legend: { position: 'top', horizontalAlign: 'left' },
            };
        },
    },
    mounted() {
        this.adminRequest('get', 'api/v1/admin/matrimony/dashboard', {}, { silent: true })
            .then((result) => { this.stats = result; })
            .catch(() => {});
    },
}
</script>
