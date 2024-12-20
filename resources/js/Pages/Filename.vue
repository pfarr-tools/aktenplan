<template>
    <AppLayout title="Wie soll meine Datei heißen?">
        <section class="page-section my-5" id="queryForm">
            <div class="container">
                <!-- Contact Section Form-->
                <div class="row justify-content-center">
                    <div class="mb-3"><small>
                        <Link href="/">Zurück zur Suche</Link>
                    </small></div>
                    <h1>Wie soll meine Datei heißen?</h1>
                    <div class="fst-italic fs-3">{{ proposedName }}</div>
                </div>
                <div class="form-group">
                    <label for="title">Aktenzeichen</label>
                    <sign-select v-model="sign" v-if="!signature" />
                    <input v-else class="form-control" :value="signature.sign+' '+signature.title" disabled />
                </div>
                <div class="form-group">
                    <label for="person">Bezieht sich die Datei auf eine Person oder eine Organisation?</label>
                    <input class="form-control" name="person" v-model="person" placeholder="z.B. Fischer, Christoph; oder Lutherschule" />
                </div>
                <div class="form-group">
                    <label for="date">Bezieht sich die Datei auf ein bestimmtes Datum?</label>
                    <input class="form-control" name="date" v-model="date" placeholder="01.01.2025, oder 12.2024, oder Q3.2024" />
                </div>
                <div class="form-group">
                    <label for="time">Bezieht sich die Datei auf eine bestimmte Uhrzeit?</label>
                    <input class="form-control" name="time" v-model="time" placeholder="09:30, oder 10:15, ..." />
                </div>
                <div class="form-group">
                    <label for="date2">Bezieht sich die Datei auf eine ganze Zeitspanne? Dann gib hier das Enddatum ein</label>
                    <input class="form-control" name="date2" v-model="date2" placeholder="01.01.2025, oder 12.2024, oder Q3.2024" />
                </div>
                <div class="form-group">
                    <label for="title">Beschreibung des Dateiinhalts</label>
                    <input class="form-control" name="title" v-model="title" placeholder="z.B. Rechnung" />
                </div>
                <div class="form-group">
                    <label for="extension">Dateityp</label>
                    <select class="form-control" name="extension" v-model="extension">
                        <option value="pdf">PDF-Dokument</option>
                        <option value="docx">Word-Dokument</option>
                        <option value="xlsx">Excel-Tabelle</option>
                        <option value="pptx">PowerPoint-Präsentation</option>
                        <option value="jpg">Bild</option>
                    </select>
                </div>
            </div>
        </section>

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
            let n = '';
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
                console.log('chunk', i, d.substring(i, i+2), compare.substring(i, i+2))
                if (d.substring(i, i+2) != compare.substring(i, i+2)) result.push(d.substring(i, i+2));
            }
            console.log('result', d, compare, result)
            return result.join('');
        }
    }
}
</script>


<style scoped>
    .form-group {
        margin-top: 1em;
    }
</style>
