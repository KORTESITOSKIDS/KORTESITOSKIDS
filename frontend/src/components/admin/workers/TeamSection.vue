<script setup>
// One section of the team list: one block on phones, a grid of cards from tablets up.
import { PhCaretRight } from '@phosphor-icons/vue'
import TeamMemberCard from '@/components/admin/workers/TeamMemberCard.vue'

const props = defineProps({
  sectionKey: { type: String, required: true },
  title: { type: String, required: true },
  people: { type: Array, required: true },
  collapsible: { type: Boolean, default: false },
  open: { type: Boolean, default: true },
})

defineEmits(['toggle'])

const headingId = `team-section-${props.sectionKey}`
const listId = `team-list-${props.sectionKey}`
</script>

<template>
  <section :aria-labelledby="headingId" class="space-y-3">
    <h3 :id="headingId" class="text-lg font-semibold">
      <button
        v-if="collapsible"
        type="button"
        class="-ml-2 flex min-h-12 items-center gap-2 rounded-pill pr-3 pl-2 transition-colors hover:bg-primary-soft"
        :aria-expanded="open"
        :aria-controls="listId"
        @click="$emit('toggle')"
      >
        <PhCaretRight
          :size="20"
          weight="bold"
          class="motion-safe:transition-transform"
          :class="{ 'rotate-90': open }"
          aria-hidden="true"
        />
        {{ title }}
        <span class="grid h-6 min-w-6 place-items-center rounded-pill border border-border bg-surface px-2 text-sm text-ink-soft">
          {{ people.length }}
        </span>
      </button>
      <span v-else class="flex items-center gap-2">
        {{ title }}
        <span class="grid h-6 min-w-6 place-items-center rounded-pill bg-primary-soft px-2 text-sm text-primary-hover">
          {{ people.length }}
        </span>
      </span>
    </h3>

    <ul
      v-if="open"
      :id="listId"
      class="divide-y divide-border overflow-hidden rounded-md border border-border bg-surface md:grid md:grid-cols-2 md:items-start md:gap-4 md:divide-y-0 md:overflow-visible md:rounded-none md:border-0 md:bg-transparent lg:grid-cols-3"
    >
      <li v-for="person in people" :key="person.id">
        <TeamMemberCard :person="person" />
      </li>
    </ul>
  </section>
</template>
