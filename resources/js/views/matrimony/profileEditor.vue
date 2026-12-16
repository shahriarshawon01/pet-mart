<template>
    <form-modal modal-id="matEditorModal" modal-size="modal-lg" :title="`Edit ${code}`" submit-text="Save section" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="save">
        <div class="pm-tabs mb-3" role="tablist">
            <button v-for="(label, key) in sections" :key="key" type="button" role="tab" :class="{ 'is-active': section === key }" @click="section = key">{{ label }}</button>
        </div>
        <p class="text-muted small">Staff edits go live at once and are recorded in the audit log. Save each section separately.</p>

        <div v-if="section === 'basic'" class="row g-3">
            <div class="col-md-6"><label class="form-label">Name on profile</label><input v-model="f.basic.display_name" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Profile for</label><select v-model="f.basic.created_for" class="form-select"><option v-for="c in L.created_for" :key="c" :value="c">{{ c }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Date of birth</label><input v-model="f.basic.birth_date" type="date" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Height (cm)</label><input v-model.number="f.basic.height_cm" type="number" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Religion</label><select v-model="f.basic.religion_id" class="form-select"><option v-for="r in L.religions" :key="r.id" :value="r.id">{{ r.name }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Marital status</label><select v-model="f.basic.marital_status" class="form-select"><option v-for="m in L.marital_statuses" :key="m" :value="m">{{ m.replace('_', ' ') }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Children</label><input v-model.number="f.basic.children_count" type="number" min="0" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Occupation</label><select v-model="f.basic.occupation_id" class="form-select"><option :value="null">—</option><option v-for="o in L.occupations" :key="o.id" :value="o.id">{{ o.name }}</option></select></div>
            <div class="col-12"><label class="form-label">Job details</label><input v-model="f.basic.occupation_detail" class="form-control"></div>
            <div class="col-12"><label class="form-label">About</label><textarea v-model="f.basic.about" class="form-control" rows="3"></textarea></div>
        </div>

        <div v-if="section === 'addresses'" class="row g-3">
            <div class="col-md-6"><label class="form-label">Country</label><select v-model="f.address.country_id" class="form-select"><option v-for="c in L.countries" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
            <div class="col-md-6"><label class="form-label">Residency</label><select v-model="f.address.residency_status" class="form-select"><option :value="null">—</option><option v-for="r in ['citizen', 'permanent_resident', 'work_permit', 'student_visa', 'other']" :key="r" :value="r">{{ r.replace('_', ' ') }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Division</label><select v-model="f.address.division" class="form-select" @change="f.address.district = null; f.address.area = null"><option :value="null">—</option><option v-for="d in (L.locations || {}).divisions" :key="d.id" :value="d.id">{{ d.name }}</option></select></div>
            <div class="col-md-4"><label class="form-label">District</label><select v-model="f.address.district" class="form-select" @change="f.address.area = null"><option :value="null">—</option><option v-for="d in children('districts', f.address.division)" :key="d.id" :value="d.id">{{ d.name }}</option></select></div>
            <div class="col-md-4"><label class="form-label">Area</label><select v-model="f.address.area" class="form-select"><option :value="null">—</option><option v-for="d in children('areas', f.address.district)" :key="d.id" :value="d.id">{{ d.name }}</option></select></div>
            <div class="col-12"><label class="form-label">Street address (private)</label><input v-model="f.address.address_line" class="form-control"></div>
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

export default {
    name: "profileEditor",
    components: { FormModal },
    props: { profile: { type: Object, default: null } },
    data() {
        return { section: 'basic', sections: { basic: 'Basic', addresses: 'Address', contact: 'Contact' }, L: { created_for: [], religions: [], marital_statuses: [], occupations: [], countries: [] }, f: { basic: {}, address: {}, contact: {} } };
    },
    computed: {
        code() { return this.profile ? this.profile.code : ''; },
    },
    watch: {
        profile: { immediate: true, handler(p) { if (p) this.fill(p); } },
    },
    methods: {
        children(level, parentId) {
            return parentId ? ((this.L.locations || {})[level] || []).filter((l) => l.parent_id === parentId) : [];
        },
        fill(p) {
            const present = (p.addresses && p.addresses.present) || {};
            this.f = { basic: { ...p.basic }, address: { country_id: present.country_id, residency_status: present.residency_status || null, address_line: present.address_line, division: null, district: null, area: null }, contact: { ...(p.contact || { show_guardian_instead: false }) } };
            this.f.contact.phone = this.localPhone(this.f.contact.phone);
            this.f.contact.guardian_phone = this.localPhone(this.f.contact.guardian_phone) || null;
            loadLookups(this).then((l) => {
                this.L = l;
                if (!this.f.address.country_id) this.$set(this.f.address, 'country_id', (l.countries.find((c) => c.iso2 === 'BD') || {}).id);
                this.placeLocation(present.location_id);
            }).catch(() => {});
        },
        placeLocation(id) {
            const t = this.L.locations || {};
            const area = (t.areas || []).find((a) => a.id === id);
            const district = (t.districts || []).find((d) => d.id === (area ? area.parent_id : id));
            const division = (t.divisions || []).find((d) => d.id === (district ? district.parent_id : id));
            Object.assign(this.f.address, { area: area ? area.id : null, district: district ? district.id : null, division: division ? division.id : null });
        },
        save() {
            if (this.section === 'contact') {
                const c = this.f.contact;
                const phoneError = this.bdPhoneError(c.phone) || this.bdPhoneError(c.guardian_phone, !!c.show_guardian_instead);
                if (phoneError) { this.$toastr('error', phoneError, 'Phone'); return; }
            }
            const a = this.f.address;
            const body = {
                basic: () => { const b = { ...this.f.basic }; delete b.gender; return b; },
                addresses: () => ({ present: { country_id: a.country_id, location_id: a.area || a.district || a.division || null, address_line: a.address_line || null, residency_status: a.residency_status } }),
                contact: () => this.f.contact,
            }[this.section]();
            this.adminRequest('put', `api/v1/admin/matrimony/profiles/${this.profile.id}/${this.section}`, body).then(() => this.$emit('saved')).catch(() => {});
        },
    },
}
</script>
