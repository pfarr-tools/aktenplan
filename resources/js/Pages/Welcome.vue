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
import {debounce} from "lodash";

export default {
    name: "Welcome",
    components: {AppLayout},
    data() {
        return {
            queryString: '',
            component: this,
            results: null,
        }
    },
    methods: {
        query: debounce((component, e) => {
            axios.get(route('api.query', {query: component.queryString}))
                .then(response => {
                    component.results = response.data;
                });
        }, 500),
        openResult(result) {
            this.$inertia.get(route('signature.show', {
                sign: result.sign,
                query: this.queryString,
            }));
        },
    }
}
</script>

<template>
    <AppLayout title="Aktenplansuche">
        <section class="app-hero" aria-labelledby="aktenplan-welcome-title">
            <p class="app-eyebrow mb-2">Aus der Praxis. Für die Praxis.</p>
            <h1 id="aktenplan-welcome-title" class="h2 mb-2">Aktenplansuche</h1>
            <p class="mb-4">Den Aktenplan der Evangelischen Landeskirche in Württemberg durchsuchen und Aktenzeichen finden.</p>
            <label for="query" class="form-label">Aktenzeichen, Bezeichnung oder Stichwort</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                <input class="form-control" id="query" type="search" autofocus required
                       placeholder="z. B. Haushaltsplan" v-model="queryString" @input="query(component, $event)"/>
            </div>
            <div class="form-text mt-2">
                Die Suche reagiert schon während der Eingabe.
            </div>
        </section>

        <section class="app-card mt-4" v-if="results !== null" aria-labelledby="aktenplan-results-title">
            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                <span id="aktenplan-results-title">Suchergebnisse</span>
                <span class="badge text-bg-secondary fw-normal">{{ results.length }} Treffer</span>
            </div>
            <div v-if="results.length === 0" class="card-body py-5 text-center text-muted">
                Keine Ergebnisse gefunden.
            </div>
            <div v-else class="table-responsive">
                <table class="table table-hover result-table mb-0">
                    <tbody>
                    <tr v-for="result in results" :key="result.sign" tabindex="0" role="link"
                        @click="openResult(result)" @keydown.enter.prevent="openResult(result)">
                        <td class="fw-bold text-nowrap">{{ result.sign }}</td>
                        <td>
                            <span class="fw-semibold">{{ result.title }}</span>
                            <template v-if="result.old_signatures.length > 0">
                                <div v-for="oldSignature in result.old_signatures" :key="oldSignature.sign"
                                     v-show="oldSignature.title.toLowerCase().includes(queryString.toLowerCase()) || oldSignature.sign.includes(queryString)"
                                     class="small text-muted mt-1">
                                    Altes AZ: {{ oldSignature.sign }} {{ oldSignature.title }}
                                </div>
                            </template>
                            <template v-if="result.keywords.length > 0">
                                <div v-for="keyword in result.keywords" :key="keyword.title"
                                     v-show="keyword.title.toLowerCase().includes(queryString.toLowerCase())"
                                     class="small text-muted mt-1">
                                    <i class="fa-solid fa-tag me-1" aria-hidden="true"></i>{{ keyword.title }}
                                </div>
                            </template>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="app-card mt-4" v-else aria-labelledby="aktenplan-tools-title">
            <div class="card-header" id="aktenplan-tools-title">Weitere Werkzeuge</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="/datei">
                    <i class="fa-solid fa-file me-2" aria-hidden="true"></i>Wie soll meine Datei heißen?
                </a>
            </div>
        </section>

        <!-- Index- und Exportdienste bleiben im HTML, sind aber visuell ausgeblendet. -->
        <nav class="visually-hidden-focusable crawler-links mt-3" aria-label="Zugänge zum Aktenplan">
            <a href="/search">Suchseite ohne JavaScript</a>
            <a href="/az">Hierarchischer Aktenplan-Index</a>
            <a href="/aktenplan.md">Vollständiger Aktenplan als Markdown</a>
            <a href="/llms.txt">Dokumentation für KI-gestützte Suche</a>
        </nav>
    </AppLayout>
</template>

<style scoped>
.result-table tr:hover,
.result-table tr:focus-visible {
    cursor: pointer;
}
</style>
