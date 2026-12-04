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
export default {
    name: "FolderPath",
    props: ['path', 'root'],
    computed: {
        folders() {
            return (this.root+'\\'+this.path).split('\\');
        }
    }
}
</script>

<template>
    <div class="folder-path">
        <div v-for="(folder, folderIndex) in folders" :key="folderIndex" :class="'ms-'+folderIndex">
            <i class="fa-solid fa-folder-open me-1" aria-hidden="true"></i>{{ folder }}
        </div>
    </div>
</template>

<style scoped>
    .fa-folder-open {
        color: var(--ak-accent, #f0aa42);
    }
</style>
