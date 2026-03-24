{{-- <x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($this->getReports() as $report)
            <div class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                <div class="absolute -right-4 -top-4 h-16 w-16 rounded-full bg-{{ $report['color'] }}-50/50 transition-all group-hover:scale-150 dark:bg-{{ $report['color'] }}-900/20"></div>
                <div class="relative">
                    <h3 class="text-lg font-bold tracking-tight text-gray-900 dark:text-white">
                        {{ $report['title'] }}
                    </h3>
                    <p class="mt-3 text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                        {{ $report['description'] }}
                    </p>
                </div>
                
                <div class="relative mt-8">
                    @if($report['id'] === 'patient_360')
                    
                        <x-filament::button 
                            wire:click="mountAction('openPatientReport')"
                            color="{{ $report['color'] }}" 
                            icon="heroicon-m-magnifying-glass"
                            outlined
                            class="w-full transition-colors group-hover:bg-{{ $report['color'] }}-600 group-hover:text-white font-bold">
                            فتح التقرير
                        </x-filament::button>
                    @else
                       
                        <x-filament::button 
                            href="{{ $report['url'] ?? '#' }}" 
                            tag="a" 
                            color="{{ $report['color'] }}" 
                            icon="heroicon-m-arrow-trending-up"
                            outlined
                            class="w-full transition-colors group-hover:bg-{{ $report['color'] }}-600 group-hover:text-white">
                            فتح التقرير
                        </x-filament::button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page> --}}


<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach($this->getReports() as $report)
            <div class="flex flex-col rounded-xl bg-white p-2 shadow-sm ring-1 ring-gray-950/5 transition duration-300 hover:shadow-lg dark:bg-gray-900 dark:ring-white/10">
                
                <div class="flex-1 p-6">
                    <div class="flex items-center gap-x-4">
                        {{-- Icon Container --}}
                        <div @class([
                            'flex h-12 w-12 items-center justify-center rounded-lg shadow-sm ring-1',
                            'bg-primary-50 text-primary-600 ring-primary-500/10 dark:bg-primary-400/10' => $report['color'] === 'primary',
                            'bg-success-50 text-success-600 ring-success-500/10 dark:bg-success-400/10' => $report['color'] === 'success',
                            'bg-info-50 text-info-600 ring-info-500/10 dark:bg-info-400/10' => $report['color'] === 'info',
                            'bg-danger-50 text-danger-600 ring-danger-500/10 dark:bg-danger-400/10' => $report['color'] === 'danger',
                        ])>
                             @svg($report['icon'], 'w-6 h-6', ['style' => 'width: 24px; height: 24px;'])
                        </div>
                        
                        <h2 class="text-lg font-semibold leading-6 text-gray-950 dark:text-white">
                            {{ $report['title'] }}
                        </h2>
                    </div>

                    <p class="mt-4 text-sm leading-6 text-gray-500 dark:text-gray-400">
                        {{ $report['description'] }}
                    </p>
                </div>

                <div class="bg-gray-50/50 p-4 dark:bg-white/5 rounded-b-xl border-t border-gray-100 dark:border-gray-800">
                    @if(isset($report['requires_patient']) && $report['requires_patient'])
                        <x-filament::button 
                            wire:click="mountAction('openPatientReport')"
                            icon="heroicon-m-magnifying-glass"
                            icon-alias="panels::pages.reports.open-button"
                            color="{{ $report['color'] }}"
                            class="w-full"
                        >
                            فتح التقرير
                        </x-filament::button>
                    @else
                        <x-filament::button 
                            href="{{ $report['url'] ?? '#' }}" 
                            tag="a" 
                            icon="heroicon-m-arrow-left-start-on-rectangle"
                            color="{{ $report['color'] }}"
                            outlined
                            class="w-full"
                        >
                            عرض التفاصيل
                        </x-filament::button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>                    