<template>
    <form-modal modal-id="matEditorModal" modal-size="modal-xl" :title="`Edit ${code}`" submit-text="Save section" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="save">
        <div class="pm-tabs mb-3" role="tablist">
            <button v-for="(label, key) in sections" :key="key" type="button" role="tab" :class="{ 'is-active': section === key }" @click="section = key">{{ label }}</button>
        </div>
        <p class="text-muted small">Staff edits go live at once and are recorded in the audit log. Save each section separately.</p>

        <div v-if="section === 'basic'" class="row g-3">
            <div class="col-md-6"><label class="form-label">Name on profile <span class="req">*</span></label><input v-model="f.basic.display_name" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Profile for <span class="req">*</span></label><select v-model="f.basic.created_for" class="form-select"><option v-for="c in L.created_for" :key="c" :value="c">{{ c }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Gender <span class="req">*</span></label><select v-model="f.basic.gender" class="form-select"><option value="male">Male</option><option value="female">Female</option></select></div>
            <div class="col-md-4"><label class="form-label">Date of birth <span class="req">*</span></label><input v-model="f.basic.birth_date" type="date" class="form-control"><small class="text-muted">Minimum age: 18 for women, 21 for men.</small></div>
            <div class="col-md-4"><label class="form-label">Marital status <span class="req">*</span></label><select v-model="f.basic.marital_status" class="form-select"><option v-for="m in L.marital_statuses" :key="m" :value="m">{{ words(m) }}</option></select></div>
            <div v-if="corrected" class="col-12">
                <div class="alert alert-warning mb-2 py-2 small">Changing gender or date of birth changes who sees this biodata. A gender change withdraws the member's pending interests and contact requests. The member gets an SMS.</div>
                <label class="form-label">Reason for the correction <span class="req">*</span></label>
                <input v-model="f.reason" class="form-control" maxlength="300" placeholder="e.g. Member chose the wrong gender when signing up (confirmed by phone)">
            </div>
            <div class="col-md-3"><label class="form-label">Height (cm)</label><input v-model.number="f.basic.height_cm" type="number" min="120" max="230" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Weight (kg)</label><input v-model.number="f.basic.weight_kg" type="number" min="30" max="200" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Blood group</label><select v-model="f.basic.blood_group" class="form-select"><option :value="null">—</option><option v-for="b in L.blood_groups" :key="b" :value="b">{{ b }}</option></select></div>
            <div class="col-md-3"><label class="form-label">Children</label><input v-model.number="f.basic.children_count" type="number" min="0" max="10" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Religion <span class="req">*</span></label><select v-model="f.basic.religion_id" class="form-select"><option v-for="r in L.religions" :key="r.id" :value="r.id">{{ r.name }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Caste</label><select v-model="f.basic.caste_id" class="form-select"><option :value="null">—</option><option v-for="c in L.castes" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Occupation</label><select v-model="f.basic.occupation_id" class="form-select"><option :value="null">—</option><option v-for="o in L.occupations" :key="o.id" :value="o.id">{{ o.name }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Monthly income</label><select v-model="f.basic.income_range_id" class="form-select"><option :value="null">—</option><option v-for="i in L.income_ranges" :key="i.id" :value="i.id">{{ i.name }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Family type</label><select v-model="f.basic.family_type" class="form-select"><option :value="null">—</option><option v-for="t in ['nuclear', 'joint']" :key="t" :value="t">{{ words(t) }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Family economic status</label><select v-model="f.basic.family_economic_status" class="form-select"><option :value="null">—</option><option v-for="t in ['lower', 'lower_middle', 'middle', 'upper_middle', 'upper']" :key="t" :value="t">{{ words(t) }}</option></select></div>
            <div class="col-12"><label class="form-label">Job details</label><input v-model="f.basic.occupation_detail" class="form-control" maxlength="150"></div>
            <div class="col-12"><label class="form-label">About</label><textarea v-model="f.basic.about" class="form-control" rows="3" maxlength="2000"></textarea></div>
        </div>

        <div v-if="section === 'addresses'">
            <div v-for="type in ['present', 'permanent']" :key="type" class="row g-3 mb-3">
                <div class="col-12 d-flex align-items-center gap-3">
                    <h6 class="mb-0">{{ type === 'present' ? 'Present address *' : 'Permanent address' }}</h6>
                    <label v-if="type === 'permanent'" class="small"><input v-model="f.hasPermanent" type="checkbox"> Has a permanent address</label>
                </div>
                <template v-if="type === 'present' || f.hasPermanent">
                    <div class="col-md-6"><label class="form-label">Country</label><select v-model="f.addr[type].country_id" class="form-select"><option v-for="c in L.countries" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
                    <div class="col-md-6"><label class="form-label">Residency</label><select v-model="f.addr[type].residency_status" class="form-select"><option :value="null">—</option><option v-for="r in ['citizen', 'permanent_resident', 'work_permit', 'student_visa', 'other']" :key="r" :value="r">{{ words(r) }}</option></select></div>
                    <div class="col-md-4"><label class="form-label">Division</label><select v-model="f.addr[type].division" class="form-select" @change="f.addr[type].district = null; f.addr[type].area = null"><option :value="null">—</option><option v-for="d in (L.locations || {}).divisions" :key="d.id" :value="d.id">{{ d.name }}</option></select></div>
                    <div class="col-md-4"><label class="form-label">District</label><select v-model="f.addr[type].district" class="form-select" @change="f.addr[type].area = null"><option :value="null">—</option><option v-for="d in children('districts', f.addr[type].division)" :key="d.id" :value="d.id">{{ d.name }}</option></select></div>
                    <div class="col-md-4"><label class="form-label">Area</label><select v-model="f.addr[type].area" class="form-select"><option :value="null">—</option><option v-for="d in children('areas', f.addr[type].district)" :key="d.id" :value="d.id">{{ d.name }}</option></select></div>
                    <div class="col-12"><label class="form-label">Street address (private)</label><input v-model="f.addr[type].address_line" class="form-control" maxlength="255"></div>
                </template>
            </div>
        </div>

        <div v-if="section === 'educations'">
            <div v-for="(e, i) in f.educations" :key="i" class="row g-2 align-items-end border-bottom pb-2 mb-2">
                <div class="col-md-3"><label class="form-label">Level <span class="req">*</span></label><select v-model="e.education_level_id" class="form-select"><option v-for="l in L.education_levels" :key="l.id" :value="l.id">{{ l.name }}</option></select></div>
                <div class="col-md-3"><label class="form-label">Subject</label><input v-model="e.subject" class="form-control" maxlength="120"></div>
                <div class="col-md-3"><label class="form-label">Institution</label><input v-model="e.institution" class="form-control" maxlength="150"></div>
                <div class="col-md-1"><label class="form-label">Year</label><input v-model.number="e.passing_year" type="number" class="form-control"></div>
                <div class="col-md-1"><label class="form-label">Result</label><input v-model="e.result" class="form-control" maxlength="30"></div>
                <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm" title="Remove" @click="f.educations.splice(i, 1)"><i class="fa-solid fa-trash"></i></button></div>
            </div>
            <button v-if="f.educations.length < 6" type="button" class="btn btn-outline-primary btn-sm" @click="f.educations.push({ education_level_id: null, subject: null, institution: null, passing_year: null, result: null })"><i class="fa-solid fa-plus"></i> Add education</button>
        </div>

        <div v-if="section === 'family'">
            <div v-for="(m, i) in f.family" :key="i" class="row g-2 align-items-end border-bottom pb-2 mb-2">
                <div class="col-md-2"><label class="form-label">Relation <span class="req">*</span></label><select v-model="m.relation" class="form-select"><option v-for="r in ['father', 'mother', 'brother', 'sister', 'other']" :key="r" :value="r">{{ words(r) }}</option></select></div>
                <div class="col-md-2"><label class="form-label">Occupation</label><select v-model="m.occupation_id" class="form-select"><option :value="null">—</option><option v-for="o in L.occupations" :key="o.id" :value="o.id">{{ o.name }}</option></select></div>
                <div class="col-md-2"><label class="form-label">Job details</label><input v-model="m.occupation_detail" class="form-control" maxlength="150"></div>
                <div class="col-md-2"><label class="form-label">Marital status</label><select v-model="m.marital_status" class="form-select"><option :value="null">—</option><option v-for="s in ['never_married', 'married', 'divorced', 'widowed']" :key="s" :value="s">{{ words(s) }}</option></select></div>
                <div class="col-md-2"><label class="form-label">Note</label><input v-model="m.note" class="form-control" maxlength="255"></div>
                <div class="col-md-1"><label class="small"><input v-model="m.is_alive" type="checkbox"> Alive</label></div>
                <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm" title="Remove" @click="f.family.splice(i, 1)"><i class="fa-solid fa-trash"></i></button></div>
            </div>
            <button v-if="f.family.length < 15" type="button" class="btn btn-outline-primary btn-sm" @click="f.family.push({ relation: 'brother', occupation_id: null, occupation_detail: null, is_alive: true, marital_status: null, note: null })"><i class="fa-solid fa-plus"></i> Add family member</button>
        </div>

        <div v-if="section === 'answers'" class="row g-3">
            <div v-for="q in L.questions" :key="q.key" class="col-md-6">
                <label class="form-label">{{ q.label }} <span v-if="q.is_required" class="req">*</span></label>
                <select v-if="q.type === 'select'" v-model="f.answers[q.key]" class="form-select"><option :value="null">—</option><option v-for="o in q.options" :key="o" :value="o">{{ o }}</option></select>
                <div v-else-if="q.type === 'multiselect'"><label v-for="o in q.options" :key="o" class="me-3 small"><input v-model="f.answers[q.key]" type="checkbox" :value="o"> {{ o }}</label></div>
                <select v-else-if="q.type === 'boolean'" v-model="f.answers[q.key]" class="form-select"><option :value="null">—</option><option value="1">Yes</option><option value="0">No</option></select>
                <input v-else-if="q.type === 'number'" v-model="f.answers[q.key]" type="number" class="form-control">
                <textarea v-else-if="q.type === 'textarea'" v-model="f.answers[q.key]" class="form-control" rows="2"></textarea>
                <input v-else v-model="f.answers[q.key]" class="form-control">
            </div>
        </div>

        <div v-if="section === 'preference'" class="row g-3">
            <div class="col-md-3"><label class="form-label">Age from</label><input v-model.number="f.preference.age_min" type="number" min="18" max="80" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Age to</label><input v-model.number="f.preference.age_max" type="number" min="18" max="80" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Height from (cm)</label><input v-model.number="f.preference.height_min_cm" type="number" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Height to (cm)</label><input v-model.number="f.preference.height_max_cm" type="number" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Religions</label><div v-for="r in L.religions" :key="r.id" class="small"><label><input v-model="f.preference.religion_ids" type="checkbox" :value="r.id"> {{ r.name }}</label></div></div>
            <div class="col-md-4"><label class="form-label">Marital status</label><div v-for="m in L.marital_statuses" :key="m" class="small"><label><input v-model="f.preference.marital_statuses" type="checkbox" :value="m"> {{ words(m) }}</label></div></div>
            <div class="col-md-4"><label class="form-label">Education</label><div v-for="l in L.education_levels" :key="l.id" class="small"><label><input v-model="f.preference.education_level_ids" type="checkbox" :value="l.id"> {{ l.name }}</label></div></div>
            <div class="col-md-12"><label class="form-label">Divisions</label><div class="d-flex flex-wrap gap-3 small"><label v-for="d in (L.locations || {}).divisions" :key="d.id"><input v-model="f.preference.location_ids" type="checkbox" :value="d.id"> {{ d.name }}</label></div></div>
            <div class="col-12"><label class="form-label">Note</label><textarea v-model="f.preference.note" class="form-control" rows="2" maxlength="1000"></textarea></div>
        </div>

        <div v-if="section === 'contact'" class="row g-3">
            <div class="col-md-6"><label class="form-label">Phone <span class="req">*</span></label><input v-model="f.contact.phone" v-bd-phone class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input v-model="f.contact.email" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Guardian name</label><input v-model="f.contact.guardian_name" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Relation</label><input v-model="f.contact.guardian_relation" class="form-control" placeholder="father"></div>
            <div class="col-md-4"><label class="form-label">Guardian phone</label><input v-model="f.contact.guardian_phone" v-bd-phone class="form-control"></div>
            <div class="col-12"><label><input v-model="f.contact.show_guardian_instead" type="checkbox"> Give members the guardian's number instead</label></div>
        </div>
    </form-modal>
</template>

<script>
import FormModal from "../../components/formModal";
import { loadLookups } from "./lookups";

const emptyAddress = () => ({ country_id: null, residency_status: null, address_line: null, division: null, district: null, area: null });

export default {
    name: "profileEditor",
    components: { FormModal },
    props: { profile: { type: Object, default: null } },
    data() {
        return {
            section: 'basic',
            sections: { basic: 'Basic', addresses: 'Address', educations: 'Education', family: 'Family', answers: 'Lifestyle', preference: 'Partner preference', contact: 'Contact' },
            L: { created_for: [], religions: [], castes: [], marital_statuses: [], occupations: [], income_ranges: [], education_levels: [], blood_groups: [], countries: [], questions: [] },
            loaded: {},
            f: { basic: {}, reason: '', addr: { present: emptyAddress(), permanent: emptyAddress() }, hasPermanent: false, educations: [], family: [], answers: {}, preference: {}, contact: {} },
        };
    },
    computed: {
        code() { return this.profile ? this.profile.code : ''; },
        // Gender and date of birth decide who sees the biodata, so staff must say why they changed.
        corrected() { return this.f.basic.gender !== this.loaded.gender || this.f.basic.birth_date !== this.loaded.birth_date; },
    },
    watch: {
        profile: { immediate: true, handler(p) { if (p) this.fill(p); } },
    },
    methods: {
        words(v) { return String(v).replace(/_/g, ' '); },
        children(level, parentId) {
            return parentId ? ((this.L.locations || {})[level] || []).filter((l) => l.parent_id === parentId) : [];
        },
        fill(p) {
            const addresses = p.addresses || {};
            const address = (a) => ({ ...emptyAddress(), country_id: a ? a.country_id : null, residency_status: (a && a.residency_status) || null, address_line: a ? a.address_line : null });
            const pref = p.preference || {};
            this.loaded = { gender: p.basic.gender, birth_date: p.basic.birth_date };
            this.f = {
                basic: { ...p.basic },
                reason: '',
                addr: { present: address(addresses.present), permanent: address(addresses.permanent) },
                hasPermanent: !!addresses.permanent,
                educations: (p.educations || []).map((e) => ({ ...e })),
                family: (p.family || []).map((m) => ({ ...m, is_alive: m.is_alive !== false && m.is_alive !== 0 })),
                answers: { ...(p.answers || {}) },
                preference: { age_min: null, age_max: null, height_min_cm: null, height_max_cm: null, note: null, ...pref, religion_ids: [...(pref.religion_ids || [])], marital_statuses: [...(pref.marital_statuses || [])], education_level_ids: [...(pref.education_level_ids || [])], location_ids: [...(pref.location_ids || [])] },
                contact: { ...(p.contact || { show_guardian_instead: false }) },
            };
            this.f.contact.phone = this.localPhone(this.f.contact.phone);
            this.f.contact.guardian_phone = this.localPhone(this.f.contact.guardian_phone) || null;
            loadLookups(this).then((l) => {
                this.L = l;
                // Multi-select answers need an array for the checkboxes.
                (l.questions || []).forEach((q) => {
                    if (q.type === 'multiselect' && !Array.isArray(this.f.answers[q.key])) this.$set(this.f.answers, q.key, []);
                    else if (!(q.key in this.f.answers)) this.$set(this.f.answers, q.key, null);
                });
                const bd = (l.countries.find((c) => c.iso2 === 'BD') || {}).id;
                ['present', 'permanent'].forEach((type) => {
                    if (!this.f.addr[type].country_id) this.f.addr[type].country_id = bd;
                    this.placeLocation(type, (addresses[type] || {}).location_id);
                });
            }).catch(() => {});
        },
        placeLocation(type, id) {
            const t = this.L.locations || {};
            const area = (t.areas || []).find((a) => a.id === id);
            const district = (t.districts || []).find((d) => d.id === (area ? area.parent_id : id));
            const division = (t.divisions || []).find((d) => d.id === (district ? district.parent_id : id));
            Object.assign(this.f.addr[type], { area: area ? area.id : null, district: district ? district.id : null, division: division ? division.id : null });
        },
        addressBody(a) {
            return { country_id: a.country_id, location_id: a.area || a.district || a.division || null, address_line: a.address_line || null, residency_status: a.residency_status };
        },
        save() {
            if (this.section === 'contact') {
                const c = this.f.contact;
                const phoneError = this.bdPhoneError(c.phone) || this.bdPhoneError(c.guardian_phone, !!c.show_guardian_instead);
                if (phoneError) { this.$toastr('error', phoneError, 'Phone'); return; }
            }
            if (this.section === 'basic' && this.corrected && (this.f.reason || '').trim().length < 5) {
                this.$toastr('error', 'Write why the gender or date of birth is being changed.', 'Reason needed');
                return;
            }
            const blank = (v) => v === null || v === undefined || v === '' || (Array.isArray(v) && !v.length);
            const body = {
                basic: () => ({ ...this.f.basic, ...(this.corrected ? { reason: this.f.reason.trim() } : {}) }),
                addresses: () => ({ present: this.addressBody(this.f.addr.present), permanent: this.f.hasPermanent ? this.addressBody(this.f.addr.permanent) : null }),
                educations: () => ({ items: this.f.educations }),
                family: () => ({ items: this.f.family }),
                answers: () => ({ answers: Object.fromEntries(Object.entries(this.f.answers).filter(([, v]) => !blank(v))) }),
                preference: () => this.f.preference,
                contact: () => this.f.contact,
            }[this.section]();
            this.adminRequest('put', `api/v1/admin/matrimony/profiles/${this.profile.id}/${this.section}`, body).then(() => {
                if (this.section === 'basic') this.loaded = { gender: this.f.basic.gender, birth_date: this.f.basic.birth_date };
                this.f.reason = '';
                this.$emit('saved');
            }).catch(() => {});
        },
    },
}
</script>
