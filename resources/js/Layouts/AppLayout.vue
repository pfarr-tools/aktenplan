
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

<script setup>
import { ref } from 'vue'
import { Head } from '@inertiajs/vue3'

defineProps({
    title: String,
    navbarShrink: Boolean,
})

const showingNavigationDropdown = ref(false)

</script>

<template>
    <div>
        <Head :title="title"/>

        <!-- Navigation-->
        <nav class="navbar navbar-expand bg-secondary text-uppercase fixed-top" :class="{'navbar-shrink': navbarShrink}"
             id="mainNav">
            <div class="container-fluid">
                <a class="navbar-brand" href="/">
                    <img src="/img/logo/logo.png" alt="..." class="navbar-brand-icon me-2"/>
                    <span class="d-none d-md-inline">Aktenplansuche</span></a>
                <div :class="{show: showingNavigationDropdown}" id="navbarResponsive">
                    <ul class="navbar-nav ms-auto">
                        <slot name="navbar"/>
                    </ul>
                </div>
            </div>
        </nav>

        <main>
            <slot/>

        </main>

    </div>
</template>

<style scoped>
#mainNav.navbar-shrink {
    padding-top: 0.5rem !important;
    padding-bottom: 0.5rem !important;
    height: 62px !important;
    max-height: 62px !important;
}

.navbar-brand-icon {
    max-height: 1.5em;
}

</style>
