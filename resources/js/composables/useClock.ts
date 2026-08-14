import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * A ticking clock for the chart header. Documentation is time-stamped, so the
 * current time stays on screen rather than being something the nurse has to
 * go and find.
 */
export function useClock(intervalMs: number = 15_000) {
    const now = ref(new Date());
    let timer: ReturnType<typeof setInterval> | undefined;

    onMounted(() => {
        timer = setInterval(() => {
            now.value = new Date();
        }, intervalMs);
    });

    onBeforeUnmount(() => {
        if (timer) {
            clearInterval(timer);
        }
    });

    return { now };
}
