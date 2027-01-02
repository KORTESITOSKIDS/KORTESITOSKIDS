<script setup>
// Team photo in «Mi cuenta»: admins change their own; a worker's is changed by an admin.
import { storeToRefs } from 'pinia'
import { ref } from 'vue'
import { useSessionStore } from '@/stores/session'
import PhotoSheet from '@/components/shared/PhotoSheet.vue'
import ProfilePhoto from '@/components/shared/ProfilePhoto.vue'

const session = useSessionStore()
const { user, isAdmin } = storeToRefs(session)
const choosing = ref(false)
</script>

<template>
  <ProfilePhoto :person="user" size="xl" own :editable="isAdmin" @change="choosing = true" />
  <PhotoSheet v-if="isAdmin" v-model:open="choosing" title="Tu foto" :photo="user.avatar" :load="session.loadPhoto" :save="session.savePhoto" />
</template>
