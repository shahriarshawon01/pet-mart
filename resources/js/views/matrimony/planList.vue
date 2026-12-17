<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Plans &amp; payment methods</h2><p>Changing a plan never changes what members already bought.</p></div>
            <button v-if="can('matrimony_plan_add')" type="button" class="btn btn-success" @click="editPlan(null)"><i class="fa-solid fa-plus"></i> New plan</button>
        </div>

        <div class="pm-card">
            <div class="pm-card-head"><div><h3>Plans</h3></div></div>
            <div class="table-responsive">
                <table class="table pm-table align-middle mb-0">
                    <thead><tr><th>Plan</th><th>Price</th><th>Length</th><th v-for="f in features" :key="f.id">{{ f.name }}</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <tr v-for="p in plans" :key="p.id" :class="{ 'text-muted': p.deleted }">
                            <td><span class="pm-cell-title">{{ p.name }}</span><span class="pm-cell-sub">{{ p.code }}{{ p.kind === 'pack' ? ' · top-up pack' : '' }}{{ p.is_public ? '' : ' · hidden' }}</span></td>
                            <td>৳ {{ Number(p.price).toLocaleString('en-IN') }}</td>
                            <td>{{ p.kind === 'pack' ? 'Adds to plan' : (p.duration_days ? p.duration_days + ' days' : 'No end') }}</td>
                            <td v-for="f in features" :key="f.id">{{ featureCell(p, f) }}</td>
                            <td><span class="pm-badge" :class="p.deleted ? 'is-danger' : (p.is_active ? 'is-success' : '')">{{ p.deleted ? 'Removed' : (p.is_active ? 'On sale' : 'Off') }}</span></td>
                            <td class="text-end">
                                <div v-if="!p.deleted" class="pm-actions">
                                    <button v-if="can('matrimony_plan_update')" type="button" class="btn btn-sm btn-light" @click="editPlan(p)"><i class="fa-solid fa-pen"></i></button>
                                    <button v-if="can('matrimony_plan_delete') && p.code !== 'free'" type="button" class="btn btn-sm btn-outline-danger" @click="removePlan(p)"><i class="fa-regular fa-trash-can"></i></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pm-card">
            <div class="pm-card-head"><div><h3>Payment methods</h3><p>Members see the account number and instructions. Turn a method on only after adding the real number.</p></div>
                <button v-if="can('matrimony_plan_add')" type="button" class="btn btn-sm btn-light ms-auto" @click="editMethod(null)"><i class="fa-solid fa-plus"></i> Add method</button></div>
            <div class="table-responsive">
                <table class="table pm-table align-middle mb-0">
                    <thead><tr><th>Method</th><th>Account</th><th>Type</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <tr v-for="m in methods" :key="m.id">
                            <td><span class="pm-cell-title">{{ m.display_name }}</span><span class="pm-cell-sub">{{ m.key }}</span></td>
                            <td>{{ m.account_number || 'Not set' }}<div class="pm-cell-sub">{{ m.account_type }}</div></td>
                            <td>{{ m.type }}</td>
                            <td><span class="pm-badge" :class="m.is_active ? 'is-success' : ''">{{ m.is_active ? 'On' : 'Off' }}</span></td>
                            <td class="text-end"><button v-if="can('matrimony_plan_update')" type="button" class="btn btn-sm btn-light" @click="editMethod(m)"><i class="fa-solid fa-pen"></i></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <form-modal modal-id="matPlanModal" modal-size="modal-lg" :title="planForm.id ? 'Edit plan' : 'New plan'" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="savePlan">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Code</label><input v-model="planForm.code" class="form-control" :disabled="!!planForm.id" placeholder="gold"></div>
                <div class="col-md-4"><label class="form-label">Name</label><input v-model="planForm.name" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Kind</label>
                    <select v-model="planForm.kind" class="form-select" :disabled="planForm.code === 'free'"><option value="plan">Plan (has a length)</option><option value="pack">Top-up pack (adds credits)</option></select>
                </div>
                <div v-if="planForm.kind === 'pack'" class="col-12"><div class="alert alert-info small mb-0">A top-up pack adds its limits to the member's running paid plan. It does not change the plan's end date, and members without a paid plan cannot buy it.</div></div>
                <div class="col-md-4"><label class="form-label">Price (BDT)</label><input v-model.number="planForm.price" type="number" :min="planForm.kind === 'pack' ? 1 : 0" class="form-control"></div>
                <div v-if="planForm.kind !== 'pack'" class="col-md-4"><label class="form-label">Length (days, empty = no end)</label><input v-model.number="planForm.duration_days" type="number" min="1" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Order</label><input v-model.number="planForm.sort_order" type="number" min="0" class="form-control"></div>
                <div class="col-12"><label class="form-label">Description</label><textarea v-model="planForm.description" class="form-control" rows="2"></textarea></div>
                <div class="col-md-6"><label><input v-model="planForm.is_active" type="checkbox"> On sale</label></div>
                <div class="col-md-6"><label><input v-model="planForm.is_public" type="checkbox"> Shown on the plans page</label></div>
            </div>
            <h6 class="mt-4">What the plan includes</h6>
            <table class="table table-sm align-middle">
                <thead><tr><th>Feature</th><th>Included</th><th>Limit (empty = unlimited)</th></tr></thead>
                <tbody>
                    <tr v-for="f in matrixFeatures" :key="f.id">
                        <td>{{ f.name }}<div class="small text-muted">{{ f.key }}</div></td>
                        <td><input v-model="planForm.matrix[f.id].enabled" type="checkbox"></td>
                        <td><input v-if="f.type === 'quota'" v-model.number="planForm.matrix[f.id].quota" type="number" min="0" class="form-control form-control-sm" :disabled="!planForm.matrix[f.id].enabled"></td>
                    </tr>
                </tbody>
            </table>
        </form-modal>

        <form-modal modal-id="matMethodModal" modal-size="modal-md" :title="methodForm.id ? 'Edit payment method' : 'Add payment method'" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="saveMethod">
            <div class="row g-3">
                <div v-if="!methodForm.id" class="col-6"><label class="form-label">Key</label><input v-model="methodForm.key" class="form-control" placeholder="upay"></div>
                <div v-if="!methodForm.id" class="col-6"><label class="form-label">Type</label><select v-model="methodForm.type" class="form-select"><option value="manual">Manual (send money)</option><option value="gateway">Gateway</option></select></div>
                <div class="col-6"><label class="form-label">Name shown</label><input v-model="methodForm.display_name" class="form-control"></div>
                <div class="col-6"><label class="form-label">Account type</label><select v-model="methodForm.account_type" class="form-select"><option :value="null">—</option><option>personal</option><option>agent</option><option>merchant</option><option>bank</option></select></div>
                <div class="col-12"><label class="form-label">Account number</label><input v-model="methodForm.account_number" class="form-control"></div>
                <div class="col-12"><label class="form-label">Instructions for members</label><textarea v-model="methodForm.instructions" class="form-control" rows="3"></textarea></div>
                <div class="col-12"><label><input v-model="methodForm.is_active" type="checkbox"> On</label></div>
            </div>
        </form-modal>
    </div>
</template>

<script>
import FormModal from "../../components/formModal";

const API = 'api/v1/admin/matrimony';

export default {
    name: "matrimonyPlanList",
    components: { FormModal },
    data() {
        return { plans: [], features: [], methods: [], planForm: { matrix: {} }, methodForm: {} };
    },
    computed: {
        // The plan modal is rendered (hidden) from the start: only list features that have a row in the form,
        // otherwise planForm.matrix[f.id] is undefined after the first load and the whole page fails to render.
        matrixFeatures() {
            return this.features.filter((f) => this.planForm.matrix && this.planForm.matrix[f.id]);
        },
    },
    methods: {
        load() {
            this.adminRequest('get', `${API}/plans`, {}, { silent: true }).then((r) => {
                this.plans = r.plans;
                this.features = r.features;
                this.methods = r.methods;
            }).catch(() => {});
        },
        featureCell(plan, feature) {
            const f = plan.features[feature.id];
            if (!f || !f.enabled) return '—';
            if (feature.type === 'boolean') return 'Yes';
            return f.quota === null ? 'Unlimited' : f.quota;
        },
        editPlan(p) {
            const matrix = {};
            this.features.forEach((f) => {
                const cur = p && p.features[f.id];
                matrix[f.id] = { enabled: !!(cur && cur.enabled), quota: cur ? cur.quota : null };
            });
            this.planForm = p
                ? { id: p.id, code: p.code, kind: p.kind || 'plan', name: p.name, description: p.description, price: Number(p.price), duration_days: p.duration_days, sort_order: p.sort_order, is_active: p.is_active, is_public: p.is_public, matrix }
                : { code: '', kind: 'plan', name: '', price: 0, duration_days: 30, sort_order: 0, is_active: true, is_public: true, matrix };
            this.openModal('matPlanModal', 'Plan', false, false);
        },
        savePlan() {
            const f = this.planForm;
            const body = {
                kind: f.kind || 'plan', name: f.name, description: f.description, price: f.price, duration_days: f.kind === 'pack' ? null : (f.duration_days || null), sort_order: f.sort_order || 0,
                is_active: !!f.is_active, is_public: !!f.is_public,
                features: Object.keys(f.matrix).filter((id) => f.matrix[id].enabled).map((id) => ({ feature_id: Number(id), enabled: true, quota: f.matrix[id].quota === '' ? null : f.matrix[id].quota })),
            };
            if (!f.id) body.code = f.code;
            const req = f.id ? this.adminRequest('put', `${API}/plans/${f.id}`, body) : this.adminRequest('post', `${API}/plans`, body);
            req.then(() => { this.closeModal('matPlanModal', false); this.load(); }).catch(() => {});
        },
        removePlan(p) {
            this.confirmBox((ok) => {
                if (!ok) return;
                this.adminRequest('delete', `${API}/plans/${p.id}`).then(() => this.load()).catch(() => {});
            }, `Stop selling ${p.name}?`, 'Members who bought it keep it until it ends.');
        },
        editMethod(m) {
            this.methodForm = m ? { ...m } : { key: '', type: 'manual', display_name: '', account_number: '', account_type: 'personal', instructions: '', is_active: false };
            this.openModal('matMethodModal', 'Payment method', false, false);
        },
        saveMethod() {
            const m = this.methodForm;
            const body = { display_name: m.display_name, account_number: m.account_number || null, account_type: m.account_type || null, instructions: m.instructions, is_active: !!m.is_active, sort_order: m.sort_order || 0 };
            if (!m.id) Object.assign(body, { key: m.key, type: m.type });
            const req = m.id ? this.adminRequest('put', `${API}/payment-methods/${m.id}`, body) : this.adminRequest('post', `${API}/payment-methods`, body);
            req.then(() => { this.closeModal('matMethodModal', false); this.load(); }).catch(() => {});
        },
    },
    mounted() {
        this.load();
    },
}
</script>
