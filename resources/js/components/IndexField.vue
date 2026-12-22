<template>
    <span>{{ field.rows?.length ?? 0 }}</span>
</template>

<script>
export default {
    props: ['resourceName', 'field'],
}
</script>
