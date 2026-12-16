<template>
    <div>
        <div class="pm-page-head">
            <div><h2>Photo verification</h2><p>Check each uploaded photo. Photos are only shown to members after approval.</p></div>
            <button v-if="activeStatus === 'pending' && can('matrimony_photo_approve')" type="button" class="btn btn-success" :disabled="!selected.length" @click="approve(selected)">
                <i class="fa-solid fa-check"></i> Approve selected ({{ selected.length }})
            </button>
        </div>

        <div class="pm-card">
            <div class="pm-card-head">
                <div class="pm-tabs" role="tablist">
                    <button v-for="tab in tabs" :key="tab" type="button" role="tab" :class="{ 'is-active': activeStatus === tab }" :aria-selected="activeStatus === tab ? 'true' : 'false'" @click="load(tab)">{{ capitalize(tab) }}</button>
                </div>
                <label v-if="activeStatus === 'pending' && photos.length" class="ms-auto small"><input type="checkbox" :checked="selected.length === photos.length" @change="toggleAll"> Select all</label>
            </div>
            <div class="pm-card-body">
                <div v-if="loading" class="text-center py-4"><span class="spinner-border text-success"></span></div>
                <div v-else-if="!photos.length" class="pm-empty"><div class="pm-empty-icon"><i class="fa-regular fa-images"></i></div><h4>Nothing to review</h4></div>
                <div v-else class="d-flex flex-wrap gap-3">
                    <div v-for="ph in photos" :key="ph.id" class="pm-card p-2" style="width: 180px; margin: 0">
                        <label class="d-block position-relative" style="cursor: pointer">
                            <input v-if="activeStatus === 'pending'" v-model="selected" type="checkbox" :value="ph.id" class="position-absolute m-2" style="z-index: 1">
                            <img :src="ph.url" alt="" style="width: 100%; height: 200px; object-fit: cover; border-radius: 8px">
                        </label>
                        <div class="small mt-1"><strong>{{ ph.profile.name }}</strong><br><span class="text-muted">{{ ph.profile.code }} · {{ ph.profile.gender }}{{ ph.is_primary ? ' · main' : '' }}</span></div>
                        <div v-if="activeStatus === 'pending'" class="d-flex gap-1 mt-2">
                            <button v-if="can('matrimony_photo_approve')" type="button" class="btn btn-sm btn-outline-success flex-fill" @click="approve([ph.id])">Approve</button>
                            <button v-if="can('matrimony_photo_reject')" type="button" class="btn btn-sm btn-outline-danger flex-fill" @click="reject(ph)">Reject</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
const API = 'api/v1/admin/matrimony/photos';

export default {
    name: "matrimonyPhotoList",
    data() {
        return { tabs: ['pending', 'approved', 'rejected'], activeStatus: 'pending', photos: [], selected: [], loading: false };
    },
    methods: {
        load(status = this.activeStatus) {
            this.activeStatus = status;
            this.selected = [];
            this.loading = true;
            this.adminRequest('get', API, {}, { silent: true, params: { status, perPage: 100 } })
                .then((r) => { this.photos = r.data; }).catch(() => {}).finally(() => { this.loading = false; });
        },
        toggleAll(e) {
            this.selected = e.target.checked ? this.photos.map((p) => p.id) : [];
        },
        approve(ids) {
            this.adminRequest('post', `${API}/approve`, { ids }).then(() => this.load()).catch(() => {});
        },
        reject(photo) {
            this.$swal({ title: 'Reject photo', input: 'text', inputLabel: 'Reason shown to the member', inputValue: 'Please upload a clear photo of your face.', showCancelButton: true, confirmButtonText: 'Reject' })
                .then((res) => {
                    if (!res.value || res.value.trim().length < 3) return;
                    this.adminRequest('post', `${API}/${photo.id}/reject`, { reason: res.value.trim() }).then(() => this.load()).catch(() => {});
                });
        },
    },
    mounted() {
        this.load('pending');
    },
}
</script>
