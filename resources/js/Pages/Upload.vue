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
                                   type="file" :name="name" @change="onFileChange" :multiple="multi"
                                   @dragenter="dragEnter" @dragleave="dragLeave" @drop="drop"/>
                            Hier klicken oder {{ multi ? 'Dateien' : 'Datei' }} hierher ziehen... {{ helpText || '' }}
                        </div>
                    </div>
                    <div v-if="uploading">
                        <p v-if="uploadProgress < 100">Datei wird hochgeladen (#{{ uploadId }}): {{
                                uploadProgress
                            }}%</p>
                        <progress v-if="uploadProgress < 100" :value="uploadProgress" max="100"></progress>
                        <div v-else-if="status || done">
                            <ul class="done">
                                <li v-for="pastLine in pastLines">{{ pastLine }}</li>
                            </ul>
                            <p>{{ status }}
                                <progress v-if="messageProgress" :value="messageProgress" max="100"></progress>
                            </p>
                        </div>
                        <div v-else>
                            <p v-if="(!done) && (!status) && (!pastLines.length)"><b>Warte auf Rückmeldung vom Server...</b><br/>Das
                                kann durchaus etwas dauern. Bearbeitungszeiten von 1-2 Minuten sind normal.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </AppLayout>
</template>

<script setup>
import axios from 'axios'
import {v4 as uuidv4} from 'uuid'
import {ref} from 'vue'
import AppLayout from "@/Layouts/AppLayout.vue";

let pastLines = ref([])
let status = ref('')
let uploadId = uuidv4()
let uploading = ref(false)
let uploadProgress = ref(0)
let messageProgress = ref(null)
let dragging = ref(false)
let done = ref(false)

const dragEnter = (e) => {
    dragging.value = true;
}
const dragLeave = (e) => {
    dragging.value = false;
}

const drop = (e) => {
    dragging.value = false;
}


const onFileChange = async (e) => {
    const file = e.target.files[0]
    const formData = new FormData()
    formData.append('file', file)
    formData.append('upload_id', uploadId)

    // Fortschritt hören
    window.Echo.channel('upload.' + uploadId)
        .listen('.progress', (e) => {
            if (e.message.includes("\n")) {
                pastLines.value.push(e.message)
                status.value = ''
                if (e.message.includes("FERTIG")) {
                    done.value = true
                    messageProgress.value = null
                }
            } else {
                status.value = e.message
                const match = e.message.match(/(\d{1,3})%/)
                if (match) {
                    messageProgress.value = parseInt(match[1], 10)
                } else {
                    messageProgress.value = null
                }
            }
        })

    console.log('Echo geladen', window.Echo);

    // Upload starten
    uploading.value = true;
    await axios.post('/upload', formData, {
        onUploadProgress: (progressEvent) => {
            uploadProgress.value = Math.round((progressEvent.loaded * 100) / progressEvent.total)
        }
    })
}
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
