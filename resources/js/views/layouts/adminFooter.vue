<template>
    <footer class="pm-footer">
        <span>© {{ year }} Pet Hub · Bangladesh pet marketplace</span>
        <span>Admin panel</span>
    </footer>
</template>

<script>
export default {
    name: "adminFooter",
    data() {
        return { year: new Date().getFullYear() };
    },
}
</script>
