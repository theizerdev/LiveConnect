<script setup>
defineProps({
  title: {
    type: String,
    required: true,
  },
  value: {
    type: [Number, String],
    required: true,
  },
  icon: {
    type: String,
    required: true,
  },
  color: {
    type: String,
    default: 'primary',
  },
})
</script>

<template>
  <VCard>
    <VCardText class="d-flex align-center gap-x-4">
      <VAvatar
        :color="color"
        variant="tonal"
        size="42"
        rounded
      >
        <VIcon
          :icon="icon"
          size="24"
        />
      </VAvatar>
      <div>
        <span class="text-body-2 text-medium-emphasis">
          {{ title }}
        </span>
        <h5 class="text-h5">
          {{ value }}
        </h5>
      </div>
    </VCardText>
  </VCard>
</template>
