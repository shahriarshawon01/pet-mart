<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Success stories</h2><p>Publish only stories where the member gave consent.</p></div>
        </div>
        <data-table :table-heading="['Story', 'Photo', 'Consent', 'Status', 'Actions']" :default-filter="false" :show-search-button="false" empty-title="No stories here">
            <template v-slot:page_top>
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in ['pending', 'published', 'rejected']" :key="tab" type="button" role="tab" :class="{ 'is-active': formFilter.status === tab }" @click="setTab(tab)">{{ capitalize(tab) }}</button>
                </div>
            </template>
            <template v-slot:data>
                <tr v-for="s in (dataList.data || [])" :key="s.id">
                    <td style="min-width: 320px"><span class="pm-cell-title">{{ s.title }}</span><div class="pm-cell-sub" style="white-space: pre-line">{{ s.story | truncate(400) }}</div><div class="pm-cell-sub">{{ s.profile }} · {{ timeAgo(s.created_at) }}</div></td>
                    <td><a v-if="s.photo" :href="s.photo" target="_blank" rel="noopener"><img :src="s.photo" class="pm-thumb" alt=""></a></td>
                    <td><span class="pm-badge no-dot" :class="s.consent_given ? 'is-success' : 'is-danger'">{{ s.consent_given ? 'Given' : 'Missing' }}</span></td>
                    <td><span class="pm-badge" :class="statusTone(s.status)">{{ capitalize(s.status) }}</span></td>
                    <td>
                        <div v-if="s.status === 'pending'" class="pm-actions">
                            <button v-if="can('matrimony_story_approve')" type="button" class="btn btn-sm btn-outline-success" :disabled="!s.consent_given" @click="decide(s, 'publish')">Publish</button>
                            <button v-if="can('matrimony_story_reject')" type="button" class="btn btn-sm btn-outline-danger" @click="decide(s, 'reject')">Reject</button>
                        </div>
                    </td>
                </tr>
            </template>
        </data-table>
    </div>
</template>

<script>
import DataTable from "../../components/dataTable";

export default {
    name: "matrimonyStoryList",
    components: { DataTable },
    methods: {
        setTab(status) {
            this.$set(this.formFilter, 'status', status);
            this.getDataList(1);
        },
        decide(s, action) {
            this.adminRequest('post', `api/v1/admin/matrimony/stories/${s.id}/${action}`).then(() => this.getDataList(this.currentPagination || 1)).catch(() => {});
        },
    },
    mounted() {
        this.setTab('pending');
    },
}
</script>
