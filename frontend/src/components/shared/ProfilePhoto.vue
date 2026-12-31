<script setup>
// Team photo that opens large when tapped; whoever can change it gets «Cambiar foto» there.
import { PhCamera } from '@phosphor-icons/vue'
import { computed, nextTick, ref } from 'vue'
import { avatarOf, largePhoto } from '@/lib/text'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ImageViewer from '@/components/ui/overlays/ImageViewer.vue'

const props = defineProps({
  person: { type: Object, required: true },
  size: { type: String, default: '2xl' }, // xl | 2xl
  editable: { type: Boolean, default: false },
  own: { type: Boolean, default: false }, // the signed-in person («Mi cuenta»)
})

const emit = defineEmits(['change'])

const viewing = ref(false)
const photo = computed(() => avatarOf(props.person))
const tappable = computed(() => Boolean(photo.value) || props.editable)
const label = computed(() => {
  const whose = props.own ? 'tu foto' : `la foto de ${props.person.name}`
  return `${photo.value ? 'Ver' : 'Agregar'} ${whose}`
})
const badge = computed(() => (props.size === 'xl' ? 'size-8 sm:size-9' : 'size-9 sm:size-10'))

function open() {
  if (photo.value) viewing.value = true
  else emit('change')
}

// The viewer closes first, so the photo sheet opens on its own and focus goes back to the photo.
async function change() {
  viewing.value = false
  await nextTick()
  emit('change')
}
</script>

<template>
  <button
    v-if="tappable"
    type="button"
    :aria-label="label"
    class="relative shrink-0 rounded-full motion-safe:transition-transform motion-safe:active:scale-95"
    @click="open"
  >
    <UserAvatar :user="person" :size="size" />
    <span
      v-if="editable"
      class="absolute right-0 bottom-0.5 grid place-items-center rounded-full bg-primary text-white ring-3 ring-surface"
      :class="badge"
      aria-hidden="true"
    >
      <PhCamera :size="18" weight="bold" />
    </span>
  </button>
  <UserAvatar v-else :user="person" :size="size" />

  <ImageViewer
    v-if="photo"
    v-model:open="viewing"
    :title="person.name"
    :src="largePhoto(photo)"
    :alt="own ? 'Tu foto' : `Foto de ${person.name}`"
  >
    <template v-if="editable" #footer>
      <AppButton block @click="change">
        <PhCamera :size="20" aria-hidden="true" />
        Cambiar foto
      </AppButton>
    </template>
  </ImageViewer>
</template>
