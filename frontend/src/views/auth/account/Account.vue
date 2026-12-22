<script setup>
import { PhSignOut } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'
import { useIsDesktop } from '@/composables/useIsDesktop'
import AccountDetailsForm from '@/components/auth/account/AccountDetailsForm.vue'
import AccountMenu from '@/components/auth/account/AccountMenu.vue'
import AccountSectionNav from '@/components/auth/account/AccountSectionNav.vue'
import AccountSheet from '@/components/auth/account/AccountSheet.vue'
import AccountSummary from '@/components/auth/account/AccountSummary.vue'
import ChangePasswordForm from '@/components/auth/account/ChangePasswordForm.vue'
import LogoutConfirm from '@/components/auth/shared/LogoutConfirm.vue'

const SHEET_SECTIONS = ['details', 'password']

const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const { user } = storeToRefs(session)
const logoutOpen = ref(false)
const isDesktop = useIsDesktop()
// Inside the staff panel, the panel already gives the page its margins.
const inPanel = computed(() => route.name !== 'account')
const section = computed(() => (route.query.section === 'password' ? 'password' : 'details'))
const sheetSection = computed(() => (SHEET_SECTIONS.includes(route.query.section) ? route.query.section : null))

// Opened from the menu: go back, so the back button doesn't reopen it.
function closeSheet() {
  if (router.options.history.state.back === route.path) router.back()
  else router.replace({ query: {} })
}
</script>

<template>
  <section class="space-y-6" :class="{ 'mx-auto max-w-5xl px-4 py-8 md:px-6 lg:px-8 lg:py-12': !inPanel }">
    <h1 class="text-2xl text-ink lg:text-3xl">Mi cuenta</h1>

    <div class="grid gap-4 lg:grid-cols-[280px_1fr] lg:grid-rows-[auto_1fr] lg:items-start lg:gap-x-8">
      <aside class="space-y-4 rounded-md bg-surface p-4 lg:p-5">
        <AccountSummary :name="user.name" :email="user.email" :avatar="user.avatar" :team="session.isAdmin || session.isWorker" />
        <p v-if="session.isWorker" class="text-sm text-ink-soft">Tu foto la cambia el administrador.</p>
        <div v-if="isDesktop" class="border-t border-border pt-4">
          <AccountSectionNav :current="section" :has-password="user.has_password" />
        </div>
      </aside>

      <div v-if="isDesktop" class="rounded-md bg-surface p-5 md:p-8 lg:row-span-2">
        <ChangePasswordForm v-if="section === 'password'" />
        <AccountDetailsForm v-else />
      </div>
      <AccountMenu v-else :user="user" />

      <button
        type="button"
        class="flex min-h-12 w-full items-center justify-center gap-2 rounded-pill px-4 font-medium text-ink-soft transition-colors hover:bg-primary-soft hover:text-primary-hover lg:justify-start"
        @click="logoutOpen = true"
      >
        <PhSignOut :size="20" aria-hidden="true" />
        Cerrar sesión
      </button>
    </div>

    <AccountSheet v-if="!isDesktop" :section="sheetSection" @close="closeSheet" />
    <LogoutConfirm v-model:open="logoutOpen" />
  </section>
</template>
