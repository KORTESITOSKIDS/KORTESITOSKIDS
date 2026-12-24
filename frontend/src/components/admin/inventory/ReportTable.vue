<script setup>
// Report table: rows on desktop, one card per product on phones.
defineProps({
  title: { type: String, required: true },
  firstLabel: { type: String, default: 'Producto' },
  note: { type: String, default: '' },
  empty: { type: String, required: true },
  columns: { type: Array, required: true }, // { key, label, strong, success }
  rows: { type: Array, required: true }, // { sku, name, hint, cells: { key: { text, note } } }
  totals: { type: Object, required: true },
})
</script>

<template>
  <section class="overflow-hidden rounded-md border border-border bg-surface">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 p-4">
      <h2 class="text-xl">{{ title }}</h2>
      <p class="text-sm text-ink-soft">{{ note }}</p>
    </div>
    <p v-if="!rows.length" class="border-t border-border p-8 text-center text-ink-soft">{{ empty }}</p>
    <table v-else class="w-full text-left max-md:block">
      <thead class="bg-bg text-sm text-ink-soft max-md:sr-only">
        <tr>
          <th scope="col" class="px-4 py-3 font-medium">{{ firstLabel }}</th>
          <th v-for="column in columns" :key="column.key" scope="col" class="px-4 py-3 text-right font-medium">{{ column.label }}</th>
        </tr>
      </thead>
      <tbody class="max-md:block">
        <tr v-for="row in rows" :key="row.sku" class="border-t border-border max-md:block max-md:p-4">
          <th scope="row" class="px-4 py-3 font-semibold wrap-anywhere max-md:block max-md:p-0">
            {{ row.name }}<span v-if="row.hint" class="block text-sm font-normal text-ink-soft">{{ row.hint }}</span>
          </th>
          <td
            v-for="column in columns"
            :key="column.key"
            :data-label="column.label"
            class="px-4 py-3 text-right max-md:flex max-md:items-baseline max-md:justify-between max-md:gap-4 max-md:px-0 max-md:py-1 max-md:before:text-sm max-md:before:text-ink-soft max-md:before:content-[attr(data-label)]"
            :class="{ 'font-semibold': column.strong, 'text-success': column.success && !row.cells[column.key].negative, 'text-error': column.success && row.cells[column.key].negative }"
          >
            <span>{{ row.cells[column.key].text }}<span v-if="row.cells[column.key].note" class="block text-xs font-normal text-ink-soft">{{ row.cells[column.key].note }}</span></span>
          </td>
        </tr>
      </tbody>
      <tfoot class="font-bold max-md:block">
        <tr class="border-t-2 border-border max-md:block max-md:p-4">
          <th scope="row" class="px-4 py-3 max-md:block max-md:p-0">Total del mes</th>
          <td
            v-for="column in columns"
            :key="column.key"
            :data-label="column.label"
            class="px-4 py-3 text-right max-md:flex max-md:justify-between max-md:px-0 max-md:py-1 max-md:before:text-sm max-md:before:font-normal max-md:before:text-ink-soft max-md:before:content-[attr(data-label)]"
            :class="{ 'max-md:hidden': !totals[column.key], 'text-success': column.success && !totals.loss, 'text-error': column.success && totals.loss }"
          >{{ totals[column.key] }}</td>
        </tr>
      </tfoot>
    </table>
  </section>
</template>
