<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold leading-tight text-gray-800">
                    Detail Trade · {{ $journal->symbol }} {{ $journal->sideMeta()['short'] }}
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $journal->statusMeta()['label'] }}
                    @if ($journal->opened_at)
                        · Entry {{ $journal->opened_at->timezone(config('app.timezone'))->format('d M Y H:i') }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('trading-journals.index') }}" class="ui-button ui-button--secondary">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    <span>Kembali ke Jurnal</span>
                </a>
                @if ($journal->expectedMoveSnapshot)
                    <a href="{{ route('trading-tool.expected-move.snapshots.show', $journal->expectedMoveSnapshot) }}" class="ui-button ui-button--secondary">
                        <x-icon name="bookmark" class="h-4 w-4 text-teal-700" />
                        <span>Lihat Level Expected Move</span>
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="workspace-page">
        <div class="workspace-container space-y-6">
            @if (session('success'))
                <div class="form-status" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div x-data x-init="$el.focus()" tabindex="-1" role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-bold">Periksa kembali input Anda:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($journal->status === 'closed')
                @php
                    $outcomeMeta = $journal->outcomeMeta();
                @endphp
                <section aria-labelledby="trade-result-summary" class="workspace-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                        <h2 id="trade-result-summary" class="text-base font-bold text-slate-900">Ringkasan Hasil Trade</h2>
                        @if ($outcomeMeta)
                            <span class="rounded-lg border px-2.5 py-1 text-xs font-bold {{ $outcomeMeta['badge_class'] }}">{{ $outcomeMeta['label'] }}</span>
                        @endif
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-xs text-slate-500">Net P&amp;L</dt>
                            <dd class="mt-1 font-mono text-lg font-bold {{ (float) $journal->net_pnl >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $journal->formatSigned($journal->net_pnl, 2, '$') }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-xs text-slate-500">Gross P&amp;L</dt>
                            <dd class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $journal->formatSigned($journal->gross_pnl, 2, '$') }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-xs text-slate-500">Pips</dt>
                            <dd class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $journal->formatSigned($journal->pips, 1) }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-xs text-slate-500">Realized R</dt>
                            <dd class="mt-1 font-mono text-lg font-bold text-teal-800">{{ $journal->formatSigned($journal->realized_r, 2, '', 'R') }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <dt class="text-xs text-slate-500">Planned R:R</dt>
                            <dd class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $journal->planned_rr !== null ? '1 : '.number_format((float) $journal->planned_rr, 2) : '—' }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <section aria-labelledby="edit-trade-heading" class="workspace-panel-flush">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5 sm:p-6">
                    <div>
                        <h2 id="edit-trade-heading" class="text-lg font-bold text-slate-900">Edit &amp; Evaluasi Trade</h2>
                        <p class="mt-1 text-sm text-slate-500">Perbarui status, harga exit, confluence, atau catatan evaluasi kapan saja.</p>
                    </div>
                    <form method="POST" action="{{ route('trading-journals.destroy', $journal) }}" onsubmit="return confirm('Hapus catatan trade ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ui-button ui-button--secondary border-red-200 text-red-700 hover:bg-red-50">
                            <x-icon name="trash" class="h-4 w-4" />
                            <span>Hapus Trade</span>
                        </button>
                    </form>
                </div>

                @include('trading-journals.partials.form', [
                    'action' => route('trading-journals.update', $journal),
                    'method' => 'PATCH',
                    'journal' => $journal,
                    'prefill' => [],
                    'expectedMoveSnapshots' => $expectedMoveSnapshots,
                    'options' => $options,
                    'submitLabel' => 'Simpan Perubahan',
                ])
            </section>
        </div>
    </div>
</x-app-layout>
