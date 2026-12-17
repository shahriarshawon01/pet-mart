<template>
    <form-modal modal-id="matProfileModal" modal-size="modal-xl" :title="title" :is-enable-footer="false" :reset-form-data="false" :reset-form-data-on-close-icon="false">
        <div v-if="!data" class="text-center py-5"><span class="spinner-border text-success"></span></div>
        <div v-else class="mp">
            <!-- Header: who this is, at a glance -->
            <div class="mp-head">
                <img v-if="mainPhoto" :src="mainPhoto.url" alt="" class="mp-avatar">
                <div v-else class="mp-avatar mp-avatar-empty"><i class="fa-solid fa-user"></i></div>
                <div class="mp-head-body">
                    <div class="mp-name">{{ p.basic.display_name }} <span class="mp-code">{{ p.code }}</span></div>
                    <div class="mp-facts">{{ headline }}</div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                        <span class="pm-badge" :class="statusTone(p.status)">{{ capitalize(p.status) }}</span>
                        <span v-if="p.is_verified" class="pm-badge is-success"><i class="fa-solid fa-circle-check"></i> NID verified</span>
                        <span v-if="data.deleted" class="pm-badge is-danger">Deleted by member</span>
                        <span class="pm-badge no-dot">{{ p.completeness_percent }}% complete</span>
                    </div>
                    <div v-if="p.rejection_reason" class="text-danger small mt-2"><i class="fa-solid fa-circle-info"></i> {{ p.rejection_reason }}</div>
                </div>
                <div v-if="data.account" class="mp-account">
                    <div class="mp-label">Account</div>
                    <div class="fw-600">{{ data.account.name }}</div>
                    <div>{{ localPhone(data.account.phone) }}</div>
                    <div v-if="data.account.email" class="text-muted">{{ data.account.email }}</div>
                    <div class="text-muted">Joined {{ date(data.account.created_at) }}</div>
                </div>
            </div>

            <!-- Pending member edits: only what really changes -->
            <div v-if="data.revision" class="mp-review">
                <div class="mp-review-head">
                    <div>
                        <div class="fw-600"><i class="fa-solid fa-pen-to-square"></i> Changes waiting for review</div>
                        <div class="small text-muted">{{ changeCount }} {{ changeCount === 1 ? 'change' : 'changes' }} · the live biodata shows the old values until you approve.</div>
                    </div>
                    <div v-if="can('matrimony_profile_approve')" class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" @click="$emit('revision', data.revision.id, 'reject')">Reject</button>
                        <button type="button" class="btn btn-sm btn-success" @click="$emit('revision', data.revision.id, 'approve')"><i class="fa-solid fa-check"></i> Approve changes</button>
                    </div>
                </div>
                <div v-for="s in review" :key="s.section" class="mp-review-section">
                    <div class="mp-label">{{ s.title }}</div>
                    <p v-if="!s.rows.length" class="small text-muted mb-0">Saved again with no change.</p>
                    <table v-else class="mp-diff">
                        <thead><tr><th>Field</th><th>Now</th><th>Requested</th></tr></thead>
                        <tbody>
                            <tr v-for="r in s.rows" :key="r.label" :class="{ 'is-key': r.important }">
                                <td class="mp-diff-field">{{ r.label }} <span v-if="r.important" class="pm-badge is-warning no-dot ms-1">Check</span></td>
                                <td class="mp-diff-old"><span v-for="(line, i) in r.before" :key="i" class="d-block">{{ line }}</span></td>
                                <td class="mp-diff-new"><span v-for="(line, i) in r.after" :key="i" class="d-block">{{ line }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-4">
                    <div class="mp-card">
                        <div class="mp-card-title">Photos <span class="text-muted fw-normal">({{ p.photos.length }})</span></div>
                        <div v-if="p.photos.length" class="mp-photos">
                            <a v-for="ph in p.photos" :key="ph.id" :href="ph.url" target="_blank" rel="noopener" class="mp-photo">
                                <img :src="ph.url" alt="">
                                <span class="mp-photo-tag" :class="'is-' + ph.status">{{ ph.status }}{{ ph.is_primary ? ' · main' : '' }}</span>
                            </a>
                        </div>
                        <p v-else class="text-muted small mb-0">No photos yet.</p>
                        <div class="small text-muted mt-2">Photo privacy: {{ photoPrivacy }}</div>
                    </div>

                    <div class="mp-card">
                        <div class="mp-card-title"><i class="fa-solid fa-lock text-muted"></i> Contact (private)</div>
                        <template v-if="p.contact">
                            <div class="mp-kv"><span>Phone</span><strong>{{ localPhone(p.contact.phone) }}</strong></div>
                            <div v-if="p.contact.email" class="mp-kv"><span>Email</span><strong>{{ p.contact.email }}</strong></div>
                            <div v-if="p.contact.guardian_name" class="mp-kv"><span>Guardian</span><strong>{{ p.contact.guardian_name }}<template v-if="p.contact.guardian_relation"> ({{ p.contact.guardian_relation }})</template></strong></div>
                            <div v-if="p.contact.guardian_phone" class="mp-kv"><span>Guardian phone</span><strong>{{ localPhone(p.contact.guardian_phone) }}</strong></div>
                            <div v-if="p.contact.show_guardian_instead" class="small text-muted mt-1">Members get the guardian's number.</div>
                        </template>
                        <p v-else class="text-muted small mb-0">Not added.</p>
                    </div>

                    <div class="mp-card">
                        <div class="mp-card-title">Address</div>
                        <div v-for="type in ['present', 'permanent']" :key="type" class="mp-kv">
                            <span>{{ capitalize(type) }}</span><strong>{{ p.addresses && p.addresses[type] ? addressText(p.addresses[type]).join(' · ') : '—' }}</strong>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="mp-card">
                        <div class="mp-card-title">Personal details</div>
                        <div class="mp-grid">
                            <div v-for="(value, label) in summary" :key="label" class="mp-kv"><span>{{ label }}</span><strong>{{ value || '—' }}</strong></div>
                        </div>
                        <div v-if="p.basic.about" class="mp-about">{{ p.basic.about }}</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mp-card h-100">
                                <div class="mp-card-title">Education</div>
                                <ul v-if="p.educations.length" class="mp-list"><li v-for="(e, i) in p.educations" :key="i">{{ educationText(e) }}</li></ul>
                                <p v-else class="text-muted small mb-0">Not added.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mp-card h-100">
                                <div class="mp-card-title">Family</div>
                                <ul v-if="p.family.length" class="mp-list"><li v-for="(m, i) in p.family" :key="i">{{ familyText(m) }}</li></ul>
                                <p v-else class="text-muted small mb-0">Not added.</p>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-0">
                        <div class="col-md-6">
                            <div class="mp-card h-100">
                                <div class="mp-card-title">Lifestyle</div>
                                <div v-for="a in answers" :key="a.key" class="mp-kv"><span>{{ a.label }}</span><strong>{{ a.value }}</strong></div>
                                <p v-if="!answers.length" class="text-muted small mb-0">Not answered.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mp-card h-100">
                                <div class="mp-card-title">Looking for</div>
                                <div v-for="(value, label) in preference" :key="label" class="mp-kv"><span>{{ label }}</span><strong>{{ value }}</strong></div>
                                <p v-if="!Object.keys(preference).length" class="text-muted small mb-0">Not set.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity -->
            <div class="mp-card mt-3">
                <div class="pm-tabs mb-3" role="tablist">
                    <button v-for="(label, key) in tabs" :key="key" type="button" role="tab" :class="{ 'is-active': tab === key }" @click="tab = key">{{ label }}</button>
                </div>
                <ul v-if="tab === 'history'" class="mp-timeline">
                    <li v-for="h in data.history" :key="h.id">
                        <span class="mp-dot"></span>
                        <div><strong>{{ actionText(h.action) }}</strong><span v-if="h.meta && h.meta.reason" class="text-muted"> — {{ h.meta.reason }}</span></div>
                        <div class="small text-muted">{{ h.actor ? h.actor.name : 'System' }} · {{ timeAgo(h.created_at) }}</div>
                    </li>
                    <li v-if="!data.history.length" class="text-muted small">No activity yet.</li>
                </ul>
                <table v-if="tab === 'orders'" class="table table-sm mb-0">
                    <thead><tr><th>Invoice</th><th>Plan</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        <tr v-for="o in data.orders" :key="o.id"><td>{{ o.invoice_no }}</td><td>{{ o.plan && o.plan.name }}</td><td>৳{{ o.amount }}</td><td><span class="pm-badge" :class="statusTone(o.status)">{{ o.status }}</span></td><td>{{ date(o.created_at) }}</td></tr>
                        <tr v-if="!data.orders.length"><td colspan="5" class="text-muted small">No orders.</td></tr>
                    </tbody>
                </table>
                <table v-if="tab === 'reports'" class="table table-sm mb-0">
                    <thead><tr><th>Reason</th><th>Note</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        <tr v-for="r in data.reports" :key="r.id"><td>{{ r.reason && r.reason.name }}</td><td>{{ r.note || '—' }}</td><td><span class="pm-badge" :class="statusTone(r.status)">{{ r.status }}</span></td><td>{{ date(r.created_at) }}</td></tr>
                        <tr v-if="!data.reports.length"><td colspan="4" class="text-muted small">No reports.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </form-modal>
</template>

<script>
import FormModal from "../../components/formModal";
import { loadLookups } from "./lookups";

const SECTION_TITLES = { basic: 'Basic details', addresses: 'Address', educations: 'Education', family: 'Family', answers: 'Lifestyle', preference: 'Partner preference', contact: 'Contact' };
const BASIC_LABELS = {
    display_name: 'Name', created_for: 'Profile for', gender: 'Gender', birth_date: 'Date of birth', marital_status: 'Marital status', children_count: 'Children',
    height_cm: 'Height', weight_kg: 'Weight', blood_group: 'Blood group', religion_id: 'Religion', caste_id: 'Caste', occupation_id: 'Occupation',
    occupation_detail: 'Job details', income_range_id: 'Monthly income', family_type: 'Family type', family_economic_status: 'Family economic status', about: 'About',
};
// Fields that change who sees the biodata; staff should look twice.
const IMPORTANT = ['gender', 'birth_date', 'marital_status', 'religion_id'];

export default {
    name: "profileDetail",
    components: { FormModal },
    props: { data: { type: Object, default: null } },
    data() {
        return { L: {}, tab: 'history' };
    },
    computed: {
        p() { return this.data ? this.data.profile : { basic: {}, photos: [], educations: [], family: [] }; },
        title() { return this.data ? `Biodata · ${this.p.code}` : 'Profile'; },
        tabs() { return { history: `History (${this.data.history.length})`, orders: `Orders (${this.data.orders.length})`, reports: `Reports (${this.data.reports.length})` }; },
        mainPhoto() { return (this.p.photos || []).find((ph) => ph.is_primary) || (this.p.photos || [])[0]; },
        photoPrivacy() { return this.p.photo_visibility === 'accepted' ? 'Only after an accepted interest' : 'Paid members'; },
        headline() {
            const b = this.p.basic;
            return [this.capitalize(b.gender), b.birth_date ? `${this.age(b.birth_date)} years` : null, this.words(b.marital_status), this.lookup('religions', b.religion_id)].filter(Boolean).join(' · ');
        },
        summary() {
            const b = this.p.basic;
            const keys = ['created_for', 'gender', 'birth_date', 'marital_status', 'children_count', 'height_cm', 'weight_kg', 'blood_group', 'religion_id', 'caste_id', 'occupation_id', 'occupation_detail', 'income_range_id', 'family_type', 'family_economic_status'];
            return Object.fromEntries(keys.map((k) => [BASIC_LABELS[k], this.basicValue(k, b[k])]));
        },
        answers() {
            const given = this.p.answers || {};
            return (this.L.questions || []).filter((q) => !this.blank(given[q.key])).map((q) => ({ key: q.key, label: q.label, value: this.answerText(given[q.key]) }));
        },
        preference() {
            const pr = this.p.preference || {};
            const out = {};
            if (pr.age_min || pr.age_max) out['Age'] = `${pr.age_min || '?'} – ${pr.age_max || '?'} years`;
            if (pr.height_min_cm || pr.height_max_cm) out['Height'] = `${pr.height_min_cm || '?'} – ${pr.height_max_cm || '?'} cm`;
            const names = (list, ids) => (ids || []).map((id) => this.lookup(list, id)).filter(Boolean).join(', ');
            if ((pr.religion_ids || []).length) out['Religion'] = names('religions', pr.religion_ids);
            if ((pr.marital_statuses || []).length) out['Marital status'] = pr.marital_statuses.map(this.words).join(', ');
            if ((pr.education_level_ids || []).length) out['Education'] = names('education_levels', pr.education_level_ids);
            if ((pr.location_ids || []).length) out['Location'] = pr.location_ids.map((id) => this.placeName(id)).filter(Boolean).join(', ');
            if (pr.note) out['Note'] = pr.note;
            return out;
        },
        review() {
            const changes = (this.data && this.data.revision && this.data.revision.changes) || {};
            return Object.keys(changes).map((section) => ({ section, title: SECTION_TITLES[section] || section, rows: this.diff(section, changes[section]) }));
        },
        changeCount() { return this.review.reduce((n, s) => n + s.rows.length, 0); },
    },
    watch: {
        data: { immediate: true, handler(d) { if (d && !this.L.religions) loadLookups(this).then((l) => { this.L = l; }).catch(() => {}); } },
    },
    methods: {
        blank(v) { return v === null || v === undefined || v === '' || (Array.isArray(v) && !v.length); },
        words(v) { return v ? this.capitalize(String(v).replace(/_/g, ' ')) : ''; },
        date(v) { return v ? new Date(v).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : ''; },
        age(birth) {
            const d = new Date(birth), now = new Date();
            return now.getFullYear() - d.getFullYear() - (now < new Date(now.getFullYear(), d.getMonth(), d.getDate()) ? 1 : 0);
        },
        lookup(list, id) {
            const row = (this.L[list] || []).find((x) => x.id === Number(id));
            return row ? row.name : (this.blank(id) ? '' : `#${id}`);
        },
        placeName(id) {
            const t = this.L.locations || {};
            const all = [...(t.areas || []), ...(t.districts || []), ...(t.divisions || [])];
            const parts = [];
            let row = all.find((l) => l.id === Number(id));
            while (row) { parts.push(row.name); row = all.find((l) => l.id === row.parent_id); }
            return parts.join(', ');
        },
        basicValue(key, v) {
            if (this.blank(v)) return '';
            switch (key) {
                case 'religion_id': return this.lookup('religions', v);
                case 'caste_id': return this.lookup('castes', v);
                case 'occupation_id': return this.lookup('occupations', v);
                case 'income_range_id': return this.lookup('income_ranges', v);
                case 'height_cm': return `${v} cm`;
                case 'weight_kg': return `${v} kg`;
                case 'birth_date': return `${this.date(v)} (${this.age(v)} years)`;
                case 'children_count': case 'blood_group': case 'display_name': case 'occupation_detail': case 'about': return String(v);
                default: return this.words(v);
            }
        },
        addressText(a) {
            if (!a) return [];
            const country = this.lookup('countries', a.country_id);
            return [[this.placeName(a.location_id), country].filter(Boolean).join(', '), a.address_line, a.residency_status ? this.words(a.residency_status) : null].filter(Boolean);
        },
        educationText(e) {
            const what = [this.lookup('education_levels', e.education_level_id), e.subject].filter(Boolean).join(', ');
            return [what, e.institution, e.passing_year, e.result ? `Result ${e.result}` : null].filter(Boolean).join(' · ');
        },
        familyText(m) {
            const job = [this.lookup('occupations', m.occupation_id), m.occupation_detail].filter(Boolean).join(', ');
            return `${this.words(m.relation)}: ${job || '—'}${m.is_alive === false || m.is_alive === 0 ? ' (late)' : ''}${m.marital_status ? ` · ${this.words(m.marital_status)}` : ''}${m.note ? ` · ${m.note}` : ''}`;
        },
        answerText(v) { return Array.isArray(v) ? v.join(', ') : (v === '1' ? 'Yes' : v === '0' ? 'No' : String(v)); },
        actionText(action) {
            const s = action.replace(/^matrimony\./, '').replace(/[._]/g, ' ');
            return s.charAt(0).toUpperCase() + s.slice(1);
        },
        /** Rows of a requested section that differ from the live biodata, as readable lines. */
        diff(section, requested) {
            const rows = [];
            const push = (label, before, after, important = false) => {
                const b = [].concat(before).filter((x) => !this.blank(x));
                const a = [].concat(after).filter((x) => !this.blank(x));
                if (b.join('\n') !== a.join('\n')) rows.push({ label, before: b.length ? b : ['—'], after: a.length ? a : ['(removed)'], important });
            };
            const now = this.p;
            if (section === 'basic') {
                Object.keys(BASIC_LABELS).forEach((k) => {
                    if (k in requested) push(BASIC_LABELS[k], this.basicValue(k, now.basic[k]), this.basicValue(k, requested[k]), IMPORTANT.includes(k));
                });
            } else if (section === 'addresses') {
                ['present', 'permanent'].forEach((t) => push(`${this.capitalize(t)} address`, this.addressText((now.addresses || {})[t]), this.addressText(requested[t])));
            } else if (section === 'educations') {
                push('Education', (now.educations || []).map(this.educationText), (requested.items || []).map(this.educationText));
            } else if (section === 'family') {
                push('Family', (now.family || []).map(this.familyText), (requested.items || []).map(this.familyText));
            } else if (section === 'answers') {
                const before = now.answers || {}, after = requested.answers || {};
                const label = (key) => ((this.L.questions || []).find((q) => q.key === key) || {}).label || this.words(key);
                [...new Set([...Object.keys(before), ...Object.keys(after)])].forEach((k) => push(label(k), this.blank(before[k]) ? '' : this.answerText(before[k]), this.blank(after[k]) ? '' : this.answerText(after[k])));
            } else {
                Object.keys(requested || {}).forEach((k) => push(this.words(k), JSON.stringify((now[section] || {})[k] == null ? '' : now[section][k]), JSON.stringify(requested[k] == null ? '' : requested[k])));
            }
            return rows;
        },
    },
}
</script>

<style scoped>
.mp { color: var(--pm-text); font-size: 14px; }
.mp-label { font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--pm-muted); margin-bottom: 4px; }
.mp-head { display: flex; gap: 16px; align-items: flex-start; padding: 16px; border: 1px solid var(--pm-border); border-radius: var(--pm-radius); background: var(--pm-surface); margin-bottom: 16px; }
.mp-avatar { width: 72px; height: 88px; border-radius: 10px; object-fit: cover; flex-shrink: 0; background: var(--pm-bg); }
.mp-avatar-empty { display: flex; align-items: center; justify-content: center; color: var(--pm-muted); font-size: 28px; }
.mp-head-body { flex: 1; min-width: 0; }
.mp-name { font-size: 18px; font-weight: 700; line-height: 1.3; }
.mp-code { font-size: 12px; font-weight: 500; color: var(--pm-muted); background: var(--pm-bg); border-radius: 6px; padding: 2px 8px; margin-left: 6px; vertical-align: middle; }
.mp-facts { color: var(--pm-text-2); margin-top: 2px; }
.mp-account { min-width: 200px; padding-left: 16px; border-left: 1px solid var(--pm-border); font-size: 13px; line-height: 1.6; }
.mp-review { border: 1px solid #f5d48a; background: #fffaf0; border-radius: var(--pm-radius); padding: 16px; margin-bottom: 16px; }
.mp-review-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.mp-review-section + .mp-review-section { margin-top: 14px; }
.mp-diff { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid var(--pm-border); border-radius: var(--pm-radius-sm); overflow: hidden; }
.mp-diff th { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--pm-muted); background: var(--pm-bg); padding: 8px 12px; text-align: left; }
.mp-diff td { padding: 9px 12px; border-top: 1px solid var(--pm-border); vertical-align: top; }
.mp-diff-field { width: 24%; color: var(--pm-text-2); font-weight: 500; }
.mp-diff-old { width: 38%; color: var(--pm-muted); text-decoration: line-through; text-decoration-color: rgba(0, 0, 0, .25); }
.mp-diff-new { color: #0f5132; background: #f0faf4; font-weight: 500; }
.mp-diff tr.is-key .mp-diff-field { color: #8a5a00; }
.mp-card { border: 1px solid var(--pm-border); border-radius: var(--pm-radius); background: var(--pm-surface); padding: 16px; margin-bottom: 16px; }
.row > [class*="col-"] > .mp-card.h-100 { margin-bottom: 0; }
.mp-card-title { font-weight: 600; margin-bottom: 12px; }
.mp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 24px; }
.mp-kv { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border-bottom: 1px dashed var(--pm-border); font-size: 13px; }
.mp-kv:last-child { border-bottom: 0; }
.mp-kv > span { color: var(--pm-muted); flex-shrink: 0; }
.mp-kv > strong { font-weight: 500; text-align: right; word-break: break-word; }
.mp-about { margin-top: 14px; padding: 12px 14px; background: var(--pm-bg); border-radius: var(--pm-radius-sm); white-space: pre-line; color: var(--pm-text-2); }
.mp-list { margin: 0; padding-left: 18px; font-size: 13px; }
.mp-list li + li { margin-top: 6px; }
.mp-photos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.mp-photo { position: relative; display: block; border-radius: 10px; overflow: hidden; aspect-ratio: 4 / 5; background: var(--pm-bg); }
.mp-photo img { width: 100%; height: 100%; object-fit: cover; }
.mp-photo-tag { position: absolute; left: 4px; bottom: 4px; font-size: 10px; padding: 1px 6px; border-radius: 999px; background: rgba(255, 255, 255, .92); color: var(--pm-text-2); text-transform: capitalize; }
.mp-photo-tag.is-pending { color: #8a5a00; }
.mp-photo-tag.is-rejected { color: #b42318; }
.mp-photo-tag.is-approved { color: #0f5132; }
.mp-timeline { list-style: none; margin: 0; padding: 0; max-height: 280px; overflow-y: auto; }
.mp-timeline li { position: relative; padding: 0 0 12px 20px; }
.mp-dot { position: absolute; left: 2px; top: 6px; width: 8px; height: 8px; border-radius: 50%; background: var(--pm-border); }
.mp-timeline li:first-child .mp-dot { background: var(--pm-brand); }
@media (max-width: 768px) {
    .mp-head { flex-wrap: wrap; }
    .mp-account { border-left: 0; padding-left: 0; }
    .mp-grid { grid-template-columns: 1fr; }
}
</style>
