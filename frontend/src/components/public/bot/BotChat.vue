<script setup>
// WhatsApp-like demo of the bot. Answers come from the same data the admin edits.
import { PhPaperPlaneRight } from '@phosphor-icons/vue'
import { nextTick, ref } from 'vue'
import { askBot } from '@/services/botService'
import ChatMessage from '@/components/public/bot/ChatMessage.vue'

const messages = ref([
  { from: 'bot', text: '¡Hola! Soy el asistente de Kortesitos Kids. Pregúntame por precios, servicios, ubicación u horario.' },
])
const input = ref('')
const typing = ref(false)
const list = ref(null)
const quick = ['Precios', 'Servicios para niños', '¿Dónde están?', 'Horario', 'Quiero reservar']

async function scrollDown() {
  await nextTick()
  list.value?.scrollTo({ top: list.value.scrollHeight, behavior: 'smooth' })
}

async function send(text = input.value) {
  const clean = text.trim()
  if (!clean || typing.value) return
  messages.value.push({ from: 'user', text: clean })
  input.value = ''
  typing.value = true
  scrollDown()
  try {
    messages.value.push({ from: 'bot', ...(await askBot(clean)) })
  } catch (e) {
    messages.value.push({ from: 'bot', text: e.message })
  } finally {
    typing.value = false
  }
  scrollDown()
}
</script>

<template>
  <div class="flex h-[70dvh] min-h-[480px] flex-col overflow-hidden rounded-lg border border-border bg-[#ECE5DD]">
    <div class="flex items-center gap-3 bg-success px-4 py-3 text-white">
      <span class="grid size-10 place-items-center rounded-full bg-yellow font-bold text-ink" aria-hidden="true">K</span>
      <div>
        <p class="font-semibold">Kortesitos Kids</p>
        <p class="text-xs">{{ typing ? 'escribiendo…' : 'en línea' }}</p>
      </div>
    </div>

    <div ref="list" data-lenis-prevent class="flex-1 space-y-2 overflow-y-auto p-4" aria-live="polite">
      <ChatMessage v-for="(m, i) in messages" :key="i" :message="m" />
    </div>

    <div class="no-scrollbar flex gap-2 overflow-x-auto px-3 pt-2">
      <button
        v-for="q in quick"
        :key="q"
        type="button"
        class="min-h-10 shrink-0 rounded-pill bg-surface px-4 text-sm font-medium text-success"
        @click="send(q)"
      >
        {{ q }}
      </button>
    </div>

    <form class="flex gap-2 p-3" @submit.prevent="send()">
      <label for="bot-input" class="sr-only">Mensaje</label>
      <input id="bot-input" v-model="input" class="field flex-1 rounded-pill" placeholder="Escribe un mensaje" autocomplete="off" />
      <button type="submit" class="grid size-12 shrink-0 place-items-center rounded-full bg-success text-white" aria-label="Enviar">
        <PhPaperPlaneRight :size="22" weight="fill" aria-hidden="true" />
      </button>
    </form>
  </div>
</template>
