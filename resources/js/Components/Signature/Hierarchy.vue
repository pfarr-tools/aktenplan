<script>

import { Link } from '@inertiajs/vue3';
export default {
    name: "Hierarchy",
    props: ['signature', 'query'],
    components: { Link }
}
</script>

<template>
    <div class="hierarchy">
        <hierarchy v-if="signature.parent" :signature="signature.parent" :query="query" />
        <div :class="'ms-'+(signature.sign.replaceAll('.', '').length-1)">
        <i class="fa fa-chevron-left pe-2"></i>
        <Link :href="route('signature.show', { signature: signature.sign, query: query })">{{ signature.sign }} {{ signature.title }}</Link>
        </div>
    </div>
</template>

<style scoped>

</style>
