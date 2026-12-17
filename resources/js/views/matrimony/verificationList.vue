<template>
    <div>
        <div class="pm-page-head">
            <div><h2>NID verification</h2><p>Compare the NID, the selfie and the profile photo. Document links expire after a few minutes and every opening is logged.</p></div>
        </div>

        <data-table :table-heading="['Profile', 'Submitted', 'Status', 'Actions']" :default-filter="false" :show-search-button="false" empty-title="No checks waiting">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in ['pending', 'approved', 'rejected']" :key="tab" type="button" role="tab" :class="{ 'is-active': formFilter.status === tab }" @click="setTab(tab)">{{ capitalize(tab) }}</button>
                </div>
            </template>
            <template v-slot:data>
                <tr v-for="v in (dataList.data || [])" :key="v.id">
                    <td><span class="pm-cell-title">{{ v.profile && v.profile.name }}</span><span class="pm-cell-sub">{{ v.profile && v.profile.code }}</span></td>
                    <td>{{ timeAgo(v.submitted_at) }}</td>
                    <td><span class="pm-badge" :class="statusTone(v.status)">{{ capitalize(v.status) }}</span></td>
                    <td><div class="pm-actions"><button type="button" class="btn btn-sm btn-light" @click="open(v)"><i class="fa-regular fa-folder-open"></i> Open</button></div></td>
                </tr>
            </template>
        </data-table>

        <form-modal modal-id="matVerifyModal" modal-size="modal-xl" :title="item ? `Verify ${item.profile.name} · ${item.profile.code}` : 'Verification'" :is-enable-footer="false" :reset-form-data="false" :reset-form-data-on-close-icon="false">
            <div v-if="!item" class="text-center py-5"><span class="spinner-border text-success"></span></div>
            <div v-else>
                <p>NID number: <strong>{{ item.nid_number }}</strong> · Date of birth on profile: <strong>{{ item.profile.birth_date }}</strong>
                    <span class="text-muted small ms-2">Links expire in {{ item.links_expire_in_minutes }} minutes.</span></p>
                <div class="row g-3">
                    <div v-for="(url, label) in images" :key="label" class="col-md-3">
                        <div class="small fw-600 mb-1">{{ label }}</div>
                        <a v-if="url" :href="url" target="_blank" rel="noopener"><img :src="url" alt="" style="width: 100%; max-height: 260px; object-fit: contain; background: #f1f5f9; border-radius: 8px"></a>
                        <div v-else class="text-muted small">Not provided</div>
                    </div>
                </div>
                <div v-if="item.status === 'pending'" class="mt-3">
                    <label class="form-label small fw-600">Note to the member <span class="text-muted fw-normal">(required to reject)</span></label>
                    <textarea v-model="note" class="form-control" :class="{ 'is-invalid': noteError }" rows="2" maxlength="500" placeholder="e.g. The NID photo is blurred. Please upload a clear photo of both sides." @input="noteError = ''"></textarea>
                    <div v-if="noteError" class="invalid-feedback d-block">{{ noteError }}</div>
                    <div class="mb-2"></div>
                    <button v-if="can('matrimony_verification_approve')" type="button" class="btn btn-success me-2" @click="decide('approve')"><i class="fa-solid fa-check"></i> Approve: identity matches</button>
                    <button v-if="can('matrimony_verification_reject')" type="button" class="btn btn-outline-danger" @click="decide('reject')">Reject</button>
                </div>
                <p v-else class="mt-3">Decision: <strong>{{ item.status }}</strong> {{ item.note }}</p>
            </div>
        </form-modal>
    </div>
</template>

<script>
import DataTable from "../../components/dataTable";
import FormModal from "../../components/formModal";

const API = 'api/v1/admin/matrimony/verifications';

export default {
    name: "matrimonyVerificationList",
    components: { DataTable, FormModal },
    data() {
        return { item: null, note: '', noteError: '' };
    },
    computed: {
        images() {
            return this.item ? { 'NID front': this.item.nid_front, 'NID back': this.item.nid_back, 'Selfie': this.item.selfie, 'Profile photo': this.item.profile.photo } : {};
        },
    },
    methods: {
        setTab(status) {
            this.$set(this.formFilter, 'status', status);
            this.getDataList(1);
        },
        open(v) {
            this.item = null;
            this.note = '';
            this.noteError = '';
            this.openModal('matVerifyModal', 'Verification', false, false);
            this.adminRequest('get', `${API}/${v.id}`, {}, { silent: true }).then((r) => { this.item = r; }).catch(() => {});
        },
        decide(action) {
            if (action === 'reject' && this.note.trim().length < 3) {
                this.noteError = 'Write why it is rejected, so the member knows what to fix.';
                return;
            }
            this.adminRequest('post', `${API}/${this.item.id}/${action}`, { note: this.note.trim() || null })
                .then(() => { this.closeModal('matVerifyModal', false); this.getDataList(this.currentPagination || 1); }).catch(() => {});
        },
    },
    mounted() {
        this.setTab('pending');
    },
}
</script>
