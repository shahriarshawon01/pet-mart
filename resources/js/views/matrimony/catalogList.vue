<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Lists &amp; questions</h2><p>Options members choose from. Items are switched off, never deleted, because profiles use them.</p></div>
            <button v-if="can('matrimony_catalog_add')" type="button" class="btn btn-success" @click="edit(null)"><i class="fa-solid fa-plus"></i> Add {{ active === 'questions' ? 'question' : 'item' }}</button>
        </div>
        <div class="pm-card">
            <div class="pm-card-head">
                <div class="pm-tabs" role="tablist">
                    <button v-for="(label, key) in lists" :key="key" type="button" role="tab" :class="{ 'is-active': active === key }" @click="active = key">{{ label }}</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table pm-table align-middle mb-0">
                    <thead v-if="active === 'questions'"><tr><th>Question</th><th>Section</th><th>Type</th><th>Required</th><th>Status</th><th></th></tr></thead>
                    <thead v-else><tr><th>Name</th><th>Bangla</th><th>Order</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="item in (data[active] || [])" :key="item.id">
                            <template v-if="active === 'questions'">
                                <td><span class="pm-cell-title">{{ item.label }}</span><span class="pm-cell-sub">{{ item.key }} · {{ item.label_bn }}</span><div v-if="item.options" class="pm-cell-sub">{{ item.options.join(' / ') }}</div></td>
                                <td>{{ item.section }}</td><td>{{ item.type }}</td><td>{{ item.is_required ? 'Yes' : 'No' }}</td>
                            </template>
                            <template v-else>
                                <td>{{ item.name }}</td><td>{{ item.bn_name }}</td><td>{{ item.sort_order }}</td>
                            </template>
                            <td><span class="pm-badge" :class="item.is_active ? 'is-success' : ''">{{ item.is_active ? 'On' : 'Off' }}</span></td>
                            <td class="text-end"><button v-if="can('matrimony_catalog_update')" type="button" class="btn btn-sm btn-light" @click="edit(item)"><i class="fa-solid fa-pen"></i></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <form-modal modal-id="matCatalogModal" modal-size="modal-md" :title="form.id ? 'Edit' : 'Add'" :reset-form-data="false" :reset-form-data-on-close-icon="false" @submit="save">
            <div v-if="active === 'questions'" class="row g-3">
                <div class="col-6"><label class="form-label">Key</label><input v-model="form.key" class="form-control" :disabled="!!form.id" placeholder="prayer_daily"></div>
                <div class="col-6"><label class="form-label">Section</label><select v-model="form.section" class="form-select"><option>lifestyle</option><option>religious</option><option>other</option></select></div>
                <div class="col-12"><label class="form-label">Question (English)</label><input v-model="form.label" class="form-control"></div>
                <div class="col-12"><label class="form-label">Question (Bangla)</label><input v-model="form.label_bn" class="form-control"></div>
                <div class="col-6"><label class="form-label">Answer type</label><select v-model="form.type" class="form-select"><option v-for="t in ['select', 'multiselect', 'text', 'textarea', 'boolean', 'number']" :key="t">{{ t }}</option></select></div>
                <div class="col-6"><label class="form-label">Order</label><input v-model.number="form.sort_order" type="number" min="0" class="form-control"></div>
                <div v-if="['select', 'multiselect'].includes(form.type)" class="col-12"><label class="form-label">Options (one per line)</label><textarea v-model="form.optionsText" class="form-control" rows="4"></textarea></div>
                <div class="col-6"><label><input v-model="form.is_required" type="checkbox"> Required</label></div>
                <div class="col-6"><label><input v-model="form.is_active" type="checkbox"> On</label></div>
            </div>
            <div v-else class="row g-3">
                <div class="col-12"><label class="form-label">Name (English)</label><input v-model="form.name" class="form-control"></div>
                <div class="col-12"><label class="form-label">Name (Bangla)</label><input v-model="form.bn_name" class="form-control"></div>
                <div class="col-6"><label class="form-label">Order</label><input v-model.number="form.sort_order" type="number" min="0" class="form-control"></div>
                <div class="col-6"><label><input v-model="form.is_active" type="checkbox"> On</label></div>
            </div>
        </form-modal>
    </div>
</template>

<script>
import FormModal from "../../components/formModal";

const API = 'api/v1/admin/matrimony/catalog';

export default {
    name: "matrimonyCatalogList",
    components: { FormModal },
    data() {
        return {
            lists: { religions: 'Religions', education_levels: 'Education', occupations: 'Occupations', income_ranges: 'Income', castes: 'Castes', report_reasons: 'Report reasons', questions: 'Questions' },
            active: 'religions',
            data: {},
            form: {},
        };
    },
    methods: {
        load() {
            this.adminRequest('get', API, {}, { silent: true }).then((r) => { this.data = r; }).catch(() => {});
        },
        edit(item) {
            this.form = item ? { ...item, optionsText: (item.options || []).join('\n') } : { is_active: true, is_required: false, sort_order: 0, section: 'lifestyle', type: 'select', optionsText: '' };
            this.openModal('matCatalogModal', 'Edit', false, false);
        },
        save() {
            const f = this.form;
            let url = `${API}/${this.active}`;
            let body;
            if (this.active === 'questions') {
                url = `${API}/questions`;
                body = { section: f.section, label: f.label, label_bn: f.label_bn, type: f.type, is_required: !!f.is_required, is_active: !!f.is_active, sort_order: f.sort_order || 0,
                    options: ['select', 'multiselect'].includes(f.type) ? f.optionsText.split('\n').map((s) => s.trim()).filter(Boolean) : null };
                if (!f.id) body.key = f.key;
            } else {
                body = { name: f.name, bn_name: f.bn_name, sort_order: f.sort_order || 0, is_active: !!f.is_active };
            }
            const req = f.id ? this.adminRequest('put', `${url}/${f.id}`, body) : this.adminRequest('post', url, body);
            req.then(() => { this.closeModal('matCatalogModal', false); this.load(); }).catch(() => {});
        },
    },
    mounted() {
        this.load();
    },
}
</script>
