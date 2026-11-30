<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Profile reports</h2><p>Members' reports about fake profiles, money requests or abuse.</p></div>
        </div>
        <data-table :table-heading="['Reported profile', 'Reason', 'Reported by', 'When', 'Status', 'Actions']" :default-filter="false" :show-search-button="false" empty-title="No reports here">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in ['pending', 'actioned', 'dismissed']" :key="tab" type="button" role="tab" :class="{ 'is-active': formFilter.status === tab }" @click="setTab(tab)">{{ { pending: 'Open', actioned: 'Actioned', dismissed: 'Dismissed' }[tab] }}</button>
                </div>
            </template>
            <template v-slot:data>
                <tr v-for="r in (dataList.data || [])" :key="r.id">
                    <td><span class="pm-cell-title">{{ r.target && r.target.name }}</span><span class="pm-cell-sub">{{ r.target && r.target.code }} · {{ r.target && r.target.status }}</span>
                        <span v-if="r.reports_on_profile > 1" class="pm-badge no-dot is-danger mt-1">{{ r.reports_on_profile }} reports</span></td>
                    <td style="min-width: 220px"><span class="fw-600">{{ r.reason }}</span><div v-if="r.note" class="pm-cell-sub" style="white-space: normal">{{ r.note | truncate(160) }}</div></td>
                    <td>{{ r.reporter }}</td>
                    <td>{{ timeAgo(r.created_at) }}</td>
                    <td><span class="pm-badge" :class="statusTone(r.status)">{{ capitalize(r.status) }}</span><div v-if="r.admin_note" class="pm-cell-sub">{{ r.admin_note }}</div></td>
                    <td>
                        <div v-if="r.status === 'pending' && can('matrimony_report_resolve')" class="pm-actions">
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="resolve(r, 'suspend')"><i class="fa-solid fa-ban"></i> Suspend profile</button>
                            <button type="button" class="btn btn-sm btn-light" @click="resolve(r, 'dismiss')">Dismiss</button>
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
    name: "matrimonyReportList",
    components: { DataTable },
    methods: {
        setTab(status) {
            this.$set(this.formFilter, 'status', status);
            this.getDataList(1);
        },
        resolve(r, action) {
            this.$swal({ title: action === 'suspend' ? 'Suspend this profile' : 'Dismiss report', input: 'text', inputLabel: 'Note for the record', showCancelButton: true }).then((res) => {
                if (!res.value || res.value.trim().length < 3) return;
                this.adminRequest('post', `api/v1/admin/matrimony/reports/${r.id}/resolve`, { action, note: res.value.trim() })
                    .then(() => this.getDataList(this.currentPagination || 1)).catch(() => {});
            });
        },
    },
    mounted() {
        this.setTab('pending');
    },
}
</script>
