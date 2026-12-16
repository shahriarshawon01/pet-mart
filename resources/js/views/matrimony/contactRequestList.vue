<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Contact requests</h2><p>Members normally answer these themselves. Answer for assisted clients, or when the family has agreed by phone.</p></div>
        </div>
        <data-table :table-heading="['From', 'To', 'Requested', 'Status', 'Actions']" :default-filter="false" :show-search-button="false" empty-title="No requests here">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in ['pending', 'approved', 'declined', 'cancelled']" :key="tab" type="button" role="tab" :class="{ 'is-active': formFilter.status === tab }" @click="setTab(tab)">{{ capitalize(tab) }}</button>
                </div>
            </template>
            <template v-slot:data>
                <tr v-for="r in (dataList.data || [])" :key="r.id">
                    <td><span class="pm-cell-title">{{ r.requester && r.requester.name }}</span><span class="pm-cell-sub">{{ r.requester && r.requester.code }}</span></td>
                    <td><span class="pm-cell-title">{{ r.target && r.target.name }}</span><span class="pm-cell-sub">{{ r.target && r.target.code }}<span v-if="r.target && r.target.assisted"> · assisted client</span></span></td>
                    <td>{{ timeAgo(r.created_at) }}</td>
                    <td><span class="pm-badge" :class="statusTone(r.status)">{{ capitalize(r.status) }}</span><div v-if="r.admin_note" class="pm-cell-sub">{{ r.admin_note }}</div></td>
                    <td>
                        <div v-if="r.status === 'pending'" class="pm-actions">
                            <button v-if="can('matrimony_contact_request_approve')" type="button" class="btn btn-sm btn-outline-success" @click="decide(r, 'approve')">Approve</button>
                            <button v-if="can('matrimony_contact_request_decline')" type="button" class="btn btn-sm btn-outline-danger" @click="decide(r, 'decline')">Decline</button>
                        </div>
                    </td>
                </tr>
            </template>
        </data-table>
    </div>
</template>

<script>
import DataTable from "../../components/dataTable";

export default {
    name: "matrimonyContactRequestList",
    components: { DataTable },
    methods: {
        setTab(status) {
            this.$set(this.formFilter, 'status', status);
            this.getDataList(1);
        },
        decide(r, action) {
            this.$swal({ title: action === 'approve' ? 'Approve on the member\'s behalf' : 'Decline', input: 'text', inputLabel: 'Note (why staff answered)', showCancelButton: true }).then((res) => {
                if (!res.value || res.value.trim().length < 3) return;
                this.adminRequest('post', `api/v1/admin/matrimony/contact-requests/${r.id}/${action}`, { note: res.value.trim() })
                    .then(() => this.getDataList(this.currentPagination || 1)).catch(() => {});
            });
        },
    },
    mounted() {
        this.setTab('pending');
    },
}
</script>
