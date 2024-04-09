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
            axios.get(route('api.query', {query: component.queryString }))
                .then(response => {
                    component.results = response.data;
                });
        }, 500),
    }
}
</script>

<template>
    <AppLayout title="Willkommen">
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
                    <div class="col-lg-8 col-xl-7">
                        <div class="form-floating mb-3">
                            <input class="form-control" id="query" @input="query(component, $event)"
                                   placeholder="Deine Suche" autofocus required v-model="queryString"/>
                            <label for="email">Suche im Aktenplan</label>
                        </div>
                    </div>
                </div>
                <div v-if="null !== results" class="row justify-content-center mt-4">
                        <div class="col-lg-8 col-xl-7">
                            <div v-if="results.length == 0">
                                Keine Ergebnisse gefunden.
                            </div>
                            <table v-else class="table table-hover table-striped table-results">
                                <tbody>
                                <tr v-for="result in results" @click="$inertia.get(route('signature.show', {sign: result.sign, query: queryString}))">
                                    <td class="fw-bold">{{ result.sign }}</td>
                                    <td>
                                        {{ result.title }}
                                        <small v-if="result.old_signatures.length > 0" class="text-muted">
                                            <div v-for="oldSignature in result.old_signatures">
                                                <div v-if="oldSignature.title.toLowerCase().includes(queryString.toLowerCase()) || oldSignature.sign.includes(queryString)">Altes AZ: {{ oldSignature.sign }} {{ oldSignature.title }}</div>
                                            </div>
                                        </small>
                                        <small v-if="result.keywords.length > 0" class="text-muted">
                                            <div v-for="keyword in result.keywords">
                                                <div v-if="keyword.title.toLowerCase().includes(queryString.toLowerCase())"><span class="fa fa-tag"></span>  {{ keyword.title }}</div>
                                            </div>
                                        </small>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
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
            <div class="container"><small>Copyright &copy; Christoph Fischer 2023</small></div>
        </div>


    </AppLayout>

</template>

<style scoped>
.bg-dots-darker {
    background-image: url("data:image/svg+xml,%3Csvg width='30' height='30' viewBox='0 0 30 30' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1.22676 0C1.91374 0 2.45351 0.539773 2.45351 1.22676C2.45351 1.91374 1.91374 2.45351 1.22676 2.45351C0.539773 2.45351 0 1.91374 0 1.22676C0 0.539773 0.539773 0 1.22676 0Z' fill='rgba(0,0,0,0.07)'/%3E%3C/svg%3E");
}

@media (prefers-color-scheme: dark) {
    .dark\:bg-dots-lighter {
        background-image: url("data:image/svg+xml,%3Csvg width='30' height='30' viewBox='0 0 30 30' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1.22676 0C1.91374 0 2.45351 0.539773 2.45351 1.22676C2.45351 1.91374 1.91374 2.45351 1.22676 2.45351C0.539773 2.45351 0 1.91374 0 1.22676C0 0.539773 0.539773 0 1.22676 0Z' fill='rgba(255,255,255,0.07)'/%3E%3C/svg%3E");
    }
}

.table-results tr:hover{
    cursor: pointer;
}

</style>
