<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Consultants &amp; appointments</h2><p>Assisted service: staff consultants, their weekly hours, meetings with members, and dedicated executives.</p></div>
            <div class="d-flex gap-2">
                <button v-if="can('matrimony_consultant_update')" type="button" class="btn btn-light" @click="assign"><i class="fa-solid fa-user-tie"></i> Assign executive</button>
                <button v-if="can('matrimony_consultant_add')" type="button" class="btn btn-success" @click="tab === 'consultants' ? editConsultant(null) : editAppointment(null)"><i class="fa-solid fa-plus"></i> {{ tab === 'consultants' ? 'Consultant' : 'Appointment' }}</button>
            </div>
        </div>

        <div class="pm-card">
            <div class="pm-card-head">
                <div class="pm-tabs" role="tablist">
                    <button type="button" role="tab" :class="{ 'is-active': tab === 'appointments' }" @click="tab = 'appointments'">Upcoming appointments</button>
                    <button type="button" role="tab" :class="{ 'is-active': tab === 'consultants' }" @click="tab = 'consultants'">Consultants</button>
                </div>
            </div>
            <div class="table-responsive">
                <table v-if="tab === 'consultants'" class="table pm-table align-middle mb-0">
                    <thead><tr><th>Consultant</th><th>Branch</th><th>Weekly hours</th><th>Upcoming</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="c in consultants" :key="c.id">
                            <td><span class="pm-cell-title">{{ c.user && c.user.name }}</span><span class="pm-cell-sub">{{ c.user && c.user.phone }}</span></td>
                            <td>{{ c.branch }}</td>
                            <td class="small">{{ c.schedules.map((s) => `${days[s.weekday]} ${s.start_time.slice(0, 5)}–${s.end_time.slice(0, 5)}`).join(', ') || '—' }}</td>
                            <td>{{ c.upcoming }}</td>
                            <td><span class="pm-badge" :class="c.is_active ? 'is-success' : ''">{{ c.is_active ? 'Active' : 'Off' }}</span></td>
                            <td class="text-end"><button v-if="can('matrimony_consultant_update')" type="button" class="btn btn-sm btn-light" @click="editConsultant(c)"><i class="fa-solid fa-pen"></i></button></td>
                        </tr>
                    </tbody>
                </table>
                <table v-else class="table pm-table align-middle mb-0">
                    <thead><tr><th>When</th><th>Member</th><th>Consultant</th><th>Mode</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="a in appointments" :key="a.id">
                            <td class="text-nowrap">{{ dateTime(a.start_at) }}</td>
                            <td><span class="pm-cell-title">{{ a.member && a.member.name }}</span><span class="pm-cell-sub">{{ a.member && a.member.phone }} {{ a.profile ? '· ' + a.profile : '' }}</span></td>
                            <td>{{ a.consultant }}</td>
                            <td>{{ a.mode }}{{ a.branch ? ' · ' + a.branch : '' }}</td>
                            <td><span class="pm-badge" :class="statusTone(a.status)">{{ capitalize(a.status.replace('_', ' ')) }}</span></td>
                            <td class="text-end"><button v-if="can('matrimony_consultant_update')" type="button" class="btn btn-sm btn-light" @click="editAppointment(a)"><i class="fa-solid fa-pen"></i></button></td>
                        </tr>
                        <tr v-if="!appointments.length"><td colspan="6" class="text-center text-muted py-4">No upcoming appointments.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <form-modal modal-id="matConsultantModal" modal-size="modal-lg" :title="cForm.id ? 'Edit consultant' : 'New consultant'" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="saveConsultant">
            <div class="row g-3">
                <div v-if="!cForm.id" class="col-md-6"><label class="form-label">Staff user ID</label><input v-model.number="cForm.user_id" type="number" class="form-control"><div class="form-text">The admin-panel account of the consultant (Access control → Users).</div></div>
                <div class="col-md-6"><label class="form-label">Branch</label><input v-model="cForm.branch" class="form-control" placeholder="Dhaka"></div>
                <div class="col-12"><label class="form-label">Bio</label><textarea v-model="cForm.bio" class="form-control" rows="2"></textarea></div>
                <div class="col-12"><label><input v-model="cForm.is_active" type="checkbox"> Active</label></div>
            </div>
            <h6 class="mt-3">Weekly hours</h6>
            <div v-for="(s, i) in cForm.schedules" :key="i" class="d-flex gap-2 mb-2">
                <select v-model.number="s.weekday" class="form-select" style="max-width: 140px"><option v-for="(d, n) in days" :key="n" :value="n">{{ d }}</option></select>
                <input v-model="s.start_time" type="time" class="form-control" style="max-width: 140px">
                <input v-model="s.end_time" type="time" class="form-control" style="max-width: 140px">
                <button type="button" class="btn btn-light" @click="cForm.schedules.splice(i, 1)"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <button type="button" class="btn btn-sm btn-light" @click="cForm.schedules.push({ weekday: 0, start_time: '10:00', end_time: '18:00' })"><i class="fa-solid fa-plus"></i> Add hours</button>
        </form-modal>

        <form-modal modal-id="matAppointmentModal" modal-size="modal-md" :title="aForm.id ? 'Edit appointment' : 'New appointment'" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="saveAppointment">
            <div class="row g-3">
                <div v-if="!aForm.id" class="col-12"><label class="form-label">Member profile code</label><input v-model="aForm.profile_code" class="form-control" placeholder="MB-123456"></div>
                <div class="col-12"><label class="form-label">Consultant</label><select v-model.number="aForm.consultant_id" class="form-select"><option v-for="c in consultants" :key="c.id" :value="c.id">{{ c.user && c.user.name }} ({{ c.branch }})</option></select></div>
                <div class="col-6"><label class="form-label">Start</label><input v-model="aForm.start_at" type="datetime-local" class="form-control"></div>
                <div class="col-6"><label class="form-label">End</label><input v-model="aForm.end_at" type="datetime-local" class="form-control"></div>
                <div class="col-6"><label class="form-label">Mode</label><select v-model="aForm.mode" class="form-select"><option value="online">Online</option><option value="offline">Office</option></select></div>
                <div class="col-6"><label class="form-label">Status</label><select v-model="aForm.status" class="form-select"><option v-for="s in ['requested', 'confirmed', 'completed', 'cancelled', 'no_show']" :key="s" :value="s">{{ s.replace('_', ' ') }}</option></select></div>
                <div class="col-12"><label class="form-label">Branch</label><input v-model="aForm.branch" class="form-control"></div>
                <div class="col-12"><label class="form-label">Notes</label><textarea v-model="aForm.notes" class="form-control" rows="3"></textarea></div>
            </div>
        </form-modal>
    </div>
</template>

<script>
import FormModal from "../../components/formModal";

const API = 'api/v1/admin/matrimony';
// API times are UTC ISO strings; <input type="datetime-local"> needs local time without a zone.
const local = (iso) => {
    if (!iso) return '';
    const d = new Date(iso);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

export default {
    name: "matrimonyServiceList",
    components: { FormModal },
    data() {
        return { tab: 'appointments', days: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], consultants: [], appointments: [], cForm: { schedules: [] }, aForm: {} };
    },
    methods: {
        load() {
            this.adminRequest('get', `${API}/consultants`, {}, { silent: true }).then((r) => { this.consultants = r; }).catch(() => {});
            this.adminRequest('get', `${API}/appointments`, {}, { silent: true, params: { perPage: 100 } }).then((r) => { this.appointments = r.data; }).catch(() => {});
        },
        editConsultant(c) {
            this.cForm = c ? { id: c.id, branch: c.branch, bio: c.bio, is_active: c.is_active, schedules: c.schedules.map((s) => ({ weekday: s.weekday, start_time: s.start_time.slice(0, 5), end_time: s.end_time.slice(0, 5) })) }
                : { user_id: null, branch: '', bio: '', is_active: true, schedules: [] };
            this.openModal('matConsultantModal', 'Consultant', false, false);
        },
        saveConsultant() {
            const f = this.cForm;
            const body = { branch: f.branch, bio: f.bio, is_active: !!f.is_active, schedules: f.schedules };
            if (!f.id) body.user_id = f.user_id;
            const req = f.id ? this.adminRequest('put', `${API}/consultants/${f.id}`, body) : this.adminRequest('post', `${API}/consultants`, body);
            req.then(() => { this.closeModal('matConsultantModal', false); this.load(); }).catch(() => {});
        },
        editAppointment(a) {
            this.aForm = a ? { id: a.id, consultant_id: (this.consultants.find((c) => c.user && c.user.name === a.consultant) || {}).id, start_at: local(a.start_at), end_at: local(a.end_at), mode: a.mode, status: a.status, branch: a.branch, notes: a.notes }
                : { profile_code: '', consultant_id: (this.consultants[0] || {}).id, start_at: '', end_at: '', mode: 'online', status: 'confirmed', branch: '', notes: '' };
            this.openModal('matAppointmentModal', 'Appointment', false, false);
        },
        saveAppointment() {
            const f = { ...this.aForm };
            const id = f.id;
            delete f.id;
            const req = id ? this.adminRequest('put', `${API}/appointments/${id}`, f) : this.adminRequest('post', `${API}/appointments`, f);
            req.then(() => { this.closeModal('matAppointmentModal', false); this.load(); }).catch(() => {});
        },
        assign() {
            const options = this.consultants.reduce((o, c) => ({ ...o, [c.id]: (c.user && c.user.name) || c.id }), { '': 'Remove assignment' });
            this.$swal({ title: 'Dedicated executive', html: 'Member profile code, then choose a consultant.', input: 'text', inputPlaceholder: 'MB-123456', showCancelButton: true }).then((res) => {
                if (!res.value) return;
                const code = res.value.trim();
                this.$swal({ title: `Executive for ${code}`, input: 'select', inputOptions: options, showCancelButton: true }).then((r2) => {
                    if (r2.value === undefined) return;
                    this.adminRequest('post', `${API}/assignments`, { profile_code: code, consultant_id: r2.value ? Number(r2.value) : null }).catch(() => {});
                });
            });
        },
    },
    mounted() {
        this.load();
    },
}
</script>
