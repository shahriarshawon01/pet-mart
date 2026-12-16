<template>
    <form-modal modal-id="matProfileModal" modal-size="modal-xl" :title="title" :is-enable-footer="false" :reset-form-data="false" :reset-form-data-on-close-icon="false">
        <div v-if="!data" class="text-center py-5"><span class="spinner-border text-success"></span></div>
        <div v-else>
            <div class="d-flex flex-wrap align-items-center gap-12 mb-3">
                <span class="pm-badge" :class="statusTone(p.status)">{{ capitalize(p.status) }}</span>
                <span v-if="p.is_verified" class="pm-badge is-success"><i class="fa-solid fa-circle-check"></i> NID verified</span>
                <span class="pm-badge no-dot">{{ p.completeness_percent }}% complete</span>
                <span v-if="data.account" class="text-muted small">Account: {{ data.account.name }} · {{ data.account.phone }}</span>
                <span v-if="p.rejection_reason" class="text-danger small">Reason: {{ p.rejection_reason }}</span>
            </div>

            <div v-if="data.revision" class="alert alert-warning">
                <strong>Edits waiting for review</strong> ({{ Object.keys(data.revision.changes).join(', ') }}).
                <div v-for="(changes, section) in data.revision.changes" :key="section" class="mt-2">
                    <div class="fw-600 text-capitalize">{{ section }}</div>
                    <table class="table table-sm mb-1">
                        <tbody>
                            <tr v-for="(value, key) in flat(changes)" :key="key" :class="{ 'table-warning': String(value) !== String(current(section, key)) }">
                                <td class="text-muted" style="width: 30%">{{ key }}</td>
                                <td style="width: 35%"><del class="text-muted">{{ current(section, key) }}</del></td>
                                <td>{{ value }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="can('matrimony_profile_approve')" class="d-flex gap-2 mt-2">
                    <button type="button" class="btn btn-sm btn-success" @click="$emit('revision', data.revision.id, 'approve')"><i class="fa-solid fa-check"></i> Approve edits</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" @click="$emit('revision', data.revision.id, 'reject')">Reject edits</button>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-4">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <div v-for="ph in p.photos" :key="ph.id" class="text-center">
                            <a :href="ph.url" target="_blank" rel="noopener"><img :src="ph.url" alt="" style="width: 96px; height: 120px; object-fit: cover; border-radius: 8px"></a>
                            <div class="small"><span class="pm-badge no-dot" :class="statusTone(ph.status)">{{ ph.status }}</span><span v-if="ph.is_primary" class="small"> · main</span></div>
                        </div>
                        <p v-if="!p.photos.length" class="text-muted">No photos.</p>
                    </div>
                    <h6>Contact (private)</h6>
                    <dl v-if="p.contact" class="small">
                        <dt>Phone</dt><dd>{{ p.contact.phone }}</dd>
                        <dt v-if="p.contact.email">Email</dt><dd v-if="p.contact.email">{{ p.contact.email }}</dd>
                        <dt v-if="p.contact.guardian_name">Guardian</dt><dd v-if="p.contact.guardian_name">{{ p.contact.guardian_name }} ({{ p.contact.guardian_relation }}) {{ p.contact.guardian_phone }}</dd>
                        <dd v-if="p.contact.show_guardian_instead" class="text-muted">Shows guardian's number to members</dd>
                    </dl>
                    <p v-else class="text-muted small">Not added.</p>
                </div>
                <div class="col-lg-8">
                    <dl class="row small">
                        <template v-for="(value, label) in summary">
                            <dt :key="'l' + label" class="col-sm-4 text-muted">{{ label }}</dt>
                            <dd :key="'v' + label" class="col-sm-8">{{ value || '—' }}</dd>
                        </template>
                    </dl>
                    <p v-if="v.about" class="small" style="white-space: pre-line">{{ v.about }}</p>
                    <h6 v-if="v.educations.length">Education</h6>
                    <ul class="small"><li v-for="(e, i) in v.educations" :key="i">{{ e.level && e.level.name }} {{ e.subject }} — {{ e.institution }} {{ e.passing_year }}</li></ul>
                    <h6 v-if="v.family.length">Family</h6>
                    <ul class="small"><li v-for="(m, i) in v.family" :key="i" class="text-capitalize">{{ m.relation }}: {{ (m.occupation && m.occupation.name) || m.occupation_detail || '—' }}{{ m.is_alive === false ? ' (late)' : '' }}</li></ul>
                    <h6 v-if="v.answers.length">Answers</h6>
                    <ul class="small"><li v-for="a in v.answers" :key="a.key">{{ a.question }}: <strong>{{ Array.isArray(a.value) ? a.value.join(', ') : a.value }}</strong></li></ul>
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-md-6">
                    <h6>Reports ({{ data.reports.length }})</h6>
                    <ul class="small"><li v-for="r in data.reports" :key="r.id">{{ r.reason && r.reason.name }} — {{ r.status }} · {{ timeAgo(r.created_at) }}</li></ul>
                    <h6>Orders</h6>
                    <ul class="small"><li v-for="o in data.orders" :key="o.id">{{ o.invoice_no }} · {{ o.plan && o.plan.name }} · ৳{{ o.amount }} · {{ o.status }}</li></ul>
                </div>
                <div class="col-md-6">
                    <h6>History</h6>
                    <ul class="small"><li v-for="h in data.history" :key="h.id">{{ h.action.replace('matrimony.', '') }} — {{ h.actor ? h.actor.name : 'system' }} · {{ timeAgo(h.created_at) }}</li></ul>
                </div>
            </div>
        </div>
    </form-modal>
</template>

<script>
import FormModal from "../../components/formModal";

export default {
    name: "profileDetail",
    components: { FormModal },
    props: { data: { type: Object, default: null } },
    computed: {
        p() { return this.data ? this.data.profile : {}; },
        v() { return this.p.view_as_others || { educations: [], family: [], answers: [] }; },
        title() { return this.data ? `${this.v.name} · ${this.p.code}` : 'Profile'; },
        summary() {
            const v = this.v;
            const name = (x) => (x && x.name) || '';
            return {
                'Profile for': v.created_for, 'Gender': v.gender, 'Age': v.age, 'Height': v.height_cm ? `${v.height_cm} cm` : '',
                'Marital status': (v.marital_status || '').replace('_', ' '), 'Children': v.children_count, 'Religion': name(v.religion), 'Caste': name(v.caste),
                'Occupation': [name(v.occupation), v.occupation_detail].filter(Boolean).join(' — '), 'Income': name(v.income_range),
                'Lives in': v.location ? [name(v.location.location), name(v.location.country)].filter(Boolean).join(', ') : '',
                'Family': [v.family_type, (v.family_economic_status || '').replace('_', ' ')].filter(Boolean).join(', '),
                'Photo privacy': this.p.photo_visibility,
            };
        },
    },
    methods: {
        flat(obj, prefix = '') {
            return Object.keys(obj || {}).reduce((out, key) => {
                const val = obj[key];
                const k = prefix ? `${prefix}.${key}` : key;
                if (val && typeof val === 'object' && !Array.isArray(val)) Object.assign(out, this.flat(val, k));
                else out[k] = Array.isArray(val) ? JSON.stringify(val) : val;
                return out;
            }, {});
        },
        current(section, key) {
            const source = section === 'basic' ? this.p.basic : this.p[section];
            const val = key.split('.').reduce((o, k) => (o == null ? o : o[k]), source);
            return val == null ? '' : (typeof val === 'object' ? JSON.stringify(val) : val);
        },
    },
}
</script>
