<template>
    <div>
        <v-select
            v-model="selectedItem"
            :options="options"
            :searchable="true"
            :loading="loading"
            label="title"
            @search="onSearch"
            @option:selecting="selectOption"
            :filterable="false"
            placeholder="Suche nach Aktenzeichen...">
            <template #option="{title, sign, keywords}">
                <b class="fw-bold">{{ sign }} {{ title }}</b>
                <div v-for="keyword in keywords" :key="keyword.title" class="text-muted">
                    <small><i class="fa-solid fa-tag" aria-hidden="true"></i> {{ keyword.title }}</small>
                </div>
            </template>

            <template #selected-option="{title, sign}">
                {{ sign }} {{ title }}
            </template>

        </v-select>
    </div>
</template>

<script>
import vSelect from 'vue-select';
import 'vue-select/dist/vue-select.css';
import {debounce} from 'lodash';

const MAX_RESULTS = 25;

export default {
    components: {
        vSelect
    },
    data() {
        return {
            selectedItem: null,  // Store selected item
            options: [],         // Store options fetched from API
            loading: false,      // Loading state for the select box
            requestId: 0,        // Ignore answers to outdated searches
        };
    },
    created() {
        this.debouncedSearch = debounce((query) => this.performSearch(query), 300);
    },
    beforeUnmount() {
        this.debouncedSearch.cancel();
        this.requestId++;
    },
    methods: {
        onSearch(query) {
            this.debouncedSearch(query);
        },
        async performSearch(query) {
            const term = (query || '').trim();
            this.requestId++;
            const currentRequest = this.requestId;

            if (term.length < 2) {
                this.loading = false;
                this.options = [];
                return;
            }

            this.loading = true;

            try {
                const response = await fetch(route('api.query', {query: term}) + '?limit=' + MAX_RESULTS);
                const data = await response.json();
                if (currentRequest !== this.requestId) return;

                this.options = Array.isArray(data) ? data.slice(0, MAX_RESULTS) : [];
            } catch (error) {
                if (currentRequest === this.requestId) {
                    console.error('Error fetching data:', error);
                    this.options = [];
                }
            } finally {
                if (currentRequest === this.requestId) {
                    this.loading = false;
                }
            }
        },
        selectOption(e) {
            this.$emit('input', e.sign);
            this.$emit('update:modelValue', e.sign);
        }
    }
};
</script>
