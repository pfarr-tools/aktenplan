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

import { Link } from '@inertiajs/vue3';
export default {
    name: "Hierarchy",
    props: ['signature', 'query'],
    components: { Link }
}
</script>

<template>
    <nav class="hierarchy small text-muted" aria-label="Hierarchischer Pfad">
        <hierarchy v-if="signature.parent" :signature="signature.parent" :query="query" />
        <div :class="'ms-'+(signature.sign.replaceAll('.', '').length-1)">
            <i class="fa-solid fa-angle-right pe-2" aria-hidden="true"></i>
            <Link class="text-decoration-none" :href="route('signature.show', { signature: signature.sign, query: query })">
                {{ signature.sign }} {{ signature.title }}
            </Link>
        </div>
    </nav>
</template>

<style scoped>

</style>
