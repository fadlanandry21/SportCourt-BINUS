<script setup>
import { computed } from 'vue'
import { VisSingleContainer, VisDonut, VisTooltip } from '@unovis/vue'
import { Donut } from '@unovis/ts'
import ChartContainer from './ChartContainer.vue'
import EmptyState from '@/components/common/EmptyState.vue'

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  data: { type: Array, default: () => [] },
  labelKey: { type: String, default: 'label' },
  valueKey: { type: String, default: 'total' },
  emptyTitle: { type: String, default: 'Belum ada distribusi data' },
})

const PALETTE = ['#123458', '#FFD758', '#10B981', '#3B82F6', '#EF4444', '#64748B', '#8B5CF6']

const filteredData = computed(() =>
  (props.data || []).filter((d) => Number(d[props.valueKey] || 0) > 0)
)

const totalSum = computed(() =>
  filteredData.value.reduce((acc, item) => acc + Number(item[props.valueKey] || 0), 0)
)

const value = (d) => Number(d[props.valueKey] || 0)
const color = (_, i) => PALETTE[i % PALETTE.length]

const triggers = computed(() => ({
  [Donut.selectors.segment]: (d) => {
    const item = d?.data || {}
    const label = item[props.labelKey] ?? ''
    const val = item[props.valueKey] ?? 0
    return `<div style="padding:6px 10px;font-size:12.5px"><strong>${label}</strong>: <strong>${val}</strong></div>`
  },
}))
</script>

<template>
  <ChartContainer :title="title" :subtitle="subtitle">
    <template v-if="filteredData.length">
      <div class="donut-layout">
        <div class="donut-box">
          <VisSingleContainer :data="filteredData" :height="210">
            <VisDonut
              :value="value"
              :color="color"
              :arc-width="34"
              :pad-angle="0.03"
              :corner-radius="4"
              :central-label="String(totalSum)"
              central-sub-label="Total"
            />
            <VisTooltip :triggers="triggers" />
          </VisSingleContainer>
        </div>

        <ul class="donut-legend">
          <li v-for="(item, idx) in filteredData" :key="idx" class="legend-item">
            <span class="legend-left">
              <i class="legend-dot" :style="{ backgroundColor: PALETTE[idx % PALETTE.length] }" />
              <span>{{ item[labelKey] }}</span>
            </span>
            <strong>{{ item[valueKey] }}</strong>
          </li>
        </ul>
      </div>
    </template>
    <EmptyState v-else :title="emptyTitle" description="Belum ada data untuk ditampilkan pada grafik." />
  </ChartContainer>
</template>

<style scoped>
.donut-layout {
  display: grid;
  grid-template-columns: 200px 1fr;
  gap: 16px;
  align-items: center;
}

@media (max-width: 560px) {
  .donut-layout {
    grid-template-columns: 1fr;
  }
}

.donut-box {
  width: 100%;
}

.donut-legend {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.legend-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 6px 10px;
  border-radius: 8px;
  background-color: var(--color-surface-muted);
  font-size: 13px;
}

.legend-left {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 999px;
  display: inline-block;
}
</style>
