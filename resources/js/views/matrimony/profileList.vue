<template>
    <div>
        <div class="pm-page-head">
            <div>
                <h2>Profiles</h2>
                <p>Review new biodatas and edits, and manage members' profiles.</p>
            </div>
            <button v-if="can('matrimony_profile_add')" type="button" class="btn btn-success" @click="openCreate"><i class="fa-solid fa-plus"></i> Profile for a client</button>
        </div>

        <data-table :table-heading="activeStatus === 'revisions' ? revisionHeading : tableHeading" :rows="activeStatus === 'revisions' ? revisions : null"
                    search-placeholder="Search by code, name or phone…" empty-title="No profiles here" empty-text="Try another tab or search.">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist" aria-label="Profile status">
                    <button v-for="tab in tabs" :key="tab.value" type="button" role="tab" :aria-selected="activeStatus === tab.value ? 'true' : 'false'"
                            :class="{ 'is-active': activeStatus === tab.value }" @click="filterStatus(tab.value)">
                        {{ tab.label }} <span v-if="tab.value !== 'all'" class="pm-count">{{ tab.value === 'revisions' ? revisions.length : (counts[tab.value] || 0) }}</span>
                    </button>
                </div>
            </template>
            <template v-slot:filter>
                <select v-model="formFilter.gender" class="form-select" style="max-width: 140px" aria-label="Gender">
                    <option :value="undefined">All genders</option><option value="male">Men</option><option value="female">Women</option>
                </select>
            </template>

            <template v-slot:data>
                <template v-if="activeStatus === 'revisions'">
                    <tr v-for="r in revisions" :key="'r' + r.id">
                        <td><span class="pm-cell-title">{{ r.name }}</span><span class="pm-cell-sub">{{ r.code }}</span></td>
                        <td class="text-capitalize">{{ r.sections.join(', ') }}</td>
                        <td>{{ timeAgo(r.submitted_at) }}</td>
                        <td><div class="pm-actions"><button type="button" class="btn btn-sm btn-light" @click="show(r.profile_id)"><i class="fa-regular fa-eye"></i> Compare</button></div></td>
                    </tr>
                </template>
                <template v-else>
                    <tr v-for="p in (dataList.data || [])" :key="p.id">
                        <td>
                            <div class="d-flex align-items-center gap-12">
                                <img v-if="p.photo" :src="p.photo" class="pm-thumb" alt="" loading="lazy"><span v-else class="pm-thumb"><i class="fa-regular fa-user"></i></span>
                                <div class="min-w-0">
                                    <span class="pm-cell-title">{{ p.name }} <i v-if="p.is_verified" class="fa-solid fa-circle-check text-success" title="NID verified"></i></span>
                                    <span class="pm-cell-sub">{{ p.code }} · {{ p.phone }}<span v-if="p.created_via !== 'self'"> · by staff</span></span>
                                </div>
                            </div>
                        </td>
                        <td class="text-capitalize">{{ p.gender }}, {{ p.age }}<div class="pm-cell-sub">{{ p.religion }}</div></td>
                        <td>{{ p.completeness }}%</td>
                        <td>
                            <span class="pm-badge" :class="statusTone(p.status)">{{ statusLabels[p.status] }}</span>
                            <span v-if="p.has_pending_revision" class="pm-badge no-dot is-warning mt-1">Edits waiting</span>
                        </td>
                        <td class="text-nowrap">{{ timeAgo(p.submitted_at || p.created_at) }}</td>
                        <td>
                            <div class="pm-actions">
                                <button type="button" class="btn btn-sm btn-light" title="View" @click="show(p.id)"><i class="fa-regular fa-eye"></i></button>
                                <button v-if="can('matrimony_profile_update')" type="button" class="btn btn-sm btn-light" title="Edit" @click="edit(p.id)"><i class="fa-solid fa-pen"></i></button>
                                <button v-if="['pending', 'draft', 'rejected'].includes(p.status) && can('matrimony_profile_approve')" type="button" class="btn btn-sm btn-outline-success" :disabled="busyId === p.id" @click="approve(p)">
                                    <i class="fa-solid fa-check"></i> Approve
                                </button>
                                <button v-if="['pending', 'active'].includes(p.status) && can('matrimony_profile_reject')" type="button" class="btn btn-sm btn-outline-danger" @click="openReason(p, 'reject')">Reject</button>
                                <button v-if="p.status === 'active' && can('matrimony_profile_suspend')" type="button" class="btn btn-sm btn-light" title="Suspend" @click="openReason(p, 'suspend')"><i class="fa-solid fa-ban"></i></button>
                                <button v-if="p.status === 'suspended' && can('matrimony_profile_suspend')" type="button" class="btn btn-sm btn-light" @click="unsuspend(p)">Restore</button>
                                <button v-if="can('matrimony_profile_suspend')" type="button" class="btn btn-sm btn-light" title="Reset password" @click="openReason(p, 'password')"><i class="fa-solid fa-key"></i></button>
                            </div>
                        </td>
                    </tr>
                </template>
            </template>
        </data-table>

        <profile-detail :data="detail" @revision="decideRevision"></profile-detail>
        <profile-editor :profile="editing" @saved="reload"></profile-editor>

        <form-modal modal-id="matReasonModal" modal-size="modal-md" :title="reasonTitle" :submit-text="{ suspend: 'Suspend', password: 'Create new password' }[action] || 'Reject'" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="submitReason">
            <p v-if="action === 'password'" class="text-muted">Only do this after calling the member on their registered number. A new password is shown once; read it out to them. All their logins end. Write why (kept in the audit log).</p>
            <p v-else class="text-muted">The member sees this reason{{ action === 'revision' ? ' for the rejected edits' : '' }}.</p>
            <textarea v-model="reason" class="form-control" rows="4" maxlength="500" placeholder="e.g. Please upload a clear photo of yourself."></textarea>
        </form-modal>

        <form-modal modal-id="matCreateModal" modal-size="modal-lg" title="Profile for a client" submit-text="Create draft" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="submitCreate">
            <p class="text-muted">For offline or assisted clients. A member account is created for the phone number if none exists. Fill in the rest of the profile from its detail page, then approve it.</p>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Phone <span class="req">*</span></label><input v-model="form.phone" v-bd-phone class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Account holder name <span class="req">*</span></label><input v-model="form.account_name" class="form-control" placeholder="Person who manages the account"></div>
                <div class="col-md-6"><label class="form-label">Name on profile <span class="req">*</span></label><input v-model="form.display_name" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Profile for</label>
                    <select v-model="form.created_for" class="form-select"><option v-for="c in (lookups.created_for || [])" :key="c" :value="c" class="text-capitalize">{{ c }}</option></select></div>
                <div class="col-md-4"><label class="form-label">Gender</label><select v-model="form.gender" class="form-select"><option value="female">Female</option><option value="male">Male</option></select></div>
                <div class="col-md-4"><label class="form-label">Date of birth</label><input v-model="form.birth_date" type="date" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Religion</label>
                    <select v-model="form.religion_id" class="form-select"><option v-for="r in (lookups.religions || [])" :key="r.id" :value="r.id">{{ r.name }}</option></select></div>
                <div class="col-md-6"><label class="form-label">Marital status</label>
                    <select v-model="form.marital_status" class="form-select"><option v-for="m in (lookups.marital_statuses || [])" :key="m" :value="m">{{ m.replace('_', ' ') }}</option></select></div>
            </div>
        </form-modal>
    </div>
</template>

<script>
import DataTable from "../../components/dataTable";
import FormModal from "../../components/formModal";
import ProfileDetail from "./profileDetail";
import ProfileEditor from "./profileEditor";
import { loadLookups, statusLabels } from "./lookups";

const API = 'api/v1/admin/matrimony';

export default {
    name: "matrimonyProfileList",
    components: { DataTable, FormModal, ProfileDetail, ProfileEditor },
    data() {
        return {
            tableHeading: ['Profile', 'Details', 'Complete', 'Status', 'When', 'Actions'],
            revisionHeading: ['Profile', 'Changed sections', 'Sent', 'Actions'],
            tabs: [
                { value: 'pending', label: 'To review' }, { value: 'revisions', label: 'Edits' }, { value: 'active', label: 'Live' },
                { value: 'draft', label: 'Draft' }, { value: 'rejected', label: 'Rejected' }, { value: 'suspended', label: 'Suspended' },
                { value: 'hidden', label: 'Hidden' }, { value: 'all', label: 'All' },
            ],
            statusLabels,
            activeStatus: 'pending',
            revisions: [],
            detail: null,
            editing: null,
            target: null,
            action: 'reject',
            reason: '',
            busyId: null,
            lookups: {},
            form: {},
        };
    },
    computed: {
        counts() { return (this.dataList && this.dataList.counts) || {}; },
        reasonTitle() { return { reject: 'Reject profile', suspend: 'Suspend profile', revision: 'Reject edits', password: 'Reset member password' }[this.action]; },
    },
    methods: {
        filterStatus(status) {
            this.activeStatus = status;
            this.loadRevisions();
            if (status !== 'revisions') {
                this.$set(this.formFilter, 'status', status);
                this.getDataList(1);
            }
        },
        loadRevisions() {
            this.adminRequest('get', `${API}/revisions`, {}, { silent: true, params: { perPage: 100 } })
                .then((r) => { this.revisions = r.data; }).catch(() => {});
        },
        reload() {
            this.filterStatus(this.activeStatus);
        },
        show(id) {
            this.detail = null;
            this.openModal('matProfileModal', 'Profile', false, false);
            this.adminRequest('get', `${API}/profiles/${id}`, {}, { silent: true }).then((r) => { this.detail = r; }).catch(() => {});
        },
        edit(id) {
            this.adminRequest('get', `${API}/profiles/${id}`, {}, { silent: true }).then((r) => {
                this.editing = r.profile;
                this.openModal('matEditorModal', 'Edit', false, false);
            }).catch(() => {});
        },
        approve(p) {
            this.busyId = p.id;
            this.adminRequest('post', `${API}/profiles/${p.id}/approve`).then(() => this.reload()).catch(() => {}).finally(() => { this.busyId = null; });
        },
        unsuspend(p) {
            this.adminRequest('post', `${API}/profiles/${p.id}/suspend`, { suspend: false }).then(() => this.reload()).catch(() => {});
        },
        openReason(target, action) {
            this.target = target;
            this.action = action;
            this.reason = '';
            this.openModal('matReasonModal', this.reasonTitle, false, false);
        },
        submitReason() {
            const reason = this.reason.trim();
            if (reason.length < 5) return this.$toastr('error', 'Please write a reason (at least 5 characters).', 'Reason needed');
            const req = {
                reject: () => this.adminRequest('post', `${API}/profiles/${this.target.id}/reject`, { reason }),
                suspend: () => this.adminRequest('post', `${API}/profiles/${this.target.id}/suspend`, { suspend: true, reason }),
                revision: () => this.adminRequest('post', `${API}/revisions/${this.target}/reject`, { reason }),
                password: () => this.adminRequest('post', `${API}/profiles/${this.target.id}/reset-password`, { reason }, { silent: true }).then((r) => {
                    this.$swal({ title: 'New password', html: `Give this to the member by phone. It will not be shown again.<br><code style="font-size:1.4rem;user-select:all">${r.password}</code>`, icon: 'success' });
                }),
            }[this.action];
            req().then(() => { this.closeModal('matReasonModal', false); this.closeModal('matProfileModal', false); this.reload(); }).catch(() => {});
        },
        decideRevision(id, action) {
            if (action === 'reject') return this.openReason(id, 'revision');
            this.adminRequest('post', `${API}/revisions/${id}/approve`).then(() => { this.closeModal('matProfileModal', false); this.reload(); }).catch(() => {});
        },
        openCreate() {
            this.form = { created_for: 'self', gender: 'female', marital_status: 'never_married' };
            loadLookups(this).then((l) => { this.lookups = l; this.$set(this.form, 'religion_id', (l.religions[0] || {}).id); }).catch(() => {});
            this.openModal('matCreateModal', 'Profile for a client', false, false);
        },
        submitCreate() {
            const phoneError = this.bdPhoneError(this.form.phone);
            if (phoneError) { this.$toastr('error', phoneError, 'Phone'); return; }
            this.adminRequest('post', `${API}/profiles`, this.form).then((r) => {
                this.closeModal('matCreateModal', false);
                this.filterStatus('draft');
                this.edit(r.id);
            }).catch(() => {});
        },
    },
    mounted() {
        this.filterStatus('pending');
    },
}
</script>
