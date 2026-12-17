<script setup>
import UserAvatar from '@/components/shared/UserAvatar.vue'

defineProps({
  name: { type: String, required: true },
  email: { type: String, required: true },
  avatar: { type: String, default: null },
})
</script>

<template>
  <div class="flex items-center gap-4 lg:flex-col lg:items-start lg:gap-3">
    <UserAvatar :user="{ name, avatar }" size="lg" />
    <div class="min-w-0">
      <p class="text-lg font-semibold wrap-break-word text-ink">{{ name }}</p>
      <p class="text-sm wrap-anywhere text-ink-soft">{{ email }}</p>
    </div>
  </div>
</template>
