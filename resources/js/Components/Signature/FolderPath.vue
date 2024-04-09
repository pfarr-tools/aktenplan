<script>
export default {
    name: "FolderPath",
    props: ['path', 'root'],
    computed: {
        folders() {
            return (this.root+'\\'+this.path).split('\\');
        }
    }
}
</script>

<template>
    <div>
        <div v-for="(folder, folderIndex) in folders" :class="'ms-'+folderIndex"><span class="fa fa-folder-open"></span> {{ folder }}</div>
    </div>
</template>

<style scoped>
    .fa-folder-open {
        color: orange;
    }
</style>
