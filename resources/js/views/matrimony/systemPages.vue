<template>
    <div>
        <div class="pm-page-head">
            <div><h2>{{ title }}</h2><p>{{ subtitle }}</p></div>
        </div>

        <!-- SMS templates -->
        <div v-if="mode === 'sms'" class="pm-card">
            <div class="table-responsive">
                <table class="table pm-table align-middle mb-0">
                    <thead><tr><th>Message</th><th>Bangla text</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="t in rows" :key="t.id">
                            <td><span class="pm-cell-title">{{ t.name }}</span><span class="pm-cell-sub">{{ t.key }}</span></td>
                            <td style="white-space: normal; min-width: 320px">{{ t.body_bn }}</td>
                            <td><span class="pm-badge" :class="t.status ? 'is-success' : ''">{{ t.status ? 'On' : 'Off' }}</span></td>
                            <td><button v-if="can('matrimony_sms_update')" type="button" class="btn btn-sm btn-light" @click="editTemplate(t)"><i class="fa-solid fa-pen"></i></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Deletion requests -->
        <div v-if="mode === 'deletion'" class="pm-card">
            <div class="table-responsive">
                <table class="table pm-table align-middle mb-0">
                    <thead><tr><th>Member</th><th>Reason</th><th>Asked</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="r in rows" :key="r.id">
                            <td><span class="pm-cell-title">{{ r.name }}</span><span class="pm-cell-sub">{{ r.phone }} {{ r.profile_code ? '· ' + r.profile_code : '' }}</span></td>
                            <td style="white-space: normal">{{ r.reason || '—' }}</td>
                            <td>{{ timeAgo(r.created_at) }}</td>
                            <td><button v-if="can('matrimony_account_process')" type="button" class="btn btn-sm btn-outline-danger" @click="processDeletion(r)">Delete matrimony data</button></td>
                        </tr>
                        <tr v-if="!rows.length"><td colspan="4" class="text-center text-muted py-4">No pending requests.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Audit log -->
        <div v-if="mode === 'audit'" class="pm-card">
            <div class="pm-toolbar"><div class="pm-search"><i class="fa-solid fa-magnifying-glass"></i><input v-model="actionFilter" type="search" class="form-control" placeholder="Action starts with, e.g. matrimony.payment" @keyup.enter="load"></div></div>
            <div class="table-responsive">
                <table class="table pm-table align-middle mb-0">
                    <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Details</th></tr></thead>
                    <tbody>
                        <tr v-for="l in rows" :key="l.id">
                            <td class="text-nowrap">{{ dateTime(l.created_at) }}</td>
                            <td>{{ l.actor || 'system' }}<div class="pm-cell-sub">{{ l.ip }}</div></td>
                            <td><code>{{ l.action }}</code></td>
                            <td class="small">{{ l.subject_type ? l.subject_type.split('\\').pop() + ' #' + l.subject_id : '' }}</td>
                            <td class="small" style="white-space: normal; max-width: 360px">{{ l.meta ? JSON.stringify(l.meta) : '' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script>
const API = 'api/v1/admin/matrimony';

export default {
    name: "matrimonySystemPages",
    data() {
        return { rows: [], actionFilter: '' };
    },
    computed: {
        mode() { return this.$route.meta.mode; },
        title() { return { sms: 'SMS templates', deletion: 'Account deletion requests', audit: 'Audit log' }[this.mode]; },
        subtitle() {
            return {
                sms: 'Messages sent to members. Keep placeholders like {code} and {plan} exactly as they are.',
                deletion: 'Deleting removes the profile, contact details, photos and identity documents. The account stays for other sites.',
                audit: 'Every staff action and every opening of private data on the matrimony site.',
            }[this.mode];
        },
    },
    watch: {
        mode() { this.load(); },
    },
    methods: {
        load() {
            const req = {
                sms: () => this.adminRequest('get', `${API}/sms-templates`, {}, { silent: true }),
                deletion: () => this.adminRequest('get', `${API}/deletion-requests`, {}, { silent: true, params: { perPage: 100 } }).then((r) => r.data),
                audit: () => this.adminRequest('get', `${API}/audit`, {}, { silent: true, params: { perPage: 100, action: this.actionFilter || undefined } }).then((r) => r.data),
            }[this.mode];
            if (req) req().then((rows) => { this.rows = rows; }).catch(() => {});
        },
        editTemplate(t) {
            this.$swal({ title: t.name, input: 'textarea', inputValue: t.body_bn, showCancelButton: true, confirmButtonText: 'Save' }).then((res) => {
                if (!res.value) return;
                this.adminRequest('put', `${API}/sms-templates/${t.id}`, { body_bn: res.value, body_en: t.body_en, status: !!t.status }).then(() => this.load()).catch(() => {});
            });
        },
        processDeletion(r) {
            this.confirmBox((ok) => {
                if (!ok) return;
                this.adminRequest('post', `${API}/deletion-requests/${r.id}/process`).then(() => this.load()).catch(() => {});
            }, `Delete matrimony data of ${r.name}?`, 'This removes the profile, photos, contact details and NID documents. It cannot be undone.');
        },
    },
    mounted() {
        this.load();
    },
}
</script>
