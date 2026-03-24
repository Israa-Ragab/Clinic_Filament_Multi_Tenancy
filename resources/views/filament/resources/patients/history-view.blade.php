<div class="space-y-4">

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
        <table class="w-full text-sm text-start">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3 font-medium">تاريخ الزيارة</th>
                    <th class="px-4 py-3 font-medium">الطبيب</th>
                    <th class="px-4 py-3 font-medium">الشكوى</th>
                    <th class="px-4 py-3 font-medium">التشخيص</th>
                    <th class="px-4 py-3 font-medium">الروشتة</th>
                </tr>
            </thead>

            <tbody class="divide-y dark:divide-gray-700">
                @forelse ($visits as $visit)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-900">

                        <td class="px-4 py-3">
                            {{ $visit->created_at->format('Y-m-d') }}
                        </td>

                        <td class="px-4 py-3">
                            {{ $visit->doctor?->name ?? '-' }}
                        </td>

                        <td class="px-4 py-3">
                            {{ $visit->medicalHistory?->complaint ?? '-' }}
                        </td>

                        <td class="px-4 py-3">
                            {{ $visit->medicalHistory?->diagnosis ?? '-' }}
                        </td>

                        <td class="px-4 py-3">
                            @if($visit->prescription && $visit->prescription->items->count())
                                <ul class="list-disc ps-4 space-y-1">
                                    @foreach ($visit->prescription->items as $item)
                                        <li>
                                            <strong>{{ $item->medicine_name }}</strong>
                                            <div class="text-xs text-gray-500">
                                                الجرعة: {{ $item->dosage }} <br>
                                                المدة: {{ $item->duration }}
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-gray-400">لا يوجد</span>
                            @endif
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                            لا يوجد تاريخ مرضي مسجل
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
