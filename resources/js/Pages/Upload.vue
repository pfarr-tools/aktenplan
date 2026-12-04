<template>
    <AppLayout title="Neues Verzeichnis hochladen">
        <section class="page-section my-5" id="queryForm">
            <div class="container">
                <div>
                    <h1>Update für den Aktenplan</h1>
                    <p v-if="!uploading">Hier kannst du die aktuellste Version des Aktenplans hochladen:</p>

                    <div class="upload-container" v-if="!uploading">
                        <div class="drop-target" :key="dragging" :class="{dragging: dragging}">
                            <input class="form-control-file"
                                   type="file" accept=".xlsx,.xlsm,.xls,.csv,.txt" @change="onFileChange"
                                   @dragenter="dragEnter" @dragleave="dragLeave" @drop="drop"/>
                            Hier klicken oder Datei hierher ziehen
                        </div>
                    </div>
                    <div v-if="uploading">
                        <p v-if="!processingStarted">Datei wird hochgeladen (#{{ uploadId }}): {{
                                uploadProgress
                            }}%</p>
                        <progress v-if="!processingStarted" :value="uploadProgress" max="100"></progress>
                        <div v-else>
                            <ul class="done">
                                <li v-for="pastLine in pastLines">{{ pastLine }}</li>
                            </ul>
                            <p>{{ status || (done ? 'Verarbeitung abgeschlossen.' : 'Upload abgeschlossen; Verarbeitung läuft...') }}
                                <progress v-if="messageProgress" :value="messageProgress" max="100"></progress>
                            </p>
                        </div>
                    </div>
                    <p v-if="errorMessage" class="upload-error" role="alert">{{ errorMessage }}</p>
                </div>
            </div>
        </section>
    </AppLayout>
</template>

<script setup>
import axios from 'axios'
import {onUnmounted, ref} from 'vue'
import AppLayout from "@/Layouts/AppLayout.vue";

const props = defineProps({
    uploadId: { type: String, required: true },
    uploadUrl: { type: String, required: true },
    statusUrl: { type: String, required: true },
})

const POLL_INTERVAL = 750

let pastLines = ref([])
let status = ref('')
let uploading = ref(false)
let uploadProgress = ref(0)
let messageProgress = ref(null)
let dragging = ref(false)
let done = ref(false)
let processingStarted = ref(false)
let errorMessage = ref('')

let polling = false
let pollHandle = null

const stopPolling = () => {
    polling = false
    if (pollHandle) {
        clearTimeout(pollHandle)
        pollHandle = null
    }
}

const applyProgress = (data) => {
    const lines = data.lines ?? []
    if (lines.length || data.status) processingStarted.value = true

    pastLines.value = lines
    status.value = data.status ?? ''
    const match = status.value.match(/(\d{1,3})%/)
    messageProgress.value = match ? parseInt(match[1], 10) : null
    done.value = !!data.done
    if (data.error) errorMessage.value = data.error
}

const pollStatus = async () => {
    if (!polling) return
    try {
        const {data} = await axios.get(props.statusUrl)
        applyProgress(data)
        if (data.done || data.error) {
            stopPolling()
            return
        }
    } catch (error) {
        // A failed poll is not fatal; try again on the next tick.
    }
    if (polling) pollHandle = setTimeout(pollStatus, POLL_INTERVAL)
}

const dragEnter = (e) => {
    e.preventDefault()
    dragging.value = true;
}
const dragLeave = (e) => {
    dragging.value = false;
}

const drop = (e) => {
    dragging.value = false;
    e.preventDefault()
    const file = e.dataTransfer?.files?.[0]
    if (file) uploadFile(file)
}


const onFileChange = async (e) => {
    const file = e.target.files?.[0]
    if (file) await uploadFile(file)
}

const uploadFile = async (file) => {
    stopPolling()
    errorMessage.value = ''
    pastLines.value = []
    status.value = ''
    done.value = false
    processingStarted.value = false
    uploadProgress.value = 0
    messageProgress.value = null

    const formData = new FormData()
    formData.append('file', file)
    formData.append('upload_id', props.uploadId)

    uploading.value = true
    polling = true
    pollStatus()

    try {
        await axios.post(props.uploadUrl, formData, {
            onUploadProgress: (progressEvent) => {
                const total = progressEvent.total || file.size
                uploadProgress.value = Math.min(100, Math.round((progressEvent.loaded * 100) / total))
            }
        })
        uploadProgress.value = 100
        // Pick up the last messages in case the final poll was just before
        // the import finished.
        try {
            const {data} = await axios.get(props.statusUrl)
            applyProgress(data)
        } catch (error) {
            // The response itself is authoritative; ignore a failed poll.
        }
    } catch (error) {
        if (!errorMessage.value) {
            errorMessage.value = error.response?.data?.message || 'Der Upload ist fehlgeschlagen. Bitte lade die Seite neu und versuche es erneut.'
        }
    } finally {
        stopPolling()
    }
}

onUnmounted(stopPolling)
</script>

<style scoped>

.upload-container {
    display: inline-block;
    position: relative;
    height: 6em;
    width: 100%;
}


.drop-target {
    position: absolute;
    top: 0;
    bottom: 0;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 0;
    font-weight: bold;
    color: darkgray;

    min-height: 6rem;
    vertical-align: center;
    text-align: center;
    border: solid 1px rgb(206, 212, 218);
    background-color: #e9ecef;
}

.upload-error {
    color: #b91c1c;
    font-weight: bold;
}

.drop-target.dragging {
    background-color: #fff;
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.form-control-file {
    position: absolute;
    left: 0;
    opacity: 0;
    top: 0;
    bottom: 0;
    width: 100%;
}


ul.done {
    list-style: none;
}

ul.done li:before {
    content: '✓';
}

progress {
    appearance: none;
    width: 100%;
    height: 20px;
    border: none;
    border-radius: 10px;
    background-color: #eee;
}

progress::-webkit-progress-bar {
    background-color: #eee;
    border-radius: 10px;
}

progress::-webkit-progress-value {
    background-color: #2196f3;
    border-radius: 10px;
}

progress::-moz-progress-bar {
    background-color: #2196f3;
    border-radius: 10px;
}
</style>
