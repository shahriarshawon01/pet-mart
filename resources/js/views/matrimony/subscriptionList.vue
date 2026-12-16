<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Subscriptions</h2><p>Paid plans held by members. Grant a plan for offline or cash payments.</p></div>
            <button v-if="can('matrimony_subscription_grant')" type="button" class="btn btn-success" @click="openGrant"><i class="fa-solid fa-gift"></i> Grant plan</button>
        </div>

        <data-table :table-heading="['Member', 'Plan', 'Source', 'Period', 'Status', 'Actions']" search-placeholder="Member phone or name…" empty-title="No subscriptions">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in ['active', 'expired', 'cancelled', 'all']" :key="tab" type="button" role="tab" :class="{ 'is-active': formFilter.status === tab }" @click="setTab(tab)">{{ capitalize(tab) }}</button>
                </div>
            </template>
            <template v-slot:data>
                <tr v-for="s in (dataList.data || [])" :key="s.id">
                    <td><span class="pm-cell-title">{{ s.member && s.member.name }}</span><span class="pm-cell-sub">{{ s.member && s.member.phone }}</span></td>
                    <td>{{ s.plan }}</td>
                    <td>{{ { payment: 'Paid', admin_grant: 'Granted by staff', free: 'Free' }[s.source] }}</td>
                    <td class="text-nowrap">{{ dateTime(s.starts_at, false) }} → {{ s.ends_at ? dateTime(s.ends_at, false) : 'no end' }}</td>
                    <td><span class="pm-badge" :class="statusTone(s.status)">{{ capitalize(s.status) }}</span></td>
                    <td>
                        <div v-if="s.status === 'active'" class="pm-actions">
                            <button v-if="can('matrimony_subscription_extend')" type="button" class="btn btn-sm btn-light" @click="extend(s)">Extend</button>
                            <button v-if="can('matrimony_subscription_cancel')" type="button" class="btn btn-sm btn-outline-danger" @click="cancel(s)">Cancel</button>
                        </div>
                    </td>
                </tr>
            </template>
        </data-table>

        <form-modal modal-id="matGrantModal" modal-size="modal-md" title="Grant plan" submit-text="Grant" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="grant">
            <div class="mb-3"><label class="form-label">Profile code <span class="req">*</span></label><input v-model="form.profile_code" class="form-control" placeholder="MB-123456"></div>
            <div class="mb-3"><label class="form-label">Plan <span class="req">*</span></label>
                <select v-model="form.plan_id" class="form-select"><option v-for="p in plans" :key="p.id" :value="p.id">{{ p.name }} (৳{{ p.price }}, {{ p.duration_days || '∞' }} days)</option></select></div>
            <div class="mb-3"><label class="form-label">Days (leave empty to use the plan's length)</label><input v-model.number="form.days" type="number" min="1" class="form-control"></div>
            <p class="text-muted small mb-0">The member's current plan ends and this one starts now. This is recorded in the audit log.</p>
        </form-modal>
    </div>
</template>

<script>
import DataTable from "../../components/dataTable";
import FormModal from "../../components/formModal";

const API = 'api/v1/admin/matrimony/subscriptions';

export default {
    name: "matrimonySubscriptionList",
    components: { DataTable, FormModal },
    data() {
        return { plans: [], form: {} };
    },
    methods: {
        setTab(status) {
            this.$set(this.formFilter, 'status', status);
            this.getDataList(1);
        },
        openGrant() {
            this.form = { profile_code: '', plan_id: null, days: null };
            this.adminRequest('get', 'api/v1/admin/matrimony/plans', {}, { silent: true }).then((r) => { this.plans = r.plans.filter((p) => !p.deleted && p.is_active); }).catch(() => {});
            this.openModal('matGrantModal', 'Grant plan', false, false);
        },
        grant() {
            this.adminRequest('post', API, this.form).then(() => { this.closeModal('matGrantModal', false); this.setTab('active'); }).catch(() => {});
        },
        extend(s) {
            this.$swal({ title: 'Extend plan', input: 'number', inputLabel: 'Days to add', inputValue: 30, showCancelButton: true }).then((res) => {
                if (!res.value) return;
                this.adminRequest('post', `${API}/${s.id}/extend`, { days: Number(res.value) }).then(() => this.getDataList(this.currentPagination || 1)).catch(() => {});
            });
        },
        cancel(s) {
            this.$swal({ title: 'Cancel plan', input: 'text', inputLabel: 'Reason (kept in the audit log)', showCancelButton: true, confirmButtonText: 'Cancel plan' }).then((res) => {
                if (!res.value || res.value.trim().length < 5) return;
                this.adminRequest('post', `${API}/${s.id}/cancel`, { reason: res.value.trim() }).then(() => this.getDataList(this.currentPagination || 1)).catch(() => {});
            });
        },
    },
    mounted() {
        this.setTab('active');
    },
}
</script>
