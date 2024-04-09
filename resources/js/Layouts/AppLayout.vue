
<script setup>
import { ref } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

defineProps({
    title: String,
    navbarShrink: Boolean,
})

const page = usePage()
const showingNavigationDropdown = ref(false)

const logout = () => {
    router.post(route('logout'))
}

const subscribed = page.props.auth.user ? ref(page.props.auth.user.subscribed ? 1 : 0) : ref(0)
const subscriptionUpdating = ref(false)

const isAdmin = page.props.auth.user ? ref(page.props.auth.user.is_admin ? 1 : 0) : ref(0)

const toggleSubscription = () => {
    let confirmText = subscribed.value ? 'Willst du wirklich alle Benachrichtigungen über Änderungen an der Liste der verfügbaren Pfarrstellen abbestellen? Du bekommst dann keine E-Mailbenachrichtungen mehr.' : 'Mit dieser Funktion erhältst du automatische Benachrichtungen per E-Mail, wenn es Änderungen an der Liste der verfügbaren Pfarrstellen gibt. Möchtest du diese Benachrichtungen erhalten?'
    if (confirm(confirmText)) {
        subscriptionUpdating.value = true
        axios.post('/abo/switch').then(response => {
            subscribed.value = response.data
            subscriptionUpdating.value = false
        })
    }
}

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
                        <li v-if="isAdmin" class="nav-item mx-0 mx-lg-1"><a
                            class="nav-link py-3 px-0 px-lg-3 rounded my-2 me-2"
                            title="Liste"
                            :href="route('admin.jobs.index')">
                            <span class="me-1 fa fa-list"></span>
                            <span class="d-none d-md-inline">Liste</span>
                        </a></li>
                        <li v-if="page.props.auth.user" class="nav-item mx-0 mx-lg-1"><a
                            class="nav-link py-3 px-0 px-lg-3 rounded my-2 me-2"
                            :title="subscribed ? 'Nicht mehr abonnieren' : 'Benachrichtigungen abonnieren'"
                            href="#" @click="toggleSubscription" :key="subscribed+'_'+subscriptionUpdating">
                            <span v-if="subscriptionUpdating" class="me-1 fa fa-spin fa-spinner"></span>
                            <span v-else class="me-1 fa"
                                  :class="{'fa-bell': (subscribed), 'fa-bell-slash': (!subscribed)}"></span>
                            <span class="d-none d-md-inline">Abo</span>
                        </a></li>
                        <li v-if="page.props.auth.user" class="nav-item mx-0 mx-lg-1"><a
                            class="nav-link py-3 px-0 px-lg-3 rounded my-2 me-2"
                            href="#" title="Abmelden" @click="logout">
                            <span class="fa fa-right-from-bracket"></span> <span
                            class="d-none d-md-inline">Abmelden</span>
                        </a></li>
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
