// Matrimony form lists (religions, occupations, questions …) from the public lookups API, loaded once per page load.
let cache = null;

export function loadLookups(vm) {
    if (!cache) {
        cache = vm.axios.get(vm.urlGenerate('api/v1/matrimony/lookups')).then((r) => r.data.data).catch((e) => {
            cache = null;
            throw e;
        });
    }
    return cache;
}

export const statusLabels = {
    draft: 'Draft', pending: 'Waiting review', active: 'Live', rejected: 'Rejected', hidden: 'Hidden by member', suspended: 'Suspended',
};
