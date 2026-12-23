<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
})
</script>

<template>
  <section class="card chart-card">
    <div class="chart-head">
      <div>
        <h2 class="section-title">{{ title }}</h2>
        <p v-if="subtitle" class="text-xs text-muted" style="margin: 2px 0 0">{{ subtitle }}</p>
      </div>
      <slot name="header-extra" />
    </div>
    <div class="shadcn-chart-container">
      <slot />
    </div>
  </section>
</template>

<style scoped>
.chart-card {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.chart-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.shadcn-chart-container {
  width: 100%;
  --vis-font-family: 'Poppins', sans-serif;
  --vis-axis-grid-color: var(--color-border);
  --vis-axis-tick-color: var(--color-border);
  --vis-axis-tick-label-color: var(--color-text-muted);
  --vis-axis-label-color: var(--color-text-muted);
  --vis-tooltip-background-color: var(--color-surface);
  --vis-tooltip-border-color: var(--color-border);
  --vis-tooltip-text-color: var(--color-text);
  --vis-tooltip-box-shadow: var(--shadow-md);
  --vis-legend-label-color: var(--color-text);
}
</style>
