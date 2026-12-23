@php
    $forPdf = $forPdf ?? false;
    $lists = $preview['meta']['lists'] ?? [];
    $listTitle = $preview['meta']['list_title'] ?? 'PERFECT ATTENDANCE';
@endphp

@if ($forPdf)
    @foreach ($lists as $list)
        <div style="page-break-after: {{ $loop->last ? 'auto' : 'always' }};">
            <div style="font-size:14px;font-weight:700;text-align:center;margin:0;">{{ $listTitle }}</div>
            <div style="font-size:12px;font-weight:700;text-align:center;margin:2px 0 12px;">{{ $list['label'] }}</div>
            <table style="width:100%;border-collapse:collapse;font-size:11px;color:#111;">
                <thead>
                    <tr>
                        <th style="border-bottom:1px solid #111;text-align:left;width:8%;padding:4px;">NO.</th>
                        <th style="border-bottom:1px solid #111;text-align:left;width:38%;padding:4px;">NAME</th>
                        <th style="border-bottom:1px solid #111;text-align:left;width:32%;padding:4px;">DEPARTMENT</th>
                        <th style="border-bottom:1px solid #111;text-align:left;width:22%;padding:4px;">STARTING DATE</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($list['rows'] as $row)
                        <tr>
                            <td style="padding:3px 4px;">{{ $row['no'] }}</td>
                            <td style="padding:3px 4px;">{{ $row['name'] }}</td>
                            <td style="padding:3px 4px;">{{ $row['department'] }}</td>
                            <td style="padding:3px 4px;">{{ $row['starting_date'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding:12px 4px;color:#555;">No employees with perfect attendance.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endforeach
@else
    <div class="space-y-8">
        @foreach ($lists as $list)
            <section>
                <h3 class="text-center text-base font-bold text-gray-900">{{ $listTitle }}</h3>
                <p class="mb-3 text-center text-sm font-semibold text-gray-800">{{ $list['label'] }}</p>
                <div class="overflow-x-auto rounded-xl border border-gray-200">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">NO.</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">NAME</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">DEPARTMENT</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-700">STARTING DATE</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($list['rows'] as $row)
                                <tr>
                                    <td class="px-3 py-2">{{ $row['no'] }}</td>
                                    <td class="px-3 py-2">{{ $row['name'] }}</td>
                                    <td class="px-3 py-2">{{ $row['department'] }}</td>
                                    <td class="px-3 py-2">{{ $row['starting_date'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-6 text-center text-gray-500">No employees with perfect attendance.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endif
