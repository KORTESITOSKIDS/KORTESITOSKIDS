<script setup>
import AccountPhoto from '@/components/auth/account/AccountPhoto.vue'
import UserAvatar from '@/components/shared/UserAvatar.vue'

defineProps({
  name: { type: String, required: true },
  email: { type: String, required: true },
  avatar: { type: String, default: null },
  team: { type: Boolean, default: false }, // admins and workers can open their photo
})
</script>

<template>
  <div class="flex items-center gap-4 lg:flex-col lg:items-start lg:gap-3">
    <AccountPhoto v-if="team" />
    <UserAvatar v-else :user="{ name, avatar }" size="xl" />
    <div class="min-w-0">
      <p class="text-lg font-semibold wrap-break-word text-ink">{{ name }}</p>
      <p class="text-sm wrap-anywhere text-ink-soft">{{ email }}</p>
    </div>
  </div>
</template>
