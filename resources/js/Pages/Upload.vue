<template>
    <AppLayout title="Neues Verzeichnis hochladen">
        <div class="d-flex flex-column gap-4">
            <header>
                <p class="app-eyebrow mb-2">Verwaltung</p>
                <h1 class="h2 mb-2">Update für den Aktenplan</h1>
                <p class="text-muted mb-0" v-if="!uploading">
                    Hier kannst du die aktuellste Version des Aktenplans hochladen.
                </p>
            </header>

            <section class="app-card" aria-labelledby="aktenplan-upload-title">
                <div class="card-header" id="aktenplan-upload-title">Datei hochladen</div>
                <div class="card-body">
                    <template v-if="!uploading">
                        <div class="upload-container">
                            <label class="drop-target" :key="dragging" :class="{dragging: dragging}"
                                   @dragenter="dragEnter" @dragleave="dragLeave" @drop="drop">
                                <input class="form-control-file" type="file"
                                       accept=".xlsx,.xlsm,.xls,.csv,.txt" @change="onFileChange"/>
                                <span class="d-flex flex-column align-items-center gap-2">
                                    <i class="fa-solid fa-cloud-arrow-up fa-2x" aria-hidden="true"></i>
                                    <span class="fw-semibold">Hier klicken oder Datei hierher ziehen</span>
                                    <span class="small text-muted">Excel- oder Textdatei</span>
                                </span>
                            </label>
                        </div>
                    </template>

                    <template v-else>
                        <div v-if="!processingStarted">
                            <p class="d-flex justify-content-between small mb-2">
                                <span>Datei wird hochgeladen (#{{ uploadId }})</span>
                                <span>{{ uploadProgress }} %</span>
                            </p>
                            <div class="progress" role="progressbar" :aria-valuenow="uploadProgress"
                                 aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" :style="{width: uploadProgress + '%'}"></div>
                            </div>
                        </div>
                        <div v-else>
                            <ul class="done small text-muted mb-3">
                                <li v-for="pastLine in pastLines" :key="pastLine">{{ pastLine }}</li>
                            </ul>
                            <p class="mb-2">
                                {{ status || (done ? 'Verarbeitung abgeschlossen.' : 'Upload abgeschlossen; Verarbeitung läuft...') }}
                            </p>
                            <div v-if="messageProgress" class="progress" role="progressbar"
                                 :aria-valuenow="messageProgress" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar bg-success" :style="{width: messageProgress + '%'}"></div>
                            </div>
                        </div>
                    </template>

                    <div v-if="errorMessage" class="alert alert-danger mt-3 mb-0" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2" aria-hidden="true"></i>{{ errorMessage }}
                    </div>
                </div>
            </section>
        </div>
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
    position: relative;
    width: 100%;
}

.drop-target {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 10rem;
    border: 2px dashed var(--ak-border, #d9e3eb);
    border-radius: var(--bs-border-radius, 0.6rem);
    background: var(--ak-sky, #eaf3fa);
    color: var(--ak-blue-dark, #0f4775);
    text-align: center;
    cursor: pointer;
    transition: background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
}

.drop-target:hover,
.drop-target.dragging {
    background: #fff;
    border-color: var(--ak-blue, #1769aa);
}

.form-control-file {
    position: absolute;
    inset: 0;
    width: 100%;
    opacity: 0;
    cursor: pointer;
}

ul.done {
    list-style: none;
    padding-left: 0;
}

ul.done li::before {
    content: '✓ ';
    color: var(--bs-success);
}
</style>
