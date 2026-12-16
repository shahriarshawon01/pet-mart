<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Leads</h2><p>People who asked about assisted service or a custom package.</p></div>
            <button v-if="can('matrimony_lead_add')" type="button" class="btn btn-success" @click="edit(null)"><i class="fa-solid fa-plus"></i> Lead</button>
        </div>
        <data-table :table-heading="['Name', 'Interest', 'Source', 'Assigned', 'Status', 'Actions']" :default-filter="false" :show-search-button="false" empty-title="No leads">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in ['new', 'contacted', 'converted', 'lost']" :key="tab" type="button" role="tab" :class="{ 'is-active': formFilter.status === tab }" @click="setTab(tab)">{{ capitalize(tab) }}</button>
                </div>
            </template>
            <template v-slot:data>
                <tr v-for="l in (dataList.data || [])" :key="l.id">
                    <td><span class="pm-cell-title">{{ l.name }}</span><span class="pm-cell-sub">{{ l.phone }} {{ l.email }}</span></td>
                    <td>{{ l.interest }}<div v-if="l.notes" class="pm-cell-sub" style="white-space: normal">{{ l.notes | truncate(120) }}</div></td>
                    <td>{{ l.source }}</td>
                    <td>{{ l.assignee ? l.assignee.name : '—' }}</td>
                    <td><span class="pm-badge" :class="statusTone(l.status)">{{ capitalize(l.status) }}</span></td>
                    <td><button v-if="can('matrimony_lead_update')" type="button" class="btn btn-sm btn-light" @click="edit(l)"><i class="fa-solid fa-pen"></i></button></td>
                </tr>
            </template>
        </data-table>
        <form-modal modal-id="matLeadModal" modal-size="modal-md" :title="form.id ? 'Edit lead' : 'New lead'" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="save">
            <div class="row g-3">
                <div class="col-6"><label class="form-label">Name</label><input v-model="form.name" class="form-control"></div>
                <div class="col-6"><label class="form-label">Phone <span class="req">*</span></label><input v-model="form.phone" v-bd-phone class="form-control"></div>
                <div class="col-6"><label class="form-label">Email</label><input v-model="form.email" class="form-control"></div>
                <div class="col-6"><label class="form-label">Source</label><input v-model="form.source" class="form-control" placeholder="facebook, walk-in, phone"></div>
                <div class="col-6"><label class="form-label">Interested in</label><input v-model="form.interest" class="form-control" placeholder="premium, assisted"></div>
                <div class="col-6"><label class="form-label">Status</label><select v-model="form.status" class="form-select"><option v-for="s in ['new', 'contacted', 'converted', 'lost']" :key="s">{{ s }}</option></select></div>
                <div class="col-12"><label><input v-model="mine" type="checkbox"> Assign to me</label></div>
                <div class="col-12"><label class="form-label">Notes</label><textarea v-model="form.notes" class="form-control" rows="4"></textarea></div>
            </div>
        </form-modal>
    </div>
</template>

<script>
import DataTable from "../../components/dataTable";
import FormModal from "../../components/formModal";

const API = 'api/v1/admin/matrimony/leads';

export default {
    name: "matrimonyLeadList",
    components: { DataTable, FormModal },
    data() {
        return { form: {}, mine: false };
    },
    methods: {
        setTab(status) {
            this.$set(this.formFilter, 'status', status);
            this.getDataList(1);
        },
        edit(l) {
            this.form = l ? { ...l, phone: this.localPhone(l.phone) } : { name: '', phone: '', status: 'new' };
            this.mine = !!(l && l.assigned_to && this.Config.user && l.assigned_to === this.Config.user.id);
            this.openModal('matLeadModal', 'Lead', false, false);
        },
        save() {
            const f = this.form;
            const phoneError = this.bdPhoneError(f.phone);
            if (phoneError) { this.$toastr('error', phoneError, 'Phone'); return; }
            const body = { name: f.name, phone: f.phone, email: f.email || null, source: f.source || null, interest: f.interest || null, status: f.status, notes: f.notes || null,
                assigned_to: this.mine && this.Config.user ? this.Config.user.id : (f.assigned_to || null) };
            const req = f.id ? this.adminRequest('put', `${API}/${f.id}`, body) : this.adminRequest('post', API, body);
            req.then(() => { this.closeModal('matLeadModal', false); this.getDataList(this.currentPagination || 1); }).catch(() => {});
        },
    },
    mounted() {
        this.setTab('new');
    },
}
</script>
