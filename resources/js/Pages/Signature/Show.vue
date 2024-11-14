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
    <AppLayout :title="signature.sign+' '+signature.title">
        <header class="masthead bg-primary text-white text-center">
            <div class="container d-flex align-items-center flex-column">
                <!-- Masthead Avatar Image-->
                <img class="masthead-avatar mb-5" src="/img/logo/logo.png" alt="..."/>
                <!-- Masthead Heading-->
                <h1 class="masthead-heading text-uppercase mb-0">Aktenplansuche</h1>
                <!-- Icon Divider-->
                <div class="divider-custom divider-light">
                    <div class="divider-custom-line"></div>
                    <div class="divider-custom-icon"><i class="fas fa-wrench"></i></div>
                    <div class="divider-custom-line"></div>
                </div>
                <!-- Masthead Subheading-->
                <p class="masthead-subheading font-weight-light mb-0">Immer richtig sortiert</p>
            </div>
        </header>


        <section class="page-section" id="queryForm">
            <div class="container">
                <!-- Contact Section Form-->
                <div class="row justify-content-center">
                    <div class="mb-3"><small>
                        <Link href="/">Zurück zur Suche</Link>
                    </small></div>
                    <small>
                        <hierarchy v-if="signature.parent" :signature="signature.parent" :query="query"/>
                    </small>
                    <h1>{{ signature.sign }} {{ signature.title }}</h1>
                    <div class="text-muted">
                        <div v-if="signature.old_signatures.length > 0" class="mb-2">
                            <small>
                                Alte Aktenzeichen:
                                <div v-for="oldSignature in signature.old_signatures"
                                     class="badge bg-light me-1 text-muted">
                                    {{ oldSignature.sign }} {{ oldSignature.title }}
                                </div>
                            </small>
                        </div>
                    </div>
                    <small class="text-muted">
                        <div v-for="keyword in signature.keywords" class="badge bg-light me-1 text-muted">
                            <span class="fa fa-tag"></span> {{ keyword.title }}
                        </div>
                    </small>

                    <small>
                        <div class="mt-3 row">
                            <div class="col-md-4">
                                <folder-path root="Aktenplan 2022" :path="signature.folder_path"/>
                            </div>
                            <div v-if="signature.old_signatures.length >0" v-for="oldSig in signature.old_signatures"
                                 class="col-md-4 text-muted">
                                <folder-path root="Aktenplan" :path="oldSig.folder_path"/>
                            </div>
                            <div v-else class="col-md-4 text-muted">
                                <folder-path root="Aktenplan" :path="signature.folder_path"/>
                            </div>
                        </div>
                    </small>

                    <div class="my-5">
                        <small>
                            <div v-for="child in signature.children">
                                <div :class="'ms-'+(child.sign.replaceAll('.', '').length-1)">
                                    <i class="fa fa-chevron-right pe-2"></i>
                                    <Link :href="route('signature.show', {signature: child.sign, query: query})">
                                        {{ child.sign }} {{ child.title }}
                                    </Link>
                                </div>
                            </div>
                        </small>
                    </div>

                    <hr class="my-5"/>
                    <h2>Etikett erstellen</h2>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label>Etikettenvorlage</label>
                                <select v-model="selectedOutput" class="form-control">
                                    <option v-for="output in myOutputs" :value="output">{{ output.title }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Beschriftung</label>
                                <input class="form-control"
                                       v-model="selectedOutput.label"/>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Spalte</label>
                                <input class="form-control" type="number" v-model="selectedOutput.col"/>
                            </div>
                        </div>
                        <div class="col-md-3" v-if="selectedOutput.hasRows">
                            <div class="form-group">
                                <label>Zeile</label>
                                <input class="form-control" type="number" v-model="selectedOutput.row"/>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 mt-3">
                            <button class="btn btn-primary me-2"
                                    @click="getOutput">
                                <span class="fa" :class="selectedOutput.icon"></span>
                                Erstellen
                            </button>
                        </div>
                    </div>
                    <div v-if="selectedOutput.colorWarning" class="alert bg-light mt-3">
                        <b>Bitte beachte:</b>
                        Dieses Etikett solltest du auf einen Vordruck in der korrekten Farbe drucken!
                        <div style="height: 2em;" :style="{backgroundColor: '#'+signature.color}"></div>
                    </div>
                </div>
            </div>
        </section>


        <!-- Footer-->
        <footer class="footer text-center">
            <div class="container">
                <div class="row">
                    <!-- Footer Location-->
                    <div class="col-lg-4 mb-5 mb-lg-0">
                        <h4 class="text-uppercase mb-4">Autor</h4>
                        <p class="lead mb-0">
                            Pfr. Christoph Fischer
                            <br/>
                            Buchenstr. 29<br/>
                            71126 Gäufelden
                        </p>
                    </div>
                    <!-- Footer Social Icons-->
                    <div class="col-lg-4 mb-5 mb-lg-0">
                        <h4 class="text-uppercase mb-4">pfarr.tools im Web</h4>
                        <a class="btn btn-outline-light btn-social mx-1" href="https://pfarr.tools"><i
                            class="fa fa-fw fa-globe"></i></a>
                        <a class="btn btn-outline-light btn-social mx-1" href="https://www.codeberg.org/pfarr.tools"><i
                            class="fa fa-fw fa-code"></i></a>
                    </div>
                    <!-- Footer About Text-->
                    <div class="col-lg-4">
                        <h4 class="text-uppercase mb-4">Über pfarr.tools</h4>
                        <p class="lead mb-0">
                            Die Aktenplansuche ist ein Angebot der <a href="https://pfarr.tools">pfarr.tools</a>. Sie
                            steht unter der <a href="https://www.gnu.org/licenses/gpl-3.0.de.html">GPL 3.0-Lizenz</a>.
                            Der Quellcode dazu steht
                            <a href="https://www.codeberg.org/pfarr.tools/aktenplan/">auf Codeberg</a> zur Verfügung.
                        </p>
                    </div>
                </div>
            </div>
        </footer>
        <!-- Copyright Section-->
        <div class="copyright py-4 text-center text-white">
            <div class="container"><small>Copyright &copy; Christoph Fischer 2024</small></div>
        </div>
    </AppLayout>
</template>

<style scoped>

</style>
