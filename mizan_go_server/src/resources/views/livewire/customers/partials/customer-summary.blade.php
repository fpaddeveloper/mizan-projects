{{--
    One customer's summary from the uploaded data. $customer; $amounts (false hides every number, like for
    sales who don't manage the customer); $admin (shows columns not decided yet).
--}}
@php
    $summary = $customer->summary ?? [];
    $admin ??= false;
    // Indonesian style, decimals only when there are any
    $money = fn ($v) => $v === null ? '—' : number_format((float) $v, floor((float) $v) == (float) $v ? 0 : 2, ',', '.');
    $text = fn (array $i) => $i['numeric'] ? $money($i['value']) : $i['value'];
    $visible = fn (array $list) => array_values(array_filter($list, fn ($i) => $amounts || empty($i['numeric'])));
@endphp
<div class="space-y-3">
    <div>
        <p class="font-semibold">{{ $customer->name }}</p>
        <p class="text-xs text-ink-muted">
            CIF {{ $customer->cif }} · {{ $customer->kind?->label() ?? 'Type unknown' }} · {{ $customer->branch?->name ?? $customer->branch_code ?? 'Branch unknown' }}
            @if ($customer->opened_at) · since {{ $customer->opened_at->format('M Y') }} @endif
        </p>
        @if ($facts = $visible($summary['facts'] ?? []))
            <div class="mt-1 flex flex-wrap gap-1">
                @foreach ($facts as $f)
                    <span class="badge bg-canvas text-ink-muted">{{ $f['label'] }}:
                        @if ($f['values']) {{ collect($f['values'])->pluck('value')->join(', ') }} @else {{ $text($f) }} @endif
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    @forelse ($summary['sections'] ?? [] as $section)
        <div class="rounded-xl border border-line">
            <div class="flex items-center justify-between border-b border-line px-3 py-2">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ $section['label'] }}</p>
                @if ($amounts) <p class="text-xs font-semibold tabular-nums">Rp {{ $money($section['total_idr']) }}</p> @endif
            </div>
            <ul class="divide-y divide-line text-sm">
                @foreach ($section['rows'] as $r)
                    <li class="flex items-start justify-between gap-3 px-3 py-2">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $r['product'] }}</p>
                            <p class="text-xs text-ink-muted">
                                {{ $r['accounts'] }} {{ $r['accounts'] === 1 ? 'account' : 'accounts' }}
                                @foreach ($visible($r['numbers']) as $n)
                                    · {{ $n['label'] }} @if ($n['values']) {{ collect($n['values'])->pluck('value')->join(', ') }} @else {{ $text($n) }} @endif
                                @endforeach
                            </p>
                        </div>
                        @if ($amounts)
                            <p class="shrink-0 text-right tabular-nums">{{ $r['currency'] }} {{ $money($r['amount']) }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <p class="text-sm text-ink-muted">Not in the latest customer data.</p>
    @endforelse

    {{-- Categories fold, so many of them still fit; the first one starts open --}}
    @foreach ($summary['groups'] ?? [] as $group)
        @if ($list = $visible($group['items']))
            <details class="group rounded-xl border border-line" @if ($loop->first) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between px-3 py-2 text-xs font-bold uppercase tracking-wider text-ink-muted">
                    <span>{{ $group['name'] }}</span>
                    <span class="font-normal normal-case tracking-normal text-ink-faint group-open:hidden">{{ count($list) }} {{ count($list) === 1 ? 'item' : 'items' }}</span>
                </summary>
                <dl class="divide-y divide-line border-t border-line text-sm">
                    @foreach ($list as $i)
                        <div class="flex items-start justify-between gap-3 px-3 py-2">
                            <dt class="text-ink-muted">{{ $i['label'] }}</dt>
                            <dd class="text-right">
                                @if ($i['values'])
                                    @foreach ($i['values'] as $v)
                                        <span class="block">{{ $v['value'] }} @if ($v['account']) <span class="text-xs text-ink-faint">· {{ $v['account'] }}</span> @endif</span>
                                    @endforeach
                                @elseif ($i['value'] === 'Ya')
                                    <span class="badge bg-success-soft text-success">Ya</span>
                                @elseif ($i['value'] === 'Tidak')
                                    <span class="text-ink-faint">—</span>
                                @else
                                    <span class="tabular-nums">{{ $text($i) }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </details>
        @endif
    @endforeach

    @if ($admin && ! empty($summary['unmapped']))
        <div class="rounded-xl border border-dashed border-ink-faint bg-canvas">
            <p class="border-b border-dashed border-ink-faint px-3 py-2 text-xs font-bold uppercase tracking-wider text-ink-muted">Not decided yet · admins only</p>
            <dl class="divide-y divide-line text-xs">
                @foreach ($summary['unmapped'] as $u)
                    <div class="flex justify-between gap-3 px-3 py-1.5"><dt class="font-mono text-ink-muted">{{ $u['label'] }}</dt><dd class="text-right">{{ $u['value'] }}</dd></div>
                @endforeach
            </dl>
        </div>
    @endif

    @unless ($amounts)
        <p class="text-xs text-ink-muted">Amounts are shown only to the sales who manage this customer.</p>
    @endunless
</div>
