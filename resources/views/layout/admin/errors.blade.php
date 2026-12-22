<x-layouts.shop :title="__('Errors') . ' | SmartTech'">
    <main class="grow py-12">
        @include('layout.admin.partials.nav')

        <div class="mx-auto w-11/12 2xl:w-4/5 space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ __('Errors') }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ __('Unexpected errors from the log files of the last :count days, newest first.', ['count' => config('logging.channels.daily.days')]) }}</p>
            </div>

            @forelse ($log as $error)
                <section class="bg-white rounded-lg shadow-xs p-5">
                    <div class="flex justify-between gap-4 text-sm text-gray-500">
                        <span>{{ $error['last']->timezone(config('demo.reset.timezone'))->format('j. n. Y H:i') }}</span>
                        <span class="font-medium text-gray-900 tabular-nums">{{ trans_choice(':count time|:count times', $error['count'], ['count' => $error['count']]) }}</span>
                    </div>
                    <h2 class="mt-1 font-semibold text-gray-900 break-words">{{ $error['message'] }}</h2>
                    <p class="mt-1 text-sm text-gray-500 break-words">{{ implode(' · ', array_filter([$error['class'] ?? $error['level'], $error['location']])) }}</p>
                    @if ($error['references'])
                        <p class="mt-2 text-sm text-gray-700">{{ __('Reference') }}: <code class="font-mono">{{ implode(', ', $error['references']) }}</code></p>
                    @endif
                </section>
            @empty
                <p class="bg-white rounded-lg shadow-xs p-5 text-gray-700">{{ __('No errors in the log.') }}</p>
            @endforelse
        </div>
    </main>
</x-layouts.shop>
