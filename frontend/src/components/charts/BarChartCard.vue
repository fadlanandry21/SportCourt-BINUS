<script setup>
import { computed } from 'vue'
import { VisXYContainer, VisGroupedBar, VisAxis, VisTooltip } from '@unovis/vue'
import { GroupedBar } from '@unovis/ts'
import ChartContainer from './ChartContainer.vue'
import EmptyState from '@/components/common/EmptyState.vue'

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  data: { type: Array, default: () => [] },
  labelKey: { type: String, default: 'label' },
  valueKey: { type: String, default: 'total' },
  seriesLabel: { type: String, default: 'Total' },
  color: { type: String, default: '#123458' },
  emptyTitle: { type: String, default: 'Belum ada data grafik' },
})

const hasData = computed(() =>
  Array.isArray(props.data) && props.data.some((d) => Number(d[props.valueKey] || 0) > 0)
)

const x = (_, i) => i
const y = computed(() => [(d) => Number(d[props.valueKey] || 0)])
const tickFormat = (i) => props.data[Math.round(i)]?.[props.labelKey] ?? ''

const triggers = computed(() => ({
  [GroupedBar.selectors.bar]: (d) => {
    const label = d?.[props.labelKey] ?? ''
    const val = d?.[props.valueKey] ?? 0
    return `<div style="padding:6px 10px;font-size:12.5px"><strong>${label}</strong><br/>${props.seriesLabel}: <strong>${val}</strong></div>`
  },
}))
</script>

<template>
  <ChartContainer :title="title" :subtitle="subtitle">
    <template v-if="hasData">
      <div class="legend-row">
        <span class="legend-dot" :style="{ backgroundColor: color }" />
        <span class="text-xs text-muted">{{ seriesLabel }}</span>
      </div>
      <VisXYContainer :data="data" :height="240" :margin="{ top: 10, right: 12, bottom: 28, left: 32 }">
        <VisGroupedBar
          :x="x"
          :y="y"
          :color="color"
          :rounded-corners="6"
          :bar-padding="0.28"
        />
        <VisAxis
          type="x"
          :tick-format="tickFormat"
          :num-ticks="data.length"
          :grid-line="false"
        />
        <VisAxis type="y" :tick-format="(v) => Math.round(v)" />
        <VisTooltip :triggers="triggers" />
      </VisXYContainer>
    </template>
    <EmptyState v-else :title="emptyTitle" description="Grafik akan tampil setelah ada data transaksi." />
  </ChartContainer>
</template>

<style scoped>
.legend-row {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 6px;
}

.legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 3px;
}
</style>
