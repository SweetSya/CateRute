<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { Primitive } from 'reka-ui';
import type { PrimitiveProps } from 'reka-ui';
import { cn } from '@/lib/utils';
import { buttonVariants } from './index';
import type { ButtonVariants } from './index';

interface Props extends PrimitiveProps {
    variant?: ButtonVariants['variant'];
    size?: ButtonVariants['size'];
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    as: 'button',
});
</script>

<template>
    <Primitive
        :as="props.as"
        :as-child="props.asChild"
        :class="cn(buttonVariants({ variant: props.variant, size: props.size }), props.class)"
    >
        <slot />
    </Primitive>
</template>
