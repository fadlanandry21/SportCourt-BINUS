<script setup>
import { computed } from 'vue'
import { VisXYContainer, VisArea, VisLine, VisAxis, VisCrosshair, VisTooltip } from '@unovis/vue'
import ChartContainer from './ChartContainer.vue'
import EmptyState from '@/components/common/EmptyState.vue'

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  data: { type: Array, default: () => [] },
  labelKey: { type: String, default: 'label' },
  primaryKey: { type: String, default: 'total' },
  primaryLabel: { type: String, default: 'Bookings' },
  secondaryKey: { type: String, default: '' },
  secondaryLabel: { type: String, default: '' },
  primaryColor: { type: String, default: '#123458' },
  secondaryColor: { type: String, default: '#FFD758' },
  emptyTitle: { type: String, default: 'Belum ada data tren' },
})

const hasData = computed(() => Array.isArray(props.data) && props.data.length > 0)

const x = (_, i) => i
const yPrimary = computed(() => (d) => Number(d[props.primaryKey] || 0))
const ySecondary = computed(() => (d) => Number(d[props.secondaryKey] || 0))
const tickFormat = (i) => props.data[Math.round(i)]?.[props.labelKey] ?? ''

const crosshairTemplate = computed(() => (d) => {
  const label = d?.[props.labelKey] ?? ''
  const v1 = d?.[props.primaryKey] ?? 0
  let html = `<div style="padding:6px 10px;font-size:12.5px"><strong>${label}</strong><br/>${props.primaryLabel}: <strong>${v1}</strong>`
  if (props.secondaryKey) {
    const v2 = d?.[props.secondaryKey] ?? 0
    html += `<br/>${props.secondaryLabel}: <strong>${v2}</strong>`
  }
  html += '</div>'
  return html
})
</script>

<template>
  <ChartContainer :title="title" :subtitle="subtitle">
    <template v-if="hasData">
      <div class="legend-row">
        <span class="legend-item">
          <i class="legend-dot" :style="{ backgroundColor: primaryColor }" />
          <span class="text-xs text-muted">{{ primaryLabel }}</span>
        </span>
        <span v-if="secondaryKey" class="legend-item">
          <i class="legend-dot" :style="{ backgroundColor: secondaryColor }" />
          <span class="text-xs text-muted">{{ secondaryLabel }}</span>
        </span>
      </div>
      <VisXYContainer :data="data" :height="240" :margin="{ top: 12, right: 14, bottom: 28, left: 32 }">
        <VisArea :x="x" :y="yPrimary" :color="primaryColor" :opacity="0.16" />
        <VisLine :x="x" :y="yPrimary" :color="primaryColor" :line-width="2.5" />
        <VisLine
          v-if="secondaryKey"
          :x="x"
          :y="ySecondary"
          :color="secondaryColor"
          :line-width="2.5"
        />
        <VisAxis
          type="x"
          :tick-format="tickFormat"
          :num-ticks="Math.min(data.length, 7)"
          :grid-line="false"
        />
        <VisAxis type="y" :tick-format="(v) => Math.round(v)" />
        <VisCrosshair :template="crosshairTemplate" />
        <VisTooltip />
      </VisXYContainer>
    </template>
    <EmptyState v-else :title="emptyTitle" description="Data tren akan muncul setelah aktivitas tercatat." />
  </ChartContainer>
</template>

<style scoped>
.legend-row {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  margin-bottom: 6px;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 3px;
  display: inline-block;
}
</style>
