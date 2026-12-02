@extends('layouts.app')

@section('title', 'SMS Send Progress')

@section('content')
<div class="min-h-screen bg-gray-50 py-8"
     x-data="smsBatchProgress(@js($statusUrl))"
     x-init="start()">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if(session('success'))
            <div class="rounded border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-white"><i class="fas fa-paper-plane mr-2"></i>Live SMS send progress</h1>
                    <p class="text-sm text-blue-100">Updates every 2 seconds while the queue delivers messages</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $logsUrl }}" class="bg-white/15 hover:bg-white/25 text-white px-4 py-2 rounded-md text-sm font-medium">SMS Logs</a>
                    <a href="{{ $bulkUrl }}" class="bg-white text-blue-700 hover:bg-blue-50 px-4 py-2 rounded-md text-sm font-medium">Send another</a>
                </div>
            </div>

            <div class="p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm text-gray-600">
                        Batch <span class="font-mono text-xs text-gray-500">{{ $batchId }}</span>
                    </div>
                    <div class="text-sm font-medium" :class="done ? 'text-emerald-700' : 'text-blue-700'">
                        <template x-if="!done">
                            <span><i class="fas fa-spinner fa-spin mr-1"></i>Sending… <span x-text="finished + ' / ' + total"></span></span>
                        </template>
                        <template x-if="done">
                            <span><i class="fas fa-check-circle mr-1"></i>Finished — <span x-text="total"></span> message(s)</span>
                        </template>
                    </div>
                </div>

                <div>
                    <div class="mb-1 flex justify-between text-xs text-gray-500">
                        <span>Progress</span>
                        <span x-text="percent + '%'"></span>
                    </div>
                    <div class="h-3 overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full transition-all duration-500"
                             :class="failed > 0 && done ? 'bg-amber-500' : 'bg-emerald-500'"
                             :style="'width: ' + percent + '%'"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="rounded-lg border border-gray-200 p-3">
                        <div class="text-xs uppercase text-gray-500">Total</div>
                        <div class="text-2xl font-bold text-gray-900" x-text="total"></div>
                    </div>
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-3">
                        <div class="text-xs uppercase text-blue-700">Pending</div>
                        <div class="text-2xl font-bold text-blue-800" x-text="pending"></div>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                        <div class="text-xs uppercase text-emerald-700">Sent</div>
                        <div class="text-2xl font-bold text-emerald-800" x-text="sent"></div>
                    </div>
                    <div class="rounded-lg border border-red-200 bg-red-50 p-3">
                        <div class="text-xs uppercase text-red-700">Failed</div>
                        <div class="text-2xl font-bold text-red-800" x-text="failed"></div>
                    </div>
                </div>

                <p class="text-xs text-gray-500" x-show="error" x-text="error" x-cloak></p>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
            <div class="border-b px-4 py-3 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-stream mr-2 text-gray-500"></i>Latest deliveries</h2>
                <span class="text-xs text-gray-500">Newest outcomes first</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-2 text-left">Time</th>
                            <th class="px-4 py-2 text-left">Customer</th>
                            <th class="px-4 py-2 text-left">Mobile</th>
                            <th class="px-4 py-2 text-left">Status</th>
                            <th class="px-4 py-2 text-left">Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="row in recent" :key="row.id">
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2 text-gray-600" x-text="row.at || '—'"></td>
                                <td class="px-4 py-2 text-gray-800">
                                    <div x-text="row.name || '—'"></div>
                                    <div class="text-xs text-gray-500" x-text="row.account || ''"></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-2 font-mono text-xs text-gray-700" x-text="row.phone"></td>
                                <td class="px-4 py-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                                          :class="{
                                              'bg-emerald-100 text-emerald-800': row.status === 'sent',
                                              'bg-red-100 text-red-800': row.status === 'failed',
                                              'bg-gray-100 text-gray-700': row.status !== 'sent' && row.status !== 'failed'
                                          }"
                                          x-text="row.status"></span>
                                </td>
                                <td class="px-4 py-2 text-xs text-gray-500" x-text="row.error || '—'"></td>
                            </tr>
                        </template>
                        <tr x-show="recent.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                                Waiting for the first delivery…
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function smsBatchProgress(statusUrl) {
    return {
        statusUrl,
        total: 0,
        pending: 0,
        sent: 0,
        failed: 0,
        finished: 0,
        percent: 0,
        done: false,
        recent: [],
        error: '',
        timer: null,
        start() {
            this.refresh();
            this.timer = setInterval(() => this.refresh(), 2000);
        },
        async refresh() {
            try {
                const res = await fetch(this.statusUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    this.error = 'Could not refresh progress (' + res.status + ').';
                    return;
                }
                const data = await res.json();
                this.total = data.total;
                this.pending = data.pending;
                this.sent = data.sent;
                this.failed = data.failed;
                this.finished = data.finished;
                this.percent = data.percent;
                this.done = data.done;
                this.recent = data.recent || [];
                this.error = '';
                if (this.done && this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            } catch (e) {
                this.error = 'Live update paused — check your connection. Retrying…';
            }
        }
    }
}
</script>
@endsection
