<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Payments</h2><p>Check each payment in the bKash / Nagad / Rocket merchant app before approving. Approval activates the plan at once.</p></div>
        </div>

        <data-table :table-heading="['Member', 'Plan', 'Payment', 'Screenshot', 'Checks', 'Status', 'Actions']" search-placeholder="TrxID, sender number or invoice…" empty-title="No payments here">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in tabs" :key="tab.value" type="button" role="tab" :class="{ 'is-active': formFilter.status === tab.value }" @click="setTab(tab.value)">
                        {{ tab.label }} <span v-if="tab.value !== 'all'" class="pm-count">{{ counts[tab.value] || 0 }}</span>
                    </button>
                </div>
            </template>
            <template v-slot:data>
                <tr v-for="p in (dataList.data || [])" :key="p.id">
                    <td><span class="pm-cell-title">{{ p.member && p.member.name }}</span><span class="pm-cell-sub">{{ p.member && p.member.phone }} · {{ p.invoice_no }}</span></td>
                    <td>{{ p.plan }}<div class="pm-cell-sub">৳ {{ p.amount.toLocaleString('en-IN') }}</div></td>
                    <td><span class="fw-600">{{ p.method }}</span><div class="pm-cell-sub">From {{ p.sender_number }}</div><code>{{ p.transaction_id }}</code></td>
                    <td>
                        <a v-if="p.proof_url" :href="p.proof_url" target="_blank" rel="noopener"><img :src="p.proof_url" alt="Payment screenshot" class="pm-thumb" style="width: 48px; height: 64px"></a>
                        <span v-else class="text-muted small">—</span>
                    </td>
                    <td style="min-width: 180px">
                        <span v-if="!p.warnings.length" class="pm-badge no-dot is-success">No warnings</span>
                        <span v-for="w in p.warnings" :key="w.code" class="pm-badge no-dot is-danger d-inline-block mb-1">{{ warningText(w) }}</span>
                    </td>
                    <td>
                        <span class="pm-badge" :class="statusTone(p.status)">{{ capitalize(p.status) }}</span>
                        <div v-if="p.verified_by" class="pm-cell-sub">{{ p.verified_by }} · {{ timeAgo(p.verified_at) }}</div>
                        <div v-if="p.rejection_reason" class="pm-cell-sub text-danger" style="white-space: normal">{{ p.rejection_reason }}</div>
                    </td>
                    <td>
                        <div v-if="p.status === 'pending'" class="pm-actions">
                            <button v-if="can('matrimony_payment_approve')" type="button" class="btn btn-sm btn-outline-success" :disabled="busyId === p.id" @click="approve(p)"><i class="fa-solid fa-check"></i> Approve</button>
                            <button v-if="can('matrimony_payment_reject')" type="button" class="btn btn-sm btn-outline-danger" :disabled="busyId === p.id" @click="reject(p)">Reject</button>
                        </div>
                        <span v-else class="pm-cell-sub">{{ timeAgo(p.submitted_at) }}</span>
                    </td>
                </tr>
            </template>
        </data-table>
    </div>
</template>

<script>
import DataTable from "../../components/dataTable";

const API = 'api/v1/admin/matrimony/payments';

export default {
    name: "matrimonyPaymentList",
    components: { DataTable },
    data() {
        return {
            tabs: [{ value: 'pending', label: 'To verify' }, { value: 'approved', label: 'Approved' }, { value: 'rejected', label: 'Rejected' }, { value: 'all', label: 'All' }],
            busyId: null,
        };
    },
    computed: {
        counts() { return (this.dataList && this.dataList.counts) || {}; },
    },
    methods: {
        setTab(status) {
            this.$set(this.formFilter, 'status', status);
            this.getDataList(1);
        },
        warningText(w) {
            return {
                DUPLICATE_SCREENSHOT: `Same screenshot as payment #${(w.payment_ids || []).join(', #')}`,
                MANY_PAYMENTS_FROM_SENDER: `${w.count} payments from this number`,
                AMOUNT_DIFFERS_FROM_PLAN: `Plan price is ৳${w.plan_price}`,
            }[w.code] || w.code;
        },
        approve(p) {
            this.confirmBox((ok) => {
                if (!ok) return;
                this.busyId = p.id;
                this.adminRequest('post', `${API}/${p.id}/approve`).then(() => this.getDataList(this.currentPagination || 1)).catch(() => {}).finally(() => { this.busyId = null; });
            }, 'Approve payment?', `Only approve if ৳${p.amount} with TrxID ${p.transaction_id} is in the ${p.method} account.`);
        },
        reject(p) {
            this.$swal({ title: 'Reject payment', input: 'text', inputLabel: 'Reason shown to the member', inputValue: 'We could not find this transaction ID.', showCancelButton: true, confirmButtonText: 'Reject' })
                .then((res) => {
                    if (!res.value || res.value.trim().length < 5) return;
                    this.busyId = p.id;
                    this.adminRequest('post', `${API}/${p.id}/reject`, { reason: res.value.trim() }).then(() => this.getDataList(this.currentPagination || 1)).catch(() => {}).finally(() => { this.busyId = null; });
                });
        },
    },
    mounted() {
        this.setTab('pending');
    },
}
</script>
