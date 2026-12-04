<!--
  - Aktenplansuche
  -
  - @package aktenplan
  - @author Christoph Fischer <chris@toph.de>
  - @copyright (c) Christoph Fischer, https://christoph-fischer.de
  - @license https://www.gnu.org/licenses/gpl-3.0.txt GPL 3.0 or later
  - @link https://codeberg.org/pfarr.tools/aktenplan/
  - @version git: $Id$
  -
  - Aktenplan is based on the Laravel framework (https://laravel.com).
  - This file may contain code created by Laravel's scaffolding functions.
  -
  - This program is free software: you can redistribute it and/or modify
  - it under the terms of the GNU General Public License as published by
  - the Free Software Foundation, either version 3 of the License, or
  - (at your option) any later version.
  -
  - This program is distributed in the hope that it will be useful,
  - but WITHOUT ANY WARRANTY; without even the implied warranty of
  - MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  - GNU General Public License for more details.
  -
  - You should have received a copy of the GNU General Public License
  - along with this program.  If not, see <http://www.gnu.org/licenses/>.
  -->

<script>
import AppLayout from "@/Layouts/AppLayout.vue";
import Hierarchy from "@/Components/Signature/Hierarchy.vue";
import {Link} from '@inertiajs/vue3';
import FolderPath from "@/Components/Signature/FolderPath.vue";

export default {
    name: "Show",
    components: {FolderPath, Hierarchy, AppLayout, Link},
    props: ['signature', 'query', 'outputs'],
    data() {
        let myOutputs = this.outputs;

        for (const myOutputIndex in myOutputs) {
            myOutputs[myOutputIndex].col = window.localStorage.getItem('aktenplan.pfarr.tools/' + myOutputs[myOutputIndex]['key'] + '/col') || 1;
            myOutputs[myOutputIndex].row = window.localStorage.getItem('aktenplan.pfarr.tools/' + myOutputs[myOutputIndex]['key'] + '/row') || 1;
            myOutputs[myOutputIndex].label = this.query || this.signature.title;
            myOutputs[myOutputIndex].index = myOutputIndex;
        }
        return {
            myOutputs,
            selectedOutput: myOutputs[0],
        }
    },
    methods: {
        getOutput() {
            let col = this.selectedOutput.col;
            let row = this.selectedOutput.row;

            // increase for next time
            this.selectedOutput.col++;
            if (this.selectedOutput.col > this.selectedOutput.maxCols) {
                this.selectedOutput.col = 1;
                this.selectedOutput.row++;
            }
            if (this.selectedOutput.row > this.selectedOutput.maxRows) {
                this.selectedOutput.col = 1;
                this.selectedOutput.row = 1;
            }

            window.localStorage.setItem('aktenplan.pfarr.tools/' + this.selectedOutput.key + '/col', this.selectedOutput.col);
            window.localStorage.setItem('aktenplan.pfarr.tools/' + this.selectedOutput.key + '/row', this.selectedOutput.row);

            window.location.href = route('signature.label', {
                signature: this.signature.sign,
                key: this.selectedOutput.key,
                col: col,
                row: row,
                label: this.selectedOutput.label,
                extension: this.selectedOutput.extension
            });
        }
    }
}
</script>

<template>
    <AppLayout :title="signature.sign + ' ' + signature.title">
        <div class="d-flex flex-column gap-4">
            <header>
                <Link class="app-back-link text-decoration-none" href="/">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Zurück zur Suche
                </Link>
                <hierarchy v-if="signature.parent" class="mt-3 d-block"
                           :signature="signature.parent" :query="query"/>
                <p class="app-eyebrow mt-4 mb-2">Aktenzeichen</p>
                <h1 class="h2 mb-3">{{ signature.sign }} {{ signature.title }}</h1>

                <div class="d-flex flex-wrap gap-2">
                    <span v-for="oldSignature in signature.old_signatures" :key="oldSignature.sign"
                          class="badge text-bg-light border fw-normal">
                        Altes AZ: {{ oldSignature.sign }} {{ oldSignature.title }}
                    </span>
                    <span v-for="keyword in signature.keywords" :key="keyword.title"
                          class="badge text-bg-light border fw-normal">
                        <i class="fa-solid fa-tag me-1" aria-hidden="true"></i>{{ keyword.title }}
                    </span>
                    <a class="btn btn-sm btn-outline-primary" :href="'/datei/' + signature.sign">
                        <i class="fa-solid fa-file me-1" aria-hidden="true"></i>Dateiname
                    </a>
                </div>
            </header>

            <section class="app-card" aria-labelledby="aktenplan-folders-title">
                <div class="card-header" id="aktenplan-folders-title">Ablagepfad</div>
                <div class="card-body">
                    <div class="row gy-3">
                        <div class="col-md-6">
                            <folder-path class="folder-path" root="Aktenplan 2022" :path="signature.folder_path"/>
                        </div>
                        <div v-for="oldSig in signature.old_signatures" :key="oldSig.sign" class="col-md-6">
                            <folder-path class="folder-path" root="Aktenplan" :path="oldSig.folder_path"/>
                        </div>
                    </div>
                </div>
            </section>

            <section v-if="signature.children.length > 0" class="app-card"
                     aria-labelledby="aktenplan-children-title">
                <div class="card-header" id="aktenplan-children-title">Untergeordnete Aktenzeichen</div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li v-for="child in signature.children" :key="child.sign"
                            :class="'ms-' + (child.sign.replaceAll('.', '').length - 1)" class="py-1">
                            <i class="fa-solid fa-chevron-right text-body-secondary pe-2" aria-hidden="true"></i>
                            <Link :href="route('signature.show', {signature: child.sign, query: query})">
                                {{ child.sign }} {{ child.title }}
                            </Link>
                        </li>
                    </ul>
                </div>
            </section>

            <section class="app-card" aria-labelledby="aktenplan-label-title">
                <div class="card-header" id="aktenplan-label-title">Etikett erstellen</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="output">Etikettenvorlage</label>
                            <select id="output" v-model="selectedOutput" class="form-select">
                                <option v-for="output in myOutputs" :key="output.key" :value="output">{{ output.title }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="label">Beschriftung</label>
                            <input id="label" class="form-control" v-model="selectedOutput.label"/>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="col">Spalte</label>
                            <input id="col" class="form-control" type="number" min="1"
                                   v-model="selectedOutput.col"/>
                        </div>
                        <div class="col-md-3" v-if="selectedOutput.hasRows">
                            <label class="form-label" for="row">Zeile</label>
                            <input id="row" class="form-control" type="number" min="1"
                                   v-model="selectedOutput.row"/>
                        </div>
                    </div>
                    <div class="mt-4 d-flex flex-wrap align-items-center gap-3">
                        <button class="btn btn-primary" @click="getOutput">
                            <i class="fa-solid fa-print me-2" aria-hidden="true"></i>Erstellen
                        </button>
                        <span class="text-muted small">{{ selectedOutput.title }}</span>
                    </div>
                    <div v-if="selectedOutput.colorWarning" class="alert alert-warning mt-4 mb-0 d-flex align-items-center gap-3">
                        <div>
                            <strong>Bitte beachte:</strong>
                            Dieses Etikett solltest du auf einen Vordruck in der korrekten Farbe drucken!
                        </div>
                        <div class="label-preview flex-shrink-0"
                             :style="{backgroundColor: '#' + signature.color, width: '2.5rem', height: '2.5rem'}"></div>
                    </div>
                </div>
            </section>

            <!-- Index- und Exportdienste bleiben im HTML, sind aber visuell ausgeblendet. -->
            <nav class="visually-hidden-focusable crawler-links" aria-label="Weitere Zugänge">
                <a href="/az">Hierarchischer Gesamtindex</a>
                <a href="/aktenplan.md">Vollständiger Aktenplan als Markdown</a>
                <a href="/llms.txt">Dokumentation für KI-Suche</a>
            </nav>
        </div>
    </AppLayout>
</template>
