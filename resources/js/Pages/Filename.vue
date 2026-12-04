<template>
    <AppLayout title="Wie soll meine Datei heißen?">
        <div class="d-flex flex-column gap-4">
            <header>
                <Link class="app-back-link text-decoration-none" href="/">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Zurück zur Suche
                </Link>
                <p class="app-eyebrow mt-4 mb-2">Dateibenennung</p>
                <h1 class="h2 mb-3">Wie soll meine Datei heißen?</h1>
                <div class="app-card">
                    <div class="card-body py-3">
                        <span class="text-muted small d-block mb-1">Vorschlag</span>
                        <span class="fs-5 fw-semibold text-break">{{ proposedName }}</span>
                    </div>
                </div>
            </header>

            <section class="app-card" aria-labelledby="aktenplan-filename-form">
                <div class="card-header" id="aktenplan-filename-form">Angaben zur Datei</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="title">Aktenzeichen</label>
                            <sign-select v-model="sign" v-if="!signature"/>
                            <input v-else id="title" class="form-control"
                                   :value="signature.sign + ' ' + signature.title" disabled/>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="person">Person oder Organisation</label>
                            <input class="form-control" id="person" name="person" v-model="person"
                                   placeholder="z. B. Fischer, Christoph; oder Lutherschule"/>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="extension">Dateityp</label>
                            <select class="form-select" id="extension" name="extension" v-model="extension">
                                <option value="pdf">PDF-Dokument</option>
                                <option value="docx">Word-Dokument</option>
                                <option value="xlsx">Excel-Tabelle</option>
                                <option value="pptx">PowerPoint-Präsentation</option>
                                <option value="jpg">Bild</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="date">Datum</label>
                            <input class="form-control" id="date" name="date" v-model="date"
                                   placeholder="01.01.2025 oder 12.2024"/>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="time">Uhrzeit</label>
                            <input class="form-control" id="time" name="time" v-model="time"
                                   placeholder="09:30 oder 10:15"/>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="date2">Enddatum (Zeitspanne)</label>
                            <input class="form-control" id="date2" name="date2" v-model="date2"
                                   placeholder="01.01.2025 oder Q3.2024"/>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="description">Beschreibung des Dateiinhalts</label>
                            <input class="form-control" id="description" name="title" v-model="title"
                                   placeholder="z. B. Rechnung"/>
                        </div>
                    </div>
                    <p class="form-text mb-0 mt-3">
                        Der Vorschlag passt sich automatisch an deine Eingaben an.
                    </p>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<script>
import AppLayout from "@/Layouts/AppLayout.vue";
import FolderPath from "@/Components/Signature/FolderPath.vue";
import Hierarchy from "@/Components/Signature/Hierarchy.vue";
import {Link} from "@inertiajs/vue3";
import SignSelect from "@/Components/SignSelect.vue";

export default {
    name: "Filename",
    props: ['signature'],
    components: {SignSelect, Link, Hierarchy, FolderPath, AppLayout},
    computed: {
        proposedName() {
            let p = [];
            p = [];
            if (this.date) p.push(this.formatDate(this.date));
            if (this.time) p.push(this.time.replaceAll(':', ''));
            if (this.date2) p.push(this.formatDate(this.date2, this.formatDate(this.date)));
            let d = p.join('-');
            p = [];
            if (this.sign) p.push(this.sign);
            if (d) p.push(d);
            d = p.join('_');
            p = [];
            if (d) p.push(d);
            if (this.person) p.push(this.person)
            if (this.title) p.push(this.title)
            if (p.length == 0) p.push('Unbenannt')
            return p.join(' ')+(this.extension ? '.'+this.extension : '');
        },
    },
    data() {
        return {
            sign: this.signature ? this.signature.sign : '',
            date: null,
            time: null,
            date2: null,
            title: '',
            extension: 'pdf',
            person: '',
        }
    },
    methods: {
        formatDate(d , compare = null) {
            if (d.includes('-') && (d.length =10)) return d.replaceAll('-', '');
            d = d.replaceAll(':', '.');
            if (!d.includes('.')) return d.trim();
            d = d.split('.').reverse().join('');
            if (null === compare) return d;
            let result = [];
            for (let i=0;i<d.length;i=i+2) {
                if (d.substring(i, i+2) != compare.substring(i, i+2)) result.push(d.substring(i, i+2));
            }
            return result.join('');
        }
    }
}
</script>
