@props(['name', 'show' => false, 'maxWidth' => '2xl'])

@php
    $maxWidth = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ][$maxWidth];
@endphp

<div
    x-data="{
        show: @js($show),
        previouslyFocused: null,
        focusables() {
            const selector = 'a[href], button, input:not([type=\'hidden\']), textarea, select, summary, [tabindex]:not([tabindex=\'-1\'])';
            return [...this.$el.querySelectorAll(selector)]
                .filter(element => !element.disabled && element.getClientRects().length);
        },
        initialize() {
            this.$watch('show', visible => this.syncVisibility(visible));
            if (this.show) this.$nextTick(() => this.syncVisibility(true));
        },
        syncVisibility(visible) {
            document.body.classList.toggle('overflow-y-hidden', visible);
            if (visible) {
                const active = document.activeElement;
                this.previouslyFocused = active !== document.body && !this.$el.contains(active)
                    ? active
                    : this.$el.previousElementSibling?.querySelector('button, a[href]');
                if (@js($attributes->has('focusable'))) {
                    this.$nextTick(() => this.focusables()[0]?.focus());
                }
            } else {
                this.$nextTick(() => this.previouslyFocused?.focus());
            }
        },
        moveFocus(event) {
            if (!this.show) return;
            const elements = this.focusables();
            if (!elements.length) return;
            event.preventDefault();
            const index = elements.indexOf(document.activeElement);
            const next = event.shiftKey
                ? (index <= 0 ? elements.length - 1 : index - 1)
                : (index + 1) % elements.length;
            elements[next].focus();
        },
    }"
    x-init="initialize()"
    @open-modal.window="$event.detail === @js($name) ? show = true : null"
    @close-modal.window="$event.detail === @js($name) ? show = false : null"
    @close.stop="show = false"
    @keydown.escape.window="show = false"
    @keydown.tab="moveFocus($event)"
    x-show="show"
    class="fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-50"
    style="display: {{ $show ? 'block' : 'none' }};"
>
    <div
        x-show="show"
        class="fixed inset-0 transform transition-all"
        @click="show = false"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        aria-hidden="true"
    >
        <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
    </div>
    <div
        x-show="show"
        class="mb-6 bg-white rounded-lg overflow-hidden shadow-xl transform transition-all sm:w-full {{ $maxWidth }} sm:mx-auto"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    >
        {{ $slot }}
    </div>
</div>
