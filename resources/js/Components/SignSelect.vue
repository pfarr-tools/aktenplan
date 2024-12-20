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
            <template #option="{title, sign, keywords, old_signatures}">
                <b class="fw-bold">{{ sign }} {{ title }}</b>
                <div v-for="keyword in keywords" class="text-muted">
                    <small><span class="fa fa-tag"></span> {{ keyword.title }} </small>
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
import 'vue-select/dist/vue-select.css'; // Optional, for styling

export default {
    components: {
        vSelect
    },
    data() {
        return {
            selectedItem: null,  // Store selected item
            options: [],         // Store options fetched from API
            loading: false,      // Loading state for the select box
        };
    },
    methods: {
        async onSearch(query) {
            if (query.length < 2) {
                this.options = []; // Optionally clear the options if search string is too short
                return;
            }

            this.loading = true;

            try {
                // Make the API request
                const response = await fetch(`https://aktenplan.pfarr.tools/api/query/${query}`);
                const data = await response.json();
                console.log('data', data)
                this.options = data || [];  // Update options with the response
            } catch (error) {
                console.error('Error fetching data:', error);
            } finally {
                this.loading = false;
            }
        },
        selectOption(e) {
            console.log('Selecting ', e, e.sign);
            this.$emit('input', e.sign);
            this.$emit('update:modelValue', e.sign);
        }
    }
};
</script>
